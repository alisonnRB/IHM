<?php

declare(strict_types=1);

namespace App\Auth;

use App\Support\Config;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use RuntimeException;
use Throwable;

/**
 * Access tokens emitidos pela própria API (branch de deploy, sem Keycloak).
 *
 * JWT HS256 assinado com AUTH_SECRET, com os mesmos claims que o resto do código já usa
 * (sub, email, name, auth_time, exp): a API e o chat continuam validando um Bearer token
 * em cada requisição, sem sessão no servidor.
 */
final class LocalTokens
{
    private const ISSUER = 'ihm-api';
    private const ALGORITHM = 'HS256';
    private const LEEWAY = 30;

    /**
     * @return array{token: string, expires_in: int}
     */
    public function issue(string $sub, string $email, string $name, int $authTime): array
    {
        $now = time();
        $ttl = $this->ttl();

        $token = JWT::encode([
            'iss'       => self::ISSUER,
            'sub'       => $sub,
            'email'     => $email,
            'name'      => $name,
            'iat'       => $now,
            'exp'       => $now + $ttl,
            'auth_time' => $authTime,
            'typ'       => 'Bearer',
        ], $this->secret(), self::ALGORITHM);

        return ['token' => $token, 'expires_in' => $ttl];
    }

    /**
     * @return array<string, mixed>|null claims do token, ou null se inválido/expirado
     */
    public function verify(?string $token): ?array
    {
        if ($token === null || $token === '' || substr_count($token, '.') !== 2) {
            return null;
        }

        try {
            JWT::$leeway = self::LEEWAY;
            $claims = (array) JWT::decode($token, new Key($this->secret(), self::ALGORITHM));
        } catch (Throwable) {
            return null;
        }

        $valido = ($claims['iss'] ?? null) === self::ISSUER
            && ($claims['typ'] ?? null) === 'Bearer'
            && is_string($claims['sub'] ?? null) && $claims['sub'] !== ''
            && isset($claims['exp']);

        return $valido ? $claims : null;
    }

    private function secret(): string
    {
        $secret = Config::require('AUTH_SECRET');
        if (strlen($secret) < 32) {
            throw new RuntimeException('AUTH_SECRET precisa ter pelo menos 32 caracteres');
        }

        return $secret;
    }

    /** Validade do token em segundos (padrão: 12 horas). */
    private function ttl(): int
    {
        $ttl = (int) Config::get('AUTH_TOKEN_TTL', '43200');

        return max(300, min($ttl, 7 * 86400));
    }
}
