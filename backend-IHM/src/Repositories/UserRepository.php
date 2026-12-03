<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Repository;

final class UserRepository extends Repository
{
    public function exists(int $id): bool
    {
        return $this->has('SELECT 1 FROM usuarios WHERE id = ?', [$id]);
    }

    /** Perfil público. @return array<string, mixed>|null */
    public function findProfile(int $id): ?array
    {
        return $this->one('SELECT id, nome, fotoPerfil, genero, seguidores FROM usuarios WHERE id = ?', [$id]);
    }

    /** @return array{id: int, oidc_sub: string, email: string, fotoPerfil: string}|null */
    public function findAccount(int $id): ?array
    {
        return $this->one('SELECT id, oidc_sub, email, fotoPerfil FROM usuarios WHERE id = ?', [$id]);
    }

    /**
     * Provisionamento no primeiro acesso: cria o usuário local vinculado ao "sub" do provedor OIDC
     * ou devolve o existente. Atômico (UNIQUE em oidc_sub) mesmo com requisições simultâneas.
     */
    public function provision(string $sub, string $email, string $nome): int
    {
        $this->run(
            'INSERT INTO usuarios (oidc_sub, email, nome) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id), email = VALUES(email)',
            [$sub, $email, $nome]
        );

        return $this->lastId();
    }

    /** Conta excluída recentemente (tokens emitidos antes da exclusão ainda podem estar válidos). */
    public function wasDeleted(string $sub): bool
    {
        return $this->has('SELECT 1 FROM contas_excluidas WHERE oidc_sub = ?', [$sub]);
    }

    public function idBySub(string $sub): ?int
    {
        $id = $this->scalar('SELECT id FROM usuarios WHERE oidc_sub = ?', [$sub]);

        return $id === false ? null : (int) $id;
    }

    public function updateName(int $id, string $nome): void
    {
        $this->run('UPDATE usuarios SET nome = ? WHERE id = ?', [$nome, $id]);
    }

    public function updatePhoto(int $id, string $foto): void
    {
        $this->run('UPDATE usuarios SET fotoPerfil = ? WHERE id = ?', [$foto, $id]);
    }

    /** @param list<int> $generos */
    public function updateGenres(int $id, array $generos): void
    {
        $this->run('UPDATE usuarios SET genero = ? WHERE id = ?', [json_encode($generos), $id]);
    }

    /** @return list<array<string, mixed>> */
    public function search(string $nome, int $limit, int $offset): array
    {
        $sql = 'SELECT id, nome, fotoPerfil, seguidores FROM usuarios';
        $params = [];
        if ($nome !== '') {
            $sql .= ' WHERE nome LIKE ?';
            $params[] = '%' . addcslashes($nome, '%_\\') . '%';
        }

        return $this->many($sql . " ORDER BY seguidores DESC, id ASC LIMIT {$limit} OFFSET {$offset}", $params);
    }

    public function recountFollowers(int $id): void
    {
        $this->run(
            'UPDATE usuarios SET seguidores = (SELECT COUNT(*) FROM seguidores WHERE id_ref = ?) WHERE id = ?',
            [$id, $id]
        );
    }

    public function delete(int $id): void
    {
        $this->run('DELETE FROM usuarios WHERE id = ?', [$id]);
    }
}
