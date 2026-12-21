<?php

declare(strict_types=1);

namespace App\Framework;

use PDO;
use RuntimeException;
use Throwable;

final class Database
{
    private ?PDO $connection = null;

    public function __construct(private array $config)
    {
    }

    public function connection(): PDO
    {
        if ($this->connection instanceof PDO) {
            return $this->connection;
        }

        $default = (string) ($this->config['default'] ?? 'mysql');
        $connection = $this->config['connections'][$default] ?? null;
        if (!is_array($connection)) {
            throw new RuntimeException('Database connection [' . $default . '] is not configured.');
        }

        $driver = (string) ($connection['driver'] ?? 'mysql');
        if ($driver === 'sqlite') {
            $database = (string) ($connection['database'] ?? ':memory:');
            $dsn = 'sqlite:' . $database;
            $username = null;
            $password = null;
        } else {
            $host = (string) ($connection['host'] ?? '127.0.0.1');
            $port = (int) ($connection['port'] ?? 3306);
            $name = (string) ($connection['database'] ?? '');
            $charset = (string) ($connection['charset'] ?? 'utf8mb4');
            $dsn = $driver . ':host=' . $host . ';port=' . $port . ';dbname=' . $name . ';charset=' . $charset;
            $username = (string) ($connection['username'] ?? 'root');
            $password = (string) ($connection['password'] ?? '');
        }

        $options = $connection['options'] ?? [];
        $options[PDO::ATTR_ERRMODE] = PDO::ERRMODE_EXCEPTION;
        $options[PDO::ATTR_DEFAULT_FETCH_MODE] = PDO::FETCH_ASSOC;
        $options[PDO::ATTR_EMULATE_PREPARES] = false;
        $this->connection = new PDO($dsn, $username, $password, $options);
        return $this->connection;
    }

    public function select(string $sql, array $bindings = []): array
    {
        $statement = $this->connection()->prepare($sql);
        $statement->execute($bindings);
        return $statement->fetchAll();
    }

    public function fetch(string $sql, array $bindings = []): ?array
    {
        $statement = $this->connection()->prepare($sql);
        $statement->execute($bindings);
        $result = $statement->fetch();
        return is_array($result) ? $result : null;
    }

    public function execute(string $sql, array $bindings = []): int
    {
        $statement = $this->connection()->prepare($sql);
        $statement->execute($bindings);
        return $statement->rowCount();
    }

    public function insert(string $table, array $data): string
    {
        if ($data === []) {
            throw new RuntimeException('Cannot insert an empty row.');
        }
        $columns = array_keys($data);
        $quoted = [];
        $placeholders = [];
        foreach ($columns as $column) {
            $quoted[] = $this->quoteIdentifier($column);
            $placeholders[] = ':' . $column;
        }
        $sql = 'INSERT INTO ' . $this->quoteIdentifier($table) . ' (' . implode(', ', $quoted) . ') VALUES (' . implode(', ', $placeholders) . ')';
        $this->execute($sql, $data);
        return $this->connection()->lastInsertId();
    }

    public function update(string $table, array $data, array $wheres): int
    {
        if ($data === [] || $wheres === []) {
            throw new RuntimeException('Update requires data and a where clause.');
        }
        $sets = [];
        $bindings = [];
        foreach ($data as $column => $value) {
            $sets[] = $this->quoteIdentifier($column) . ' = :set_' . $column;
            $bindings['set_' . $column] = $value;
        }
        [$whereSql, $whereBindings] = $this->compileWheres($wheres, 'where_');
        $bindings = array_merge($bindings, $whereBindings);
        $sql = 'UPDATE ' . $this->quoteIdentifier($table) . ' SET ' . implode(', ', $sets) . ' WHERE ' . $whereSql;
        return $this->execute($sql, $bindings);
    }

    public function delete(string $table, array $wheres): int
    {
        if ($wheres === []) {
            throw new RuntimeException('Delete requires a where clause.');
        }
        [$whereSql, $bindings] = $this->compileWheres($wheres, 'where_');
        $sql = 'DELETE FROM ' . $this->quoteIdentifier($table) . ' WHERE ' . $whereSql;
        return $this->execute($sql, $bindings);
    }

    public function quoteIdentifier(string $identifier): string
    {
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $identifier) !== 1) {
            throw new RuntimeException('Invalid SQL identifier [' . $identifier . '].');
        }
        return '`' . $identifier . '`';
    }

    public function transaction(callable $callback): mixed
    {
        $pdo = $this->connection();
        $pdo->beginTransaction();
        try {
            $result = $callback($pdo);
            $pdo->commit();
            return $result;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    private function compileWheres(array $wheres, string $prefix): array
    {
        $clauses = [];
        $bindings = [];
        foreach ($wheres as $column => $value) {
            $clauses[] = $this->quoteIdentifier($column) . ' = :' . $prefix . $column;
            $bindings[$prefix . $column] = $value;
        }
        return [implode(' AND ', $clauses), $bindings];
    }
}
