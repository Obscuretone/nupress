<?php

declare(strict_types=1);

namespace NuPress\Lab;

use Closure;
use Psr\Container\ContainerInterface;
use Throwable;

final class Container implements ContainerInterface
{
    private array $instances = [];

    /** @param array<string, Closure> $factories */
    public function __construct(private array $factories)
    {
    }

    public function has(string $id): bool
    {
        return isset($this->factories[$id]);
    }

    public function get(string $id): mixed
    {
        if (array_key_exists($id, $this->instances)) {
            return $this->instances[$id];
        }

        if (!$this->has($id)) {
            throw new ServiceNotFoundException("Unknown service: $id");
        }

        try {
            return $this->instances[$id] = ($this->factories[$id])();
        } catch (Throwable $failure) {
            throw new ContainerException("Unable to create service: $id", 0, $failure);
        }
    }
}
