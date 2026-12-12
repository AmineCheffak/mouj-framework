<?php

namespace Tests;

use PHPUnit\Framework\TestCase;
use Core\Server\Server;
use Core\Container\Container;
use Core\Database\Config;
use App\Controllers\WelcomeController;
use App\Services\WelcomeService;

class AutoloadTest extends TestCase
{
    public function testCoreClassLoading(): void
    {
        $this->assertTrue(class_exists(Server::class));
        $this->assertTrue(class_exists(Container::class));
        $this->assertTrue(class_exists(Config::class));
    }

    public function testAppClassLoading(): void
    {
        $this->assertTrue(class_exists(WelcomeController::class));
        $this->assertTrue(class_exists(WelcomeService::class));
    }

    public function testNamespaceToDirectoryMapping(): void
    {
        $loader = require __DIR__ . '/../vendor/autoload.php';

        $coreFile = $loader->findFile('Core\\Server\\Server');
        $this->assertNotFalse($coreFile);
        $this->assertStringContainsString('core/Server/Server.php', str_replace('\\', '/', $coreFile));

        $appFile = $loader->findFile('App\\Controllers\\WelcomeController');
        $this->assertNotFalse($appFile);
        $this->assertStringContainsString('app/Controllers/WelcomeController.php', str_replace('\\', '/', $appFile));
    }

    public function testMissingClassBehavior(): void
    {
        $this->assertFalse(class_exists('Core\\NonExistentClass'));
        $this->assertFalse(class_exists('App\\NonExistentClass'));
    }

    public function testCaseSensitiveClassAndFileNames(): void
    {
        // Linux filesystem is case-sensitive. Core\Server\Server should map to Server.php, not server.php.
        $loader = require __DIR__ . '/../vendor/autoload.php';
        $file = $loader->findFile('Core\\Server\\Server');
        $this->assertTrue(file_exists($file));
        $this->assertStringEndsWith('Server.php', $file);
    }

    public function testDuplicateClassLoadingPrevention(): void
    {
        // Loading a class twice should not trigger redeclaration errors
        $this->assertTrue(class_exists(WelcomeController::class));
        // Trigger explicit require or check class_exists
        $this->assertTrue(class_exists(WelcomeController::class));
    }

    public function testComposerAutoloadRegeneration(): void
    {
        // Run composer dump-autoload programmatically or verify it executes successfully
        exec('composer dump-autoload 2>&1', $output, $status);
        $this->assertSame(0, $status);
    }
}
