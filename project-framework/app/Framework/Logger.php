<?php

declare(strict_types=1);

namespace App\Framework;

use RuntimeException;

final class Logger
{
    public function __construct(private string $directory, private string $level = 'debug', private string $channel = 'app')
    {
    }

    public function debug(string $message, array $context = []): void
    {
        $this->log('debug', $message, $context);
    }

    public function info(string $message, array $context = []): void
    {
        $this->log('info', $message, $context);
    }

    public function notice(string $message, array $context = []): void
    {
        $this->log('notice', $message, $context);
    }

    public function warning(string $message, array $context = []): void
    {
        $this->log('warning', $message, $context);
    }

    public function error(string $message, array $context = []): void
    {
        $this->log('error', $message, $context);
    }

    public function critical(string $message, array $context = []): void
    {
        $this->log('critical', $message, $context);
    }

    public function alert(string $message, array $context = []): void
    {
        $this->log('alert', $message, $context);
    }

    public function emergency(string $message, array $context = []): void
    {
        $this->log('emergency', $message, $context);
    }

    public function log(string $level, string $message, array $context = []): void
    {
        $levels = ['debug', 'info', 'notice', 'warning', 'error', 'critical', 'alert', 'emergency'];
        switch ($level) {
            case 'debug':
            case 'info':
            case 'notice':
            case 'warning':
            case 'error':
            case 'critical':
            case 'alert':
            case 'emergency':
                break;
            default:
                throw new RuntimeException('Unknown log level [' . $level . '].');
        }

        $current = array_search($level, $levels, true);
        $minimum = array_search($this->level, $levels, true);
        if ($current === false || $minimum === false) {
            throw new RuntimeException('Unknown minimum log level [' . $this->level . '].');
        }
        if ($current < $minimum) {
            return;
        }

        $message = $this->interpolate($message, $context);
        $line = sprintf('[%s] %s.%s: %s %s', date('c'), $this->channel, $level, $message, $this->encodeContext($context));
        if (!is_dir($this->directory) && !mkdir($this->directory, 0775, true) && !is_dir($this->directory)) {
            throw new RuntimeException('Unable to create log directory [' . $this->directory . '].');
        }

        $written = file_put_contents($this->directory . DIRECTORY_SEPARATOR . $this->channel . '.log', $line . PHP_EOL, FILE_APPEND | LOCK_EX);
        if ($written === false) {
            throw new RuntimeException('Unable to write log file.');
        }
    }

    private function interpolate(string $message, array $context): string
    {
        $replace = [];
        foreach ($context as $key => $value) {
            if (is_scalar($value) || $value === null) {
                $replace['{' . $key . '}'] = (string) $value;
            }
        }

        return str_replace(array_keys($replace), array_values($replace), $message);
    }

    private function encodeContext(array $context): string
    {
        if ($context === []) {
            return '';
        }

        $encoded = json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return $encoded === false ? '' : $encoded;
    }
}
