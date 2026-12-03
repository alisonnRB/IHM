<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\HttpException;
use App\Core\JsonResponse;
use App\Core\Request;
use App\Services\ChapterService;

final class ChapterController extends Controller
{
    private const MAX_CHAPTER = 1000;
    private const MAX_HTML_BYTES = 2 * 1024 * 1024 - 1024;

    public function __construct(private readonly ChapterService $chapters)
    {
    }

    /** PUT /api/books/{id}/chapters/{cap} — cap 0 = sinopse */
    public function save(Request $request): JsonResponse
    {
        $this->chapters->save(
            $request->routeId(),
            $this->chapter($request, 0),
            $request->userId(),
            $request->string('titulo', 500),
            $request->text('text', self::MAX_HTML_BYTES)
        );

        return $this->ok();
    }

    /** GET /api/books/{id}/chapters/{cap} */
    public function show(Request $request): JsonResponse
    {
        return $this->ok($this->chapters->read($request->routeId(), $this->chapter($request), $request->userId()));
    }

    /** DELETE /api/books/{id}/chapters/{cap} */
    public function destroy(Request $request): JsonResponse
    {
        $this->chapters->delete($request->routeId(), $this->chapter($request), $request->userId());

        return $this->ok();
    }

    /** POST /api/books/{id}/chapters/{cap}/publish — alterna publicado/rascunho */
    public function togglePublished(Request $request): JsonResponse
    {
        $this->chapters->togglePublished($request->routeId(), $this->chapter($request), $request->userId(), $request->bool('pronto'));

        return $this->ok();
    }

    private function chapter(Request $request, int $min = 1): int
    {
        $cap = filter_var($request->routeParam('cap'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => $min, 'max_range' => self::MAX_CHAPTER],
        ]);
        if ($cap === false) {
            throw HttpException::badRequest('Capítulo inválido');
        }

        return $cap;
    }
}
