<?php

declare(strict_types=1);

use App\Database\Migration;

/**
 * Contas excluídas: impede que um access token ainda não expirado (JWT sem estado)
 * recrie automaticamente o usuário local depois da exclusão.
 */
return new class extends Migration {
    public function up(PDO $db): void
    {
        $db->exec(<<<'SQL'
CREATE TABLE contas_excluidas (
  oidc_sub     VARCHAR(64) NOT NULL,
  excluida_em  DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (oidc_sub),
  KEY idx_excluida_em (excluida_em)
)
SQL . ' ' . self::TABLE_OPTIONS);
    }

    public function down(PDO $db): void
    {
        $db->exec('DROP TABLE IF EXISTS contas_excluidas');
    }
};
