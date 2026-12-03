<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Repository;

final class PollRepository extends Repository
{
    /** @param array<string, string> $opcoes {"0": opção, ...} */
    public function create(string $titulo, array $opcoes): int
    {
        $this->run('INSERT INTO enquete (titulo, quest) VALUES (?, ?)', [
            $titulo,
            json_encode((object) $opcoes, JSON_UNESCAPED_UNICODE),
        ]);

        return $this->lastId();
    }

    /** @return array<string, string>|null opções da enquete */
    public function options(int $id): ?array
    {
        $quest = $this->scalar('SELECT quest FROM enquete WHERE id = ?', [$id]);
        if ($quest === false) {
            return null;
        }
        $opcoes = json_decode((string) $quest, true);

        return is_array($opcoes) ? $opcoes : [];
    }

    /** @return string|null JSON {"0": n, ...} */
    public function results(int $id): ?string
    {
        $votos = $this->scalar('SELECT votos FROM enquete WHERE id = ?', [$id]);

        return $votos === false ? null : (string) $votos;
    }

    /** UNIQUE(user_id, id_ref) garante um voto por pessoa mesmo com requisições simultâneas. */
    public function vote(int $userId, int $pollId, int $chave): bool
    {
        return $this->run('INSERT IGNORE INTO votacao (user_id, id_ref, chave) VALUES (?, ?, ?)', [$userId, $pollId, $chave]) === 1;
    }

    public function hasVoted(int $userId, int $pollId): bool
    {
        return $this->has('SELECT 1 FROM votacao WHERE user_id = ? AND id_ref = ?', [$userId, $pollId]);
    }

    /** @return list<int> */
    public function votedPollIds(int $userId): array
    {
        return $this->ids('SELECT id_ref FROM votacao WHERE user_id = ?', [$userId]);
    }

    public function recount(int $id): void
    {
        $votos = ['0' => 0, '1' => 0, '2' => 0, '3' => 0];
        foreach ($this->many('SELECT chave, COUNT(*) AS total FROM votacao WHERE id_ref = ? GROUP BY chave', [$id]) as $row) {
            $key = (string) $row['chave'];
            if (array_key_exists($key, $votos)) {
                $votos[$key] = (int) $row['total'];
            }
        }
        $this->run('UPDATE enquete SET votos = ? WHERE id = ?', [json_encode($votos, JSON_FORCE_OBJECT), $id]);
    }

    /** Remove enquetes e seus votos (chamado dentro de transação). @param list<int> $ids */
    public function deleteMany(array $ids): void
    {
        if ($ids === []) {
            return;
        }
        $in = self::in($ids);
        $this->run("DELETE FROM votacao WHERE id_ref IN ({$in})", $ids);
        $this->run("DELETE FROM enquete WHERE id IN ({$in})", $ids);
    }
}
