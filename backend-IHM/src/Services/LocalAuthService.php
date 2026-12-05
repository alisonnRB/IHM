<?php

declare(strict_types=1);

namespace App\Services;

use App\Auth\LocalTokens;
use App\Core\Database;
use App\Core\HttpException;
use App\Repositories\CredentialRepository;
use App\Repositories\UserRepository;

/**
 * Cadastro e login por e-mail e senha na própria API (branch de deploy, sem Keycloak).
 *
 * - Senhas guardadas só como hash (password_hash, algoritmo padrão do PHP).
 * - Mesma resposta e tempo parecido para e-mail inexistente e senha errada.
 * - Limite de tentativas por conta contra força bruta.
 */
final class LocalAuthService
{
    private const MIN_SENHA = 8;
    private const MAX_SENHA_BYTES = 72; // limite do bcrypt
    private const MAX_FALHAS = 8;
    private const JANELA_FALHAS = 900; // 15 minutos

    public function __construct(
        private readonly Database $database,
        private readonly CredentialRepository $credentials,
        private readonly UserRepository $users,
        private readonly LocalTokens $tokens,
    ) {
    }

    /** @return array{token: string, expires_in: int, id: int} */
    public function register(string $nome, string $email, string $senha): array
    {
        $email = self::normalizeEmail($email);
        $nome = self::normalizeName($nome);
        self::validatePassword($senha);

        $sub = $this->createAccount($email, $senha, $nome);

        return $this->session($sub, $email, $nome);
    }

    /** @return array{token: string, expires_in: int, id: int} */
    public function login(string $email, string $senha): array
    {
        $email = self::normalizeEmail($email);

        if ($this->credentials->recentFailures($email, self::JANELA_FALHAS) >= self::MAX_FALHAS) {
            throw HttpException::tooManyRequests('Muitas tentativas. Aguarde alguns minutos e tente de novo.');
        }

        $conta = $this->credentials->findByEmail($email);
        // Verifica um hash qualquer quando a conta não existe, para o tempo de resposta não revelar isso
        $hash = $conta['senha_hash'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
        if (!password_verify($senha, $hash) || $conta === null) {
            $this->credentials->recordFailure($email);
            throw HttpException::unprocessable('E-mail ou senha incorretos.');
        }

        $this->credentials->clearFailures($email);
        if (password_needs_rehash($conta['senha_hash'], PASSWORD_DEFAULT)) {
            $this->credentials->updateHash($conta['oidc_sub'], password_hash($senha, PASSWORD_DEFAULT));
        }

        $id = $this->users->idBySub($conta['oidc_sub']) ?? throw HttpException::unauthorized();
        $perfil = $this->users->findProfile($id);

        return $this->session($conta['oidc_sub'], $email, (string) ($perfil['nome'] ?? ''));
    }

    /**
     * Cria credencial e usuário local; usado no cadastro e pelos dados de demonstração.
     * Devolve o identificador ("sub") da conta.
     */
    public function createAccount(string $email, string $senha, string $nome): string
    {
        $sub = 'local:' . bin2hex(random_bytes(16));
        $hash = password_hash($senha, PASSWORD_DEFAULT);

        $this->database->transaction(function () use ($sub, $email, $hash, $nome): void {
            if (!$this->credentials->create($sub, $email, $hash)) {
                throw HttpException::conflict('Já existe uma conta com este e-mail.');
            }
            $this->users->provision($sub, $email, $nome);
        });

        return $sub;
    }

    /** Confirma a senha atual (ex.: antes de excluir a conta). */
    public function confirmPassword(string $sub, string $senha): void
    {
        $hash = $this->credentials->hashBySub($sub);
        if ($hash === null || !password_verify($senha, $hash)) {
            throw HttpException::forbidden('Senha incorreta.');
        }
    }

    public function deleteCredentials(string $sub): void
    {
        $this->credentials->delete($sub);
    }

    /** @return array{token: string, expires_in: int, id: int} */
    private function session(string $sub, string $email, string $nome): array
    {
        $id = $this->users->idBySub($sub) ?? throw HttpException::unauthorized();
        $emitido = $this->tokens->issue($sub, $email, $nome, time());

        return $emitido + ['id' => $id];
    }

    private static function normalizeEmail(string $email): string
    {
        $email = mb_strtolower(trim($email));
        if (mb_strlen($email) > 100 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw HttpException::unprocessable('Informe um e-mail válido.');
        }

        return $email;
    }

    private static function normalizeName(string $nome): string
    {
        $nome = trim((string) preg_replace('/[^\p{L}\p{N} ._\-]+/u', '', $nome));
        $nome = mb_substr((string) preg_replace('/\s+/u', ' ', $nome), 0, 45);
        if (mb_strlen($nome) < 2) {
            throw HttpException::unprocessable('Informe seu nome (pelo menos 2 letras).');
        }

        return $nome;
    }

    private static function validatePassword(string $senha): void
    {
        if (mb_strlen($senha) < self::MIN_SENHA) {
            throw HttpException::unprocessable('A senha precisa ter pelo menos ' . self::MIN_SENHA . ' caracteres.');
        }
        if (strlen($senha) > self::MAX_SENHA_BYTES) {
            throw HttpException::unprocessable('A senha é longa demais.');
        }
    }
}
