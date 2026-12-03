<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(PDO $db): void
    {
        $db->exec(<<<'SQL'
CREATE TABLE curtidas (
  id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_user  INT UNSIGNED NOT NULL,
  id_ref   INT UNSIGNED NOT NULL,
  tipo     ENUM('livro', 'publi') NOT NULL,
  coment   INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0 = curtida no livro/publicação',
  visu     TINYINT(1)   NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_curtida (id_user, id_ref, tipo, coment),
  KEY idx_curtida_ref (tipo, id_ref),
  KEY idx_curtida_coment (coment),
  CONSTRAINT fk_curtida_user FOREIGN KEY (id_user) REFERENCES usuarios (id) ON DELETE CASCADE
)
SQL . ' ' . self::TABLE_OPTIONS);
    }

    public function down(PDO $db): void
    {
        $db->exec('DROP TABLE IF EXISTS curtidas');
    }
};
