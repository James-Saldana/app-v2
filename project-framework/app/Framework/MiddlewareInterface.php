<?php

declare(strict_types=1);

namespace App\Framework;

interface MiddlewareInterface
{
    public function handle(Request $request, callable $next): Response;
}
