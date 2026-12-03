<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(PDO $db): void
    {
        $db->exec(<<<'SQL'
CREATE TABLE enquete (
  id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  titulo  VARCHAR(200)  NOT NULL DEFAULT '',
  quest   VARCHAR(1000) NOT NULL COMMENT 'JSON: {"0": opção, ...}',
  votos   VARCHAR(300)  NOT NULL DEFAULT '{"0":0,"1":0,"2":0,"3":0}',
  PRIMARY KEY (id)
)
SQL . ' ' . self::TABLE_OPTIONS);
    }

    public function down(PDO $db): void
    {
        $db->exec('DROP TABLE IF EXISTS enquete');
    }
};
