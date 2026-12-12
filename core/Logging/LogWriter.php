<?php

namespace Core\Logging;

class LogWriter
{
    private string $level = 'DEBUG';
    private string $output = 'console';
    private string $logFile = '';
    private bool $colorsEnabled = false;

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

    public function __construct(
        string $level = 'DEBUG',
        string $output = 'console',
        string $logFile = '',
        bool $colorsEnabled = false
    ) {
        $this->level = strtoupper($level);
        $this->output = strtolower($output);
        $this->logFile = $logFile;
        $this->colorsEnabled = $colorsEnabled;

        if (!isset(self::LEVELS[$this->level])) {
            $this->level = 'DEBUG';
        }

        if (!in_array($this->output, ['console', 'file', 'both'], true)) {
            $this->output = 'console';
        }
    }

    public function write(string $line, string $level, string $module): void
    {
        if (in_array($this->output, ['file', 'both'], true)) {
            $this->writeToFile($line);
        }

        if (in_array($this->output, ['console', 'both'], true)) {
            $consoleLine = $this->colorsEnabled
                ? $this->colorize($line, $level, $module)
                : $line;

            $this->writeToConsole($consoleLine);
        }
    }

    public function isLevelEnabled(string $level): bool
    {
        return self::LEVELS[$level] >= self::LEVELS[$this->level];
    }

    public function getLevel(): string
    {
        return $this->level;
    }

    public function getOutput(): string
    {
        return $this->output;
    }

    public function getLogFile(): string
    {
        return $this->logFile;
    }

    private function writeToFile(string $line): void
    {
        $directory = dirname($this->logFile);

        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        file_put_contents(
            $this->logFile,
            $line . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
    }

    private function colorize(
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

    private function writeToConsole(string $line): void
    {
        $stream = defined('STDERR')
            ? STDERR
            : fopen('php://stderr', 'w');

        if ($stream !== false) {
            fwrite($stream, $line . PHP_EOL);
        }
    }

    public static function detectColors(): bool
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
}