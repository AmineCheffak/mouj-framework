#!/usr/bin/env php
<?php

putenv('FORCE_COLOR=1');

$frameworkRoot = dirname(__DIR__);

const MOUJ_VERSION = '1.0.0';

const RESET   = "\033[0m";
const CYAN    = "\033[36m";
const GREEN   = "\033[32m";
const YELLOW  = "\033[33m";
const RED     = "\033[31m";
const MAGENTA = "\033[35m";
const GRAY    = "\033[90m";

function info(string $message): void
{
    echo GREEN . '[INFO] ' . RESET . $message . PHP_EOL;
}

function success(string $message): void
{
    echo GREEN . '[SUCCESS] ' . RESET . $message . PHP_EOL;
}

function error(string $message): void
{
    echo RED . '[ERROR] ' . RESET . $message . PHP_EOL;
}

/**
 * Display MOUJ banner.
 */
function banner(): void
{
    echo CYAN . <<<'BANNER'

    ███╗   ███╗ ██████╗ ██╗   ██╗     ██╗
    ████╗ ████║██╔═══██╗██║   ██║     ██║
    ██╔████╔██║██║   ██║██║   ██║     ██║
    ██║╚██╔╝██║██║   ██║██║   ██║██   ██║
    ██║ ╚═╝ ██║╚██████╔╝╚██████╔╝╚█████╔╝
    ╚═╝     ╚═╝ ╚═════╝  ╚═════╝  ╚════╝

    BANNER;

    echo YELLOW . "                  MOUJ FRAMEWORK\n";
    echo "                      Version " . MOUJ_VERSION . "\n\n" . RESET;
}

/**
 * Recursively copy a directory.
 */
function copyDirectory(string $source, string $destination): void
{
    if (!is_dir($source)) {
        throw new RuntimeException(
            "Source directory not found: {$source}"
        );
    }

    if (!is_dir($destination)) {
        mkdir($destination, 0775, true);
    }

    $items = scandir($source);

    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }

        $sourcePath = $source . '/' . $item;
        $destinationPath = $destination . '/' . $item;

        if (is_link($sourcePath)) {
            continue;
        }

        if (is_dir($sourcePath)) {
            copyDirectory($sourcePath, $destinationPath);
        } else {
            if (!copy($sourcePath, $destinationPath)) {
                throw new RuntimeException(
                    "Cannot copy: {$sourcePath}"
                );
            }
        }
    }
}

/**
 * Check if current directory is a MOUJ project.
 */
function isMoujProject(string $directory): bool
{
    return
        is_file($directory . '/composer.json') &&
        is_file($directory . '/public/index.php') &&
        is_dir($directory . '/core') &&
        is_dir($directory . '/app');
}

/**
 * Create a new MOUJ project.
 */
function createProject(string $name, string $frameworkRoot): void
{
    if (!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_-]*$/', $name)) {
        error('Invalid project name.');
        exit(1);
    }

    $target = getcwd() . '/' . $name;

    if (file_exists($target)) {
        error("Directory already exists: {$name}");
        exit(1);
    }

    banner();

    info("Creating MOUJ project: {$name}");

    try {
        mkdir($target, 0775, true);

        foreach (['app', 'core', 'public'] as $directory) {
            copyDirectory(
                $frameworkRoot . '/' . $directory,
                $target . '/' . $directory
            );

            info("Copying {$directory}");
        }

        // Create project bin directory.
        mkdir($target . '/bin', 0775, true);

        copy(
            $frameworkRoot . '/bin/bootstrap.php',
            $target . '/bin/bootstrap.php'
        );

        // Create storage directories.
        mkdir($target . '/storage/logs', 0775, true);
        mkdir($target . '/storage/cache', 0775, true);

        // Create Composer configuration.
        $composer = [
            'name' => 'mouj/' . strtolower($name),
            'description' => 'An application built with MOUJ Framework',
            'type' => 'project',
            'require' => [
                'php' => '^8.2',
                'ext-pdo' => '*',
                'ext-pdo_mysql' => '*'
            ],
            'autoload' => [
                'psr-4' => [
                    'Core\\' => 'core/',
                    'App\\' => 'app/'
                ]
            ]
        ];

        file_put_contents(
            $target . '/composer.json',
            json_encode(
                $composer,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
            ) . PHP_EOL
        );

        // Create environment configuration.
        $env = <<<'ENV'
APP_NAME=MOUJ
APP_ENV=development

MOUJ_DB_CONNECTION=mysql
MOUJ_DB_HOST=127.0.0.1
MOUJ_DB_PORT=3306
MOUJ_DB_DATABASE=
MOUJ_DB_USERNAME=
MOUJ_DB_PASSWORD=
MOUJ_DB_CHARSET=utf8mb4

MOUJ_ORM_DDL_AUTO=update
MOUJ_ORM_SHOW_SQL=true
MOUJ_ORM_FORMAT_SQL=true

MOUJ_LOG_LEVEL=DEBUG
MOUJ_LOG_OUTPUT=console
MOUJ_LOG_PATH=storage/logs/mouj.log
ENV;

        file_put_contents($target . '/.env', $env . PHP_EOL);
        file_put_contents($target . '/.env.example', $env . PHP_EOL);

        file_put_contents(
            $target . '/.gitignore',
            ".env\n/vendor/\n/storage/logs/\n"
        );

        file_put_contents(
            $target . '/README.md',
            "# {$name}\n\n"
            . "Application built with MOUJ Framework.\n\n"
            . "Start development server:\n\n"
            . "```bash\nmouj run dev\n```\n"
        );

        success("Project {$name} created successfully.");

        // Install Composer dependencies.
        info('Installing Composer dependencies...');

        $composerCommand = 'cd ' . escapeshellarg($target)
            . ' && composer install --no-interaction 2>&1';

        exec($composerCommand, $output, $status);

        foreach ($output as $line) {
            echo $line . PHP_EOL;
        }

        if ($status !== 0) {
            error(
                'Composer installation failed. Run composer install manually.'
            );
        } else {
            success('Composer dependencies installed.');
        }

        echo PHP_EOL;

        info('Next steps:');

        echo "  cd {$name}\n";
        echo "  mouj run dev\n\n";

    } catch (Throwable $exception) {
        error($exception->getMessage());
        exit(1);
    }
}

