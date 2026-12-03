<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\JsonResponse;
use App\Core\Request;
use App\Services\CommentService;
use App\Services\LikeService;

/** Curtidas e comentários em livros e publicações. */
final class InteractionController extends Controller
{
    public function __construct(
        private readonly LikeService $likes,
        private readonly CommentService $comments,
    ) {
    }

    /** POST /api/likes {tipo, id_ref, coment} — alterna */
    public function toggleLike(Request $request): JsonResponse
    {
        $this->likes->toggle(
            $request->userId(),
            $request->string('tipo', 10),
            $request->id('id_ref'),
            $request->int('coment', 0, 0)
        );

        return $this->ok();
    }

    /** GET /api/likes?tipo=&id_ref= */
    public function likes(Request $request): JsonResponse
    {
        return $this->ok($this->likes->list($request->string('tipo', 10), $request->id('id_ref')));
    }

    /** POST /api/comments {tipo, id_ref, texto, resposta, idResposta, conversa} */
    public function comment(Request $request): JsonResponse
    {
        $resposta = $request->bool('resposta');
        $this->comments->create(
            $request->userId(),
            $request->string('tipo', 10),
            $request->id('id_ref'),
            $request->string('texto', 2000),
            $resposta ? $request->id('idResposta') : null,
            $resposta ? $request->id('conversa') : null
        );

        return $this->ok('Deu certo');
    }

    /** GET /api/comments?tipo=&id_ref= */
    public function comments(Request $request): JsonResponse
    {
        return $this->ok($this->comments->list($request->userId(), $request->string('tipo', 10), $request->id('id_ref')));
    }
}
