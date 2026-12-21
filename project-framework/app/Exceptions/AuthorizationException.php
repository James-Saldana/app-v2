<?php

declare(strict_types=1);

namespace App\Exceptions;

use Throwable;

final class AuthorizationException extends HttpException
{
    public function __construct(string $message = 'This action is unauthorized.', ?Throwable $previous = null)
    {
        parent::__construct(403, $message, $previous);
    }
}
