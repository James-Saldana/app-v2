<?php

declare(strict_types=1);

namespace App\Framework;

use RuntimeException;
use Throwable;

final class View
{
    public function __construct(private string $viewsPath)
    {
    }

    public function render(string $view, array $data = []): string
    {
        $path = $this->path($view);
        if (!is_file($path)) {
            throw new RuntimeException('View [' . $view . '] does not exist.');
        }

        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require $path;
            return (string) ob_get_clean();
        } catch (Throwable $exception) {
            ob_end_clean();
            throw $exception;
        }
    }

    public function exists(string $view): bool
    {
        return is_file($this->path($view));
    }

    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function path(string $view): string
    {
        return rtrim($this->viewsPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('.', DIRECTORY_SEPARATOR, $view) . '.php';
    }
}
