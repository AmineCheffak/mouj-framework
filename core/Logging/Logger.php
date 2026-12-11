<?php

namespace Core\Logging;

use Core\Database\Config;

class Logger
{
    private static string $level = 'DEBUG';
    private static string $output = 'console';
    private static string $logFile = '';
    private static bool $initialized = false;
    private static bool $colorsEnabled = false;

    private const LEVELS = [
        'DEBUG'   => 1,
        'INFO'    => 2,
        'WARNING' => 3,
        'ERROR'   => 4,
    ];

    private const COLORS = [
        'reset'   => "\033[0m",
        'bold'    => "\033[1m",
        'dim'     => "\033[2m",
        'gray'    => "\033[90m",
        'red'     => "\033[91m",
        'green'   => "\033[92m",
        'yellow'  => "\033[93m",
        'blue'    => "\033[94m",
        'magenta' => "\033[95m",
        'cyan'    => "\033[96m",
        'white'   => "\033[97m",
    ];

    private function __construct() {}

    public static function initialize(): void
    {
        if (self::$initialized) {
            return;
        }

        $root = dirname(__DIR__, 2);

        Config::load($root . '/.env');

        self::$level = strtoupper(
            Config::get(
                'MOUJ_LOG_LEVEL',
                Config::get('ASTRIX_LOG_LEVEL', 'DEBUG')
            )
        );

        if (!isset(self::LEVELS[self::$level])) {
            self::$level = 'DEBUG';
        }

        self::$output = strtolower(
            Config::get(
                'MOUJ_LOG_OUTPUT',
                Config::get('ASTRIX_LOG_OUTPUT', 'console')
            )
        );

        if (!in_array(self::$output, ['console', 'file', 'both'], true)) {
            self::$output = 'console';
        }

        $logPath = Config::get(
            'MOUJ_LOG_PATH',
            Config::get('ASTRIX_LOG_PATH', 'storage/logs/mouj.log')
        );

        self::$logFile = str_starts_with($logPath, '/')
            ? $logPath
            : $root . '/' . $logPath;

        self::$colorsEnabled = self::supportsColors();

        if (in_array(self::$output, ['file', 'both'], true)) {
            $directory = dirname(self::$logFile);

            if (!is_dir($directory)) {
                mkdir($directory, 0775, true);
            }
        }

        self::$initialized = true;
    }

    private static function supportsColors(): bool
    {
        if (getenv('NO_COLOR') !== false) {
            return false;
        }

        if (getenv('FORCE_COLOR') !== false) {
            return true;
        }

        if (!defined('STDERR')) {
            return false;
        }

        if (function_exists('stream_isatty')) {
            return @stream_isatty(STDERR);
        }

        if (function_exists('posix_isatty')) {
            return @posix_isatty(STDERR);
        }

        return false;
    }

    private static function isLevelEnabled(string $level): bool
    {
        return self::LEVELS[$level] >= self::LEVELS[self::$level];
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
        self::initialize();

        $level = strtoupper($level);

        if (!isset(self::LEVELS[$level])) {
            return;
        }

        if (!self::isLevelEnabled($level)) {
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

        self::write($line, $level, $module);
    }

    /**
     * SQL logger.
     */
    public static function sql(
        string $module,
        string $query
    ): void {
        self::initialize();

        if (!self::isLevelEnabled('DEBUG')) {
            return;
        }

        $timestamp = date('Y-m-d H:i:s');

        $line = "[MOUJ::{$timestamp}] [SQL] [{$module}]\n{$query}";

        self::write($line, 'SQL', $module);
    }

    /**
     * Write logs to configured destinations.
     */
    private static function write(
        string $line,
        string $level,
        string $module
    ): void {
        if (in_array(self::$output, ['file', 'both'], true)) {
            file_put_contents(
                self::$logFile,
                $line . PHP_EOL,
                FILE_APPEND | LOCK_EX
            );
        }

        if (in_array(self::$output, ['console', 'both'], true)) {
            $consoleLine = self::$colorsEnabled
                ? self::colorize($line, $level, $module)
                : $line;

            self::writeToConsole($consoleLine);
        }
    }

    /**
     * Apply ANSI colors to terminal output.
     */
    private static function colorize(
        string $line,
        string $level,
        string $module
    ): string {
        $timestampColor = self::COLORS['gray'];
        $brandColor = self::COLORS['bold'] . self::COLORS['cyan'];

        $levelColor = match ($level) {
            'DEBUG'   => self::COLORS['gray'],
            'INFO'    => self::COLORS['green'],
            'WARNING' => self::COLORS['yellow'],
            'ERROR'   => self::COLORS['red'],
            'SQL'     => self::COLORS['cyan'],
            default   => self::COLORS['white'],
        };

        $moduleColor = match (true) {
            str_contains($module, 'SERVER') => self::COLORS['blue'],
            str_contains($module, 'DATA')   => self::COLORS['magenta'],
            str_contains($module, 'ORM')    => self::COLORS['yellow'],
            default                         => self::COLORS['white'],
        };

        $reset = self::COLORS['reset'];

        $pattern = '/^(\[MOUJ::[^\]]+\]) (\[[^\]]+\]) (\[[^\]]+\])(.*)$/s';

        if (!preg_match($pattern, $line, $matches)) {
            return $line;
        }

        $timestamp = $timestampColor . $matches[1] . $reset;
        $brand = $brandColor . '[MOUJ]' . $reset;

        $coloredLevel = $levelColor . $matches[2] . $reset;
        $coloredModule = $moduleColor . $matches[3] . $reset;

        $message = $matches[4];

        if (str_contains($message, ' | ')) {
            [$mainMessage, $context] = explode(' | ', $message, 2);

            $message = $mainMessage
                . ' '
                . self::COLORS['dim']
                . '| ' . $context
                . $reset;
        }

        if ($level === 'SQL') {
            $message = self::COLORS['cyan'] . $message . $reset;
        }

        return "{$timestamp} {$brand} {$coloredLevel} {$coloredModule}{$message}";
    }

    /**
     * Write output to STDERR.
     */
    private static function writeToConsole(string $line): void
    {
        $stream = defined('STDERR')
            ? STDERR
            : fopen('php://stderr', 'w');

        if ($stream !== false) {
            fwrite($stream, $line . PHP_EOL);
        }
    }
}