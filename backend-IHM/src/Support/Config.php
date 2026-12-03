<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;

/**
 * Leitura centralizada das variáveis de ambiente.
 * Nenhum segredo fica no código: tudo vem do ambiente (docker-compose / .env).
 */
final class Config
{
    public static function get(string $key, ?string $default = null): ?string
    {
        $value = getenv($key);
        if ($value === false || $value === '') {
            $value = $_ENV[$key] ?? $_SERVER[$key] ?? null;
        }

        return ($value === null || $value === '') ? $default : (string) $value;
    }

    public static function require(string $key): string
    {
        $value = self::get($key);
        if ($value === null) {
            throw new RuntimeException("Variável de ambiente obrigatória ausente: {$key}");
        }

        return $value;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $value = self::get($key);

        return $value === null ? $default : filter_var($value, FILTER_VALIDATE_BOOL);
    }

    /** @return list<string> */
    public static function list(string $key): array
    {
        $value = self::get($key, '');

        return array_values(array_filter(array_map('trim', explode(',', (string) $value))));
    }

    public static function storagePath(string $sub = ''): string
    {
        $base = rtrim(self::get('STORAGE_PATH', dirname(__DIR__, 2) . '/storage'), '/');

        return $sub === '' ? $base : $base . '/' . ltrim($sub, '/');
    }
}
