<?php

declare(strict_types=1);

namespace App\Framework;

use RuntimeException;

final class CacheFile
{
    public function __construct(private string $directory, private string $prefix = 'cache')
    {
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $path = $this->path($key);
        if (!is_file($path)) {
            return $default;
        }

        $payload = file_get_contents($path);
        if ($payload === false) {
            return $default;
        }
        $data = unserialize($payload, ['allowed_classes' => false]);
        if (!is_array($data) || !array_key_exists('expires', $data) || !array_key_exists('value', $data)) {
            return $default;
        }
        if ($data['expires'] !== 0 && $data['expires'] < time()) {
            $this->delete($key);
            return $default;
        }

        return $data['value'];
    }

    public function set(string $key, mixed $value, int $ttl = 3600): bool
    {
        if (!is_dir($this->directory) && !mkdir($this->directory, 0775, true) && !is_dir($this->directory)) {
            throw new RuntimeException('Unable to create cache directory.');
        }

        $path = $this->path($key);
        $temporary = $path . '.' . bin2hex(random_bytes(8)) . '.tmp';
        $payload = serialize(['expires' => $ttl === 0 ? 0 : time() + $ttl, 'value' => $value]);
        if (file_put_contents($temporary, $payload, LOCK_EX) === false) {
            return false;
        }

        return rename($temporary, $path);
    }

    public function has(string $key): bool
    {
        $marker = new \stdClass();
        return $this->get($key, $marker) !== $marker;
    }

    public function delete(string $key): bool
    {
        $path = $this->path($key);
        return !is_file($path) || unlink($path);
    }

    public function clear(): bool
    {
        $files = glob($this->directory . DIRECTORY_SEPARATOR . $this->prefix . '-*.bin') ?: [];
        foreach ($files as $file) {
            if (!unlink($file)) {
                return false;
            }
        }

        return true;
    }

    public function remember(string $key, callable $callback, int $ttl = 3600): mixed
    {
        $marker = new \stdClass();
        $value = $this->get($key, $marker);
        if ($value !== $marker) {
            return $value;
        }

        $value = $callback();
        $this->set($key, $value, $ttl);
        return $value;
    }

    private function path(string $key): string
    {
        return $this->directory . DIRECTORY_SEPARATOR . $this->prefix . '-' . hash('sha256', $key) . '.bin';
    }
}
