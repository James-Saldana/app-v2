<?php

declare(strict_types=1);

namespace App\Framework;

use RuntimeException;

final class SessionManager
{
    public function __construct(private string $savePath, private string $name = 'framework_session', private int $lifetime = 120, private bool $secure = false, private bool $httpOnly = true, private string $sameSite = 'Lax')
    {
    }

    public function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        if (headers_sent()) {
            throw new RuntimeException('The session cannot be started after headers have been sent.');
        }
        if (!is_dir($this->savePath) && !mkdir($this->savePath, 0775, true) && !is_dir($this->savePath)) {
            throw new RuntimeException('Unable to create the session directory.');
        }

        session_save_path($this->savePath);
        session_name($this->name);
        session_set_cookie_params([
            'lifetime' => $this->lifetime * 60,
            'path' => '/',
            'secure' => $this->secure,
            'httponly' => $this->httpOnly,
            'samesite' => $this->sameSite,
        ]);
        if (!session_start()) {
            throw new RuntimeException('Unable to start the session.');
        }
    }

    public function id(): string
    {
        $this->start();
        return session_id();
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $this->start();
        return array_key_exists($key, $_SESSION) ? $_SESSION[$key] : $default;
    }

    public function put(string $key, mixed $value): void
    {
        $this->start();
        $_SESSION[$key] = $value;
    }

    public function has(string $key): bool
    {
        $this->start();
        return array_key_exists($key, $_SESSION);
    }

    public function forget(string $key): void
    {
        $this->start();
        unset($_SESSION[$key]);
    }

    public function flush(): void
    {
        $this->start();
        $_SESSION = [];
    }

    public function regenerate(): void
    {
        $this->start();
        session_regenerate_id(true);
    }

    public function token(): string
    {
        $this->start();
        if (!isset($_SESSION['_token']) || !is_string($_SESSION['_token'])) {
            $_SESSION['_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_token'];
    }

    public function regenerateToken(): string
    {
        $this->start();
        unset($_SESSION['_token']);
        return $this->token();
    }

    public function flash(string $key, mixed $value): void
    {
        $this->start();
        $_SESSION['_flash'][$key] = $value;
    }

    public function getFlash(string $key, mixed $default = null, bool $clear = true): mixed
    {
        $this->start();
        $value = $_SESSION['_flash'][$key] ?? $default;
        if ($clear) {
            unset($_SESSION['_flash'][$key]);
        }
        return $value;
    }

    public function flashInput(array $input): void
    {
        $this->start();
        $_SESSION['_old_input'] = $input;
    }

    public function getOld(?string $key = null, mixed $default = null, bool $clear = true): mixed
    {
        $this->start();
        $input = $_SESSION['_old_input'] ?? [];
        if ($clear) {
            unset($_SESSION['_old_input']);
        }
        if ($key === null) {
            return $input;
        }
        return array_key_exists($key, $input) ? $input[$key] : $default;
    }

    public function all(): array
    {
        $this->start();
        return $_SESSION;
    }

    public function destroy(): void
    {
        $this->start();
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }
}
