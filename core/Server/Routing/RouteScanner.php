<?php

namespace Core\Server\Routing;

use Core\Server\Attributes\Controller;
use Core\Server\Attributes\Route as RouteAttribute;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use ReflectionAttribute;
use RuntimeException;
use Throwable;

class RouteScanner
{
    public function __construct(
        private Router $router
    ) {}

    public function scan(string $directory, string $namespace): void
    {
        if (!is_dir($directory)) {
            throw new RuntimeException(
                "Controllers directory not found: " . $directory
            );
        }

        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(
                $directory,
                RecursiveDirectoryIterator::SKIP_DOTS
            )
        );

        foreach ($files as $file) {

            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $relativePath = substr(
                $file->getPathname(),
                strlen(rtrim($directory, DIRECTORY_SEPARATOR)) + 1
            );

            $className = rtrim($namespace, '\\') . '\\' .
                str_replace(
                    DIRECTORY_SEPARATOR,
                    '\\',
                    substr($relativePath, 0, -4)
                );

            if (!class_exists($className)) {
                continue;
            }

            try {
                $reflection = new ReflectionClass($className);

                $controllerAttributes = $reflection->getAttributes(
                    Controller::class
                );

                if (empty($controllerAttributes)) {
                    continue;
                }

                if (!$reflection->isInstantiable()) {
                    continue;
                }

                foreach ($reflection->getMethods() as $method) {

                    if (!$method->isPublic() || $method->isStatic()) {
                        continue;
                    }

                    $attributes = $method->getAttributes(
                        RouteAttribute::class,
                        ReflectionAttribute::IS_INSTANCEOF
                    );

                    foreach ($attributes as $attribute) {

                        $route = $attribute->newInstance();

                        $httpMethod = strtoupper(
                            (new ReflectionClass(
                                $attribute->getName()
                            ))->getShortName()
                        );

                        $this->router->add(
                            $httpMethod,
                            $route->path,
                            $className,
                            $method->getName()
                        );
                    }
                }

            } catch (Throwable $exception) {
                throw new RuntimeException(
                    "Failed to scan Controller: " . $className .
                    " | " . $exception->getMessage(),
                    0,
                    $exception
                );
            }
        }
    }
}