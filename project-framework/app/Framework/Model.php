<?php

declare(strict_types=1);

namespace App\Framework;

use RuntimeException;

abstract class Model
{
    private static ?Database $connection = null;
    protected string $table = '';
    protected bool $exists = false;
    protected array $attributes = [];
    protected array $original = [];
    protected array $wheres = [];
    protected array $orders = [];
    protected ?int $limit = null;
    protected string $primaryKey = 'id';
    protected array $fillable = [];
    protected array $hidden = [];
    public bool $timestamps = true;

    public function __construct(protected Database $database, array $attributes = [])
    {
        $this->attributes = $attributes;
        $this->original = $attributes;
        $this->exists = $attributes !== [] && array_key_exists($this->primaryKey, $attributes);
    }

    public static function setDatabase(Database $database): void
    {
        self::$connection = $database;
    }

    public static function query(): static
    {
        if (!self::$connection instanceof Database) {
            throw new RuntimeException('The database connection has not been registered.');
        }
        return new static(self::$connection);
    }

    public static function find(int|string $id): ?static
    {
        $model = static::query();
        return $model->where($model->getKeyName(), $id)->first();
    }

    public static function create(array $attributes): static
    {
        $model = static::query();
        $model->fill($attributes);
        $model->save();
        return $model;
    }

    public function fill(array $attributes): static
    {
        foreach ($attributes as $key => $value) {
            if (in_array($key, $this->fillable, true)) {
                $this->setAttribute($key, $value);
            }
        }
        return $this;
    }

    public function forceFill(array $attributes): static
    {
        foreach ($attributes as $key => $value) {
            $this->setAttribute($key, $value);
        }
        return $this;
    }

    public function where(string $column, mixed $value): static
    {
        $this->wheres[] = [$column, $value];
        return $this;
    }

    public function orderBy(string $column, string $direction = 'asc'): static
    {
        $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
        $this->orders[] = $this->database->quoteIdentifier($column) . ' ' . $direction;
        return $this;
    }

    public function limit(int $limit): static
    {
        $this->limit = max(1, $limit);
        return $this;
    }

    public function first(): ?static
    {
        $this->limit(1);
        $models = $this->get();
        return $models[0] ?? null;
    }

    public function get(): array
    {
        $bindings = [];
        $where = $this->compileWheres($bindings);
        $sql = 'SELECT * FROM ' . $this->database->quoteIdentifier($this->getTable()) . $where;
        if ($this->orders !== []) {
            $sql .= ' ORDER BY ' . implode(', ', $this->orders);
        }
        if ($this->limit !== null) {
            $sql .= ' LIMIT ' . $this->limit;
        }

        $models = [];
        foreach ($this->database->select($sql, $bindings) as $row) {
            $models[] = new static($this->database, $row);
        }
        $this->wheres = [];
        $this->orders = [];
        $this->limit = null;
        return $models;
    }

    public function count(): int
    {
        $bindings = [];
        $where = $this->compileWheres($bindings);
        $sql = 'SELECT COUNT(*) AS aggregate FROM ' . $this->database->quoteIdentifier($this->getTable()) . $where;
        $row = $this->database->fetch($sql, $bindings);
        $this->wheres = [];
        return (int) ($row['aggregate'] ?? 0);
    }

    public function save(): bool
    {
        $exists = $this->exists;
        if ($this->timestamps) {
            $this->setAttribute('updated_at', date('Y-m-d H:i:s'));
            if (!$exists) {
                $this->setAttribute('created_at', date('Y-m-d H:i:s'));
            }
        }

        if ($exists) {
            $key = $this->original[$this->primaryKey] ?? $this->getKey();
            $data = $this->attributes;
            unset($data[$this->primaryKey]);
            $this->database->update($this->getTable(), $data, [$this->primaryKey => $key]);
        } else {
            $id = $this->database->insert($this->getTable(), $this->attributes);
            if ($this->getKey() === null && $id !== '') {
                $this->setAttribute($this->primaryKey, (int) $id);
            }
        }

        $this->exists = true;
        $this->original = $this->attributes;
        return true;
    }

    public function delete(): bool
    {
        if ($this->getKey() === null) {
            return false;
        }
        $this->database->delete($this->getTable(), [$this->primaryKey => $this->getKey()]);
        $this->exists = false;
        $this->original = [];
        return true;
    }

    public function getAttribute(string $key): mixed
    {
        return array_key_exists($key, $this->attributes) ? $this->attributes[$key] : null;
    }

    public function setAttribute(string $key, mixed $value): void
    {
        $this->attributes[$key] = $value;
    }

    public function getAttributes(): array
    {
        return $this->attributes;
    }

    public function getKey(): mixed
    {
        return $this->getAttribute($this->primaryKey);
    }

    public function getKeyName(): string
    {
        return $this->primaryKey;
    }

    public function getTable(): string
    {
        return $this->table !== '' ? $this->table : strtolower((new \ReflectionClass($this))->getShortName()) . 's';
    }

    public function toArray(): array
    {
        return array_diff_key($this->attributes, array_flip($this->hidden));
    }

    public function toJson(): string
    {
        return json_encode($this->toArray(), JSON_THROW_ON_ERROR);
    }

    private function compileWheres(array &$bindings): string
    {
        if ($this->wheres === []) {
            return '';
        }
        $clauses = [];
        foreach ($this->wheres as $index => $where) {
            [$column, $value] = $where;
            $parameter = 'where_' . $index;
            $clauses[] = $this->database->quoteIdentifier($column) . ' = :' . $parameter;
            $bindings[$parameter] = $value;
        }
        return ' WHERE ' . implode(' AND ', $clauses);
    }
}
