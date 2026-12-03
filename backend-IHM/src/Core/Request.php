<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Requisição HTTP imutável com acesso tipado e validado aos dados de entrada
 * (corpo JSON, form-data, query string e parâmetros de rota).
 */
final class Request
{
    private const MAX_JSON_BYTES = 2 * 1024 * 1024;

    /** @var array<string, mixed>|null */
    private ?array $body = null;

    /** @var array<string, string> */
    private array $params = [];

    private ?int $userId = null;

    /** @var array<string, mixed> */
    private array $claims = [];

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $post
     * @param array<string, mixed> $files
     * @param array<string, mixed> $server
     */
    public function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly array $query = [],
        private readonly array $post = [],
        private readonly array $files = [],
        private readonly array $server = [],
        private readonly ?string $rawBody = null,
    ) {
    }

    public static function fromGlobals(): self
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

        return new self(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            '/' . trim($path, '/'),
            $_GET,
            $_POST,
            $_FILES,
            $_SERVER,
        );
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function header(string $name): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        $value = $this->server[$key] ?? $this->server['REDIRECT_' . $key] ?? null;

        return is_string($value) ? $value : null;
    }

    /** @param array<string, string> $params */
    public function withParams(array $params): self
    {
        $clone = clone $this;
        $clone->params = $params;

        return $clone;
    }

    /** @param array<string, mixed> $claims claims do access token OIDC */
    public function withUser(int $userId, array $claims = []): self
    {
        $clone = clone $this;
        $clone->userId = $userId;
        $clone->claims = $claims;

        return $clone;
    }

    /** @return array<string, mixed> */
    public function claims(): array
    {
        return $this->claims;
    }

    /** Id do usuário autenticado (rotas protegidas). */
    public function userId(): int
    {
        if ($this->userId === null) {
            throw HttpException::unauthorized();
        }

        return $this->userId;
    }

    public function routeParam(string $name): ?string
    {
        return $this->params[$name] ?? null;
    }

    /** Parâmetro de rota inteiro positivo: /api/books/{id}. */
    public function routeId(string $name = 'id'): int
    {
        return $this->positiveInt($this->params[$name] ?? null, $name);
    }

    /** Parâmetro de rota de usuário: aceita "me" para o usuário logado. */
    public function routeUser(string $name = 'id'): int
    {
        return ($this->params[$name] ?? null) === 'me' ? $this->userId() : $this->routeId($name);
    }

    // ---------------------------------------------------------------- entrada

    /** @return array<string, mixed> */
    public function all(): array
    {
        return $this->body() + $this->query;
    }

    public function has(string $key): bool
    {
        $value = $this->all()[$key] ?? null;

        return $value !== null && $value !== '';
    }

    public function raw(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    public function id(string $key): int
    {
        return $this->positiveInt($this->raw($key), $key);
    }

    public function int(string $key, int $default = 0, int $min = PHP_INT_MIN, int $max = PHP_INT_MAX): int
    {
        $raw = $this->raw($key);
        if ($raw === null || $raw === '') {
            return $default;
        }
        $value = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
        if ($value === false) {
            throw HttpException::badRequest("Campo inválido: {$key}");
        }

        return $value;
    }

    /** Offset de paginação, limitado para evitar varreduras caras. */
    public function offset(string $key = 'indice'): int
    {
        return $this->int($key, 0, 0, 100_000);
    }

    public function bool(string $key, bool $default = false): bool
    {
        $raw = $this->raw($key);
        if ($raw === null || $raw === '') {
            return $default;
        }

        return filter_var($raw, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? $default;
    }

    /** Texto simples: sem tags e com tamanho máximo. */
    public function string(string $key, int $maxLength = 255): string
    {
        $raw = $this->raw($key, '');
        if (!is_scalar($raw)) {
            throw HttpException::badRequest("Campo inválido: {$key}");
        }
        $value = trim(strip_tags((string) $raw));
        if (mb_strlen($value) > $maxLength) {
            throw HttpException::badRequest("Campo muito longo: {$key}");
        }

        return $value;
    }

    /** Texto bruto (senhas, HTML do editor). HTML deve ser sanitizado no service. */
    public function text(string $key, int $maxBytes): string
    {
        $raw = $this->raw($key, '');
        if (!is_scalar($raw)) {
            throw HttpException::badRequest("Campo inválido: {$key}");
        }
        $value = (string) $raw;
        if (strlen($value) > $maxBytes) {
            throw new HttpException(413, 'Conteúdo muito grande');
        }

        return $value;
    }

    /**
     * Objeto/array vindo como JSON nativo ou como string JSON (multipart/form-data).
     *
     * @return array<array-key, mixed>
     */
    public function array(string $key): array
    {
        $raw = $this->raw($key);
        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        }

        return is_array($raw) ? $raw : [];
    }

    /** Idioma da interface: PT, EN ou ES. */
    public function lang(): string
    {
        $lang = strtoupper((string) $this->raw('idioma', 'PT'));

        return in_array($lang, ['PT', 'EN', 'ES'], true) ? $lang : 'PT';
    }

    /** @return array<string, mixed>|null Arquivo enviado (ou null se o campo veio vazio). */
    public function file(string $name): ?array
    {
        $file = $this->files[$name] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        return $file;
    }

    public function bearerToken(): ?string
    {
        $header = $this->header('Authorization');
        if ($header === null || !preg_match('/^Bearer\s+(\S+)$/i', $header, $m)) {
            return null;
        }

        return $m[1];
    }

    public function ip(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    // ---------------------------------------------------------------- interno

    /** @return array<string, mixed> */
    private function body(): array
    {
        if ($this->body !== null) {
            return $this->body;
        }

        $contentType = strtolower((string) ($this->server['CONTENT_TYPE'] ?? ''));
        if (!str_contains($contentType, 'application/json')) {
            return $this->body = $this->post;
        }

        $raw = $this->rawBody ?? file_get_contents('php://input', false, null, 0, self::MAX_JSON_BYTES + 1);
        if ($raw === false || $raw === '') {
            return $this->body = [];
        }
        if (strlen($raw) > self::MAX_JSON_BYTES) {
            throw new HttpException(413, 'Conteúdo muito grande');
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw HttpException::badRequest('JSON inválido');
        }

        return $this->body = $decoded;
    }

    private function positiveInt(mixed $value, string $name): int
    {
        $int = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($int === false) {
            throw HttpException::badRequest("Campo inválido: {$name}");
        }

        return $int;
    }
}
