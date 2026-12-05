<?php

declare(strict_types=1);

use App\Database\Migration;

/**
 * Login por e-mail e senha na própria API (branch de deploy, sem Keycloak).
 * A identidade local usa o mesmo campo "oidc_sub" de usuarios, com o prefixo "local:".
 */
return new class extends Migration {
    public function up(PDO $db): void
    {
        $db->exec(<<<'SQL'
CREATE TABLE credenciais (
  oidc_sub    VARCHAR(64)  NOT NULL,
  email       VARCHAR(100) NOT NULL,
  senha_hash  VARCHAR(255) NOT NULL,
  criado_em   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (oidc_sub),
  UNIQUE KEY uq_credenciais_email (email)
)
SQL . ' ' . self::TABLE_OPTIONS);

        // Tentativas de login malsucedidas, para limitar ataques de força bruta por conta
        $db->exec(<<<'SQL'
CREATE TABLE tentativas_login (
  id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  email   VARCHAR(100) NOT NULL,
  quando  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_tentativas_email_quando (email, quando)
)
SQL . ' ' . self::TABLE_OPTIONS);
    }

    public function down(PDO $db): void
    {
        $db->exec('DROP TABLE IF EXISTS tentativas_login');
        $db->exec('DROP TABLE IF EXISTS credenciais');
    }
};
