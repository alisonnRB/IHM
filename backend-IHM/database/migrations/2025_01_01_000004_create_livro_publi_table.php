<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(PDO $db): void
    {
        $db->exec(<<<'SQL'
CREATE TABLE livro_publi (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id        INT UNSIGNED NOT NULL,
  nome           VARCHAR(50)  NOT NULL,
  imagem         VARCHAR(64)  NOT NULL DEFAULT '',
  tempo          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  genero         VARCHAR(255) NOT NULL DEFAULT '[]' COMMENT 'JSON: ids de gêneros',
  texto          TEXT         NOT NULL COMMENT 'JSON: {capitulo: titulo}',
  pronto         TEXT         NOT NULL COMMENT 'JSON: {capitulo: 1 publicado | 0 rascunho}',
  sinopse        MEDIUMTEXT   NULL,
  classificacao  VARCHAR(10)  NOT NULL DEFAULT 'livre',
  publico        TINYINT(1)   NOT NULL DEFAULT 0,
  finalizado     TINYINT(1)   NOT NULL DEFAULT 0,
  tema           VARCHAR(20)  NOT NULL DEFAULT '',
  tags           VARCHAR(2000) NOT NULL DEFAULT '' COMMENT 'JSON: {"0": tag, ... "9": tag}',
  curtidas       INT UNSIGNED NOT NULL DEFAULT 0,
  favoritos      INT UNSIGNED NOT NULL DEFAULT 0,
  visus          INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_livro_user (user_id),
  KEY idx_livro_ranking (publico, curtidas, visus),
  CONSTRAINT fk_livro_user FOREIGN KEY (user_id) REFERENCES usuarios (id) ON DELETE CASCADE
)
SQL . ' ' . self::TABLE_OPTIONS);
    }

    public function down(PDO $db): void
    {
        $db->exec('DROP TABLE IF EXISTS livro_publi');
    }
};
