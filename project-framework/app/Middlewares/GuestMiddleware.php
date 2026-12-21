<?php

declare(strict_types=1);

namespace App\Middlewares;

use App\Framework\AuthManager;
use App\Framework\MiddlewareInterface;
use App\Framework\Request;
use App\Framework\Response;

final class GuestMiddleware implements MiddlewareInterface
{
    public function __construct(private AuthManager $auth)
    {
    }

    public function handle(Request $request, callable $next): Response
    {
        if ($this->auth->check()) {
            return Response::redirect('/dashboard');
        }

        return $next($request);
    }
}
