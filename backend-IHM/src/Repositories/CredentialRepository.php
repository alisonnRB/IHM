<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Repository;

/**
 * Credenciais do login local (e-mail + hash da senha) e tentativas malsucedidas.
 */
final class CredentialRepository extends Repository
{
    /** @return array{oidc_sub: string, email: string, senha_hash: string}|null */
    public function findByEmail(string $email): ?array
    {
        return $this->one('SELECT oidc_sub, email, senha_hash FROM credenciais WHERE email = ?', [$email]);
    }

    public function hashBySub(string $sub): ?string
    {
        $hash = $this->scalar('SELECT senha_hash FROM credenciais WHERE oidc_sub = ?', [$sub]);

        return $hash === false ? null : (string) $hash;
    }

    /** @return bool false se o e-mail já estiver em uso */
    public function create(string $sub, string $email, string $hash): bool
    {
        try {
            $this->run('INSERT INTO credenciais (oidc_sub, email, senha_hash) VALUES (?, ?, ?)', [$sub, $email, $hash]);

            return true;
        } catch (\PDOException $e) {
            if (self::isDuplicate($e)) {
                return false;
            }
            throw $e;
        }
    }

    public function updateHash(string $sub, string $hash): void
    {
        $this->run('UPDATE credenciais SET senha_hash = ? WHERE oidc_sub = ?', [$hash, $sub]);
    }

    public function delete(string $sub): void
    {
        $this->run('DELETE FROM credenciais WHERE oidc_sub = ?', [$sub]);
    }

    public function recentFailures(string $email, int $seconds): int
    {
        return (int) $this->scalar(
            'SELECT COUNT(*) FROM tentativas_login WHERE email = ? AND quando > (NOW() - INTERVAL ? SECOND)',
            [$email, $seconds]
        );
    }

    public function recordFailure(string $email): void
    {
        $this->run('INSERT INTO tentativas_login (email) VALUES (?)', [$email]);
        $this->run('DELETE FROM tentativas_login WHERE quando < (NOW() - INTERVAL 1 DAY)');
    }

    public function clearFailures(string $email): void
    {
        $this->run('DELETE FROM tentativas_login WHERE email = ?', [$email]);
    }
}
