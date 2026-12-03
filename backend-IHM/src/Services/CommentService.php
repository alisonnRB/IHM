<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Repositories\CommentRepository;

final class CommentService
{
    private const LIST_LIMIT = 300;

    public function __construct(
        private readonly CommentRepository $comments,
        private readonly TargetResolver $targets,
    ) {
    }

    /** Resposta: $idResposta e $conversa precisam ser comentários do mesmo alvo. */
    public function create(int $userId, string $tipo, int $ref, string $texto, ?int $idResposta, ?int $conversa): int
    {
        $tipo = $this->targets->type($tipo);
        if ($texto === '') {
            throw HttpException::unprocessable('campo vazio');
        }
        $this->targets->requireExists($tipo, $ref, $userId);

        if ($idResposta !== null) {
            $this->targets->requireComment($idResposta, $tipo, $ref);
            $this->targets->requireComment((int) $conversa, $tipo, $ref);
        }

        return $this->comments->create($userId, $tipo, $ref, $texto, $idResposta ?? 0, $conversa ?? 0);
    }

    /** @return list<array<string, mixed>> */
    public function list(int $userId, string $tipo, int $ref): array
    {
        $tipo = $this->targets->type($tipo);
        $this->targets->requireExists($tipo, $ref, $userId);

        return $this->comments->forTarget($tipo, $ref, self::LIST_LIMIT);
    }
}
