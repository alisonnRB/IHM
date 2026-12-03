<?php

declare(strict_types=1);

namespace App\Services;

use App\Auth\OidcTokenVerifier;
use App\Repositories\UserRepository;

/**
 * Liga a identidade do provedor OIDC (claim "sub") ao usuário local da aplicação.
 */
final class IdentityService
{
    public function __construct(
        private readonly OidcTokenVerifier $verifier,
        private readonly UserRepository $users,
    ) {
    }

    /**
     * Valida o access token e devolve o usuário local (criado no primeiro acesso).
     *
     * @return array{id: int, claims: array<string, mixed>}|null
     */
    public function authenticate(?string $accessToken): ?array
    {
        $claims = $this->verifier->verify($accessToken);
        if ($claims === null) {
            return null;
        }

        $sub = (string) $claims['sub'];
        $id = $this->users->idBySub($sub);
        if ($id !== null) {
            return ['id' => $id, 'claims' => $claims];
        }
        if ($this->users->wasDeleted($sub)) {
            return null;
        }

        $id = $this->users->provision(
            $sub,
            mb_substr(mb_strtolower((string) ($claims['email'] ?? '')), 0, 100),
            self::displayName($claims)
        );

        return ['id' => $id, 'claims' => $claims];
    }

    /**
     * Nome inicial do perfil a partir dos claims (o usuário pode alterá-lo depois).
     *
     * @param array<string, mixed> $claims
     */
    private static function displayName(array $claims): string
    {
        foreach (['name', 'given_name', 'preferred_username'] as $claim) {
            $nome = trim((string) preg_replace('/[^\p{L}\p{N} ._\-]+/u', '', (string) ($claims[$claim] ?? '')));
            $nome = mb_substr((string) preg_replace('/\s+/u', ' ', $nome), 0, 45);
            if (mb_strlen($nome) >= 2) {
                return $nome;
            }
        }

        return 'leitor' . random_int(1000, 9999);
    }
}
