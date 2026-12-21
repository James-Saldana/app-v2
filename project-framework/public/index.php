<?php

declare(strict_types=1);

use App\Framework\Application;
use App\Framework\ExceptionHandler;
use App\Framework\Kernel;
use App\Framework\Request;
use App\Framework\Response;

$basePath = dirname(__DIR__);
spl_autoload_register(function (string $class) use ($basePath): void {
    $prefix = 'App\\';
    if (strpos($class, $prefix) !== 0) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $path = $basePath . '/app/' . str_replace('\\', DIRECTORY_SEPARATOR, $relative) . '.php';
    if (is_file($path)) {
        require $path;
    }
});

try {
    $app = Application::create($basePath);
    $request = Request::capture();
    $app->container()->instance(Request::class, $request);
    $app->make(ExceptionHandler::class)->register();
    $response = $app->make(Kernel::class)->handle($request);
} catch (Throwable $exception) {
    if (isset($app)) {
        $response = $app->make(ExceptionHandler::class)->toResponse($exception, false);
    } else {
        $response = new Response('Server Error', 500, ['Content-Type' => 'text/html; charset=UTF-8']);
    }
}

$response->send();
