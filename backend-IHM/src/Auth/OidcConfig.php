<?php

declare(strict_types=1);

namespace App\Auth;

use App\Support\Config;

/**
 * Endereços do provedor OpenID Connect (Keycloak).
 *
 * O Keycloak é acessado pelo navegador através do servidor do frontend (mesma origem), então o
 * claim "iss" reflete o endereço que o usuário abriu: http://localhost:3000/realms/ihm,
 * http://192.168.0.10:3000/realms/ihm etc. A confiança no token vem da assinatura, verificada
 * com as chaves obtidas pela URL interna; o emissor só precisa ser deste realm.
 * Para fixar emissores exatos (ex.: produção com domínio próprio), use OIDC_TRUSTED_ISSUERS.
 *
 * As chamadas servidor→servidor (JWKS, token, admin) usam a URL interna da rede Docker.
 */
final class OidcConfig
{
    public function issuerAllowed(mixed $iss): bool
    {
        if (!is_string($iss) || $iss === '') {
            return false;
        }

        $fixos = array_map(static fn (string $i): string => rtrim($i, '/'), Config::list('OIDC_TRUSTED_ISSUERS'));
        if ($fixos !== []) {
            return in_array($iss, $fixos, true);
        }

        // Qualquer host, mas obrigatoriamente o caminho deste realm
        return preg_match('#^https?://[A-Za-z0-9.\-\[\]:]+/realms/' . preg_quote($this->realm(), '#') . '$#', $iss) === 1;
    }

    public function jwksUri(): string
    {
        return $this->internalRealmUrl() . '/protocol/openid-connect/certs';
    }

    public function tokenUri(): string
    {
        return $this->internalRealmUrl() . '/protocol/openid-connect/token';
    }

    public function adminUsersUri(): string
    {
        return $this->internalUrl() . '/admin/realms/' . $this->realm() . '/users';
    }

    /** Cliente que representa esta API: precisa constar no claim aud do access token. */
    public function audience(): string
    {
        return Config::get('OIDC_AUDIENCE', 'ihm-api');
    }

    /** @return list<string> clientes (azp) autorizados a chamar a API */
    public function allowedClients(): array
    {
        return Config::list('OIDC_ALLOWED_CLIENTS') ?: ['ihm-web'];
    }

    public function apiClientId(): string
    {
        return $this->audience();
    }

    public function apiClientSecret(): string
    {
        return Config::require('KEYCLOAK_API_CLIENT_SECRET');
    }

    private function realm(): string
    {
        return rawurlencode(Config::get('KEYCLOAK_REALM', 'ihm'));
    }

    private function internalUrl(): string
    {
        return rtrim(Config::get('KEYCLOAK_INTERNAL_URL', 'http://keycloak:8080'), '/');
    }

    private function internalRealmUrl(): string
    {
        return $this->internalUrl() . '/realms/' . $this->realm();
    }
}
