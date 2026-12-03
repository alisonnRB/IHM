<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Camada de View da API: toda resposta segue o formato { ok, informacoes }.
 */
final class JsonResponse
{
    public function __construct(
        public readonly mixed $informacoes,
        public readonly bool $ok = true,
        public readonly int $status = 200,
    ) {
    }

    public static function ok(mixed $informacoes = 'certo'): self
    {
        return new self($informacoes);
    }

    public static function error(string $mensagem, int $status): self
    {
        return new self($mensagem, false, $status);
    }

    public function send(): void
    {
        if (!headers_sent()) {
            http_response_code($this->status);
            header('Content-Type: application/json; charset=utf-8');
        }

        if ($this->status === 204) {
            return;
        }

        echo json_encode(
            ['ok' => $this->ok, 'informacoes' => $this->informacoes],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        );
    }
}
