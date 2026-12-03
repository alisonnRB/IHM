<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\JsonResponse;
use App\Core\Request;
use App\Services\BookService;
use App\Services\FavoriteService;

final class BookController extends Controller
{
    public function __construct(
        private readonly BookService $books,
        private readonly FavoriteService $favorites,
    ) {
    }

    /** POST /api/books (multipart: nome, classificacao, selecao, image) */
    public function store(Request $request): JsonResponse
    {
        return $this->ok($this->books->create(
            $request->userId(),
            $request->string('nome', 200),
            $request->string('classificacao', 10),
            $request->array('selecao'),
            $request->file('image')
        ));
    }

    /** GET /api/books/{id} */
    public function show(Request $request): JsonResponse
    {
        return $this->ok($this->books->show($request->routeId(), $request->userId()));
    }

    /** POST /api/books/{id} (multipart: o PHP só lê arquivos em POST) */
    public function update(Request $request): JsonResponse
    {
        $dados = [
            'publico'    => $request->bool('publico'),
            'finalizado' => $request->bool('finalizado'),
        ];
        foreach (['nome' => 200, 'classificacao' => 10, 'color' => 20] as $campo => $max) {
            if ($request->has($campo)) {
                $dados[$campo] = $request->string($campo, $max);
            }
        }
        foreach (['selecao', 'tags'] as $campo) {
            if ($request->has($campo)) {
                $dados[$campo] = $request->array($campo);
            }
        }

        $this->books->update($request->routeId(), $request->userId(), $dados, $request->file('image'));

        return $this->ok('Dados atualizados com sucesso.');
    }

    /** DELETE /api/books/{id} */
    public function destroy(Request $request): JsonResponse
    {
        $this->books->delete($request->routeId(), $request->userId());

        return $this->ok();
    }

    /** GET /api/users/{id|me}/books?indice= */
    public function byAuthor(Request $request): JsonResponse
    {
        return $this->ok($this->books->byAuthor($request->routeUser(), $request->userId(), $request->offset()));
    }

    /** GET /api/users/me/favorites */
    public function favorites(Request $request): JsonResponse
    {
        return $this->ok($this->books->favorites($request->userId()));
    }

    /** POST /api/books/search (público) */
    public function search(Request $request): JsonResponse
    {
        return $this->ok($this->books->search(
            $request->string('nome', 100),
            $request->bool('Finalizado'),
            $request->array('selecao'),
            $request->bool('Novo'),
            $request->string('classificacao', 10),
            $request->offset()
        ));
    }

    /** POST /api/books/{id}/view */
    public function view(Request $request): JsonResponse
    {
        $this->books->registerView($request->routeId(), $request->userId());

        return $this->ok();
    }

    /** POST /api/books/{id}/report */
    public function report(Request $request): JsonResponse
    {
        return $this->ok($this->books->report($request->routeId(), $request->userId(), $request->string('denuncia', 200)));
    }

    /** POST /api/books/{id}/favorite (alterna) */
    public function toggleFavorite(Request $request): JsonResponse
    {
        return $this->ok($this->favorites->toggle($request->userId(), $request->routeId()));
    }

    /** GET /api/books/{id}/favorite */
    public function isFavorite(Request $request): JsonResponse
    {
        return $this->ok($this->favorites->isFavorite($request->userId(), $request->routeId()));
    }
}
