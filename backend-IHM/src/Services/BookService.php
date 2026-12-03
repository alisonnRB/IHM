<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Repositories\BookRepository;
use App\Repositories\ReportRepository;
use App\Storage\ChapterStorage;
use App\Storage\ImageStorage;
use App\Support\Validator;
use Throwable;

final class BookService
{
    public const PAGE_SIZE = 18;
    private const FAVORITES_LIMIT = 200;

    public function __construct(
        private readonly Database $database,
        private readonly BookRepository $books,
        private readonly ReportRepository $reports,
        private readonly ImageStorage $images,
        private readonly ChapterStorage $chapters,
    ) {
    }

    /** Livro existente e do usuário. @return array<string, mixed> */
    public function requireOwned(int $bookId, int $userId): array
    {
        $book = $this->books->find($bookId) ?? throw HttpException::notFound('Livro não encontrado');
        if ((int) $book['user_id'] !== $userId) {
            throw HttpException::forbidden('você não pode alterar livros que não são seus');
        }

        return $book;
    }

    /** Livro público ou do próprio usuário. @return array<string, mixed> */
    public function requireReadable(int $bookId, int $userId): array
    {
        $book = $this->books->find($bookId);
        if ($book === null || (!(int) $book['publico'] && (int) $book['user_id'] !== $userId)) {
            throw HttpException::notFound('Livro não encontrado');
        }

        return $book;
    }

    /**
     * @param array<array-key, mixed> $selecao
     * @param array<string, mixed>|null $capa
     */
    public function create(int $userId, string $nome, string $classificacao, array $selecao, ?array $capa): int
    {
        $nome = Validator::title($nome);
        $classificacao = Validator::classification($classificacao);
        $generos = Validator::genreIds($selecao);
        $arquivo = $capa !== null ? $this->images->store(ImageStorage::CAPAS, $capa) : '';

        try {
            return $this->books->create($userId, $nome, $arquivo, $generos, $classificacao);
        } catch (Throwable $e) {
            $this->images->delete(ImageStorage::CAPAS, $arquivo ?: null);
            throw $e;
        }
    }

    /**
     * @param array{publico: bool, finalizado: bool, nome?: string, classificacao?: string, color?: string,
     *              selecao?: array<array-key, mixed>, tags?: array<array-key, mixed>} $dados
     * @param array<string, mixed>|null $capa
     */
    public function update(int $bookId, int $userId, array $dados, ?array $capa): void
    {
        $book = $this->requireOwned($bookId, $userId);

        $campos = [
            'tempo'      => date('Y-m-d H:i:s'),
            'publico'    => $dados['publico'] ? 1 : 0,
            'finalizado' => $dados['finalizado'] ? 1 : 0,
        ];
        if (isset($dados['nome'])) {
            $campos['nome'] = Validator::title($dados['nome']);
        }
        if (isset($dados['classificacao'])) {
            $campos['classificacao'] = Validator::classification($dados['classificacao']);
        }
        if (isset($dados['color'])) {
            $campos['tema'] = Validator::color($dados['color']);
        }
        if (isset($dados['selecao'])) {
            $campos['genero'] = json_encode(Validator::genreIds($dados['selecao']));
        }
        if (isset($dados['tags'])) {
            $campos['tags'] = json_encode((object) self::normalizeTags($dados['tags']), JSON_UNESCAPED_UNICODE);
        }
        if ($capa !== null) {
            $campos['imagem'] = $this->images->store(ImageStorage::CAPAS, $capa);
        }

        $this->books->update($bookId, $campos);
        $this->books->markFavoritesUnseen($bookId, $userId);

        if ($capa !== null) {
            $this->images->delete(ImageStorage::CAPAS, $book['imagem']);
        }
    }

    public function delete(int $bookId, int $userId): void
    {
        $book = $this->requireOwned($bookId, $userId);
        $this->database->transaction(fn () => $this->books->delete($bookId));
        // Arquivos só são removidos depois que o banco confirmou a exclusão
        $this->chapters->deleteBook($bookId);
        $this->images->delete(ImageStorage::CAPAS, $book['imagem']);
    }

    /** @return array<string, mixed> */
    public function show(int $bookId, int $userId): array
    {
        return $this->requireReadable($bookId, $userId);
    }

    /**
     * Livros privados só aparecem para o próprio autor.
     *
     * @return list<array<string, mixed>>|string
     */
    public function byAuthor(int $authorId, int $viewerId, int $offset): array|string
    {
        $proprio = $authorId === $viewerId;
        $livros = $this->books->byAuthor($authorId, $proprio, self::PAGE_SIZE, $offset);

        return $livros !== [] ? $livros : ($proprio ? '' : 'nao');
    }

    /** Objeto {"0": ..., "1": ...} como no formato original. */
    public function favorites(int $userId): object
    {
        return (object) $this->books->favoritesOf($userId, self::FAVORITES_LIMIT);
    }

    /**
     * @param array<array-key, mixed> $selecao
     * @return list<array<string, mixed>>|string
     */
    public function search(string $nome, bool $finalizado, array $selecao, bool $novo, string $classificacao, int $offset): array|string
    {
        $generos = Validator::genreIds($selecao);
        $livros = $this->books->search([
            'nome'          => $nome,
            'finalizado'    => $finalizado,
            'genero'        => $generos[0] ?? null,
            'novo'          => $novo,
            'classificacao' => $classificacao !== '' ? Validator::classification($classificacao) : null,
        ], self::PAGE_SIZE, $offset);

        return $livros !== [] ? $livros : ($offset === 0 ? 'nao' : 'naoM');
    }

    public function registerView(int $bookId, int $viewerId): void
    {
        $this->books->addView($bookId, $viewerId);
    }

    public function report(int $bookId, int $userId, string $denuncia): string
    {
        if ($denuncia === '') {
            throw HttpException::unprocessable('Descreva a denúncia');
        }
        $this->requireReadable($bookId, $userId);

        return $this->reports->create($userId, $bookId, $denuncia) ? 'certo' : 'você não pode reportar denovo';
    }

    /**
     * Formato usado pelo editor: objeto com 10 posições {"0": "tag", "1": "", ...}.
     *
     * @param array<array-key, mixed> $recebidas
     * @return array<string, string>
     */
    private static function normalizeTags(array $recebidas): array
    {
        $tags = [];
        for ($i = 0; $i < 10; $i++) {
            $tag = $recebidas[$i] ?? '';
            $tags[(string) $i] = is_string($tag) ? mb_substr(trim(strip_tags($tag)), 0, 30) : '';
        }

        return $tags;
    }
}
