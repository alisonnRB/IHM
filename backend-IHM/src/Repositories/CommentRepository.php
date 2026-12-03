<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Repository;

final class CommentRepository extends Repository
{
    public function belongsTo(int $id, string $tipo, int $ref): bool
    {
        return $this->has('SELECT 1 FROM comentarios WHERE id = ? AND tipo = ? AND id_ref = ?', [$id, $tipo, $ref]);
    }

    public function create(int $userId, string $tipo, int $ref, string $texto, int $idResposta, int $conversa): int
    {
        $this->run(
            'INSERT INTO comentarios (user, tipo, id_ref, texto, resposta, id_resposta, tempo, conversa)
             VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)',
            [$userId, $tipo, $ref, $texto, $idResposta > 0 ? 1 : 0, $idResposta, $conversa]
        );

        return $this->lastId();
    }

    /** @return list<array<string, mixed>> */
    public function forTarget(string $tipo, int $ref, int $limit): array
    {
        return $this->many(
            "SELECT id, id_ref, user, texto, resposta, id_resposta, tempo, conversa, curtidas
               FROM comentarios
              WHERE id_ref = ? AND tipo = ?
              ORDER BY curtidas DESC, tempo DESC
              LIMIT {$limit}",
            [$ref, $tipo]
        );
    }

    public function recountLikes(int $id): void
    {
        $this->run('UPDATE comentarios SET curtidas = (SELECT COUNT(*) FROM curtidas WHERE coment = ?) WHERE id = ?', [$id, $id]);
    }
}
