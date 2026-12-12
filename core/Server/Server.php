<?php

namespace Core\Server;

use Core\Container\Container;
use Core\Logging\Logger;
use Core\Server\Routing\Router;
use Core\Server\Routing\RouteCache;
use Core\Server\Routing\RouteScanner;
use Throwable;

class Server
{
    private Router $router;
    private Container $container;

    public function __construct()
    {
        Logger::initialize();

        $this->container = new Container();

        $this->router = new Router($this->container);
    }

    public function run(): void
    {
        Logger::info('MOUJ Framework handling HTTP request');

        try {
            $root = dirname(__DIR__, 2);

            // Discover and register services.
            $this->container->registerServices(
                $root . '/app/Services',
                'App\\Services'
            );

            Logger::debug('Service discovery completed');

            // Load compiled routes from cache.
            $routeCache = new RouteCache(
                $root . '/storage/cache/routes.json'
            );

            $routes = $routeCache->loadOrCompile(
                $root . '/app/Controllers',
                'App\\Controllers',
                new RouteScanner()
            );

            $this->router->setRoutes($routes);

            // Log route cache status.
            Logger::debug(
                $routeCache->wasCacheHit()
                    ? 'Route cache HIT'
                    : 'Route cache MISS - rebuilt',
                ['count' => count($routes)]
            );

            // Dispatch HTTP request.
            $this->router->dispatch();

        } catch (Throwable $exception) {

            Logger::error('MOUJ Server failed', [
                'exception' => get_class($exception),
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine()
            ]);

            http_response_code(500);

            echo 'MOUJ Internal Server Error';
        }
    }
}
