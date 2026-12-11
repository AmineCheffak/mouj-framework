<?php

namespace Core\Server;

use Core\Container\Container;
use Core\Logging\Logger;
use Core\Server\Routing\Router;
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

            Logger::info('Service discovery completed');

            // Discover controllers and register routes.
            $scanner = new RouteScanner($this->router);

            $scanner->scan(
                $root . '/app/Controllers',
                'App\\Controllers'
            );

            Logger::info('Route scanning completed');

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