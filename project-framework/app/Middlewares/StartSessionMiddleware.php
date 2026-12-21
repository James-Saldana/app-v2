<?php

declare(strict_types=1);

namespace App\Middlewares;

use App\Framework\MiddlewareInterface;
use App\Framework\Request;
use App\Framework\Response;
use App\Framework\SessionManager;

final class StartSessionMiddleware implements MiddlewareInterface
{
    public function __construct(private SessionManager $session)
    {
    }

    public function handle(Request $request, callable $next): Response
    {
        $this->session->start();
        $request->setSessionManager($this->session);
        return $next($request);
    }
}
