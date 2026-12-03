<?php

declare(strict_types=1);

namespace App\Core;

use App\Services\IdentityService;
use App\Support\Config;
use Throwable;

/**
 * Front controller: CORS → roteamento → autenticação OIDC (Bearer) → controller → resposta JSON.
 */
final class Application
{
    public function __construct(
        private readonly Container $container,
        private readonly Router $router,
    ) {
    }

    public function handle(Request $request): JsonResponse
    {
        try {
            if ($request->method() === 'OPTIONS') {
                return new JsonResponse(null, true, 204);
            }

            $route = $this->router->match($request->method(), $request->path());
            $request = $request->withParams($route['params']);

            if ($route['auth']) {
                $identity = $this->container->get(IdentityService::class)->authenticate($request->bearerToken());
                if ($identity === null) {
                    throw HttpException::unauthorized();
                }
                $request = $request->withUser($identity['id'], $identity['claims']);
            }

            [$class, $method] = $route['handler'];

            return $this->container->get($class)->{$method}($request);
        } catch (HttpException $e) {
            if ($e->status === 401 && !headers_sent()) {
                header('WWW-Authenticate: Bearer realm="ihm-api", error="invalid_token"');
            }

            return JsonResponse::error($e->getMessage(), $e->status);
        } catch (Throwable $e) {
            // Detalhes apenas no log do servidor
            error_log(sprintf('[%s] %s in %s:%d', $e::class, $e->getMessage(), $e->getFile(), $e->getLine()));

            return JsonResponse::error(
                Config::bool('APP_DEBUG') ? $e->getMessage() : 'Houve um problema no servidor. Tente novamente mais tarde.',
                500
            );
        }
    }

    /** Cabeçalhos de segurança e CORS restrito às origens configuradas. */
    public static function sendHeaders(Request $request): void
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: no-referrer');
        header('Cache-Control: no-store');
        header('Vary: Origin');

        $origin = $request->header('Origin');
        if ($origin !== null && in_array($origin, Config::list('CORS_ALLOWED_ORIGINS'), true)) {
            header("Access-Control-Allow-Origin: {$origin}");
            header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type, Authorization');
            header('Access-Control-Max-Age: 600');
        }
    }
}
