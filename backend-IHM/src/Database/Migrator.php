<?php

declare(strict_types=1);

namespace App\Database;

use App\Core\Database;
use PDO;
use RuntimeException;

/**
 * Executa as migrations em ordem e registra o que já rodou na tabela "migrations".
 * Um lock nomeado do MySQL impede execuções simultâneas (várias réplicas subindo juntas).
 */
final class Migrator
{
    private const LOCK = 'ihm_migrations';

    private readonly string $path;

    public function __construct(private readonly Database $database, ?string $path = null)
    {
        $this->path = $path ?? dirname(__DIR__, 2) . '/database/migrations';
    }

    /** @return list<string> migrations aplicadas nesta execução */
    public function migrate(?callable $log = null): array
    {
        return $this->locked(function () use ($log): array {
            $ran = $this->ran();
            $pending = array_values(array_diff(array_keys($this->files()), $ran));
            if ($pending === []) {
                return [];
            }

            $batch = $this->nextBatch();
            foreach ($pending as $name) {
                $log && $log("Migrando: {$name}");
                $this->load($name)->up($this->db());
                $this->db()->prepare('INSERT INTO migrations (migration, batch) VALUES (?, ?)')->execute([$name, $batch]);
            }

            return $pending;
        });
    }

    /**
     * Apaga TODAS as tabelas do banco atual e aplica as migrations do zero.
     * Usado pela demonstração pública, que volta ao estado inicial a cada inicialização.
     *
     * @return list<string>
     */
    public function fresh(?callable $log = null): array
    {
        $this->locked(function () use ($log): void {
            $tabelas = $this->db()
                ->query('SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE()')
                ->fetchAll(PDO::FETCH_COLUMN);

            $this->db()->exec('SET FOREIGN_KEY_CHECKS = 0');
            try {
                foreach ($tabelas as $tabela) {
                    $log && $log("Apagando: {$tabela}");
                    $this->db()->exec('DROP TABLE IF EXISTS `' . str_replace('`', '``', (string) $tabela) . '`');
                }
            } finally {
                $this->db()->exec('SET FOREIGN_KEY_CHECKS = 1');
            }
        });

        return $this->migrate($log);
    }

    /** Desfaz os últimos $steps lotes. @return list<string> */
    public function rollback(int $steps = 1, ?callable $log = null): array
    {
        return $this->locked(function () use ($steps, $log): array {
            $stmt = $this->db()->prepare(
                'SELECT migration FROM migrations WHERE batch > (SELECT COALESCE(MAX(batch), 0) - ? FROM (SELECT batch FROM migrations) b)
                  ORDER BY id DESC'
            );
            $stmt->execute([$steps]);
            $names = $stmt->fetchAll(PDO::FETCH_COLUMN);

            foreach ($names as $name) {
                $log && $log("Revertendo: {$name}");
                $this->load($name)->down($this->db());
                $this->db()->prepare('DELETE FROM migrations WHERE migration = ?')->execute([$name]);
            }

            return $names;
        });
    }

    /** @return array<string, bool> nome => aplicada */
    public function status(): array
    {
        $this->ensureTable();
        $ran = $this->ran();
        $status = [];
        foreach (array_keys($this->files()) as $name) {
            $status[$name] = in_array($name, $ran, true);
        }

        return $status;
    }

    private function db(): PDO
    {
        return $this->database->pdo();
    }

    /**
     * @template T
     * @param callable(): T $fn
     * @return T
     */
    private function locked(callable $fn): mixed
    {
        $stmt = $this->db()->prepare('SELECT GET_LOCK(?, 60)');
        $stmt->execute([self::LOCK]);
        if ((int) $stmt->fetchColumn() !== 1) {
            throw new RuntimeException('Outra execução de migrations está em andamento');
        }

        try {
            $this->ensureTable();

            return $fn();
        } finally {
            $this->db()->prepare('SELECT RELEASE_LOCK(?)')->execute([self::LOCK]);
        }
    }

    private function ensureTable(): void
    {
        $this->db()->exec(
            'CREATE TABLE IF NOT EXISTS migrations (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                migration VARCHAR(191) NOT NULL,
                batch INT UNSIGNED NOT NULL,
                executada_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_migration (migration)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    /** @return list<string> */
    private function ran(): array
    {
        return $this->db()->query('SELECT migration FROM migrations ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
    }

    private function nextBatch(): int
    {
        return (int) $this->db()->query('SELECT COALESCE(MAX(batch), 0) + 1 FROM migrations')->fetchColumn();
    }

    /** @return array<string, string> nome => caminho, em ordem */
    private function files(): array
    {
        $files = [];
        foreach (glob($this->path . '/*.php') ?: [] as $file) {
            $files[basename($file, '.php')] = $file;
        }
        ksort($files, SORT_STRING);

        return $files;
    }

    private function load(string $name): Migration
    {
        $file = $this->files()[$name] ?? throw new RuntimeException("Migration não encontrada: {$name}");
        $migration = require $file;
        if (!$migration instanceof Migration) {
            throw new RuntimeException("{$name} deve retornar uma instância de " . Migration::class);
        }

        return $migration;
    }
}
