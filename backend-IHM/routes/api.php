<?php

declare(strict_types=1);

/*
 * Rotas da API REST. Todas exigem access token (Authorization: Bearer),
 * exceto as marcadas com auth: false.
 */

use App\Controllers\AuthController;
use App\Controllers\BookController;
use App\Controllers\ChapterController;
use App\Controllers\ChatController;
use App\Controllers\FollowController;
use App\Controllers\GenreController;
use App\Controllers\InteractionController;
use App\Controllers\NotificationController;
use App\Controllers\PostController;
use App\Controllers\SessionController;
use App\Controllers\UserController;
use App\Core\Router;

return static function (Router $r): void {
    // Público
    $r->get('/api/health', [GenreController::class, 'index'], auth: false);
    $r->get('/api/genres', [GenreController::class, 'index'], auth: false);
    $r->post('/api/books/search', [BookController::class, 'search'], auth: false);

    // Login local por e-mail e senha (branch de deploy, sem Keycloak)
    $r->post('/api/auth/register', [AuthController::class, 'register'], auth: false);
    $r->post('/api/auth/login', [AuthController::class, 'login'], auth: false);

    // Sessão / usuários
    $r->get('/api/session', [SessionController::class, 'show']);
    $r->get('/api/users/search', [UserController::class, 'search']);
    $r->get('/api/users/me/favorites', [BookController::class, 'favorites']);
    $r->post('/api/users/me/profile', [UserController::class, 'updateProfile']);
    $r->put('/api/users/me/genres', [UserController::class, 'updateGenres']);
    $r->delete('/api/users/me', [UserController::class, 'destroy']);
    $r->get('/api/users/{id}', [UserController::class, 'show']);
    $r->get('/api/users/{id}/books', [BookController::class, 'byAuthor']);
    $r->get('/api/users/{id}/posts', [PostController::class, 'byAuthor']);
    $r->get('/api/users/{id}/follow', [FollowController::class, 'isFollowing']);
    $r->post('/api/users/{id}/follow', [FollowController::class, 'toggle']);
    $r->get('/api/friends', [FollowController::class, 'friends']);

    // Livros e capítulos
    $r->post('/api/books', [BookController::class, 'store']);
    $r->get('/api/books/{id}', [BookController::class, 'show']);
    $r->post('/api/books/{id}', [BookController::class, 'update']);
    $r->delete('/api/books/{id}', [BookController::class, 'destroy']);
    $r->post('/api/books/{id}/view', [BookController::class, 'view']);
    $r->post('/api/books/{id}/report', [BookController::class, 'report']);
    $r->get('/api/books/{id}/favorite', [BookController::class, 'isFavorite']);
    $r->post('/api/books/{id}/favorite', [BookController::class, 'toggleFavorite']);
    $r->put('/api/books/{id}/chapters/{cap}', [ChapterController::class, 'save']);
    $r->get('/api/books/{id}/chapters/{cap}', [ChapterController::class, 'show']);
    $r->delete('/api/books/{id}/chapters/{cap}', [ChapterController::class, 'destroy']);
    $r->post('/api/books/{id}/chapters/{cap}/publish', [ChapterController::class, 'togglePublished']);

    // Interações
    $r->get('/api/likes', [InteractionController::class, 'likes']);
    $r->post('/api/likes', [InteractionController::class, 'toggleLike']);
    $r->get('/api/comments', [InteractionController::class, 'comments']);
    $r->post('/api/comments', [InteractionController::class, 'comment']);

    // Feed e enquetes
    $r->post('/api/posts', [PostController::class, 'store']);
    $r->delete('/api/posts/{id}', [PostController::class, 'destroy']);
    $r->get('/api/feed/following', [PostController::class, 'following']);
    $r->get('/api/feed/all', [PostController::class, 'all']);
    $r->get('/api/polls/{id}/vote', [PostController::class, 'hasVoted']);
    $r->post('/api/polls/{id}/vote', [PostController::class, 'vote']);
    $r->get('/api/polls/{id}/results', [PostController::class, 'results']);

    // Chat e notificações
    $r->get('/api/chats/unread', [ChatController::class, 'unreadTotal']);
    $r->get('/api/chats/{id}/messages', [ChatController::class, 'messages']);
    $r->get('/api/chats/{id}/unread', [ChatController::class, 'unreadFrom']);
    $r->get('/api/notifications', [NotificationController::class, 'index']);
    $r->post('/api/notifications/seen', [NotificationController::class, 'markSeen']);
};
