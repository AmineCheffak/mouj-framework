<?php

namespace Core\Container;

use Core\Container\Attributes\DI;
use Core\Container\Attributes\Service;
use ReflectionClass;
use ReflectionNamedType;
use RuntimeException;

class Container
{
    private array $instances = [];
    private array $resolving = [];
    private array $services = [];
    private array $metadata = [];

    /**
     * Register classes marked with #[Service].
     */
    public function registerServices(
        string $directory,
        string $namespace
    ): void {
        if (!is_dir($directory)) {
            throw new RuntimeException(
                "Services directory not found: {$directory}"
            );
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(
                $directory,
                \FilesystemIterator::SKIP_DOTS
            )
        );

        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $relativePath = substr(
                $file->getPathname(),
                strlen(rtrim($directory, DIRECTORY_SEPARATOR)) + 1
            );

            $className = rtrim($namespace, '\\') . '\\' .
                str_replace(
                    [DIRECTORY_SEPARATOR, '.php'],
                    ['\\', ''],
                    $relativePath
                );

            if (!class_exists($className)) {
                continue;
            }

            $reflection = new ReflectionClass($className);

            if ($reflection->getAttributes(Service::class)) {
                $this->services[$className] = true;
            }
        }
    }

    /**
     * Resolve a class and return its instance.
     */
    public function get(string $class): object
    {
        // Only registered services are singletons.
        if (
            isset($this->services[$class]) &&
            isset($this->instances[$class])
        ) {
            return $this->instances[$class];
        }

        if (isset($this->resolving[$class])) {
            throw new RuntimeException(
                "Circular dependency detected: {$class}"
            );
        }

        if (!class_exists($class)) {
            throw new RuntimeException("Class not found: {$class}");
        }

        $this->resolving[$class] = true;

        try {
            $metadata = $this->getMetadata($class);

            if (!$metadata['instantiable']) {
                throw new RuntimeException(
                    "Class is not instantiable: {$class}"
                );
            }

            $dependencies = [];

            foreach ($metadata['constructor'] as $parameter) {
                $type = $parameter['type'];

                if ($type !== null && !$parameter['builtin']) {
                    $dependencies[] = $this->get($type);
                    continue;
                }

                if ($parameter['has_default']) {
                    $dependencies[] = $parameter['default'];
                    continue;
                }

                throw new RuntimeException(
                    "Cannot resolve constructor parameter: $" .
                    $parameter['name'] . " in {$class}"
                );
            }

            $reflection = $metadata['reflection'];

            $instance = $reflection->newInstanceArgs($dependencies);

            $this->injectProperties($instance, $metadata['properties']);

            if (isset($this->services[$class])) {
                $this->instances[$class] = $instance;
            }

            return $instance;

        } finally {
            unset($this->resolving[$class]);
        }
    }

    /**
     * Cache reflection metadata per class.
     */
    private function getMetadata(string $class): array
    {
        if (isset($this->metadata[$class])) {
            return $this->metadata[$class];
        }

        $reflection = new ReflectionClass($class);
        $constructor = $reflection->getConstructor();
        $constructorMetadata = [];

        if ($constructor !== null) {
            foreach ($constructor->getParameters() as $parameter) {
                $type = $parameter->getType();

                $constructorMetadata[] = [
                    'name' => $parameter->getName(),
                    'type' => $type instanceof ReflectionNamedType
                        ? $type->getName()
                        : null,
                    'builtin' => $type instanceof ReflectionNamedType
                        ? $type->isBuiltin()
                        : false,
                    'has_default' => $parameter->isDefaultValueAvailable(),
                    'default' => $parameter->isDefaultValueAvailable()
                        ? $parameter->getDefaultValue()
                        : null,
                ];
            }
        }

        $properties = [];

        foreach ($reflection->getProperties() as $property) {
            if (!$property->getAttributes(DI::class)) {
                continue;
            }

            if ($property->isStatic()) {
                throw new RuntimeException(
                    "#[DI] cannot be used on static properties: " .
                    $property->getName()
                );
            }

            $type = $property->getType();

            if (
                !$type instanceof ReflectionNamedType ||
                $type->isBuiltin()
            ) {
                throw new RuntimeException(
                    "#[DI] requires a class type on property: " .
                    $property->getName()
                );
            }

            $properties[] = [
                'property' => $property,
                'type' => $type->getName(),
            ];
        }

        return $this->metadata[$class] = [
            'reflection' => $reflection,
            'instantiable' => $reflection->isInstantiable(),
            'constructor' => $constructorMetadata,
            'properties' => $properties,
        ];
    }

    /**
     * Inject properties marked with #[DI].
     */
    private function injectProperties(
        object $instance,
        array $properties
    ): void {
        foreach ($properties as $item) {
            $property = $item['property'];

            if ($property->isInitialized($instance)) {
                continue;
            }

            $dependency = $this->get($item['type']);

            $property->setValue($instance, $dependency);
        }
    }
}