<?php

declare(strict_types=1);

namespace App\Chat;

use Psr\Http\Message\RequestInterface;
use Ratchet\ConnectionInterface;
use Ratchet\Http\CloseResponseTrait;
use Ratchet\Http\HttpServerInterface;
use Ratchet\MessageComponentInterface;

/**
 * Proteção contra "cross-site WebSocket hijacking": só aceita conexões abertas por páginas
 * da mesma origem do servidor (o host que o navegador usou, seja localhost, IP da rede ou
 * domínio) ou de uma origem listada em CORS_ALLOWED_ORIGINS.
 *
 * Atrás de proxies (nginx do frontend → Apache → Ratchet), o host original chega em
 * X-Forwarded-Host (o primeiro valor); sem proxy, no cabeçalho Host.
 */
final class OriginGuard implements HttpServerInterface
{
    use CloseResponseTrait;

    /** @param list<string> $allowedOrigins origens completas (esquema://host[:porta]) */
    public function __construct(
        private readonly MessageComponentInterface $component,
        private readonly array $allowedOrigins = [],
    ) {
    }

    public function onOpen(ConnectionInterface $conn, ?RequestInterface $request = null): void
    {
        if ($request === null || !$this->allowed($request)) {
            $this->close($conn, 403);

            return;
        }

        $this->component->onOpen($conn, $request);
    }

    public function onMessage(ConnectionInterface $from, $msg): void
    {
        $this->component->onMessage($from, $msg);
    }

    public function onClose(ConnectionInterface $conn): void
    {
        $this->component->onClose($conn);
    }

    public function onError(ConnectionInterface $conn, \Exception $e): void
    {
        $this->component->onError($conn, $e);
    }

    private function allowed(RequestInterface $request): bool
    {
        $origin = strtolower(rtrim($request->getHeaderLine('Origin'), '/'));
        if ($origin === '' || $origin === 'null') {
            return false;
        }

        foreach ($this->allowedOrigins as $permitida) {
            if ($origin === strtolower(rtrim($permitida, '/'))) {
                return true;
            }
        }

        $partes = parse_url($origin);
        if (!is_array($partes) || !isset($partes['host'], $partes['scheme'])) {
            return false;
        }
        $padrao = $partes['scheme'] === 'https' ? 443 : 80;
        $origemHost = $partes['host'] . (isset($partes['port']) && $partes['port'] !== $padrao ? ':' . $partes['port'] : '');

        $forwarded = trim(explode(',', $request->getHeaderLine('X-Forwarded-Host'))[0]);
        $host = strtolower($forwarded !== '' ? $forwarded : $request->getHeaderLine('Host'));
        $host = preg_replace('/:(80|443)$/', '', $host) ?? $host;

        return $host !== '' && hash_equals($host, preg_replace('/:(80|443)$/', '', $origemHost) ?? $origemHost);
    }
}
