<?php

namespace Tests;

use PHPUnit\Framework\TestCase;
use Core\Logging\Logger;
use Core\Logging\LogWriter;
use Core\Database\Config;

class LoggerTest extends TestCase
{
    private string $testLogDir;
    private string $testLogFile;

    protected function setUp(): void
    {
        $this->testLogDir = sys_get_temp_dir() . '/mouj_test_logs_' . uniqid();
        $this->testLogFile = $this->testLogDir . '/test.log';
        mkdir($this->testLogDir, 0775, true);

        // Ensure clean state for each test
        $this->resetLoggerAndConfig();
    }

    protected function tearDown(): void
    {
        if (is_dir($this->testLogDir)) {
            $this->removeDirectory($this->testLogDir);
        }
    }

    /**
     * Reset Logger and Config static state to ensure test isolation.
     */
    private function resetLoggerAndConfig(): void
    {
        // Reset Logger static state
        $loggerReflection = new \ReflectionClass(Logger::class);
        $initializedProp = $loggerReflection->getProperty('initialized');
        $initializedProp->setValue(null, false);
        $writerProp = $loggerReflection->getProperty('writer');
        $writerProp->setValue(null, null);

        // Reset Config static state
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

    /**
     * Helper to create a temporary .env file and load it via Config for Logger initialization.
     */
    private function loadTestEnv(string $level = 'DEBUG', string $output = 'file'): void
    {
        // Reset Config state before loading new .env
        Config::reset();

        $envFile = $this->testLogDir . '/.env';
        file_put_contents($envFile, "MOUJ_LOG_LEVEL={$level}\nMOUJ_LOG_OUTPUT={$output}\nMOUJ_LOG_PATH={$this->testLogFile}\n");

        // Load test .env file directly
        Config::load($envFile);
    }

    public function testLoggerInitializeCreatesWriter(): void
    {
        // Create a temporary .env file for testing
        $this->loadTestEnv('DEBUG', 'file');

        // Test that initialize doesn't throw and creates a writer
        Logger::initialize();

        // Verify the logger is initialized by checking that we can log
        Logger::debug('Test message');

        $this->assertFileExists($this->testLogFile);
        $content = file_get_contents($this->testLogFile);
        $this->assertStringContainsString('Test message', $content);
        $this->assertStringContainsString('[DEBUG]', $content);
    }

    public function testLoggerInitializeMultipleTimes(): void
    {
        $this->loadTestEnv('DEBUG', 'file');

        Logger::initialize();
        Logger::initialize(); // Second call should not throw
        $this->assertTrue(true);
    }

    public function testDebugLogsMessage(): void
    {
        $writer = new LogWriter('DEBUG', 'file', $this->testLogFile);
        $writer->write('[MOUJ::2024-01-01 12:00:00] [DEBUG] [TEST] Test message', 'DEBUG', 'TEST');

        $this->assertFileExists($this->testLogFile);
        $content = file_get_contents($this->testLogFile);
        $this->assertStringContainsString('Test message', $content);
        $this->assertStringContainsString('[DEBUG]', $content);
    }

    public function testInfoLogsMessage(): void
    {
        $writer = new LogWriter('INFO', 'file', $this->testLogFile);
        $writer->write('[MOUJ::2024-01-01 12:00:00] [INFO] [TEST] Info message', 'INFO', 'TEST');

        $content = file_get_contents($this->testLogFile);
        $this->assertStringContainsString('Info message', $content);
    }

    public function testWarningLogsMessage(): void
    {
        $writer = new LogWriter('WARNING', 'file', $this->testLogFile);
        $writer->write('[MOUJ::2024-01-01 12:00:00] [WARNING] [TEST] Warning message', 'WARNING', 'TEST');

        $content = file_get_contents($this->testLogFile);
        $this->assertStringContainsString('Warning message', $content);
    }

    public function testErrorLogsMessage(): void
    {
        $writer = new LogWriter('ERROR', 'file', $this->testLogFile);
        $writer->write('[MOUJ::2024-01-01 12:00:00] [ERROR] [TEST] Error message', 'ERROR', 'TEST');

        $content = file_get_contents($this->testLogFile);
        $this->assertStringContainsString('Error message', $content);
    }

    public function testLogLevelFiltering(): void
    {
        // Writer with INFO level should not write DEBUG - caller must check isLevelEnabled()
        $writer = new LogWriter('INFO', 'file', $this->testLogFile);

        // Simulate how Logger uses it - check isLevelEnabled before write
        if ($writer->isLevelEnabled('DEBUG')) {
            $writer->write('[MOUJ::2024-01-01 12:00:00] [DEBUG] [TEST] Debug message', 'DEBUG', 'TEST');
        }
        if ($writer->isLevelEnabled('INFO')) {
            $writer->write('[MOUJ::2024-01-01 12:00:00] [INFO] [TEST] Info message', 'INFO', 'TEST');
        }

        $content = file_get_contents($this->testLogFile);
        $this->assertStringNotContainsString('Debug message', $content);
        $this->assertStringContainsString('Info message', $content);
    }

    public function testConsoleOutput(): void
    {
        $writer = new LogWriter('DEBUG', 'console', '');
        // Just verify it doesn't throw - console output is hard to capture in tests
        $writer->write('[MOUJ::2024-01-01 12:00:00] [DEBUG] [TEST] Console message', 'DEBUG', 'TEST');
        $this->assertTrue(true);
    }

    public function testBothOutputDestinations(): void
    {
        $writer = new LogWriter('DEBUG', 'both', $this->testLogFile);
        $writer->write('[MOUJ::2024-01-01 12:00:00] [DEBUG] [TEST] Both message', 'DEBUG', 'TEST');

        $content = file_get_contents($this->testLogFile);
        $this->assertStringContainsString('Both message', $content);
    }

    public function testSqlLogFormatting(): void
    {
        $writer = new LogWriter('DEBUG', 'file', $this->testLogFile);
        $query = "SELECT * FROM users WHERE id = 1";
        $writer->write("[MOUJ::2024-01-01 12:00:00] [SQL] [TEST]\n{$query}", 'SQL', 'TEST');

        $content = file_get_contents($this->testLogFile);
        $this->assertStringContainsString('SELECT * FROM users', $content);
        $this->assertStringContainsString('[SQL]', $content);
    }

    public function testStaticApiCompatibility(): void
    {
        // Verify all static methods exist with correct signatures
        $reflection = new \ReflectionClass(Logger::class);

        $this->assertTrue($reflection->hasMethod('initialize'));
        $this->assertTrue($reflection->hasMethod('debug'));
        $this->assertTrue($reflection->hasMethod('info'));
        $this->assertTrue($reflection->hasMethod('warning'));
        $this->assertTrue($reflection->hasMethod('error'));
        $this->assertTrue($reflection->hasMethod('log'));
        $this->assertTrue($reflection->hasMethod('sql'));

        $initializeMethod = $reflection->getMethod('initialize');
        $this->assertTrue($initializeMethod->isStatic());
        $this->assertTrue($initializeMethod->isPublic());

        $debugMethod = $reflection->getMethod('debug');
        $this->assertTrue($debugMethod->isStatic());
        $this->assertTrue($debugMethod->isPublic());
        $params = $debugMethod->getParameters();
        $this->assertCount(2, $params);
        $this->assertEquals('message', $params[0]->getName());
        $this->assertEquals('context', $params[1]->getName());
    }

    public function testLogWriterDetectColors(): void
    {
        // Just verify it returns a boolean
        $result = LogWriter::detectColors();
        $this->assertIsBool($result);
    }

    public function testLogWriterGetters(): void
    {
        $writer = new LogWriter('DEBUG', 'file', $this->testLogFile, true);

        $this->assertEquals('DEBUG', $writer->getLevel());
        $this->assertEquals('file', $writer->getOutput());
        $this->assertEquals($this->testLogFile, $writer->getLogFile());
    }

    public function testLogWriterInvalidLevelDefaultsToDebug(): void
    {
        $writer = new LogWriter('INVALID', 'file', $this->testLogFile);
        $this->assertEquals('DEBUG', $writer->getLevel());
    }

    public function testLogWriterInvalidOutputDefaultsToConsole(): void
    {
        $writer = new LogWriter('DEBUG', 'invalid', $this->testLogFile);
        $this->assertEquals('console', $writer->getOutput());
    }

    // ========================================
    // NEW INTEGRATION TESTS FOR REAL LOGGER API
    // ========================================

    /**
     * Test 1: DEBUG level allows all log levels
     */
    public function testLoggerDebugLevelAllowsAll(): void
    {
        $this->loadTestEnv('DEBUG', 'file');

        Logger::debug('Debug message');
        Logger::info('Info message');
        Logger::warning('Warning message');
        Logger::error('Error message');
        Logger::log('DEBUG', 'TEST_MODULE', 'Direct debug log');
        Logger::sql('TEST_MODULE', 'SELECT 1');

        $content = file_get_contents($this->testLogFile);

        $this->assertStringContainsString('Debug message', $content);
        $this->assertStringContainsString('Info message', $content);
        $this->assertStringContainsString('Warning message', $content);
        $this->assertStringContainsString('Error message', $content);
        $this->assertStringContainsString('Direct debug log', $content);
        $this->assertStringContainsString('SELECT 1', $content);
        $this->assertStringContainsString('[SQL]', $content);
    }

    /**
     * Test 2: INFO level blocks DEBUG but allows INFO, WARNING and ERROR
     */
    public function testLoggerInfoLevelBlocksDebug(): void
    {
        $this->loadTestEnv('INFO', 'file');

        Logger::debug('Debug message');
        Logger::info('Info message');
        Logger::warning('Warning message');
        Logger::error('Error message');
        Logger::log('DEBUG', 'TEST_MODULE', 'Direct debug log');
        Logger::log('INFO', 'TEST_MODULE', 'Direct info log');
        Logger::sql('TEST_MODULE', 'SELECT 1');

        $content = file_get_contents($this->testLogFile);

        $this->assertStringNotContainsString('Debug message', $content);
        $this->assertStringNotContainsString('Direct debug log', $content);
        $this->assertStringNotContainsString('SELECT 1', $content); // SQL follows DEBUG

        $this->assertStringContainsString('Info message', $content);
        $this->assertStringContainsString('Direct info log', $content);
        $this->assertStringContainsString('Warning message', $content);
        $this->assertStringContainsString('Error message', $content);
    }

    /**
     * Test 3: ERROR level blocks DEBUG, INFO and WARNING but allows ERROR
     */
    public function testLoggerErrorLevelBlocksLower(): void
    {
        $this->loadTestEnv('ERROR', 'file');

        Logger::debug('Debug message');
        Logger::info('Info message');
        Logger::warning('Warning message');
        Logger::error('Error message');
        Logger::log('DEBUG', 'TEST_MODULE', 'Direct debug log');
        Logger::log('INFO', 'TEST_MODULE', 'Direct info log');
        Logger::log('WARNING', 'TEST_MODULE', 'Direct warning log');
        Logger::log('ERROR', 'TEST_MODULE', 'Direct error log');
        Logger::sql('TEST_MODULE', 'SELECT 1');

        $content = file_get_contents($this->testLogFile);

        $this->assertStringNotContainsString('Debug message', $content);
        $this->assertStringNotContainsString('Info message', $content);
        $this->assertStringNotContainsString('Warning message', $content);
        $this->assertStringNotContainsString('Direct debug log', $content);
        $this->assertStringNotContainsString('Direct info log', $content);
        $this->assertStringNotContainsString('Direct warning log', $content);
        $this->assertStringNotContainsString('SELECT 1', $content); // SQL follows DEBUG

        $this->assertStringContainsString('Error message', $content);
        $this->assertStringContainsString('Direct error log', $content);
    }

    /**
     * Test 4: SQL logging follows DEBUG filtering
     */
    public function testLoggerSqlFollowsDebugFiltering(): void
    {
        // With DEBUG level - SQL should be logged
        $this->loadTestEnv('DEBUG', 'file');
        Logger::sql('DATABASE', 'SELECT * FROM users');
        $content = file_get_contents($this->testLogFile);
        $this->assertStringContainsString('SELECT * FROM users', $content);
        $this->assertStringContainsString('[SQL]', $content);

        // Reset for next test - use helper to ensure clean state
        $this->resetLoggerAndConfig();
        if (file_exists($this->testLogFile)) {
            unlink($this->testLogFile);
        }

        // With INFO level - SQL should NOT be logged (follows DEBUG)
        $this->loadTestEnv('INFO', 'file');
        Logger::sql('DATABASE', 'SELECT * FROM users');

        // File may not exist if nothing was written
        $content = file_exists($this->testLogFile) ? file_get_contents($this->testLogFile) : '';
        $this->assertStringNotContainsString('SELECT * FROM users', $content);
        $this->assertStringNotContainsString('[SQL]', $content);
    }

    /**
     * Test 5: Direct Logger::log() respects the configured level
     */
    public function testLoggerLogRespectsConfiguredLevel(): void
    {
        $this->loadTestEnv('WARNING', 'file');

        // These should be blocked (below WARNING)
        Logger::log('DEBUG', 'TEST', 'Debug via log');
        Logger::log('INFO', 'TEST', 'Info via log');

        // These should be allowed (WARNING and above)
        Logger::log('WARNING', 'TEST', 'Warning via log');
        Logger::log('ERROR', 'TEST', 'Error via log');

        $content = file_get_contents($this->testLogFile);

        $this->assertStringNotContainsString('Debug via log', $content);
        $this->assertStringNotContainsString('Info via log', $content);

        $this->assertStringContainsString('Warning via log', $content);
        $this->assertStringContainsString('Error via log', $content);
    }

    /**
     * Test 6: Logger methods with context parameter
     */
    public function testLoggerMethodsWithContext(): void
    {
        $this->loadTestEnv('DEBUG', 'file');

        Logger::debug('Debug with context', ['user_id' => 123, 'action' => 'login']);
        Logger::info('Info with context', ['key' => 'value']);
        Logger::warning('Warning with context', []);
        Logger::error('Error with context', ['error_code' => 500]);

        $content = file_get_contents($this->testLogFile);

        $this->assertStringContainsString('Debug with context', $content);
        $this->assertStringContainsString('"user_id":123', $content);
        $this->assertStringContainsString('"action":"login"', $content);

        $this->assertStringContainsString('Info with context', $content);
        $this->assertStringContainsString('"key":"value"', $content);

        $this->assertStringContainsString('Warning with context', $content);
        $this->assertStringContainsString('Error with context', $content);
        $this->assertStringContainsString('"error_code":500', $content);
    }

    /**
     * Test 7: Test isolation - each test starts with clean state
     */
    public function testLoggerIsolationBetweenTests(): void
    {
        // First, log something with DEBUG level
        $this->loadTestEnv('DEBUG', 'file');
        Logger::debug('First test message');
        $content1 = file_get_contents($this->testLogFile);
        $this->assertStringContainsString('First test message', $content1);

        // Simulate another test by resetting Logger state (as setUp would do)
        $this->resetLoggerAndConfig();

        // Now load a different config and log
        unlink($this->testLogFile);
        $this->loadTestEnv('ERROR', 'file');
        Logger::error('Second test message');
        $content2 = file_get_contents($this->testLogFile);

        // Should not contain first test's message
        $this->assertStringNotContainsString('First test message', $content2);
        $this->assertStringContainsString('Second test message', $content2);
    }

    /**
     * Test 8: Logger initialize respects .env configuration
     */
    public function testLoggerInitializeRespectsEnvConfig(): void
    {
        // Test with custom log level and output
        $this->loadTestEnv('WARNING', 'file');
        Logger::initialize();

        Logger::debug('Should not appear');
        Logger::warning('Should appear');

        $content = file_get_contents($this->testLogFile);
        $this->assertStringNotContainsString('Should not appear', $content);
        $this->assertStringContainsString('Should appear', $content);
    }

    /**
     * Test 9: Verify Logger::sql() uses DEBUG level check
     */
    public function testLoggerSqlUsesDebugCheck(): void
    {
        $this->loadTestEnv('INFO', 'file');
        Logger::initialize();

        Logger::sql('DATABASE', 'SELECT 1');

        $content = file_exists($this->testLogFile) ? file_get_contents($this->testLogFile) : '';
        $this->assertStringNotContainsString('SELECT 1', $content);

        // Reset and test with DEBUG
        $this->resetLoggerAndConfig();
        if (file_exists($this->testLogFile)) {
            unlink($this->testLogFile);
        }

        $this->loadTestEnv('DEBUG', 'file');
        Logger::initialize();

        Logger::sql('DATABASE', 'SELECT 2');

        $content = file_get_contents($this->testLogFile);
        $this->assertStringContainsString('SELECT 2', $content);
    }
}