<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\JsonResponse;
use App\Core\Request;
use App\Services\PollService;
use App\Services\PostService;

final class PostController extends Controller
{
    public function __construct(
        private readonly PostService $posts,
        private readonly PollService $polls,
    ) {
    }

    /** POST /api/posts {texto, livro: {id}, titleEnquete, enquete: {"0".."3"}} */
    public function store(Request $request): JsonResponse
    {
        $this->posts->create(
            $request->userId(),
            $request->string('texto', 5000),
            (int) ($request->array('livro')['id'] ?? 0),
            $request->string('titleEnquete', 200),
            $request->array('enquete')
        );

        return $this->ok();
    }

    /** DELETE /api/posts/{id} */
    public function destroy(Request $request): JsonResponse
    {
        $this->posts->delete($request->routeId(), $request->userId());

        return $this->ok();
    }

    /** GET /api/feed/following?indice= */
    public function following(Request $request): JsonResponse
    {
        return $this->ok($this->posts->followingFeed($request->userId(), $request->offset()));
    }

    /** GET /api/feed/all?indice= */
    public function all(Request $request): JsonResponse
    {
        return $this->ok($this->posts->globalFeed($request->offset()));
    }

    /** GET /api/users/{id|me}/posts?indice= */
    public function byAuthor(Request $request): JsonResponse
    {
        return $this->ok($this->posts->byAuthor($request->routeUser(), $request->offset()));
    }

    /** POST /api/polls/{id}/vote {chave} */
    public function vote(Request $request): JsonResponse
    {
        $this->polls->vote($request->userId(), $request->routeId(), $request->int('chave', -1, 0, 3));

        return $this->ok();
    }

    /** GET /api/polls/{id}/vote */
    public function hasVoted(Request $request): JsonResponse
    {
        return $this->ok($this->polls->hasVoted($request->userId(), $request->routeId()));
    }

    /** GET /api/polls/{id}/results */
    public function results(Request $request): JsonResponse
    {
        return $this->ok($this->polls->results($request->routeId()));
    }
}
