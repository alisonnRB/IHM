<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Repository;

/**
 * Notificações derivadas das colunas "visu" de seguidores, comentários, curtidas e favoritos.
 */
final class NotificationRepository extends Repository
{
    private const LIMIT = 200;

    /** @return array<string, list<array<string, mixed>>> */
    public function unseen(int $userId): array
    {
        $curtidasEm = static fn (string $tipo, string $condicao): string =>
            "SELECT c.id, c.id_user, c.id_ref, c.tipo, c.coment FROM curtidas c
              WHERE c.visu = 0 AND c.id_user <> ? AND c.tipo = '{$tipo}' AND {$condicao}
              ORDER BY c.id DESC";

        $consultas = [
            'seguidores' => 'SELECT id, user_id FROM seguidores WHERE id_ref = ? AND visu = 0 ORDER BY id DESC',
            'livros-coment' => "SELECT c.id, c.user, c.id_ref FROM comentarios c
                   JOIN livro_publi l ON l.id = c.id_ref AND l.user_id = ?
                  WHERE c.visu = 0 AND c.user <> ? AND c.resposta = 0 AND c.tipo = 'livro'
                  ORDER BY c.id DESC",
            'coment-coment' => 'SELECT c.id, c.user, c.id_ref, c.tipo, c.id_resposta, c.conversa FROM comentarios c
                  WHERE c.visu = 0 AND c.resposta <> 0 AND c.user <> ?
                    AND EXISTS (SELECT 1 FROM comentarios o WHERE o.id IN (c.conversa, c.id_resposta) AND o.user = ?)
                  ORDER BY c.id DESC',
            'publi' => "SELECT c.id, c.user, c.id_ref FROM comentarios c
                   JOIN feed_publi p ON p.id = c.id_ref AND p.user_id = ?
                  WHERE c.visu = 0 AND c.user <> ? AND c.resposta = 0 AND c.tipo = 'publi'
                  ORDER BY c.id DESC",
            'favoritos' => 'SELECT id, id_livro FROM favoritos WHERE visu = 0 AND user_id = ? ORDER BY id DESC',
            'curtidas-livro' => $curtidasEm('livro', 'c.coment = 0 AND EXISTS (SELECT 1 FROM livro_publi l WHERE l.id = c.id_ref AND l.user_id = ?)'),
            'curtidas-coment' => $curtidasEm('livro', 'c.coment <> 0 AND EXISTS (SELECT 1 FROM comentarios o WHERE o.id = c.coment AND o.user = ?)'),
            'curtidas-publi' => $curtidasEm('publi', 'c.coment = 0 AND EXISTS (SELECT 1 FROM feed_publi p WHERE p.id = c.id_ref AND p.user_id = ?)'),
            'curtidas-Pcoment' => $curtidasEm('publi', 'c.coment <> 0 AND EXISTS (SELECT 1 FROM comentarios o WHERE o.id = c.coment AND o.user = ?)'),
        ];

        $resultado = [];
        foreach ($consultas as $chave => $sql) {
            $resultado[$chave] = $this->many(
                $sql . ' LIMIT ' . self::LIMIT,
                array_fill(0, substr_count($sql, '?'), $userId)
            );
        }

        return $resultado;
    }

    /**
     * Dados públicos das pessoas citadas nas notificações e se o usuário já as segue.
     *
     * @param list<int> $ids
     * @return array<int, array{id: int, nome: string, fotoPerfil: ?string, sigo: bool}>
     */
    public function people(array $ids, int $userId): array
    {
        if ($ids === []) {
            return [];
        }
        $rows = $this->many(
            'SELECT u.id, u.nome, u.fotoPerfil,
                    EXISTS (SELECT 1 FROM seguidores s WHERE s.user_id = ? AND s.id_ref = u.id) AS sigo
               FROM usuarios u WHERE u.id IN (' . self::in($ids) . ')',
            [$userId, ...$ids]
        );
        $mapa = [];
        foreach ($rows as $r) {
            $mapa[(int) $r['id']] = [
                'id' => (int) $r['id'],
                'nome' => (string) $r['nome'],
                'fotoPerfil' => $r['fotoPerfil'] !== null ? (string) $r['fotoPerfil'] : null,
                'sigo' => (bool) $r['sigo'],
            ];
        }

        return $mapa;
    }

    /**
     * @param list<int> $ids
     * @return array<int, array{id: int, nome: string, imagem: ?string}>
     */
    public function books(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $mapa = [];
        foreach ($this->many('SELECT id, nome, imagem FROM livro_publi WHERE id IN (' . self::in($ids) . ')', $ids) as $r) {
            $mapa[(int) $r['id']] = ['id' => (int) $r['id'], 'nome' => (string) $r['nome'], 'imagem' => $r['imagem'] !== null ? (string) $r['imagem'] : null];
        }

        return $mapa;
    }

    /** Marca como vistas SOMENTE as notificações do usuário (chamado dentro de transação). */
    public function markSeen(int $userId): void
    {
        $queries = [
            'UPDATE seguidores SET visu = 1 WHERE id_ref = ? AND visu = 0',
            'UPDATE favoritos SET visu = 1 WHERE user_id = ? AND visu = 0',
            "UPDATE comentarios c JOIN livro_publi l ON l.id = c.id_ref AND c.tipo = 'livro'
                SET c.visu = 1 WHERE l.user_id = ? AND c.resposta = 0 AND c.visu = 0",
            "UPDATE comentarios c JOIN feed_publi p ON p.id = c.id_ref AND c.tipo = 'publi'
                SET c.visu = 1 WHERE p.user_id = ? AND c.resposta = 0 AND c.visu = 0",
            'UPDATE comentarios c JOIN comentarios o ON o.id IN (c.conversa, c.id_resposta)
                SET c.visu = 1 WHERE o.user = ? AND c.resposta <> 0 AND c.visu = 0',
            "UPDATE curtidas c JOIN livro_publi l ON l.id = c.id_ref AND c.tipo = 'livro' AND c.coment = 0
                SET c.visu = 1 WHERE l.user_id = ? AND c.visu = 0",
            "UPDATE curtidas c JOIN feed_publi p ON p.id = c.id_ref AND c.tipo = 'publi' AND c.coment = 0
                SET c.visu = 1 WHERE p.user_id = ? AND c.visu = 0",
            'UPDATE curtidas c JOIN comentarios o ON o.id = c.coment
                SET c.visu = 1 WHERE o.user = ? AND c.coment <> 0 AND c.visu = 0',
        ];
        foreach ($queries as $sql) {
            $this->run($sql, [$userId]);
        }
    }
}
