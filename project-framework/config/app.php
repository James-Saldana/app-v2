<?php

declare(strict_types=1);

use App\Framework\Env;
use App\Middlewares\CsrfMiddleware;
use App\Middlewares\StartSessionMiddleware;
use App\Models\User;

return [
    'name' => Env::get('APP_NAME', 'Project Framework'),
    'env' => Env::get('APP_ENV', 'production'),
    'debug' => Env::boolean('APP_DEBUG', false),
    'url' => Env::get('APP_URL', 'http://127.0.0.1:8000'),
    'key' => Env::get('APP_KEY', ''),
    'log_level' => Env::get('LOG_LEVEL', 'debug'),
    'auth_model' => User::class,
    'middleware' => [StartSessionMiddleware::class, CsrfMiddleware::class],
    'session' => [
        'name' => Env::get('SESSION_NAME', 'framework_session'),
        'lifetime' => (int) Env::get('SESSION_LIFETIME', 120),
        'secure' => Env::boolean('SESSION_SECURE_COOKIE', false),
        'http_only' => true,
        'same_site' => 'Lax',
    ],
];
