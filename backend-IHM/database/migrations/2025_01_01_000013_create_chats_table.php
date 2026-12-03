<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(PDO $db): void
    {
        $db->exec(<<<'SQL'
CREATE TABLE chats (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_user1  INT UNSIGNED NOT NULL COMMENT 'remetente',
  id_user2  INT UNSIGNED NOT NULL COMMENT 'destinatário',
  texto     VARCHAR(2000) NOT NULL,
  tempo     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  visu      TINYINT(1)    NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_chat_conversa (id_user1, id_user2, tempo),
  KEY idx_chat_nao_lidas (id_user2, visu),
  CONSTRAINT fk_chat_user1 FOREIGN KEY (id_user1) REFERENCES usuarios (id) ON DELETE CASCADE,
  CONSTRAINT fk_chat_user2 FOREIGN KEY (id_user2) REFERENCES usuarios (id) ON DELETE CASCADE
)
SQL . ' ' . self::TABLE_OPTIONS);
    }

    public function down(PDO $db): void
    {
        $db->exec('DROP TABLE IF EXISTS chats');
    }
};
