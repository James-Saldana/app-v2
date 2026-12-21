<?php

declare(strict_types=1);

namespace App\Middlewares;

use App\Exceptions\HttpException;
use App\Framework\MiddlewareInterface;
use App\Framework\Request;
use App\Framework\Response;
use App\Framework\SessionManager;

final class CsrfMiddleware implements MiddlewareInterface
{
    public function __construct(private SessionManager $session)
    {
    }

    public function handle(Request $request, callable $next): Response
    {
        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $next($request);
        }

        $token = $request->input('_token', $request->header('X-CSRF-TOKEN', ''));
        if (!is_string($token) || !hash_equals($this->session->token(), $token)) {
            throw new HttpException(419, 'The CSRF token is invalid or has expired.');
        }

        return $next($request);
    }
}
