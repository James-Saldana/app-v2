<?php

declare(strict_types=1);

namespace App\Exceptions;

use Throwable;

final class ValidationException extends HttpException
{
    public function __construct(private array $errors, string $message = 'The given data was invalid.', ?Throwable $previous = null)
    {
        parent::__construct(422, $message, $previous);
    }

    public function getErrors(): array
    {
        return $this->errors;
    }
}
