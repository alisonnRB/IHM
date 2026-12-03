<?php

declare(strict_types=1);

namespace App\Auth;

use RuntimeException;

/**
 * Chamadas administrativas ao Keycloak com o fluxo OAuth 2.0 client_credentials
 * (conta de serviço do cliente ihm-api, com o papel realm-management/manage-users).
 */
final class KeycloakAdmin
{
    public function __construct(
        private readonly OidcConfig $config,
        private readonly HttpClient $http,
    ) {
    }

    public function deleteUser(string $sub): void
    {
        if (!preg_match('/^[A-Za-z0-9-]{1,64}$/', $sub)) {
            throw new RuntimeException('Identificador de usuário inválido');
        }

        $res = $this->http->request('DELETE', $this->config->adminUsersUri() . '/' . $sub, [
            'Authorization' => 'Bearer ' . $this->serviceToken(),
        ]);

        // 404 = já não existe no provedor: segue com a exclusão local
        if ($res['status'] !== 204 && $res['status'] !== 404) {
            throw new RuntimeException("Keycloak recusou a exclusão do usuário (HTTP {$res['status']})");
        }
    }

    /**
     * Cria um usuário com senha definitiva (usado pelo seeder de demonstração).
     * Se o username já existir, devolve o id do existente.
     *
     * @return string id (claim "sub") do usuário no provedor
     */
    public function createUser(string $username, string $email, string $firstName, string $lastName, string $password): string
    {
        $res = $this->http->request('POST', $this->config->adminUsersUri(), [
            'Authorization' => 'Bearer ' . $this->serviceToken(),
            'Content-Type'  => 'application/json',
        ], json_encode([
            'username'      => $username,
            'email'         => $email,
            'firstName'     => $firstName,
            'lastName'      => $lastName,
            'enabled'       => true,
            'emailVerified' => true,
            'credentials'   => [['type' => 'password', 'value' => $password, 'temporary' => false]],
        ], JSON_THROW_ON_ERROR));

        if ($res['status'] === 201 && preg_match('#/users/([A-Za-z0-9-]+)$#', $res['headers']['location'] ?? '', $m)) {
            return $m[1];
        }
        if ($res['status'] === 409) {
            return $this->findUserId($username) ?? throw new RuntimeException("Usuário {$username} em conflito no Keycloak");
        }

        throw new RuntimeException("Keycloak recusou a criação de {$username} (HTTP {$res['status']}): " . substr($res['body'], 0, 200));
    }

    public function findUserId(string $username): ?string
    {
        $res = $this->http->request('GET', $this->config->adminUsersUri() . '?' . http_build_query(['username' => $username, 'exact' => 'true']), [
            'Authorization' => 'Bearer ' . $this->serviceToken(),
        ]);
        $users = json_decode($res['body'], true);

        return is_array($users) && isset($users[0]['id']) ? (string) $users[0]['id'] : null;
    }

    /** true quando o provedor está no ar e as credenciais da conta de serviço funcionam. */
    public function isReachable(): bool
    {
        try {
            $this->serviceToken();

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private ?string $token = null;
    private int $tokenExpires = 0;

    private function serviceToken(): string
    {
        if ($this->token !== null && time() < $this->tokenExpires) {
            return $this->token;
        }

        $res = $this->http->request('POST', $this->config->tokenUri(), [
            'Content-Type' => 'application/x-www-form-urlencoded',
        ], http_build_query([
            'grant_type'    => 'client_credentials',
            'client_id'     => $this->config->apiClientId(),
            'client_secret' => $this->config->apiClientSecret(),
        ]));

        $data = json_decode($res['body'], true);
        if ($res['status'] !== 200 || !is_string($data['access_token'] ?? null)) {
            throw new RuntimeException("Falha ao obter token de serviço (HTTP {$res['status']})");
        }

        $this->token = $data['access_token'];
        $this->tokenExpires = time() + max(10, (int) ($data['expires_in'] ?? 60) - 10);

        return $this->token;
    }
}
