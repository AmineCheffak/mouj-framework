<?php

namespace Core\Logging;

use Core\Database\Config;

class Logger
{
    private static ?LogWriter $writer = null;
    private static bool $initialized = false;

    private function __construct() {}

    public static function initialize(): void
    {
        if (self::$initialized) {
            return;
        }

        $root = dirname(__DIR__, 2);

        Config::load($root . '/.env');

        $level = strtoupper(
            Config::get(
                'MOUJ_LOG_LEVEL',
                Config::get('ASTRIX_LOG_LEVEL', 'DEBUG')
            )
        );

        $output = strtolower(
            Config::get(
                'MOUJ_LOG_OUTPUT',
                Config::get('ASTRIX_LOG_OUTPUT', 'console')
            )
        );

        $logPath = Config::get(
            'MOUJ_LOG_PATH',
            Config::get('ASTRIX_LOG_PATH', 'storage/logs/mouj.log')
        );

        $logFile = str_starts_with($logPath, '/')
            ? $logPath
            : $root . '/' . $logPath;

        $colorsEnabled = LogWriter::detectColors();

        self::$writer = new LogWriter($level, $output, $logFile, $colorsEnabled);
        self::$initialized = true;
    }

    private static function ensureInitialized(): void
    {
        if (!self::$initialized) {
            self::initialize();
        }
    }

    public static function debug(
        string $message,
        array $context = []
    ): void {
        self::log('DEBUG', 'MOUJ SERVER', $message, $context);
    }

    public static function info(
        string $message,
        array $context = []
    ): void {
        self::log('INFO', 'MOUJ SERVER', $message, $context);
    }

    public static function warning(
        string $message,
        array $context = []
    ): void {
        self::log('WARNING', 'MOUJ SERVER', $message, $context);
    }

    public static function error(
        string $message,
        array $context = []
    ): void {
        self::log('ERROR', 'MOUJ SERVER', $message, $context);
    }

    /**
     * General logger for MOUJ modules.
     */
    public static function log(
        string $level,
        string $module,
        string $message,
        array $context = []
    ): void {
        self::ensureInitialized();

        $level = strtoupper($level);

        if (!isset(self::$writer) || !self::$writer->isLevelEnabled($level)) {
            return;
        }

        $timestamp = date('Y-m-d H:i:s');

        $line = "[MOUJ::{$timestamp}] [{$level}] [{$module}] {$message}";

        if (!empty($context)) {
            $json = json_encode(
                $context,
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            );

            $line .= ' | ' . ($json ?: '{}');
        }

        self::$writer->write($line, $level, $module);
    }

    /**
     * SQL logger.
     */
    public static function sql(
        string $module,
        string $query
    ): void {
        self::ensureInitialized();

        if (!isset(self::$writer) || !self::$writer->isLevelEnabled('DEBUG')) {
            return;
        }

        $timestamp = date('Y-m-d H:i:s');

        $line = "[MOUJ::{$timestamp}] [SQL] [{$module}]\n{$query}";

        self::$writer->write($line, 'SQL', $module);
    }
}