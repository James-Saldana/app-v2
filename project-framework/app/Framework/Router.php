<?php

declare(strict_types=1);

namespace App\Framework;

use App\Exceptions\HttpException;

final class Router
{
    private array $routes = [];

    public function load(string $path): void
    {
        $router = $this;
        require $path;
    }

    public function add(string|array $methods, string $uri, mixed $action): Route
    {
        $route = new Route($methods, $uri, $action);
        $this->routes[] = $route;
        return $route;
    }

    public function get(string $uri, mixed $action): Route
    {
        return $this->add('GET', $uri, $action);
    }

    public function post(string $uri, mixed $action): Route
    {
        return $this->add('POST', $uri, $action);
    }

    public function put(string $uri, mixed $action): Route
    {
        return $this->add('PUT', $uri, $action);
    }

    public function patch(string $uri, mixed $action): Route
    {
        return $this->add('PATCH', $uri, $action);
    }

    public function delete(string $uri, mixed $action): Route
    {
        return $this->add('DELETE', $uri, $action);
    }

    public function any(string $uri, mixed $action): Route
    {
        return $this->add(['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'], $uri, $action);
    }

    public function match(Request $request): array
    {
        $methodNotAllowed = false;
        $allowedMethods = [];
        foreach ($this->routes as $route) {
            if (!$route->matchesPath($request->path())) {
                continue;
            }
            $allowedMethods = array_merge($allowedMethods, $route->methods());
            if (!$route->allowsMethod($request->method())) {
                $methodNotAllowed = true;
                continue;
            }

            return ['route' => $route, 'parameters' => $route->parameters($request->path())];
        }

        if ($methodNotAllowed) {
            throw new HttpException(405, 'Method Not Allowed', null, ['Allow' => implode(', ', array_unique($allowedMethods))]);
        }
        throw new HttpException(404, 'Page Not Found');
    }

    public function routes(): array
    {
        return $this->routes;
    }
}
