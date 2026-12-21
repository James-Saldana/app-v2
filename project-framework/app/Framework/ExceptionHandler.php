<?php

declare(strict_types=1);

namespace App\Framework;

use App\Exceptions\HttpException;
use App\Exceptions\ValidationException;
use ErrorException;
use Throwable;

final class ExceptionHandler
{
    public function __construct(private Logger $logger, private bool $debug = false)
    {
    }

    public function register(): void
    {
        set_exception_handler(function (Throwable $exception): void {
            $this->toResponse($exception, false)->send();
        });
        set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
            if ((error_reporting() & $severity) === 0) {
                return false;
            }
            throw new ErrorException($message, 0, $severity, $file, $line);
        });
    }

    public function toResponse(Throwable $exception, bool $json = false): Response
    {
        $this->report($exception);
        $status = $exception instanceof HttpException ? $exception->getStatusCode() : 500;
        $headers = $exception instanceof HttpException ? $exception->getHeaders() : [];

        if ($exception instanceof ValidationException) {
            if ($json) {
                return Response::json(['message' => $exception->getMessage(), 'errors' => $exception->getErrors()], $status, $headers);
            }
            $message = $exception->getMessage();
        } elseif ($exception instanceof HttpException) {
            $message = $exception->getMessage();
        } else {
            $message = $this->debug ? $exception->getMessage() : 'Server Error';
        }

        if ($json) {
            $payload = ['message' => $message];
            if ($this->debug && !($exception instanceof HttpException)) {
                $payload['exception'] = $exception::class;
            }
            return Response::json($payload, $status, $headers);
        }

        $title = $status . ' ' . $message;
        $content = '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>' . View::e($title) . '</title></head><body><h1>' . View::e($title) . '</h1>';
        if ($this->debug && !($exception instanceof HttpException)) {
            $content .= '<p>' . View::e($exception::class) . '</p><pre>' . View::e($exception->getTraceAsString()) . '</pre>';
        }
        $content .= '</body></html>';
        $headers['Content-Type'] = 'text/html; charset=UTF-8';
        return new Response($content, $status, $headers);
    }

    private function report(Throwable $exception): void
    {
        $this->logger->error($exception->getMessage(), [
            'exception' => $exception::class,
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
        ]);
    }
}
