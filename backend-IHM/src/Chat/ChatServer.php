<?php

declare(strict_types=1);

namespace App\Chat;

use App\Core\Database;
use App\Services\ChatService;
use App\Services\IdentityService;
use PDOException;
use Ratchet\ConnectionInterface;
use Ratchet\MessageComponentInterface;
use SplObjectStorage;
use Throwable;

/**
 * Chat em tempo real entre amigos (seguidores mútuos).
 *
 * Conexão: ws://host/ws?token=<access token OIDC>&for=<id do amigo com a conversa aberta>
 * (navegadores não permitem cabeçalho Authorization no handshake WebSocket)
 * Mensagem do cliente: {"message": "...", "for": <id>}
 * Mensagem entregue:   {"message": "...", "for": <id>, "by": <id>, "code": 0|500}
 *   code 500 = chegou mensagem de outra conversa (o cliente só atualiza a lista de contatos).
 *
 * O remetente é SEMPRE o usuário do token — nunca um id enviado pelo cliente.
 * O token só é exigido na abertura; a conexão é encerrada quando ele expira.
 */
final class ChatServer implements MessageComponentInterface
{
    /** @var SplObjectStorage<ConnectionInterface, array{user: int, for: int, exp: int}> */
    private SplObjectStorage $clients;

    public function __construct(
        private readonly Database $database,
        private readonly IdentityService $identity,
        private readonly ChatService $chat,
    ) {
        $this->clients = new SplObjectStorage();
    }

    public function onOpen(ConnectionInterface $conn): void
    {
        parse_str((string) $conn->httpRequest->getUri()->getQuery(), $query);

        $token = is_string($query['token'] ?? null) ? $query['token'] : null;
        $identity = $this->db(fn () => $this->identity->authenticate($token));
        if (!is_array($identity)) {
            $conn->close();

            return;
        }

        $userId = $identity['id'];
        $partner = filter_var($query['for'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) ?: 0;
        $this->clients->attach($conn, ['user' => $userId, 'for' => $partner, 'exp' => (int) $identity['claims']['exp']]);

        if ($partner > 0) {
            $this->db(fn () => $this->chat->markRead($partner, $userId));
        }
    }

    public function onMessage(ConnectionInterface $from, $msg): void
    {
        if (!$this->clients->contains($from)) {
            return;
        }
        $info = $this->clients[$from];
        if ($info['exp'] < time()) {
            // Token expirado: o cliente reconecta com um token renovado
            $from->close();

            return;
        }
        $sender = $info['user'];

        $data = json_decode((string) $msg, true);
        $text = $this->chat->sanitize(is_array($data) ? ($data['message'] ?? null) : null);
        $to = is_array($data) ? filter_var($data['for'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;

        if ($text === null || $to === false || !$this->db(fn () => $this->chat->canChat($sender, $to))) {
            return;
        }

        $delivered = false;
        foreach ($this->clients as $client) {
            $info = $this->clients[$client];
            if ($info['user'] !== $to) {
                continue;
            }
            $chatOpen = $info['for'] === $sender;
            $delivered = $delivered || $chatOpen;
            $client->send(json_encode([
                'message' => $text,
                'for'     => $to,
                'by'      => $sender,
                'code'    => $chatOpen ? 0 : 500,
            ], JSON_UNESCAPED_UNICODE));
        }

        $this->db(fn () => $this->chat->store($sender, $to, $text, $delivered));
    }

    public function onClose(ConnectionInterface $conn): void
    {
        $this->clients->detach($conn);
    }

    public function onError(ConnectionInterface $conn, \Exception $e): void
    {
        fwrite(STDERR, '[chat] ' . $e->getMessage() . PHP_EOL);
        $conn->close();
    }

    /**
     * Executa uma operação no banco, reconectando uma vez se a conexão caiu
     * (processo de longa duração: o MySQL encerra conexões ociosas).
     */
    private function db(callable $fn): mixed
    {
        try {
            return $fn();
        } catch (PDOException $e) {
            if (!in_array($e->errorInfo[1] ?? null, [2006, 2013], true)) {
                fwrite(STDERR, '[chat] ' . $e->getMessage() . PHP_EOL);

                return null;
            }
        } catch (Throwable $e) {
            fwrite(STDERR, '[chat] ' . $e->getMessage() . PHP_EOL);

            return null;
        }

        try {
            $this->database->reconnect();

            return $fn();
        } catch (Throwable $e) {
            fwrite(STDERR, '[chat] ' . $e->getMessage() . PHP_EOL);

            return null;
        }
    }
}
