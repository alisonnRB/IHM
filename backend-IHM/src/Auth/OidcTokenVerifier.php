<?php

declare(strict_types=1);

namespace App\Auth;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Throwable;

/**
 * Valida access tokens OIDC (JWT assinado pelo provedor) como um resource server OAuth 2.0:
 * assinatura RS256 pelas chaves públicas do JWKS, emissor, audiência, cliente (azp) e validade.
 */
final class OidcTokenVerifier
{
    private const ALGORITHMS = ['RS256', 'RS384', 'RS512', 'ES256', 'ES384', 'PS256'];
    private const JWKS_TTL = 3600;
    private const JWKS_MIN_REFRESH = 30;
    private const LEEWAY = 30;

    /** @var array<string, \Firebase\JWT\Key>|null */
    private ?array $keys = null;

    public function __construct(
        private readonly OidcConfig $config,
        private readonly HttpClient $http,
    ) {
    }

    /**
     * @return array<string, mixed>|null claims do token, ou null se inválido
     */
    public function verify(?string $token): ?array
    {
        if ($token === null || $token === '' || substr_count($token, '.') !== 2) {
            return null;
        }

        try {
            $header = json_decode(JWT::urlsafeB64Decode(explode('.', $token)[0]), true);
            $kid = is_array($header) ? ($header['kid'] ?? null) : null;
            if (!is_string($kid) || !in_array($header['alg'] ?? null, self::ALGORITHMS, true)) {
                return null;
            }

            $keys = $this->keys();
            if (!isset($keys[$kid])) {
                // Rotação de chaves no provedor: recarrega o JWKS uma vez
                $keys = $this->keys(true);
                if (!isset($keys[$kid])) {
                    return null;
                }
            }

            JWT::$leeway = self::LEEWAY;
            $claims = (array) JWT::decode($token, $keys);
        } catch (Throwable) {
            return null;
        }

        return $this->validClaims($claims) ? $claims : null;
    }

    /** @param array<string, mixed> $claims */
    private function validClaims(array $claims): bool
    {
        if (!$this->config->issuerAllowed($claims['iss'] ?? null)) {
            return false;
        }
        $aud = (array) ($claims['aud'] ?? []);
        if (!in_array($this->config->audience(), $aud, true)) {
            return false;
        }
        if (!in_array($claims['azp'] ?? null, $this->config->allowedClients(), true)) {
            return false;
        }
        // Somente access tokens (não ID tokens / refresh tokens)
        if (isset($claims['typ']) && $claims['typ'] !== 'Bearer') {
            return false;
        }

        return is_string($claims['sub'] ?? null) && $claims['sub'] !== '' && isset($claims['exp']);
    }

    /** @return array<string, \Firebase\JWT\Key> */
    private function keys(bool $refresh = false): array
    {
        if ($this->keys !== null && !$refresh) {
            return $this->keys;
        }

        $cache = sys_get_temp_dir() . '/ihm-jwks-' . md5($this->config->jwksUri()) . '.json';
        $age = is_file($cache) ? time() - (int) filemtime($cache) : PHP_INT_MAX;
        $useCache = $refresh ? $age < self::JWKS_MIN_REFRESH : $age < self::JWKS_TTL;

        $jwks = $useCache ? json_decode((string) file_get_contents($cache), true) : null;
        if (!is_array($jwks)) {
            $jwks = $this->http->getJson($this->config->jwksUri());
            @file_put_contents($cache . '.tmp', json_encode($jwks), LOCK_EX);
            @rename($cache . '.tmp', $cache);
        }

        // Só chaves de assinatura (o Keycloak também publica uma chave de criptografia)
        $jwks['keys'] = array_values(array_filter(
            (array) ($jwks['keys'] ?? []),
            static fn ($k): bool => is_array($k) && ($k['use'] ?? 'sig') === 'sig'
                && in_array($k['alg'] ?? 'RS256', self::ALGORITHMS, true)
        ));

        return $this->keys = JWK::parseKeySet($jwks, 'RS256');
    }
}
