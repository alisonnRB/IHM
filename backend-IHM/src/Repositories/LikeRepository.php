<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Repository;

final class LikeRepository extends Repository
{
    public function remove(int $userId, int $ref, string $tipo, int $coment): bool
    {
        return $this->run(
            'DELETE FROM curtidas WHERE id_user = ? AND id_ref = ? AND tipo = ? AND coment = ?',
            [$userId, $ref, $tipo, $coment]
        ) > 0;
    }

    public function add(int $userId, int $ref, string $tipo, int $coment): void
    {
        $this->run(
            'INSERT IGNORE INTO curtidas (id_user, id_ref, tipo, coment) VALUES (?, ?, ?, ?)',
            [$userId, $ref, $tipo, $coment]
        );
    }

    /** @return list<array<string, mixed>> */
    public function forTarget(string $tipo, int $ref): array
    {
        return $this->many(
            'SELECT id, id_user, id_ref, tipo, coment FROM curtidas WHERE id_ref = ? AND tipo = ?',
            [$ref, $tipo]
        );
    }

    /** @return list<int> livros que o usuário curtiu */
    public function likedBookIds(int $userId): array
    {
        return $this->ids("SELECT DISTINCT id_ref FROM curtidas WHERE id_user = ? AND tipo = 'livro' AND coment = 0", [$userId]);
    }

    /** @return list<int> comentários que o usuário curtiu */
    public function likedCommentIds(int $userId): array
    {
        return $this->ids('SELECT DISTINCT coment FROM curtidas WHERE id_user = ? AND coment <> 0', [$userId]);
    }
}
