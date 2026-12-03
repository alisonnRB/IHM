<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\ChatRepository;

/**
 * Mensagens privadas entre amigos. Usado pela API REST e pelo servidor WebSocket.
 */
final class ChatService
{
    public const MAX_LENGTH = 2000;
    private const HISTORY = 500;

    public function __construct(
        private readonly ChatRepository $chats,
        private readonly FollowService $follows,
    ) {
    }

    /** Abrir a conversa marca como lidas as mensagens recebidas. @return list<array<string, mixed>> */
    public function conversation(int $userId, int $outro): array
    {
        $mensagens = $this->chats->conversation($userId, $outro, self::HISTORY);
        $this->chats->markRead($outro, $userId);

        return $mensagens;
    }

    public function markRead(int $from, int $to): void
    {
        $this->chats->markRead($from, $to);
    }

    public function unreadTotal(int $userId): int
    {
        return $this->chats->unreadTotal($userId);
    }

    public function unreadFrom(int $userId, int $outro): int
    {
        return $this->chats->unreadFrom($outro, $userId);
    }

    /** Texto válido para envio, ou null. */
    public function sanitize(mixed $texto): ?string
    {
        $texto = is_string($texto) ? trim($texto) : '';

        return $texto === '' || mb_strlen($texto) > self::MAX_LENGTH ? null : $texto;
    }

    /** Somente amigos (seguidores mútuos) podem conversar. */
    public function canChat(int $from, int $to): bool
    {
        return $from !== $to && $this->follows->areFriends($from, $to);
    }

    public function store(int $from, int $to, string $texto, bool $read): void
    {
        $this->chats->create($from, $to, $texto, $read);
    }
}
