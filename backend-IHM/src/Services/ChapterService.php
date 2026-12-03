<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Repositories\BookRepository;
use App\Storage\ChapterStorage;
use App\Support\HtmlSanitizer;

/**
 * Capítulos: títulos/estado no banco (colunas JSON texto/pronto) e conteúdo HTML em arquivo.
 * O capítulo 0 é a sinopse.
 */
final class ChapterService
{
    public function __construct(
        private readonly BookService $books,
        private readonly BookRepository $repository,
        private readonly ChapterStorage $storage,
    ) {
    }

    public function save(int $bookId, int $cap, int $userId, string $titulo, string $html): void
    {
        $book = $this->books->requireOwned($bookId, $userId);
        // Todo HTML vindo do editor é sanitizado antes de ser salvo (XSS armazenado)
        $html = HtmlSanitizer::clean($html);

        if ($cap === 0) {
            $this->repository->updateSynopsis($bookId, $html);

            return;
        }

        $titulos = self::decode($book['texto']);
        $titulos[$cap] = mb_substr(trim(strip_tags($titulo)), 0, 100);
        ksort($titulos, SORT_NUMERIC);

        $this->storage->write($bookId, $cap, $html);
        $this->repository->updateChapters($bookId, $titulos);
    }

    /** Leitores só acessam capítulos publicados; o autor acessa todos. */
    public function read(int $bookId, int $cap, int $userId): string
    {
        $book = $this->books->requireReadable($bookId, $userId);
        if ((int) $book['user_id'] !== $userId && (int) (self::decode($book['pronto'])[$cap] ?? 0) !== 1) {
            throw HttpException::notFound('Arquivo não encontrado');
        }

        return $this->storage->read($bookId, $cap) ?? throw HttpException::notFound('Arquivo não encontrado');
    }

    /** Remove o capítulo e renumera os seguintes a partir de 1, preservando a ordem. */
    public function delete(int $bookId, int $cap, int $userId): void
    {
        $book = $this->books->requireOwned($bookId, $userId);
        $titulos = self::decode($book['texto']);
        $prontos = self::decode($book['pronto']);
        $total = max([$cap, ...array_keys($titulos)]);

        $this->repository->updateChapters($bookId, self::removeAndRenumber($titulos, $cap), self::removeAndRenumber($prontos, $cap));
        $this->storage->deleteAndShift($bookId, $cap, $total);
    }

    /** O cliente envia o estado atual; o capítulo passa ao estado oposto (1 = publicado). */
    public function togglePublished(int $bookId, int $cap, int $userId, bool $estadoAtual): void
    {
        $book = $this->books->requireOwned($bookId, $userId);
        $publicar = !$estadoAtual;

        $prontos = self::decode($book['pronto']);
        $prontos[$cap] = $publicar ? 1 : 0;
        ksort($prontos, SORT_NUMERIC);

        $this->repository->updatePublished($bookId, $prontos);
        if ($publicar) {
            $this->repository->markFavoritesUnseen($bookId, $userId);
        }
    }

    /** @return array<int, mixed> */
    private static function decode(mixed $json): array
    {
        $data = is_string($json) && $json !== '' ? json_decode($json, true) : [];
        $result = [];
        foreach (is_array($data) ? $data : [] as $k => $v) {
            if (filter_var($k, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false) {
                $result[(int) $k] = $v;
            }
        }

        return $result;
    }

    /**
     * @param array<int, mixed> $lista
     * @return array<int, mixed>
     */
    private static function removeAndRenumber(array $lista, int $cap): array
    {
        ksort($lista, SORT_NUMERIC);
        unset($lista[$cap]);
        $valores = array_values($lista);

        return $valores === [] ? [] : array_combine(range(1, count($valores)), $valores);
    }
}
