<?php

declare(strict_types=1);

namespace Fortress\Core;

use PDO;
use PDOException;
use PDOStatement;
use RuntimeException;

final class Database
{
    private PDO $pdo;
    private string $driver;

    /** @param array<string, mixed> $config */
    public function __construct(array $config)
    {
        $driver = (string) ($config['driver'] ?? 'sqlite');
        if (!in_array($driver, ['sqlite', 'mysql'], true)) {
            throw new RuntimeException('Unsupported database driver.');
        }
        $this->driver = $driver;

        if ($driver === 'sqlite') {
            $path = (string) ($config['path'] ?? FORTRESS_STORAGE . '/app.db');
            $dir = dirname($path);
            if (!is_dir($dir) && !@mkdir($dir, 0750, true)) {
                throw new RuntimeException('Cannot create the database directory.');
            }
            $this->pdo = new PDO('sqlite:' . $path, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            $this->pdo->exec('PRAGMA foreign_keys = ON');
            $this->pdo->exec('PRAGMA journal_mode = WAL');
            $this->pdo->exec('PRAGMA synchronous = NORMAL');
            $this->pdo->exec('PRAGMA busy_timeout = 5000');
        } else {
            $host = (string) ($config['host'] ?? '127.0.0.1');
            $port = (int) ($config['port'] ?? 3306);
            $name = (string) ($config['database'] ?? '');
            if (!preg_match('/^[A-Za-z0-9_\-]{1,64}$/', $name)) {
                throw new RuntimeException('Invalid database name.');
            }
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $name);
            $this->pdo = new PDO($dsn, (string) ($config['username'] ?? ''), (string) ($config['password'] ?? ''), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            try {
                $this->pdo->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION'");
            } catch (PDOException) {
                // Shared hosts sometimes restrict sql_mode changes; defaults remain safe.
            }
        }
    }

    /** @param array<string, mixed> $config */
    public static function connect(array $config): self
    {
        return new self($config);
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    public function driver(): string
    {
        return $this->driver;
    }

    /** @param array<string|int, mixed> $params */
    public function run(string $sql, array $params = []): PDOStatement
    {
        $statement = $this->pdo->prepare($sql);
        $position = 1;
        foreach ($params as $key => $value) {
            $type = match (true) {
                is_int($value) => PDO::PARAM_INT,
                is_bool($value) => PDO::PARAM_INT,
                $value === null => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            };
            if (is_int($key)) {
                $statement->bindValue($position++, is_bool($value) ? (int) $value : $value, $type);
            } else {
                $statement->bindValue(':' . ltrim((string) $key, ':'), is_bool($value) ? (int) $value : $value, $type);
            }
        }
        $statement->execute();
        return $statement;
    }

    /** @param array<string|int, mixed> $params */
    public function fetch(string $sql, array $params = []): ?array
    {
        $row = $this->run($sql, $params)->fetch();
        return is_array($row) ? $row : null;
    }

    /** @param array<string|int, mixed> $params @return list<array<string, mixed>> */
    public function fetchAll(string $sql, array $params = []): array
    {
        $rows = $this->run($sql, $params)->fetchAll();
        return is_array($rows) ? $rows : [];
    }

    /** @param array<string|int, mixed> $params */
    public function value(string $sql, array $params = []): mixed
    {
        $value = $this->run($sql, $params)->fetchColumn();
        return $value === false ? null : $value;
    }

    /** @param array<string, mixed> $data */
    public function insert(string $table, array $data): int
    {
        $columns = array_keys($data);
        $this->assertIdentifier($table);
        foreach ($columns as $column) {
            $this->assertIdentifier((string) $column);
        }
        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $table,
            implode(', ', $columns),
            implode(', ', array_map(static fn (string $c): string => ':' . $c, $columns))
        );
        $this->run($sql, $data);
        return (int) $this->pdo->lastInsertId();
    }

    /** @param array<string, mixed> $data @param array<string, mixed> $where */
    public function update(string $table, array $data, array $where): int
    {
        $this->assertIdentifier($table);
        $set = [];
        foreach (array_keys($data) as $column) {
            $this->assertIdentifier((string) $column);
            $set[] = $column . ' = :s_' . $column;
        }
        $conditions = [];
        foreach (array_keys($where) as $column) {
            $this->assertIdentifier((string) $column);
            $conditions[] = $column . ' = :w_' . $column;
        }
        $params = [];
        foreach ($data as $column => $value) {
            $params['s_' . $column] = $value;
        }
        foreach ($where as $column => $value) {
            $params['w_' . $column] = $value;
        }
        $sql = sprintf('UPDATE %s SET %s WHERE %s', $table, implode(', ', $set), implode(' AND ', $conditions));
        return $this->run($sql, $params)->rowCount();
    }

    /** @param array<string, mixed> $where */
    public function delete(string $table, array $where): int
    {
        $this->assertIdentifier($table);
        $conditions = [];
        $params = [];
        foreach ($where as $column => $value) {
            $this->assertIdentifier((string) $column);
            $conditions[] = $column . ' = :' . $column;
            $params[$column] = $value;
        }
        return $this->run(sprintf('DELETE FROM %s WHERE %s', $table, implode(' AND ', $conditions)), $params)->rowCount();
    }

    public function tableExists(string $table): bool
    {
        $this->assertIdentifier($table);
        if ($this->driver === 'sqlite') {
            return $this->value("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name = ?", [$table]) > 0;
        }
        return $this->value(
            'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?',
            [$table]
        ) > 0;
    }

    public function transaction(callable $callback): mixed
    {
        $this->pdo->beginTransaction();
        try {
            $result = $callback($this);
            $this->pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    private function assertIdentifier(string $identifier): void
    {
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $identifier) !== 1) {
            throw new RuntimeException('Unsafe SQL identifier.');
        }
    }
}
