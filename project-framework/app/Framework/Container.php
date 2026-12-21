<?php

declare(strict_types=1);

namespace App\Framework;

use Closure;
use ReflectionClass;
use ReflectionFunction;
use ReflectionNamedType;
use RuntimeException;

final class Container
{
    private array $bindings = [];
    private array $instances = [];

    public function instance(string $abstract, mixed $instance): void
    {
        $this->instances[$abstract] = $instance;
        unset($this->bindings[$abstract]);
    }

    public function bind(string $abstract, callable|string $concrete): void
    {
        $this->bindings[$abstract] = ['concrete' => $concrete, 'shared' => false];
        unset($this->instances[$abstract]);
    }

    public function singleton(string $abstract, callable|string $concrete): void
    {
        $this->bindings[$abstract] = ['concrete' => $concrete, 'shared' => true];
        unset($this->instances[$abstract]);
    }

    public function make(string $abstract, array $parameters = []): mixed
    {
        if (array_key_exists($abstract, $this->instances) && $parameters === []) {
            return $this->instances[$abstract];
        }

        if (isset($this->bindings[$abstract])) {
            $binding = $this->bindings[$abstract];
            $concrete = $binding['concrete'];
            $instance = $concrete instanceof Closure ? $this->call($concrete) : $this->make($concrete, $parameters);
            if ($binding['shared']) {
                $this->instances[$abstract] = $instance;
            }
            return $instance;
        }

        return $this->resolve($abstract, $parameters);
    }

    public function call(callable $callable, array $parameters = []): mixed
    {
        if (is_array($callable)) {
            $reflection = new \ReflectionMethod($callable[0], $callable[1]);
            return $reflection->invokeArgs($callable[0], $this->resolveParameters($reflection, $parameters));
        }

        $reflection = new ReflectionFunction(Closure::fromCallable($callable));
        return $reflection->invokeArgs($this->resolveParameters($reflection, $parameters));
    }

    public function has(string $abstract): bool
    {
        return isset($this->instances[$abstract]) || isset($this->bindings[$abstract]) || class_exists($abstract);
    }

    private function resolve(string $abstract, array $parameters): mixed
    {
        if (!class_exists($abstract)) {
            throw new RuntimeException('Unable to resolve [' . $abstract . '].');
        }

        $reflection = new ReflectionClass($abstract);
        if (!$reflection->isInstantiable()) {
            throw new RuntimeException('Class [' . $abstract . '] is not instantiable.');
        }

        $constructor = $reflection->getConstructor();
        if ($constructor === null) {
            return $reflection->newInstance();
        }

        return $reflection->newInstanceArgs($this->resolveParameters($constructor, $parameters));
    }

    private function resolveParameters(\ReflectionFunctionAbstract $reflection, array $parameters): array
    {
        $dependencies = [];
        foreach ($reflection->getParameters() as $parameter) {
            $name = $parameter->getName();
            $type = $parameter->getType();
            if (array_key_exists($name, $parameters)) {
                $value = $parameters[$name];
                if ($type instanceof ReflectionNamedType && !$type->isBuiltin() && (!is_object($value) || !is_a($value, $type->getName()))) {
                    $dependencies[] = $this->make($type->getName());
                    continue;
                }
                $dependencies[] = $value;
                continue;
            }

            if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
                $dependencies[] = $this->make($type->getName());
                continue;
            }

            if ($parameter->isDefaultValueAvailable()) {
                $dependencies[] = $parameter->getDefaultValue();
                continue;
            }

            if ($parameter->allowsNull()) {
                $dependencies[] = null;
                continue;
            }

            throw new RuntimeException('Unable to resolve parameter [$' . $name . '] for ' . $reflection->getName() . '.');
        }

        return $dependencies;
    }
}
