<?php

declare(strict_types=1);

namespace App\Framework;

use Closure;
use RuntimeException;

final class Pipeline
{
    private array $pipes = [];
    private mixed $passable = null;

    public function __construct(private Container $container)
    {
    }

    public function send(mixed $passable): self
    {
        $this->passable = $passable;
        return $this;
    }

    public function through(array $pipes): self
    {
        $this->pipes = $pipes;
        return $this;
    }

    public function then(callable $destination): mixed
    {
        $next = $destination;
        foreach (array_reverse($this->pipes) as $pipe) {
            $next = function (mixed $passable) use ($pipe, $next): mixed {
                return $this->carry($passable, $next, $pipe);
            };
        }

        return $next($this->passable);
    }

    private function carry(mixed $passable, callable $next, mixed $pipe): mixed
    {
        if (is_string($pipe)) {
            $pipe = $this->container->make($pipe);
        }
        if (is_array($pipe)) {
            return $pipe[0]->{$pipe[1]}($passable, $next);
        }
        if ($pipe instanceof Closure || is_callable($pipe)) {
            return $pipe($passable, $next);
        }
        if (is_object($pipe) && method_exists($pipe, 'handle')) {
            return $pipe->handle($passable, $next);
        }

        throw new RuntimeException('Invalid pipeline middleware.');
    }
}
