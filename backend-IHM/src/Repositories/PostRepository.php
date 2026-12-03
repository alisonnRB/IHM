<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Repository;

final class PostRepository extends Repository
{
    public function exists(int $id): bool
    {
        return $this->has('SELECT 1 FROM feed_publi WHERE id = ?', [$id]);
    }

    /** @return array{user_id: int, enquete: int}|null */
    public function find(int $id): ?array
    {
        return $this->one('SELECT id, user_id, enquete FROM feed_publi WHERE id = ?', [$id]);
    }

    public function create(int $userId, string $texto, int $refLivro, int $enquete): int
    {
        $this->run(
            'INSERT INTO feed_publi (user_id, texto, ref_livro, enquete, tempo) VALUES (?, ?, ?, ?, NOW())',
            [$userId, $texto, $refLivro, $enquete]
        );

        return $this->lastId();
    }

    /** Remove a publicação com comentários e curtidas (chamado dentro de transação). */
    public function delete(int $id): void
    {
        $this->run("DELETE FROM comentarios WHERE id_ref = ? AND tipo = 'publi'", [$id]);
        $this->run("DELETE FROM curtidas WHERE id_ref = ? AND tipo = 'publi'", [$id]);
        $this->run('DELETE FROM feed_publi WHERE id = ?', [$id]);
    }

    /**
     * @param list<int>|null $authorIds null = todas as publicações
     * @return list<array<string, mixed>>
     */
    public function page(?array $authorIds, int $limit, int $offset): array
    {
        $sql = 'SELECT id, user_id, texto, ref_livro, enquete, tempo FROM feed_publi';
        $params = [];
        if ($authorIds !== null) {
            if ($authorIds === []) {
                return [];
            }
            $sql .= ' WHERE user_id IN (' . self::in($authorIds) . ')';
            $params = $authorIds;
        }

        return $this->many($sql . " ORDER BY tempo DESC, id DESC LIMIT {$limit} OFFSET {$offset}", $params);
    }

    /** @return list<array{id: int, enquete: int}> */
    public function ownedBy(int $userId): array
    {
        return $this->many('SELECT id, enquete FROM feed_publi WHERE user_id = ?', [$userId]);
    }

    /**
     * Busca linhas por id em lote (evita N+1 ao montar o feed).
     *
     * @param array<int|string> $ids
     * @return array<int, array<string, mixed>>
     */
    public function usersByIds(array $ids): array
    {
        return $this->indexById('SELECT id, nome, fotoPerfil FROM usuarios WHERE id IN', $ids);
    }

    /** @param array<int|string> $ids @return array<int, array<string, mixed>> */
    public function booksByIds(array $ids): array
    {
        return $this->indexById('SELECT id, imagem, user_id, nome FROM livro_publi WHERE id IN', $ids);
    }

    /** @param array<int|string> $ids @return array<int, array<string, mixed>> */
    public function pollsByIds(array $ids): array
    {
        return $this->indexById('SELECT id, quest, titulo, votos FROM enquete WHERE id IN', $ids);
    }

    /**
     * @param array<int|string> $ids
     * @return array<int, array<string, mixed>>
     */
    private function indexById(string $sqlPrefix, array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if ($ids === []) {
            return [];
        }
        $indexed = [];
        foreach ($this->many($sqlPrefix . ' (' . self::in($ids) . ')', $ids) as $row) {
            $indexed[(int) $row['id']] = $row;
        }

        return $indexed;
    }
}
