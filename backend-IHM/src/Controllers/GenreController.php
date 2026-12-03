<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\JsonResponse;
use App\Core\Request;
use App\Services\GenreService;

final class GenreController extends Controller
{
    public function __construct(private readonly GenreService $genres)
    {
    }

    /** GET /api/genres?idioma= */
    public function index(Request $request): JsonResponse
    {
        return $this->ok($this->genres->list($request->lang()));
    }
}
