<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(PDO $db): void
    {
        $db->exec(<<<'SQL'
CREATE TABLE reporte (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  livro     INT UNSIGNED NOT NULL,
  user      INT UNSIGNED NOT NULL,
  denuncia  VARCHAR(200) NOT NULL,
  criado_em DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_reporte (user, livro),
  CONSTRAINT fk_reporte_user  FOREIGN KEY (user)  REFERENCES usuarios (id)    ON DELETE CASCADE,
  CONSTRAINT fk_reporte_livro FOREIGN KEY (livro) REFERENCES livro_publi (id) ON DELETE CASCADE
)
SQL . ' ' . self::TABLE_OPTIONS);
    }

    public function down(PDO $db): void
    {
        $db->exec('DROP TABLE IF EXISTS reporte');
    }
};
