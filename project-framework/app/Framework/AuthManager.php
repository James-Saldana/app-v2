<?php

declare(strict_types=1);

namespace App\Framework;

use RuntimeException;

final class AuthManager
{
    private ?Model $cachedUser = null;

    public function __construct(private SessionManager $session, private Container $container, private string $userModel, private string $secret = '', private bool $cookieSecure = false)
    {
    }

    public function attempt(array $credentials, bool $remember = false): bool
    {
        $email = $credentials['email'] ?? null;
        $password = $credentials['password'] ?? null;
        if (!is_string($email) || !is_string($password)) {
            return false;
        }

        $user = $this->newModel()->where('email', $email)->first();
        if (!$user instanceof Model || !password_verify($password, (string) $user->getAttribute('password'))) {
            return false;
        }

        $this->login($user, $remember);
        return true;
    }

    public function login(Model $user, bool $remember = false): void
    {
        $this->session->regenerate();
        $this->session->put('auth_id', $user->getKey());
        $this->session->put('auth_model', $this->userModel);
        $this->cachedUser = $user;
        if ($remember) {
            $this->createRememberCookie($user);
            return;
        }
        $this->clearRememberCookie();
    }

    public function logout(): void
    {
        $this->session->forget('auth_id');
        $this->session->forget('auth_model');
        $this->cachedUser = null;
        $this->clearRememberCookie();
        $this->session->regenerate();
        $this->session->regenerateToken();
    }

    public function user(): ?Model
    {
        if ($this->cachedUser instanceof Model) {
            return $this->cachedUser;
        }

        $this->assertUserModel();
        $model = $this->userModel;
        $id = $this->session->get('auth_id');
        if ($id !== null) {
            $user = $model::find($id);
            if ($user instanceof Model) {
                return $this->cachedUser = $user;
            }
        }

        $payload = $this->readRememberCookie();
        if ($payload === null) {
            return null;
        }
        $user = $model::find($payload['id']);
        if (!$user instanceof Model) {
            return null;
        }

        $this->session->put('auth_id', $user->getKey());
        $this->session->put('auth_model', $this->userModel);
        return $this->cachedUser = $user;
    }

    public function check(): bool
    {
        return $this->user() instanceof Model;
    }

    public function guest(): bool
    {
        return !$this->check();
    }

    public function id(): mixed
    {
        $user = $this->user();
        return $user instanceof Model ? $user->getKey() : null;
    }

    private function newModel(): Model
    {
        $this->assertUserModel();
        $model = $this->container->make($this->userModel);
        if (!$model instanceof Model) {
            throw new RuntimeException('The configured auth model must extend ' . Model::class . '.');
        }
        return $model;
    }

    private function assertUserModel(): void
    {
        if (!is_subclass_of($this->userModel, Model::class)) {
            throw new RuntimeException('The configured auth model must extend ' . Model::class . '.');
        }
    }

    private function createRememberCookie(Model $user): void
    {
        if ($this->secret === '') {
            throw new RuntimeException('APP_KEY is required when remember-me authentication is enabled.');
        }
        if (headers_sent()) {
            throw new RuntimeException('The remember-me cookie cannot be created after headers have been sent.');
        }

        $expires = time() + 2592000;
        $payload = base64_encode(json_encode(['id' => $user->getKey(), 'exp' => $expires], JSON_THROW_ON_ERROR));
        $signature = hash_hmac('sha256', $payload, $this->secret);
        setcookie('remember', $payload . '.' . $signature, [
            'expires' => $expires,
            'path' => '/',
            'secure' => $this->cookieSecure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private function clearRememberCookie(): void
    {
        if (headers_sent()) {
            return;
        }
        setcookie('remember', '', [
            'expires' => time() - 3600,
            'path' => '/',
            'secure' => $this->cookieSecure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private function readRememberCookie(): ?array
    {
        $value = $_COOKIE['remember'] ?? null;
        if (!is_string($value) || $this->secret === '') {
            return null;
        }
        $parts = explode('.', $value, 2);
        if (count($parts) !== 2) {
            return null;
        }
        [$payload, $signature] = $parts;
        $expected = hash_hmac('sha256', $payload, $this->secret);
        if (!hash_equals($expected, $signature)) {
            return null;
        }
        $decoded = base64_decode($payload, true);
        if ($decoded === false || !json_validate($decoded)) {
            return null;
        }
        $data = json_decode($decoded, true);
        if (!is_array($data) || !isset($data['id'], $data['exp']) || (int) $data['exp'] < time()) {
            return null;
        }

        return ['id' => $data['id']];
    }
}
