<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Roteador simples: método + caminho com parâmetros "{nome}".
 */
final class Router
{
    /** @var list<array{method: string, regex: string, handler: array{class-string, string}, auth: bool}> */
    private array $routes = [];

    /** @param array{class-string, string} $handler */
    public function get(string $path, array $handler, bool $auth = true): void
    {
        $this->add('GET', $path, $handler, $auth);
    }

    /** @param array{class-string, string} $handler */
    public function post(string $path, array $handler, bool $auth = true): void
    {
        $this->add('POST', $path, $handler, $auth);
    }

    /** @param array{class-string, string} $handler */
    public function put(string $path, array $handler, bool $auth = true): void
    {
        $this->add('PUT', $path, $handler, $auth);
    }

    /** @param array{class-string, string} $handler */
    public function delete(string $path, array $handler, bool $auth = true): void
    {
        $this->add('DELETE', $path, $handler, $auth);
    }

    /**
     * @return array{handler: array{class-string, string}, auth: bool, params: array<string, string>}
     */
    public function match(string $method, string $path): array
    {
        $allowed = [];
        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $m)) {
                continue;
            }
            if ($route['method'] !== $method) {
                $allowed[] = $route['method'];
                continue;
            }

            return [
                'handler' => $route['handler'],
                'auth'    => $route['auth'],
                'params'  => array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY),
            ];
        }

        if ($allowed !== []) {
            throw new HttpException(405, 'Método não permitido');
        }
        throw HttpException::notFound('Rota não encontrada');
    }

    /** @param array{class-string, string} $handler */
    private function add(string $method, string $path, array $handler, bool $auth): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', rtrim($path, '/')) . '$#';
        $this->routes[] = ['method' => $method, 'regex' => $regex, 'handler' => $handler, 'auth' => $auth];
    }
}
