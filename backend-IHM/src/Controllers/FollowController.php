<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\JsonResponse;
use App\Core\Request;
use App\Services\FollowService;

final class FollowController extends Controller
{
    public function __construct(private readonly FollowService $follows)
    {
    }

    /** POST /api/users/{id}/follow — alterna */
    public function toggle(Request $request): JsonResponse
    {
        $this->follows->toggle($request->userId(), $request->routeId());

        return $this->ok();
    }

    /** GET /api/users/{id}/follow */
    public function isFollowing(Request $request): JsonResponse
    {
        return $this->ok($this->follows->isFollowing($request->userId(), $request->routeId()));
    }

    /** GET /api/friends */
    public function friends(Request $request): JsonResponse
    {
        return $this->ok($this->follows->friends($request->userId()));
    }
}
