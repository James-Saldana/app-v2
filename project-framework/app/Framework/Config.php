<?php

declare(strict_types=1);

namespace App\Framework;

final class Config
{
    public const string VERSION = '1.0.0';

    public function __construct(private array $items = [])
    {
    }

    public static function fromDirectory(string $path): self
    {
        $items = [];
        $files = glob(rtrim($path, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . '*.php') ?: [];
        sort($files);
        foreach ($files as $file) {
            $values = require $file;
            if (is_array($values)) {
                $items[basename($file, '.php')] = $values;
            }
        }

        return new self($items);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        if (strpos($key, '.') === false) {
            return array_key_exists($key, $this->items) ? $this->items[$key] : $default;
        }

        $value = $this->items;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }

    public function set(string $key, mixed $value): void
    {
        if (strpos($key, '.') === false) {
            $this->items[$key] = $value;
            return;
        }

        $items = &$this->items;
        foreach (explode('.', $key) as $segment) {
            if (!isset($items[$segment]) || !is_array($items[$segment])) {
                $items[$segment] = [];
            }
            $items = &$items[$segment];
        }
        $items = $value;
    }

    public function has(string $key): bool
    {
        $marker = new \stdClass();
        return $this->get($key, $marker) !== $marker;
    }

    public function all(): array
    {
        return $this->items;
    }
}
