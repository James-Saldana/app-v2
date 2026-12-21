<?php

declare(strict_types=1);

namespace App\Framework;

use RuntimeException;

final class Request
{
    private string $method;
    private string $path;
    private string $rawBody;
    private ?array $json = null;
    private ?SessionManager $sessionManager = null;
    private array $routeParameters = [];

    public function __construct(private array $query = [], private array $post = [], private array $cookies = [], private array $server = [], private array $files = [], string $rawBody = '')
    {
        $method = strtoupper((string) ($server['REQUEST_METHOD'] ?? 'GET'));
        if ($method === 'POST' && isset($post['_method'])) {
            $method = strtoupper((string) $post['_method']);
        }
        $this->method = $method;
        $uri = (string) ($server['REQUEST_URI'] ?? '/');
        $path = parse_url($uri, PHP_URL_PATH);
        $this->path = rawurldecode($path === false || $path === null ? '/' : $path);
        $this->rawBody = $rawBody;
    }

    public static function capture(): self
    {
        $body = file_get_contents('php://input');
        return new self($_GET, $_POST, $_COOKIE, $_SERVER, $_FILES, $body === false ? '' : $body);
    }

    public static function create(string $method, string $uri, array $parameters = [], array $server = []): self
    {
        $parts = parse_url($uri);
        $query = [];
        if (is_array($parts) && isset($parts['query'])) {
            parse_str($parts['query'], $query);
        }
        $method = strtoupper($method);
        $server['REQUEST_METHOD'] = $method;
        $server['REQUEST_URI'] = $uri;
        $post = in_array($method, ['GET', 'HEAD'], true) ? [] : $parameters;
        return new self($query, $post, [], $server, [], http_build_query($parameters));
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function query(?string $key = null, mixed $default = null): mixed
    {
        return $this->value($this->query, $key, $default);
    }

    public function post(?string $key = null, mixed $default = null): mixed
    {
        return $this->value($this->post, $key, $default);
    }

    public function input(?string $key = null, mixed $default = null): mixed
    {
        return $this->value($this->all(), $key, $default);
    }

    public function all(): array
    {
        return array_merge($this->query, $this->post, $this->json());
    }

    public function except(array $keys): array
    {
        return array_diff_key($this->all(), array_flip($keys));
    }

    public function only(array $keys): array
    {
        $result = [];
        $input = $this->all();
        foreach ($keys as $key) {
            if (array_key_exists($key, $input)) {
                $result[$key] = $input[$key];
            }
        }
        return $result;
    }

    public function boolean(string $key, bool $default = false): bool
    {
        $value = $this->input($key, $default);
        if (is_bool($value)) {
            return $value;
        }
        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $default;
    }

    public function cookie(?string $key = null, mixed $default = null): mixed
    {
        return $this->value($this->cookies, $key, $default);
    }

    public function server(?string $key = null, mixed $default = null): mixed
    {
        return $this->value($this->server, $key, $default);
    }

    public function header(string $key, ?string $default = null): ?string
    {
        $normalized = strtoupper(str_replace('-', '_', $key));
        if ($normalized === 'CONTENT_TYPE' || $normalized === 'CONTENT_LENGTH') {
            $value = $this->server[$normalized] ?? null;
            return $value === null ? $default : (string) $value;
        }

        $value = $this->server['HTTP_' . $normalized] ?? null;
        return $value === null ? $default : (string) $value;
    }

    public function ip(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '127.0.0.1');
    }

    public function isMethod(string $method): bool
    {
        return $this->method === strtoupper($method);
    }

    public function isAjax(): bool
    {
        return $this->header('X-Requested-With') === 'XMLHttpRequest';
    }

    public function wantsJson(): bool
    {
        $accept = (string) $this->header('Accept', '');
        return strpos($accept, '/json') !== false || strpos($accept, '+json') !== false;
    }

    public function file(string $key): ?array
    {
        return isset($this->files[$key]) && is_array($this->files[$key]) ? $this->files[$key] : null;
    }

    public function body(): string
    {
        return $this->rawBody;
    }

    public function json(): array
    {
        if ($this->json !== null) {
            return $this->json;
        }
        $contentType = (string) $this->header('Content-Type', '');
        if ($this->rawBody === '' || (strpos($contentType, 'application/json') === false && strpos($contentType, '+json') === false)) {
            return $this->json = [];
        }
        if (!json_validate($this->rawBody)) {
            return $this->json = [];
        }
        $decoded = json_decode($this->rawBody, true);
        return $this->json = is_array($decoded) ? $decoded : [];
    }

    public function setSessionManager(SessionManager $sessionManager): void
    {
        $this->sessionManager = $sessionManager;
    }

    public function session(): SessionManager
    {
        if ($this->sessionManager === null) {
            throw new RuntimeException('The session has not been started for this request.');
        }
        return $this->sessionManager;
    }

    public function setRouteParameters(array $parameters): void
    {
        $this->routeParameters = $parameters;
    }

    public function route(?string $key = null, mixed $default = null): mixed
    {
        return $this->value($this->routeParameters, $key, $default);
    }

    private function value(array $data, ?string $key, mixed $default): mixed
    {
        if ($key === null) {
            return $data;
        }
        if (strpos($key, '.') === false) {
            return array_key_exists($key, $data) ? $data[$key] : $default;
        }

        $value = $data;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }
        return $value;
    }
}
