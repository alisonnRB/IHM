<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Repository;

final class ChatRepository extends Repository
{
    /** Últimas mensagens da conversa, em ordem cronológica. @return list<array<string, mixed>> */
    public function conversation(int $a, int $b, int $limit): array
    {
        return $this->many(
            "SELECT * FROM (
                SELECT id, id_user1, id_user2, texto, tempo FROM chats
                 WHERE (id_user1 = ? AND id_user2 = ?) OR (id_user1 = ? AND id_user2 = ?)
                 ORDER BY tempo DESC, id DESC
                 LIMIT {$limit}
             ) ultimas ORDER BY tempo ASC, id ASC",
            [$a, $b, $b, $a]
        );
    }

    /** Marca como lidas as mensagens de $from para $to. */
    public function markRead(int $from, int $to): void
    {
        $this->run('UPDATE chats SET visu = 1 WHERE id_user1 = ? AND id_user2 = ? AND visu = 0', [$from, $to]);
    }

    public function unreadFrom(int $from, int $to): int
    {
        return (int) $this->scalar('SELECT COUNT(*) FROM chats WHERE visu = 0 AND id_user1 = ? AND id_user2 = ?', [$from, $to]);
    }

    public function unreadTotal(int $userId): int
    {
        return (int) $this->scalar('SELECT COUNT(*) FROM chats WHERE visu = 0 AND id_user2 = ?', [$userId]);
    }

    public function create(int $from, int $to, string $texto, bool $read): void
    {
        $this->run(
            'INSERT INTO chats (id_user1, id_user2, texto, tempo, visu) VALUES (?, ?, ?, NOW(), ?)',
            [$from, $to, $texto, $read ? 1 : 0]
        );
    }
}
