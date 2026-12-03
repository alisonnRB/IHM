<?php

declare(strict_types=1);

namespace App\Auth;

use RuntimeException;

/**
 * Cliente HTTP mínimo (stream wrapper do PHP) para falar com o provedor OIDC.
 */
final class HttpClient
{
    private const TIMEOUT = 5;

    /**
     * @param array<string, string> $headers
     * @return array{status: int, body: string, headers: array<string, string>}
     */
    public function request(string $method, string $url, array $headers = [], ?string $body = null): array
    {
        $headerLines = [];
        foreach ($headers as $name => $value) {
            $headerLines[] = "{$name}: {$value}";
        }

        $context = stream_context_create([
            'http' => [
                'method'          => $method,
                'header'          => implode("\r\n", $headerLines),
                'content'         => $body ?? '',
                'timeout'         => self::TIMEOUT,
                'ignore_errors'   => true,
                'follow_location' => 0,
            ],
        ]);

        $response = @file_get_contents($url, false, $context);
        if ($response === false) {
            throw new RuntimeException("Falha ao acessar {$method} " . parse_url($url, PHP_URL_HOST));
        }

        $status = 0;
        $responseHeaders = [];
        foreach ($http_response_header ?? [] as $line) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $m)) {
                $status = (int) $m[1];
                $responseHeaders = [];
            } elseif (str_contains($line, ':')) {
                [$name, $value] = explode(':', $line, 2);
                $responseHeaders[strtolower(trim($name))] = trim($value);
            }
        }

        return ['status' => $status, 'body' => $response, 'headers' => $responseHeaders];
    }

    /** @return array<string, mixed> */
    public function getJson(string $url): array
    {
        $res = $this->request('GET', $url, ['Accept' => 'application/json']);
        $data = json_decode($res['body'], true);
        if ($res['status'] !== 200 || !is_array($data)) {
            throw new RuntimeException("Resposta inválida de {$url} (HTTP {$res['status']})");
        }

        return $data;
    }
}
