<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(PDO $db): void
    {
        $db->exec(<<<'SQL'
CREATE TABLE feed_publi (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NOT NULL,
  texto      TEXT         NOT NULL,
  ref_livro  INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0 = sem livro vinculado',
  enquete    INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0 = sem enquete',
  tempo      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_feed_user_tempo (user_id, tempo),
  KEY idx_feed_tempo (tempo),
  CONSTRAINT fk_feed_user FOREIGN KEY (user_id) REFERENCES usuarios (id) ON DELETE CASCADE
)
SQL . ' ' . self::TABLE_OPTIONS);
    }

    public function down(PDO $db): void
    {
        $db->exec('DROP TABLE IF EXISTS feed_publi');
    }
};
