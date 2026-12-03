<?php

declare(strict_types=1);

namespace App\Database;

use PDO;

/**
 * Uma alteração versionada do esquema. Cada arquivo em database/migrations retorna uma instância.
 */
abstract class Migration
{
    abstract public function up(PDO $db): void;

    abstract public function down(PDO $db): void;

    /** Opções padrão das tabelas: InnoDB (transações e FKs) e utf8mb4 (emojis, acentos). */
    protected const TABLE_OPTIONS = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
}
