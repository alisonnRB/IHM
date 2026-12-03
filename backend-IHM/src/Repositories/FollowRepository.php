<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Repository;

final class FollowRepository extends Repository
{
    public function exists(int $followerId, int $followedId): bool
    {
        return $this->has('SELECT 1 FROM seguidores WHERE user_id = ? AND id_ref = ?', [$followerId, $followedId]);
    }

    public function remove(int $followerId, int $followedId): bool
    {
        return $this->run('DELETE FROM seguidores WHERE user_id = ? AND id_ref = ?', [$followerId, $followedId]) > 0;
    }

    public function add(int $followerId, int $followedId): void
    {
        $this->run('INSERT IGNORE INTO seguidores (user_id, id_ref) VALUES (?, ?)', [$followerId, $followedId]);
    }

    /** @return list<int> ids de quem o usuário segue */
    public function followingIds(int $userId): array
    {
        return $this->ids('SELECT id_ref FROM seguidores WHERE user_id = ?', [$userId]);
    }

    /** Amigos = seguem-se mutuamente. */
    public function areFriends(int $a, int $b): bool
    {
        return (int) $this->scalar(
            'SELECT COUNT(*) FROM seguidores WHERE (user_id = ? AND id_ref = ?) OR (user_id = ? AND id_ref = ?)',
            [$a, $b, $b, $a]
        ) === 2;
    }

    /**
     * Amigos com contagem de mensagens. user_id = amigo, id_ref = usuário logado (formato original).
     *
     * @return list<array<string, mixed>>
     */
    public function friendsWithMessages(int $userId): array
    {
        // Para a lista do chat: dados públicos do amigo e a última mensagem trocada
        $ultima = static fn (string $coluna): string =>
            "(SELECT c.{$coluna} FROM chats c
               WHERE (c.id_user1 = s2.user_id AND c.id_user2 = s2.id_ref)
                  OR (c.id_user1 = s2.id_ref AND c.id_user2 = s2.user_id)
               ORDER BY c.id DESC LIMIT 1)";

        return $this->many(
            'SELECT s2.id, s2.user_id, s2.id_ref, u.nome, u.fotoPerfil,
                    (SELECT COUNT(*) FROM chats c
                      WHERE c.id_user1 = s2.user_id AND c.id_user2 = s2.id_ref AND c.visu = 0) AS msgs_nao_lidas,
                    (SELECT COUNT(*) FROM chats c
                      WHERE (c.id_user1 = s2.user_id AND c.id_user2 = s2.id_ref)
                         OR (c.id_user1 = s2.id_ref AND c.id_user2 = s2.user_id)) AS total_msgs,
                    ' . $ultima('texto') . ' AS ultima_msg,
                    ' . $ultima('tempo') . ' AS ultima_tempo,
                    ' . $ultima('id_user1') . ' AS ultima_de
               FROM seguidores s1
               JOIN seguidores s2 ON s2.user_id = s1.id_ref AND s2.id_ref = s1.user_id
               JOIN usuarios u ON u.id = s2.user_id
              WHERE s1.user_id = ?
              ORDER BY msgs_nao_lidas > 0 DESC, ultima_tempo IS NULL, ultima_tempo DESC, u.nome',
            [$userId]
        );
    }
}
