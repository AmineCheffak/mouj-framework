<?php

namespace Tests;

use PHPUnit\Framework\TestCase;
use App\Controllers\WelcomeController;
use App\Services\WelcomeService;
use Core\Server\Routing\RouteScanner;

class IntegrationTest extends TestCase
{
    public function testFullApplicationLoad(): void
    {
        // Test that all core and app classes can be loaded
        $this->assertTrue(class_exists(WelcomeController::class));
        $this->assertTrue(class_exists(WelcomeService::class));

        // Test that classes can be instantiated
        $container = new \Core\Container\Container();
        $controller = new WelcomeController();

        $this->assertInstanceOf(WelcomeController::class, $controller);

        // Test that route scanning works correctly
        $scanner = new RouteScanner();
        $routes = $scanner->scan(__DIR__ . '/../app/Controllers', 'App\\Controllers');

        $this->assertNotEmpty($routes, 'Route scanner should find routes');
        $this->assertCount(1, $routes, 'Should find exactly one route');

        $route = $routes[0];
        $this->assertEquals('GET', $route['method']);
        $this->assertEquals('/welcome', $route['path']);
        $this->assertEquals('App\Controllers\WelcomeController', $route['controller']);
        $this->assertEquals('getWelcome', $route['action']);
    }

    public function testComposerAutoloadAfterInstall(): void
    {
        // Verify that autoload works after composer install
        $loader = require __DIR__ . '/../vendor/autoload.php';

        // Check that Composer generated the autoload files
        $this->assertFileExists(__DIR__ . '/../vendor/autoload.php');
        $this->assertFileExists(__DIR__ . '/../vendor/composer/autoload_real.php');

        // Verify that PSR-4 mappings are correct
        $coreFile = $loader->findFile('Core\\Server\\Server');
        $this->assertNotFalse($coreFile);
        $this->assertStringContainsString('core/Server/Server.php', str_replace('\\', '/', $coreFile));

        $appFile = $loader->findFile('App\\Controllers\\WelcomeController');
        $this->assertNotFalse($appFile);
        $this->assertStringContainsString('app/Controllers/WelcomeController.php', str_replace('\\', '/', $appFile));
    }
}
