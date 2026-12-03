<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\JsonResponse;
use App\Core\Request;

final class SessionController extends Controller
{
    /** O token já foi validado pelo middleware de autenticação. */
    public function show(Request $request): JsonResponse
    {
        return $this->ok(['id' => $request->userId()]);
    }
}
