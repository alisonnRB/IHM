<?php

declare(strict_types=1);

namespace App\Storage;

use App\Core\HttpException;
use App\Support\Config;

/**
 * Upload seguro de imagens:
 *  - tipo detectado pelo conteúdo (finfo + getimagesize), nunca pela extensão enviada;
 *  - nome aleatório gerado pelo servidor;
 *  - gravado fora do código, num diretório onde o Apache não executa PHP.
 */
final class ImageStorage
{
    public const PERFIL = 'perfil';
    public const CAPAS = 'capas';

    private const MAX_BYTES = 5 * 1024 * 1024;
    private const MIME_EXT = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Valida e salva a imagem; retorna o nome do arquivo gerado.
     *
     * @param array<string, mixed> $file entrada de $_FILES
     */
    public function store(string $dir, array $file): string
    {
        $tmp = $file['tmp_name'] ?? null;
        if (!is_string($tmp) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) {
            throw HttpException::unprocessable('Falha no envio da imagem.');
        }
        if ((int) ($file['size'] ?? 0) > self::MAX_BYTES) {
            throw HttpException::unprocessable('A imagem deve ter no máximo 5 MB.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
        if (!isset(self::MIME_EXT[$mime]) || @getimagesize($tmp) === false) {
            throw HttpException::unprocessable('Tipo de arquivo não permitido.');
        }

        $target = $this->dir($dir);
        $name = bin2hex(random_bytes(16)) . '.' . self::MIME_EXT[$mime];

        if (!move_uploaded_file($tmp, $target . '/' . $name)) {
            throw new \RuntimeException('Não foi possível mover o arquivo enviado');
        }
        @chmod($target . '/' . $name, 0644);

        return $name;
    }

    /**
     * Importa uma imagem do próprio servidor (dados de demonstração), com as mesmas validações do upload.
     */
    public function import(string $dir, string $path): string
    {
        if (!is_file($path) || filesize($path) > self::MAX_BYTES) {
            throw new \RuntimeException("Imagem inválida: {$path}");
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if (!isset(self::MIME_EXT[$mime]) || @getimagesize($path) === false) {
            throw new \RuntimeException("Tipo de imagem não permitido: {$path}");
        }

        $name = bin2hex(random_bytes(16)) . '.' . self::MIME_EXT[$mime];
        if (!copy($path, $this->dir($dir) . '/' . $name)) {
            throw new \RuntimeException("Não foi possível copiar {$path}");
        }
        @chmod($this->dir($dir) . '/' . $name, 0644);

        return $name;
    }

    public function delete(string $dir, ?string $name): void
    {
        if ($name === null || !self::isSafeName($name)) {
            return;
        }
        $path = $this->dir($dir) . '/' . $name;
        if (is_file($path)) {
            @unlink($path);
        }
    }

    public static function isSafeName(string $name): bool
    {
        return (bool) preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $name);
    }

    private function dir(string $dir): string
    {
        if (!in_array($dir, [self::PERFIL, self::CAPAS], true)) {
            throw new \InvalidArgumentException('Diretório de upload inválido');
        }
        $path = Config::storagePath('uploads/' . $dir);
        if (!is_dir($path) && !mkdir($path, 0755, true) && !is_dir($path)) {
            throw new \RuntimeException("Não foi possível criar {$path}");
        }

        return $path;
    }
}
