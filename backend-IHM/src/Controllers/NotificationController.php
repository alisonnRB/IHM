<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\JsonResponse;
use App\Core\Request;
use App\Services\NotificationService;

final class NotificationController extends Controller
{
    public function __construct(private readonly NotificationService $notifications)
    {
    }

    /** GET /api/notifications */
    public function index(Request $request): JsonResponse
    {
        return $this->ok($this->notifications->unseen($request->userId()));
    }

    /** POST /api/notifications/seen */
    public function markSeen(Request $request): JsonResponse
    {
        $this->notifications->markSeen($request->userId());

        return $this->ok();
    }
}