/**
 * Run development server.
 */
function runDevelopmentServer(array $args): void
{
    $projectRoot = getcwd();

    if (!isMoujProject($projectRoot)) {
        error('No MOUJ project found in the current directory.');
        exit(1);
    }

    $environment = $args[1] ?? 'dev';

    if ($environment !== 'dev') {
        error("Unsupported environment: {$environment}");
        exit(1);
    }

    $host = '127.0.0.1';
    $port = 8080;

    foreach ($args as $arg) {
        if (preg_match('/^--port=(\d+)$/', $arg, $matches)) {
            $port = (int) $matches[1];
        }

        if (preg_match('/^--host=(.+)$/', $arg, $matches)) {
            $host = $matches[1];
        }
    }

    if ($port < 1 || $port > 65535) {
        error('Invalid port. Allowed range: 1-65535.');
        exit(1);
    }

    if (!is_file($projectRoot . '/bin/bootstrap.php')) {
        error('MOUJ bootstrap file not found.');
        exit(1);
    }

    banner();

    // Bootstrap before starting HTTP server.
    info('Bootstrapping MOUJ application...');

    passthru(
        escapeshellarg(PHP_BINARY)
        . ' ' . escapeshellarg($projectRoot . '/bin/bootstrap.php'),
        $bootstrapStatus
    );

    if ($bootstrapStatus !== 0) {
        error('Application bootstrap failed. Server was not started.');
        exit($bootstrapStatus);
    }

    echo PHP_EOL;

    success('Application bootstrap completed.');

    info('Starting MOUJ development server...');
    info("Environment: {$environment}");
    info("Host: http://{$host}:{$port}");
    info('Press Ctrl+C to stop the server.');

    echo PHP_EOL;

    passthru(
        escapeshellarg(PHP_BINARY)
        . ' -S ' . escapeshellarg($host . ':' . $port)
        . ' -t public public/index.php',
        $status
    );

    exit($status);
}
/**
 * Execute Composer command.
 */
function composerAction(string $action, array $args): void
{
    if (!isMoujProject(getcwd())) {
        error('No MOUJ project found in the current directory.');
        exit(1);
    }

    $package = $args[1] ?? null;

    if (
        !$package ||
        !preg_match(
            '/^[a-zA-Z0-9_.-]+\/[a-zA-Z0-9_.-]+$/',
            $package
        )
    ) {
        error("Usage: mouj {$action} vendor/package");
        exit(1);
    }

    $composerAction = $action === 'install' ? 'require' : 'remove';

    passthru(
        'composer ' . $composerAction . ' ' . escapeshellarg($package),
        $status
    );

    exit($status);
}

/**
 * Display CLI help.
 */
function showHelp(): void
{
    banner();

    echo MAGENTA . "MOUJ CLI COMMANDS\n\n" . RESET;

    echo "  mouj new <name>              Create a new project\n";
    echo "  mouj run dev                 Start development server\n";
    echo "  mouj run dev --port=9000     Use a custom port\n";
    echo "  mouj run dev --host=0.0.0.0  Use a custom host\n";
    echo "  mouj install vendor/package  Install a Composer package\n";
    echo "  mouj remove vendor/package   Remove a Composer package\n";
    echo "  mouj --version               Display framework version\n";
    echo "  mouj help                    Display help\n\n";
}

// --------------------------------------------------
// Application Entry Point
// --------------------------------------------------

$args = array_slice($argv, 1);
$command = $args[0] ?? 'help';

try {
    switch ($command) {

        case 'new':
            $name = $args[1] ?? null;

            if (!$name) {
                error('Usage: mouj new <project-name>');
                exit(1);
            }

            createProject($name, $frameworkRoot);
            break;

        case 'run':
            runDevelopmentServer($args);
            break;

        case 'install':
            composerAction('install', $args);
            break;

        case 'remove':
            composerAction('remove', $args);
            break;

        case 'serve':
            runDevelopmentServer(['run', 'dev']);
            break;

        case '--version':
        case '-V':
            echo 'MOUJ Framework ' . MOUJ_VERSION . PHP_EOL;
            break;

        case 'help':
        case '--help':
        case '-h':
        case 'list':
            showHelp();
            break;

        default:
            error("Unknown command: {$command}");
            echo "Run 'mouj help' to see available commands.\n";
            exit(1);
    }

} catch (Throwable $exception) {
    error($exception->getMessage());
    exit(1);
}
