<?php

namespace Tests;

use PHPUnit\Framework\TestCase;
use Core\Database\Config;

class ConfigTest extends TestCase
{
    private string $testEnvDir;
    private string $projectEnvPath;

    protected function setUp(): void
    {
        $this->testEnvDir = sys_get_temp_dir() . '/mouj_config_test_' . uniqid();
        mkdir($this->testEnvDir, 0775, true);
        $this->projectEnvPath = __DIR__ . '/../.env';

        // Ensure clean Config state before each test
        Config::reset();
    }

    protected function tearDown(): void
    {
        if (is_dir($this->testEnvDir)) {
            $this->removeDirectory($this->testEnvDir);
        }
        Config::reset();
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            is_dir($path) ? $this->removeDirectory($path) : unlink($path);
        }
        rmdir($dir);
    }

    public function testResetClearsPreviouslyLoadedConfiguration(): void
    {
        // Create a temporary .env file
        $envFile = $this->testEnvDir . '/.env';
        file_put_contents($envFile, "TEST_KEY=test_value\nANOTHER_KEY=another_value\n");

        // Load the config
        Config::load($envFile);

        // Verify config was loaded
        $this->assertEquals('test_value', Config::get('TEST_KEY'));
        $this->assertEquals('another_value', Config::get('ANOTHER_KEY'));

        // Reset
        Config::reset();

        // Verify config is cleared
        $this->assertNull(Config::get('TEST_KEY'));
        $this->assertNull(Config::get('ANOTHER_KEY'));
    }

    public function testResetAllowsLoadingAnotherTemporaryEnvFile(): void
    {
        // Create first .env file
        $envFile1 = $this->testEnvDir . '/.env1';
        file_put_contents($envFile1, "FIRST_KEY=first_value\n");

        Config::load($envFile1);
        $this->assertEquals('first_value', Config::get('FIRST_KEY'));

        // Reset and load second .env file
        Config::reset();

        $envFile2 = $this->testEnvDir . '/.env2';
        file_put_contents($envFile2, "SECOND_KEY=second_value\n");

        Config::load($envFile2);

        // First key should be gone
        $this->assertNull(Config::get('FIRST_KEY'));
        // Second key should be available
        $this->assertEquals('second_value', Config::get('SECOND_KEY'));
    }

    public function testGetReturnsDefaultAfterReset(): void
    {
        $envFile = $this->testEnvDir . '/.env';
        file_put_contents($envFile, "SOME_KEY=some_value\n");

        Config::load($envFile);
        $this->assertEquals('some_value', Config::get('SOME_KEY'));
        $this->assertEquals('default_value', Config::get('NON_EXISTENT', 'default_value'));

        Config::reset();

        // Should return default for all keys
        $this->assertEquals('default_value', Config::get('SOME_KEY', 'default_value'));
        $this->assertEquals('another_default', Config::get('NON_EXISTENT', 'another_default'));
        $this->assertNull(Config::get('SOME_KEY'));
    }

    public function testLoadRemainsIdempotentWithoutReset(): void
    {
        $envFile = $this->testEnvDir . '/.env';
        file_put_contents($envFile, "KEY1=value1\nKEY2=value2\n");

        Config::load($envFile);
        Config::load($envFile); // Second load should be no-op
        Config::load($envFile); // Third load should be no-op

        $this->assertEquals('value1', Config::get('KEY1'));
        $this->assertEquals('value2', Config::get('KEY2'));

        // Try to load again with a modified file (should not affect)
        file_put_contents($envFile, "KEY1=modified\nKEY3=value3\n");
        Config::load($envFile);

        // Should still have original values
        $this->assertEquals('value1', Config::get('KEY1'));
        $this->assertEquals('value2', Config::get('KEY2'));
        $this->assertNull(Config::get('KEY3'));
    }

    public function testResetDoesNotModifyActualProjectEnv(): void
    {
        // Verify the real project .env exists and has content
        $this->assertFileExists($this->projectEnvPath);
        $originalContent = file_get_contents($this->projectEnvPath);
        $this->assertNotEmpty($originalContent);

        // Create a temp .env with different content
        $envFile = $this->testEnvDir . '/.env';
        file_put_contents($envFile, "TEMP_KEY=temp_value\n");

        // Load temp config
        Config::load($envFile);
        $this->assertEquals('temp_value', Config::get('TEMP_KEY'));

        // Reset
        Config::reset();

        // Verify project .env is unchanged
        $contentAfterReset = file_get_contents($this->projectEnvPath);
        $this->assertEquals($originalContent, $contentAfterReset);

        // Verify temp key is cleared
        $this->assertNull(Config::get('TEMP_KEY'));
    }

    public function testMultipleResetsInSequence(): void
    {
        $envFile1 = $this->testEnvDir . '/.env1';
        file_put_contents($envFile1, "KEY_A=value_a\n");

        $envFile2 = $this->testEnvDir . '/.env2';
        file_put_contents($envFile2, "KEY_B=value_b\n");

        // Load first, reset, load second, reset, load first again
        Config::load($envFile1);
        $this->assertEquals('value_a', Config::get('KEY_A'));

        Config::reset();
        $this->assertNull(Config::get('KEY_A'));

        Config::load($envFile2);
        $this->assertEquals('value_b', Config::get('KEY_B'));

        Config::reset();
        $this->assertNull(Config::get('KEY_B'));

        Config::load($envFile1);
        $this->assertEquals('value_a', Config::get('KEY_A'));
    }

    public function testResetWithEmptyConfig(): void
    {
        // Reset when nothing was loaded should not throw
        Config::reset();
        $this->assertNull(Config::get('ANY_KEY'));
    }
}