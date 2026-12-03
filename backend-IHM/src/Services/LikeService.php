<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Repositories\BookRepository;
use App\Repositories\CommentRepository;
use App\Repositories\LikeRepository;

final class LikeService
{
    public function __construct(
        private readonly Database $database,
        private readonly LikeRepository $likes,
        private readonly BookRepository $books,
        private readonly CommentRepository $comments,
        private readonly TargetResolver $targets,
    ) {
    }

    /** Curte/descurte um livro, publicação ou comentário ($coment > 0). */
    public function toggle(int $userId, string $tipo, int $ref, int $coment): void
    {
        $tipo = $this->targets->type($tipo);
        $this->targets->requireExists($tipo, $ref, $userId);
        if ($coment !== 0) {
            $this->targets->requireComment($coment, $tipo, $ref);
        }

        $this->database->transaction(function () use ($userId, $tipo, $ref, $coment): void {
            if (!$this->likes->remove($userId, $ref, $tipo, $coment)) {
                $this->likes->add($userId, $ref, $tipo, $coment);
            }
            if ($coment !== 0) {
                $this->comments->recountLikes($coment);
            } elseif ($tipo === 'livro') {
                $this->books->recountLikes($ref);
            }
        });
    }

    /** @return list<array<string, mixed>> */
    public function list(string $tipo, int $ref): array
    {
        return $this->likes->forTarget($this->targets->type($tipo), $ref);
    }
}
