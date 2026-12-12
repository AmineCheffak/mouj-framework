<?php

namespace Core\Server\Routing;

use Core\Server\Attributes\Controller;
use Core\Server\Attributes\Route as RouteAttribute;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use FilesystemIterator;
use ReflectionClass;
use ReflectionAttribute;
use RuntimeException;
use Throwable;

class RouteScanner
{
    public function scan(
        string $directory,
        string $namespace
    ): array {
        if (!is_dir($directory)) {
            return [];
        }

        $routes = [];

        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(
                $directory,
                FilesystemIterator::SKIP_DOTS
            )
        );

        foreach ($files as $file) {
            if (
                !$file->isFile() ||
                $file->getExtension() !== 'php'
            ) {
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

                if (
                    empty($controllerAttributes) ||
                    !$reflection->isInstantiable()
                ) {
                    continue;
                }

                foreach ($reflection->getMethods() as $method) {
                    if (
                        !$method->isPublic() ||
                        $method->isStatic()
                    ) {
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

                        $routes[] = [
                            'method' => $httpMethod,
                            'path' => $route->path,
                            'pattern' => $this->compilePattern($route->path),
                            'controller' => $className,
                            'action' => $method->getName()
                        ];
                    }
                }

            } catch (Throwable $exception) {
                throw new RuntimeException(
                    "Failed to scan Controller: {$className} | " .
                    $exception->getMessage(),
                    0,
                    $exception
                );
            }
        }

        return $routes;
    }

    /**
     * Compile route path into a regular expression.
     */
    private function compilePattern(string $path): string
    {
        $segments = $path === '/'
            ? []
            : explode('/', trim($path, '/'));

        $parts = [];

        foreach ($segments as $segment) {
            if (preg_match(
                '/^\{([a-zA-Z_][a-zA-Z0-9_]*)\}$/',
                $segment
            )) {
                $parts[] = '([^/]+)';
            } else {
                $parts[] = preg_quote($segment, '#');
            }
        }

        return '#^/' . implode('/', $parts) . '/?$#';
    }
}
