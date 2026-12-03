<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Repositories\CommentRepository;
use App\Repositories\PostRepository;

/**
 * Valida o alvo de curtidas e comentários: um livro (legível) ou uma publicação.
 */
final class TargetResolver
{
    public const TYPES = ['livro', 'publi'];

    public function __construct(
        private readonly BookService $books,
        private readonly PostRepository $posts,
        private readonly CommentRepository $comments,
    ) {
    }

    public function type(string $tipo): string
    {
        if (!in_array($tipo, self::TYPES, true)) {
            throw HttpException::badRequest('Tipo inválido');
        }

        return $tipo;
    }

    public function requireExists(string $tipo, int $ref, int $userId): void
    {
        if ($tipo === 'livro') {
            $this->books->requireReadable($ref, $userId);
        } elseif (!$this->posts->exists($ref)) {
            throw HttpException::notFound('Publicação não encontrada');
        }
    }

    public function requireComment(int $commentId, string $tipo, int $ref): void
    {
        if (!$this->comments->belongsTo($commentId, $tipo, $ref)) {
            throw HttpException::notFound('Comentário não encontrado');
        }
    }
}
