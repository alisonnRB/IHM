<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(PDO $db): void
    {
        $db->exec(<<<'SQL'
CREATE TABLE favoritos (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id   INT UNSIGNED NOT NULL,
  id_livro  INT UNSIGNED NOT NULL,
  visu      TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_favorito (user_id, id_livro),
  KEY idx_favorito_livro (id_livro),
  CONSTRAINT fk_favorito_user  FOREIGN KEY (user_id)  REFERENCES usuarios (id)    ON DELETE CASCADE,
  CONSTRAINT fk_favorito_livro FOREIGN KEY (id_livro) REFERENCES livro_publi (id) ON DELETE CASCADE
)
SQL . ' ' . self::TABLE_OPTIONS);
    }

    public function down(PDO $db): void
    {
        $db->exec('DROP TABLE IF EXISTS favoritos');
    }
};
