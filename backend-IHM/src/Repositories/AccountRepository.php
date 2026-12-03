<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Repository;

/**
 * Remoção em massa dos dados de um usuário (chamado dentro de transação pelo AccountService).
 */
final class AccountRepository extends Repository
{
    /**
     * @param list<int> $bookIds livros do usuário
     * @param list<int> $postIds publicações do usuário
     */
    public function deleteEverything(int $userId, string $sub, array $bookIds, array $postIds): void
    {
        $this->run('INSERT IGNORE INTO contas_excluidas (oidc_sub) VALUES (?)', [$sub]);
        // Tokens duram minutos: registros com mais de um dia não são mais necessários
        $this->run('DELETE FROM contas_excluidas WHERE excluida_em < (NOW() - INTERVAL 1 DAY)');

        if ($bookIds !== []) {
            $in = self::in($bookIds);
            $this->run("DELETE FROM comentarios WHERE tipo = 'livro' AND id_ref IN ({$in})", $bookIds);
            $this->run("DELETE FROM curtidas WHERE tipo = 'livro' AND id_ref IN ({$in})", $bookIds);
            $this->run("DELETE FROM favoritos WHERE id_livro IN ({$in})", $bookIds);
            $this->run("DELETE FROM reporte WHERE livro IN ({$in})", $bookIds);
            $this->run("UPDATE feed_publi SET ref_livro = 0 WHERE ref_livro IN ({$in})", $bookIds);
        }
        if ($postIds !== []) {
            $in = self::in($postIds);
            $this->run("DELETE FROM comentarios WHERE tipo = 'publi' AND id_ref IN ({$in})", $postIds);
            $this->run("DELETE FROM curtidas WHERE tipo = 'publi' AND id_ref IN ({$in})", $postIds);
        }

        foreach ([
            'DELETE FROM curtidas WHERE coment IN (SELECT id FROM (SELECT id FROM comentarios WHERE user = ?) c)',
            'DELETE FROM comentarios WHERE user = ?',
            'DELETE FROM curtidas WHERE id_user = ?',
            'DELETE FROM favoritos WHERE user_id = ?',
            'DELETE FROM votacao WHERE user_id = ?',
            'DELETE FROM reporte WHERE user = ?',
            'DELETE FROM seguidores WHERE user_id = ? OR id_ref = ?',
            'DELETE FROM chats WHERE id_user1 = ? OR id_user2 = ?',
            'DELETE FROM feed_publi WHERE user_id = ?',
            'DELETE FROM livro_publi WHERE user_id = ?',
            'DELETE FROM usuarios WHERE id = ?',
        ] as $sql) {
            $this->run($sql, array_fill(0, substr_count($sql, '?'), $userId));
        }
    }

    /** Ids que ainda existem (para recalcular contadores após a exclusão). @param list<int> $ids @return list<int> */
    public function existing(string $table, array $ids): array
    {
        if ($ids === [] || !in_array($table, ['livro_publi', 'comentarios', 'usuarios', 'enquete'], true)) {
            return [];
        }

        return $this->ids("SELECT id FROM {$table} WHERE id IN (" . self::in($ids) . ')', $ids);
    }
}
