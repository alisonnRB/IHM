<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Repositories\FollowRepository;
use App\Repositories\UserRepository;

final class FollowService
{
    public function __construct(
        private readonly Database $database,
        private readonly FollowRepository $follows,
        private readonly UserRepository $users,
    ) {
    }

    public function toggle(int $userId, int $alvo): void
    {
        if ($alvo === $userId) {
            throw HttpException::unprocessable('Você não pode seguir a si mesmo');
        }
        if (!$this->users->exists($alvo)) {
            throw HttpException::notFound('Usuário não encontrado');
        }

        $this->database->transaction(function () use ($userId, $alvo): void {
            if (!$this->follows->remove($userId, $alvo)) {
                $this->follows->add($userId, $alvo);
            }
            $this->users->recountFollowers($alvo);
        });
    }

    public function isFollowing(int $userId, int $alvo): bool
    {
        return $this->follows->exists($userId, $alvo);
    }

    /** @return list<array<string, mixed>> */
    public function friends(int $userId): array
    {
        return $this->follows->friendsWithMessages($userId);
    }

    public function areFriends(int $a, int $b): bool
    {
        return $this->follows->areFriends($a, $b);
    }

    /** @return list<int> */
    public function followingIds(int $userId): array
    {
        return $this->follows->followingIds($userId);
    }
}
