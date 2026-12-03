<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(PDO $db): void
    {
        $db->exec(<<<'SQL'
CREATE TABLE comentarios (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user         INT UNSIGNED NOT NULL,
  tipo         ENUM('livro', 'publi') NOT NULL,
  id_ref       INT UNSIGNED NOT NULL,
  resposta     TINYINT(1)   NOT NULL DEFAULT 0,
  texto        VARCHAR(2000) NOT NULL,
  id_resposta  INT UNSIGNED NOT NULL DEFAULT 0,
  tempo        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  conversa     INT UNSIGNED NOT NULL DEFAULT 0,
  curtidas     INT UNSIGNED NOT NULL DEFAULT 0,
  visu         TINYINT(1)   NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_coment_ref (tipo, id_ref),
  KEY idx_coment_user (user),
  CONSTRAINT fk_coment_user FOREIGN KEY (user) REFERENCES usuarios (id) ON DELETE CASCADE
)
SQL . ' ' . self::TABLE_OPTIONS);
    }

    public function down(PDO $db): void
    {
        $db->exec('DROP TABLE IF EXISTS comentarios');
    }
};
