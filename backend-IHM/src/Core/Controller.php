<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Base dos controllers: atalhos para montar a resposta (View JSON).
 */
abstract class Controller
{
    protected function ok(mixed $informacoes = 'certo'): JsonResponse
    {
        return JsonResponse::ok($informacoes);
    }
}
