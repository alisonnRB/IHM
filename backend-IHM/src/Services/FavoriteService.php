<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Repositories\BookRepository;
use App\Repositories\FavoriteRepository;

final class FavoriteService
{
    public function __construct(
        private readonly Database $database,
        private readonly FavoriteRepository $favorites,
        private readonly BookRepository $books,
        private readonly BookService $bookService,
    ) {
    }

    public function toggle(int $userId, int $bookId): string
    {
        $this->bookService->requireReadable($bookId, $userId);

        return $this->database->transaction(function () use ($userId, $bookId): string {
            $removido = $this->favorites->remove($userId, $bookId);
            if (!$removido) {
                $this->favorites->add($userId, $bookId);
            }
            $this->books->recountFavorites($bookId);

            return $removido ? 'Livro desmarcado como favorito.' : 'Livro marcado como favorito.';
        });
    }

    public function isFavorite(int $userId, int $bookId): bool
    {
        return $this->favorites->exists($userId, $bookId);
    }
}
