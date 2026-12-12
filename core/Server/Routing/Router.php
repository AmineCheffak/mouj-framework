<?php

namespace Core\Server\Routing;

use Core\Container\Container;
use Core\Logging\Logger;
use Throwable;

class Router
{
    private array $routes = [];

    public function __construct(
        private Container $container
    ) {}

    /**
     * Load precompiled routes.
     */
    public function setRoutes(array $routes): void
    {
        $this->routes = $routes;

        Logger::debug('Compiled routes loaded', [
            'count' => count($routes)
        ]);
    }

    /**
     * Register a route manually.
     */
    public function add(
        string $method,
        string $path,
        string $controller,
        string $action
    ): void {
        $this->routes[] = [
            'method' => strtoupper($method),
            'path' => $path,
            'pattern' => $this->compilePattern($path),
            'controller' => $controller,
            'action' => $action
        ];
    }

    /**
     * Dispatch the current HTTP request.
     */
    public function dispatch(): void
    {
        $startTime = microtime(true);

        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

        $uri = parse_url(
            $_SERVER['REQUEST_URI'] ?? '/',
            PHP_URL_PATH
        ) ?: '/';

        $statusCode = 200;

        try {
            foreach ($this->routes as $route) {
                if ($route['method'] !== $method) {
                    continue;
                }

                if (!preg_match(
                    $route['pattern'],
                    $uri,
                    $matches
                )) {
                    continue;
                }

                array_shift($matches);

                Logger::debug('Route matched', [
                    'path' => $route['path'],
                    'action' => $route['action']
                ]);

                $controller = $this->container->get(
                    $route['controller']
                );

                $result = $controller->{$route['action']}(...$matches);

                $this->respond($result);

                return;
            }

            $statusCode = 404;
            http_response_code($statusCode);

            Logger::warning('Route not found', [
                'method' => $method,
                'uri' => $uri
            ]);

            echo '404 - Route Not Found';

        } catch (Throwable $exception) {
            $statusCode = 500;
            http_response_code($statusCode);

            Logger::error('Request execution failed', [
                'exception' => get_class($exception),
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine()
            ]);

            echo '500 - Internal Server Error';

        } finally {
            $duration = round(
                (microtime(true) - $startTime) * 1000,
                2
            );

            Logger::info('HTTP Request', [
                'method' => $method,
                'uri' => $uri,
                'status' => $statusCode,
                'duration_ms' => $duration,
                'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
            ]);
        }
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

    private function respond(mixed $result): void
    {
        if (is_array($result) || is_object($result)) {
            header('Content-Type: application/json; charset=utf-8');

            echo json_encode(
                $result,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            return;
        }

        header('Content-Type: text/plain; charset=utf-8');

        echo (string) $result;
    }
}
