<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\JsonResponse;
use App\Core\Request;
use App\Services\ChatService;

final class ChatController extends Controller
{
    public function __construct(private readonly ChatService $chats)
    {
    }

    /** GET /api/chats/{id}/messages */
    public function messages(Request $request): JsonResponse
    {
        return $this->ok($this->chats->conversation($request->userId(), $request->routeId()));
    }

    /** GET /api/chats/unread */
    public function unreadTotal(Request $request): JsonResponse
    {
        return $this->ok(['Num' => $this->chats->unreadTotal($request->userId())]);
    }

    /** GET /api/chats/{id}/unread */
    public function unreadFrom(Request $request): JsonResponse
    {
        return $this->ok(['New' => $this->chats->unreadFrom($request->userId(), $request->routeId())]);
    }
}
