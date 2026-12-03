<?php

declare(strict_types=1);

use App\Database\Migration;

/** Dados de referência: gêneros literários (PT / EN / ES). */
return new class extends Migration {
    private const GENEROS = [
        1  => ['FICÇÃO', 'FICTION', 'FICCIÓN'],
        2  => ['POESIA', 'POETRY', 'POESÍA'],
        3  => ['DRAMA', 'DRAMA', 'DRAMA'],
        4  => ['HORROR', 'HORROR', 'HORROR'],
        5  => ['AUTOAJUDA', 'SELF-HELP', 'AUTOAYUDA'],
        6  => ['SUSPENSE', 'THRILLER', 'SUSPENSO'],
        7  => ['ROMANCE', 'ROMANCE', 'ROMANCE'],
        8  => ['AVENTURA', 'ADVENTURE', 'AVENTURA'],
        9  => ['HUMOR', 'HUMOR', 'HUMOR'],
        10 => ['CRÔNICA', 'CHRONICLE', 'CRÓNICA'],
        11 => ['FANTASIA', 'FANTASY', 'FANTASÍA'],
        12 => ['MISTÉRIO', 'MYSTERY', 'MISTERIO'],
        13 => ['CRIMINAL', 'CRIMINAL', 'CRIMINAL'],
        14 => ['INFANTOJUVENIL', 'JUVENILE', 'INFANTIL'],
        15 => ['NÃO-FICÇÃO', 'NON-FICTION', 'NO FICCIÓN'],
        16 => ['BIOGRAFIA', 'BIOGRAPHY', 'BIOGRAFÍA'],
        17 => ['DISTOPIA', 'DYSTOPIA', 'DISTOPÍA'],
    ];

    public function up(PDO $db): void
    {
        $stmt = $db->prepare(
            'INSERT INTO genero (id, PT, EN, ES) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE PT = VALUES(PT), EN = VALUES(EN), ES = VALUES(ES)'
        );
        foreach (self::GENEROS as $id => [$pt, $en, $es]) {
            $stmt->execute([$id, $pt, $en, $es]);
        }
    }

    public function down(PDO $db): void
    {
        $db->exec('DELETE FROM genero WHERE id BETWEEN 1 AND ' . count(self::GENEROS));
    }
};
