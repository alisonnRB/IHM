<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Erro que vira uma resposta JSON { ok: false, informacoes: mensagem } com o status informado.
 * A mensagem é segura para exibir ao usuário.
 */
final class HttpException extends RuntimeException
{
    public function __construct(public readonly int $status, string $message)
    {
        parent::__construct($message, $status);
    }

    public static function badRequest(string $message = 'Requisição inválida'): self
    {
        return new self(400, $message);
    }

    public static function unauthorized(): self
    {
        // O frontend depende deste texto para redirecionar ao login
        return new self(401, 'não autorizado');
    }

    public static function forbidden(string $message = 'Ação não permitida'): self
    {
        return new self(403, $message);
    }

    public static function notFound(string $message = 'Não encontrado'): self
    {
        return new self(404, $message);
    }

    public static function conflict(string $message): self
    {
        return new self(409, $message);
    }

    /** Regra de negócio/validação violada: mensagem exibida no formulário. */
    public static function unprocessable(string $message): self
    {
        return new self(422, $message);
    }

    public static function tooManyRequests(string $message): self
    {
        return new self(429, $message);
    }
}
