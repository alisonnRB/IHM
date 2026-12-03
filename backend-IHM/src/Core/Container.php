<?php

declare(strict_types=1);

namespace App\Core;

use Closure;
use ReflectionClass;
use ReflectionNamedType;
use RuntimeException;

/**
 * Container de injeção de dependências com autowiring por reflexão.
 * Cada classe é instanciada uma única vez (singleton por requisição/processo).
 */
final class Container
{
    /** @var array<class-string, object> */
    private array $instances = [];

    /** @var array<class-string, Closure(self): object> */
    private array $factories = [];

    /**
     * @template T of object
     * @param class-string<T> $id
     * @param Closure(self): T $factory
     */
    public function bind(string $id, Closure $factory): void
    {
        $this->factories[$id] = $factory;
    }

    /**
     * @template T of object
     * @param class-string<T> $id
     * @return T
     */
    public function get(string $id): object
    {
        if (isset($this->instances[$id])) {
            return $this->instances[$id];
        }

        $instance = isset($this->factories[$id]) ? ($this->factories[$id])($this) : $this->build($id);

        return $this->instances[$id] = $instance;
    }

    /** @param class-string $id */
    private function build(string $id): object
    {
        $reflection = new ReflectionClass($id);
        if (!$reflection->isInstantiable()) {
            throw new RuntimeException("Não é possível instanciar {$id}");
        }

        $constructor = $reflection->getConstructor();
        if ($constructor === null) {
            return new $id();
        }

        $args = [];
        foreach ($constructor->getParameters() as $param) {
            $type = $param->getType();
            if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
                $args[] = $this->get($type->getName());
            } elseif ($param->isDefaultValueAvailable()) {
                $args[] = $param->getDefaultValue();
            } else {
                throw new RuntimeException("Dependência não resolvível: {$id}::\${$param->getName()}");
            }
        }

        return $reflection->newInstanceArgs($args);
    }
}
