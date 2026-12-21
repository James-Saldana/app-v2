<?php

declare(strict_types=1);

namespace App\Framework;

final class Route
{
    private array $methods;
    private array $middleware = [];
    private array $defaults = [];
    private ?string $routeName = null;

    public function __construct(string|array $methods, private string $uri, private mixed $action)
    {
        $this->methods = array_map('strtoupper', (array) $methods);
        $this->uri = $this->normalizeUri($uri);
    }

    public function middleware(string|array $middleware): self
    {
        $this->middleware = array_merge($this->middleware, (array) $middleware);
        return $this;
    }

    public function name(string $name): self
    {
        $this->routeName = $name;
        return $this;
    }

    public function defaults(array $defaults): self
    {
        $this->defaults = array_merge($this->defaults, $defaults);
        return $this;
    }

    public function methods(): array
    {
        return $this->methods;
    }

    public function uri(): string
    {
        return $this->uri;
    }

    public function action(): mixed
    {
        return $this->action;
    }

    public function middlewareValues(): array
    {
        return $this->middleware;
    }

    public function nameValue(): ?string
    {
        return $this->routeName;
    }

    public function defaultsValues(): array
    {
        return $this->defaults;
    }

    public function matchesPath(string $path): bool
    {
        return preg_match($this->pattern(), $this->normalizeUri($path)) === 1;
    }

    public function allowsMethod(string $method): bool
    {
        return in_array(strtoupper($method), $this->methods, true);
    }

    public function parameters(string $path): array
    {
        if (preg_match($this->pattern(), $this->normalizeUri($path), $matches) !== 1) {
            return [];
        }

        $parameters = [];
        foreach ($matches as $key => $value) {
            if (is_string($key)) {
                $parameters[$key] = $value;
            }
        }
        return array_merge($this->defaults, $parameters);
    }

    private function pattern(): string
    {
        if ($this->uri === '/') {
            return '#^/$#';
        }

        $pattern = '';
        foreach (explode('/', trim($this->uri, '/')) as $segment) {
            if (preg_match('/^\{([A-Za-z_][A-Za-z0-9_]*)\}$/', $segment, $matches) === 1) {
                $pattern .= '/(?P<' . $matches[1] . '>[^/]+)';
                continue;
            }
            $pattern .= '/' . preg_quote($segment, '#');
        }

        return '#^' . $pattern . '$#';
    }

    private function normalizeUri(string $uri): string
    {
        $uri = '/' . trim($uri, '/');
        return $uri === '//' ? '/' : $uri;
    }
}
