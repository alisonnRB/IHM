<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(PDO $db): void
    {
        $db->exec(<<<'SQL'
CREATE TABLE seguidores (
  id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id  INT UNSIGNED NOT NULL COMMENT 'quem segue',
  id_ref   INT UNSIGNED NOT NULL COMMENT 'quem é seguido',
  visu     TINYINT(1)   NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_seguidor (user_id, id_ref),
  KEY idx_seguido (id_ref),
  CONSTRAINT fk_seguidor_user FOREIGN KEY (user_id) REFERENCES usuarios (id) ON DELETE CASCADE,
  CONSTRAINT fk_seguidor_ref  FOREIGN KEY (id_ref)  REFERENCES usuarios (id) ON DELETE CASCADE
)
SQL . ' ' . self::TABLE_OPTIONS);
    }

    public function down(PDO $db): void
    {
        $db->exec('DROP TABLE IF EXISTS seguidores');
    }
};
