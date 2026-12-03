<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(PDO $db): void
    {
        $db->exec(<<<'SQL'
CREATE TABLE votacao (
  id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id  INT UNSIGNED NOT NULL,
  id_ref   INT UNSIGNED NOT NULL COMMENT 'id da enquete',
  chave    TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_voto (user_id, id_ref),
  KEY idx_voto_enquete (id_ref),
  CONSTRAINT fk_voto_user    FOREIGN KEY (user_id) REFERENCES usuarios (id) ON DELETE CASCADE,
  CONSTRAINT fk_voto_enquete FOREIGN KEY (id_ref)  REFERENCES enquete (id)  ON DELETE CASCADE
)
SQL . ' ' . self::TABLE_OPTIONS);
    }

    public function down(PDO $db): void
    {
        $db->exec('DROP TABLE IF EXISTS votacao');
    }
};
