<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\JsonResponse;
use App\Core\Request;
use App\Services\LocalAuthService;

/** Login e cadastro por e-mail e senha (branch de deploy, sem Keycloak). */
final class AuthController extends Controller
{
    public function __construct(private readonly LocalAuthService $auth)
    {
    }

    /** POST /api/auth/register { nome, email, senha } */
    public function register(Request $request): JsonResponse
    {
        return $this->ok($this->auth->register(
            $request->string('nome', 100),
            $request->string('email', 100),
            $request->text('senha', 512)
        ));
    }

    /** POST /api/auth/login { email, senha } */
    public function login(Request $request): JsonResponse
    {
        return $this->ok($this->auth->login(
            $request->string('email', 100),
            $request->text('senha', 512)
        ));
    }
}
