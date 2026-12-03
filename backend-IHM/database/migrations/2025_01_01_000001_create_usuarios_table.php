<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(PDO $db): void
    {
        $db->exec(<<<'SQL'
CREATE TABLE usuarios (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  oidc_sub    VARCHAR(64)  NOT NULL COMMENT 'claim sub do provedor OpenID Connect',
  nome        VARCHAR(45)  NOT NULL,
  email       VARCHAR(100) NOT NULL DEFAULT '',
  fotoPerfil  VARCHAR(64)  NOT NULL DEFAULT '',
  genero      VARCHAR(255) NOT NULL DEFAULT '[]' COMMENT 'JSON: posições dos gêneros favoritos',
  seguidores  INT UNSIGNED NOT NULL DEFAULT 0,
  criado_em   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_usuarios_oidc_sub (oidc_sub),
  KEY idx_usuarios_seguidores (seguidores),
  KEY idx_usuarios_nome (nome)
)
SQL . ' ' . self::TABLE_OPTIONS);
    }

    public function down(PDO $db): void
    {
        $db->exec('DROP TABLE IF EXISTS usuarios');
    }
};
