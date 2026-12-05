<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\JsonResponse;
use App\Core\Request;
use App\Services\AccountService;
use App\Services\UserService;

final class UserController extends Controller
{
    public function __construct(
        private readonly UserService $users,
        private readonly AccountService $accounts,
    ) {
    }

    /** GET /api/users/{id|me} */
    public function show(Request $request): JsonResponse
    {
        return $this->ok($this->users->profile($request->routeUser()));
    }

    /** POST /api/users/me/profile (multipart: nome, image) */
    public function updateProfile(Request $request): JsonResponse
    {
        return $this->ok($this->users->updateProfile(
            $request->userId(),
            $request->string('nome', 100),
            $request->file('image'),
            $request->lang()
        ));
    }

    /** PUT /api/users/me/genres */
    public function updateGenres(Request $request): JsonResponse
    {
        $this->users->updateGenres($request->userId(), $request->array('selecionados'));

        return $this->ok('Salvo com sucesso');
    }

    /** DELETE /api/users/me { senha } */
    public function destroy(Request $request): JsonResponse
    {
        $this->accounts->delete($request->userId(), $request->text('senha', 512));

        return $this->ok('adeus');
    }

    /** GET /api/users/search?nome=&indice= */
    public function search(Request $request): JsonResponse
    {
        return $this->ok($this->users->search($request->string('nome', 45), $request->offset()));
    }
}
