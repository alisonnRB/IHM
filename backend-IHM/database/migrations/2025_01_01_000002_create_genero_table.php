<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(PDO $db): void
    {
        $db->exec(<<<'SQL'
CREATE TABLE genero (
  id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  PT  VARCHAR(50) NOT NULL,
  EN  VARCHAR(50) NOT NULL,
  ES  VARCHAR(50) NOT NULL,
  PRIMARY KEY (id)
)
SQL . ' ' . self::TABLE_OPTIONS);
    }

    public function down(PDO $db): void
    {
        $db->exec('DROP TABLE IF EXISTS genero');
    }
};
