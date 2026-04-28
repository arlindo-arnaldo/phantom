<?php

declare(strict_types=1);

namespace Phantom\Container;

use Closure;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionParameter;
use Phantom\Container\Exceptions\ContainerException;
use Phantom\Container\Exceptions\NotFoundException;

class Container
{
    private array $bindings  = [];
    private array $singletons = [];
    private array $instances  = [];

    private static ?self $instance = null;

    public static function getInstance(): static
    {
        if (static::$instance === null) {
            static::$instance = new static();
        }
        return static::$instance;
    }

    /**
     * Bind an abstract to a concrete implementation or factory.
     */
    public function bind(string $abstract, Closure|string $concrete): static
    {
        $this->bindings[$abstract] = $concrete;
        return $this;
    }

    /**
     * Bind as singleton — resolved once, cached forever.
     */
    public function singleton(string $abstract, Closure|string $concrete): static
    {
        $this->singletons[$abstract] = $concrete;
        return $this;
    }

    /**
     * Register an already-built instance.
     */
    public function instance(string $abstract, mixed $instance): static
    {
        $this->instances[$abstract] = $instance;
        return $this;
    }

    /**
     * Resolve a class or abstract out of the container.
     */
    public function make(string $abstract, array $parameters = []): mixed
    {
        // Already-built instance
        if (isset($this->instances[$abstract])) {
            return $this->instances[$abstract];
        }

        // Singleton (cached after first build)
        if (isset($this->singletons[$abstract])) {
            if (!isset($this->instances[$abstract])) {
                $this->instances[$abstract] = $this->build($this->singletons[$abstract], $parameters);
            }
            return $this->instances[$abstract];
        }

        // Regular binding
        if (isset($this->bindings[$abstract])) {
            return $this->build($this->bindings[$abstract], $parameters);
        }

        // Try to auto-wire the class directly
        return $this->build($abstract, $parameters);
    }

    /**
     * Build a concrete class, resolving its constructor dependencies.
     */
    private function build(Closure|string $concrete, array $parameters = []): mixed
    {
        if ($concrete instanceof Closure) {
            return $concrete($this, $parameters);
        }

        if (!class_exists($concrete)) {
            throw new NotFoundException("Class [{$concrete}] not found.");
        }

        $reflector = new ReflectionClass($concrete);

        if (!$reflector->isInstantiable()) {
            throw new ContainerException("Class [{$concrete}] is not instantiable.");
        }

        $constructor = $reflector->getConstructor();

        if ($constructor === null) {
            return new $concrete();
        }

        $dependencies = $this->resolveDependencies($constructor->getParameters(), $parameters);

        return $reflector->newInstanceArgs($dependencies);
    }

    /**
     * Resolve constructor parameters recursively.
     */
    private function resolveDependencies(array $reflectionParams, array $primitives = []): array
    {
        $resolved = [];

        foreach ($reflectionParams as $param) {
            /** @var ReflectionParameter $param */
            $type = $param->getType();

            // Primitive or untyped: look in manually provided $parameters first
            if (!$type instanceof ReflectionNamedType || $type->isBuiltin()) {
                $name = $param->getName();

                if (array_key_exists($name, $primitives)) {
                    $resolved[] = $primitives[$name];
                    continue;
                }

                if ($param->isDefaultValueAvailable()) {
                    $resolved[] = $param->getDefaultValue();
                    continue;
                }

                throw new ContainerException(
                    "Cannot resolve primitive parameter [{$name}]. Pass it explicitly."
                );
            }

            // Class/interface type — recurse into the container
            $resolved[] = $this->make($type->getName());
        }

        return $resolved;
    }

    /**
     * Shorthand: call any callable resolving its type-hinted arguments.
     */
    public function call(callable $callable, array $parameters = []): mixed
    {
        $reflection = is_array($callable)
            ? new \ReflectionMethod($callable[0], $callable[1])
            : new \ReflectionFunction($callable);

        $args = $this->resolveCallDependencies($reflection->getParameters(), $parameters);

        return $callable(...$args);
    }

    /**
     * Like resolveDependencies but also checks if a pre-built instance
     * matching the type is already in $parameters (e.g. a Request object).
     */
    private function resolveCallDependencies(array $reflectionParams, array $primitives = []): array
    {
        $resolved = [];

        foreach ($reflectionParams as $param) {
            /** @var ReflectionParameter $param */
            $type = $param->getType();
            $name = $param->getName();

            // 1. Named primitive already provided
            if (array_key_exists($name, $primitives)) {
                $resolved[] = $primitives[$name];
                continue;
            }

            // 2. Class type — check if a matching instance was passed in $primitives
            if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
                $typeName = $type->getName();

                // Look for a pre-built instance of this type in $primitives
                foreach ($primitives as $candidate) {
                    if (is_object($candidate) && ($candidate instanceof $typeName)) {
                        $resolved[] = $candidate;
                        continue 2;
                    }
                }

                // Otherwise resolve from container
                $resolved[] = $this->make($typeName);
                continue;
            }

            // 3. Primitive with no match
            if ($param->isDefaultValueAvailable()) {
                $resolved[] = $param->getDefaultValue();
                continue;
            }

            throw new ContainerException(
                "Cannot resolve primitive parameter [{$name}]. Pass it explicitly."
            );
        }

        return $resolved;
    }
}
