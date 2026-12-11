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

    public function add(
        string $method,
        string $path,
        string $controller,
        string $action
    ): void {
        $this->routes[] = [
            'method' => strtoupper($method),
            'path' => $path,
            'controller' => $controller,
            'action' => $action
        ];

        Logger::debug('Route registered', [
            'method' => strtoupper($method),
            'path' => $path,
            'controller' => $controller,
            'action' => $action
        ]);
    }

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

                $segments = $route['path'] === '/'
                    ? []
                    : explode('/', trim($route['path'], '/'));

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

                $pattern = '#^/' . implode('/', $parts) . '/?$#';

                if (!preg_match($pattern, $uri, $matches)) {
                    continue;
                }

                array_shift($matches);

                Logger::debug('Route matched', [
                    'path' => $route['path'],
                    'action' => $route['action']
                ]);

                // Resolve Controller through ASTRIX Container.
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