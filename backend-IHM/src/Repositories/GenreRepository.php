<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Repository;

final class GenreRepository extends Repository
{
    /** @return array<int, string> id => nome no idioma pedido */
    public function names(string $lang): array
    {
        // O nome da coluna NUNCA vem direto do cliente: lista branca
        $coluna = match ($lang) {
            'EN' => 'EN',
            'ES' => 'ES',
            default => 'PT',
        };

        $lista = [];
        foreach ($this->many("SELECT id, {$coluna} AS nome FROM genero ORDER BY id") as $row) {
            $lista[(int) $row['id']] = trim($row['nome']);
        }

        return $lista;
    }
}
