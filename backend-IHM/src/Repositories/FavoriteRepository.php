<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Repository;

final class FavoriteRepository extends Repository
{
    public function exists(int $userId, int $bookId): bool
    {
        return $this->has('SELECT 1 FROM favoritos WHERE user_id = ? AND id_livro = ?', [$userId, $bookId]);
    }

    public function remove(int $userId, int $bookId): bool
    {
        return $this->run('DELETE FROM favoritos WHERE user_id = ? AND id_livro = ?', [$userId, $bookId]) > 0;
    }

    public function add(int $userId, int $bookId): void
    {
        $this->run('INSERT IGNORE INTO favoritos (user_id, id_livro, visu) VALUES (?, ?, 1)', [$userId, $bookId]);
    }

    /** @return list<int> */
    public function bookIdsOf(int $userId): array
    {
        return $this->ids('SELECT id_livro FROM favoritos WHERE user_id = ?', [$userId]);
    }
}
