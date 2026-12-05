<?php

declare(strict_types=1);

namespace App\Services;

use App\Auth\LocalTokens;
use App\Repositories\UserRepository;

/**
 * Liga a identidade do token (claim "sub") ao usuário local da aplicação.
 *
 * Branch de deploy: os tokens são emitidos pela própria API (LocalTokens) em vez do
 * Keycloak. Na branch main, o mesmo serviço valida access tokens OIDC.
 */
final class IdentityService
{
    public function __construct(
        private readonly LocalTokens $verifier,
        private readonly UserRepository $users,
    ) {
    }

    /**
     * Valida o access token e devolve o usuário local.
     *
     * @return array{id: int, claims: array<string, mixed>}|null
     */
    public function authenticate(?string $accessToken): ?array
    {
        $claims = $this->verifier->verify($accessToken);
        if ($claims === null) {
            return null;
        }

        // Login local: o usuário é criado no cadastro. Token de uma conta que não existe mais
        // (excluída ou apagada no reinício da demonstração) não recria nada.
        $id = $this->users->idBySub((string) $claims['sub']);

        return $id === null ? null : ['id' => $id, 'claims' => $claims];
    }
}
