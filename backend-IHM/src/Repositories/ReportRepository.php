<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Repository;

final class ReportRepository extends Repository
{
    /** UNIQUE(user, livro) impede denúncias repetidas. Retorna false se já denunciou. */
    public function create(int $userId, int $bookId, string $denuncia): bool
    {
        return $this->run('INSERT IGNORE INTO reporte (livro, user, denuncia) VALUES (?, ?, ?)', [$bookId, $userId, $denuncia]) === 1;
    }
}
