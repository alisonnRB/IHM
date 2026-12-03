<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Base da camada Model: repositórios encapsulam todo o SQL de uma entidade.
 */
abstract class Repository
{
    public function __construct(protected readonly Database $database)
    {
    }

    protected function db(): PDO
    {
        return $this->database->pdo();
    }

    /** @return array<string, mixed>|null */
    protected function one(string $sql, array $params = []): ?array
    {
        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** @return list<array<string, mixed>> */
    protected function many(string $sql, array $params = []): array
    {
        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    protected function scalar(string $sql, array $params = []): mixed
    {
        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchColumn();
    }

    /** @return list<int> */
    protected function ids(string $sql, array $params = []): array
    {
        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /** Executa e devolve o número de linhas afetadas. */
    protected function run(string $sql, array $params = []): int
    {
        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);

        return $stmt->rowCount();
    }

    protected function has(string $sql, array $params = []): bool
    {
        return $this->scalar($sql, $params) !== false;
    }

    protected function lastId(): int
    {
        return (int) $this->db()->lastInsertId();
    }

    /** "?, ?, ?" para cláusulas IN. */
    protected static function in(array $values): string
    {
        return implode(', ', array_fill(0, max(count($values), 1), '?'));
    }

    protected static function isDuplicate(\PDOException $e): bool
    {
        return $e->getCode() === '23000' && (int) ($e->errorInfo[1] ?? 0) === 1062;
    }
}
