<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Repositories\PollRepository;

final class PollService
{
    public function __construct(
        private readonly Database $database,
        private readonly PollRepository $polls,
    ) {
    }

    public function vote(int $userId, int $pollId, int $chave): void
    {
        $opcoes = $this->polls->options($pollId) ?? throw HttpException::notFound('Enquete não encontrada');
        if ($chave < 0 || trim((string) ($opcoes[(string) $chave] ?? '')) === '') {
            throw HttpException::badRequest('Opção inválida');
        }

        $votou = $this->database->transaction(function () use ($userId, $pollId, $chave): bool {
            if (!$this->polls->vote($userId, $pollId, $chave)) {
                return false;
            }
            $this->polls->recount($pollId);

            return true;
        });

        if (!$votou) {
            throw HttpException::conflict('ja votou');
        }
    }

    public function hasVoted(int $userId, int $pollId): bool
    {
        return $this->polls->hasVoted($userId, $pollId);
    }

    public function results(int $pollId): string
    {
        return $this->polls->results($pollId) ?? throw HttpException::notFound('Enquete não encontrada');
    }
}
