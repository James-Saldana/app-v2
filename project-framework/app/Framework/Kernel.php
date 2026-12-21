<?php

declare(strict_types=1);

namespace App\Framework;

use App\Exceptions\ValidationException;
use Throwable;

final class Kernel
{
    public function __construct(private Container $container, private Router $router, private array $middleware = [])
    {
    }

    public function handle(Request $request): Response
    {
        try {
            $matched = $this->router->match($request);
            $route = $matched['route'];
            $request->setRouteParameters($matched['parameters']);
            $middleware = array_merge($this->middleware, $route->middlewareValues());
            $pipeline = new Pipeline($this->container);
            $response = $pipeline->send($request)->through($middleware)->then(function (Request $request) use ($route): Response {
                return $this->dispatchRoute($route, $request);
            });
            return $response instanceof Response ? $response : new Response((string) $response);
        } catch (ValidationException $exception) {
            return $this->handleValidationException($request, $exception);
        } catch (Throwable $exception) {
            return $this->container->make(ExceptionHandler::class)->toResponse($exception, $request->wantsJson());
        }
    }

    public function router(): Router
    {
        return $this->router;
    }

    private function dispatchRoute(Route $route, Request $request): Response
    {
        $action = $route->action();
        if (is_string($action) && strpos($action, '@') !== false) {
            [$class, $method] = explode('@', $action, 2);
            $action = [$this->container->make($class), $method];
        }
        if (is_array($action) && isset($action[0]) && is_string($action[0])) {
            $action[0] = $this->container->make($action[0]);
        }

        $result = $this->container->call($action, ['request' => $request, 'route' => $route]);
        if ($result instanceof Response) {
            return $result;
        }
        if ($result === null) {
            return new Response('', 204);
        }
        if (is_string($result)) {
            return new Response($result);
        }
        return Response::json($result);
    }

    private function handleValidationException(Request $request, ValidationException $exception): Response
    {
        if ($request->wantsJson()) {
            return Response::json(['message' => $exception->getMessage(), 'errors' => $exception->getErrors()], 422);
        }

        $session = $this->container->make(SessionManager::class);
        $session->flash('errors', $exception->getErrors());
        $session->flashInput($request->except(['password', 'password_confirmation']));
        $target = '/';
        $referer = $request->header('Referer');
        if ($referer !== null) {
            $path = parse_url($referer, PHP_URL_PATH);
            if (is_string($path) && strpos($path, '/') === 0) {
                $target = $path;
            }
        }
        return Response::redirect($target);
    }
}
