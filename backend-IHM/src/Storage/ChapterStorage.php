<?php

declare(strict_types=1);

namespace App\Storage;

use App\Support\Config;

/**
 * Capítulos ficam em storage/livros/{idLivro}/{capitulo}.html — fora do docroot.
 * O caminho é construído apenas com inteiros, eliminando path traversal.
 */
final class ChapterStorage
{
    public function read(int $bookId, int $chapter): ?string
    {
        $path = $this->path($bookId, $chapter);

        return is_file($path) ? (string) file_get_contents($path) : null;
    }

    public function write(int $bookId, int $chapter, string $html): void
    {
        $dir = $this->bookDir($bookId);
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new \RuntimeException("Não foi possível criar {$dir}");
        }
        if (file_put_contents($this->path($bookId, $chapter), $html, LOCK_EX) === false) {
            throw new \RuntimeException('Não foi possível salvar o capítulo');
        }
    }

    /**
     * Remove o capítulo e renumera os seguintes (3 → 2, 4 → 3...).
     */
    public function deleteAndShift(int $bookId, int $chapter, int $total): void
    {
        $path = $this->path($bookId, $chapter);
        if (is_file($path)) {
            unlink($path);
        }
        for ($i = $chapter + 1; $i <= $total; $i++) {
            $from = $this->path($bookId, $i);
            if (is_file($from)) {
                rename($from, $this->path($bookId, $i - 1));
            }
        }
    }

    public function deleteBook(int $bookId): void
    {
        $dir = $this->bookDir($bookId);
        if (!is_dir($dir)) {
            return;
        }
        foreach (glob($dir . '/*.html') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($dir);
    }

    private function bookDir(int $bookId): string
    {
        return Config::storagePath('livros/' . $bookId);
    }

    private function path(int $bookId, int $chapter): string
    {
        if ($bookId < 1 || $chapter < 1) {
            throw new \InvalidArgumentException('Capítulo inválido');
        }

        return $this->bookDir($bookId) . '/' . $chapter . '.html';
    }
}
