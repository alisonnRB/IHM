<?php

declare(strict_types=1);

namespace App\Core;

use App\Support\Config;
use PDO;
use Throwable;

/**
 * Conexão PDO segura (exceções, prepared statements reais, utf8mb4) e transações.
 */
final class Database
{
    private ?PDO $pdo = null;

    public function pdo(): PDO
    {
        return $this->pdo ??= $this->connect();
    }

    /** Recria a conexão (processos longos, como o chat, perdem a conexão ociosa). */
    public function reconnect(): PDO
    {
        $this->pdo = null;

        return $this->pdo();
    }

    /**
     * @template T
     * @param callable(PDO): T $fn
     * @return T
     */
    public function transaction(callable $fn): mixed
    {
        $pdo = $this->pdo();
        if ($pdo->inTransaction()) {
            return $fn($pdo);
        }

        $pdo->beginTransaction();
        try {
            $result = $fn($pdo);
            $pdo->commit();

            return $result;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    private function connect(): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            Config::require('DB_HOST'),
            Config::get('DB_PORT', '3306'),
            Config::require('DB_NAME')
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_STRINGIFY_FETCHES  => false,
        ];
        // Banco gerenciado que exige TLS (ex.: TiDB Cloud): arquivo de certificados das CAs
        $ca = Config::get('DB_SSL_CA');
        if ($ca !== null) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $ca;
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
        }

        $pdo = new PDO($dsn, Config::require('DB_USER'), Config::require('DB_PASSWORD'), $options);

        // NOW()/CURRENT_TIMESTAMP do MySQL no mesmo fuso da aplicação
        $pdo->prepare('SET time_zone = ?')->execute([(new \DateTimeImmutable('now'))->format('P')]);

        return $pdo;
    }
}
