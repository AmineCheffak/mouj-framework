<?php

namespace Core\Server\Routing;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use FilesystemIterator;
use RuntimeException;
use Throwable;

class RouteCache
{
    private const VERSION = 1;

    private bool $cacheHit = false;

    public function __construct(
        private string $cacheFile
    ) {}

    public function wasCacheHit(): bool
    {
        return $this->cacheHit;
    }

    /**
     * Load compiled routes or rebuild the cache.
     */
    public function loadOrCompile(
        string $controllersDirectory,
        string $namespace,
        RouteScanner $scanner
    ): array {
        $manifestDirectories = [$controllersDirectory];

        if (!is_dir($controllersDirectory)) {
            $manifestDirectories[] = dirname($controllersDirectory);
        }

        $attributeDirectory = dirname(__DIR__) . '/Attributes';

        $manifestDirectories[] = $attributeDirectory;

        $cache = $this->load();

        if (
            $cache !== null &&
            ($cache['version'] ?? null) === self::VERSION &&
            ($cache['namespace'] ?? null) === $namespace &&
            $this->isFresh($cache['manifest'] ?? [])
        ) {
            $this->cacheHit = true;
            return $cache['routes'];
        }

        $this->cacheHit = false;

        $routes = $scanner->scan(
            $controllersDirectory,
            $namespace
        );

        $manifest = $this->buildManifest($manifestDirectories);

        $this->save([
            'version' => self::VERSION,
            'namespace' => $namespace,
            'manifest' => $manifest,
            'routes' => $routes
        ]);

        return $routes;
    }

    /**
     * Read JSON cache safely.
     */
    private function load(): ?array
    {
        if (!is_file($this->cacheFile)) {
            return null;
        }

        try {
            $content = file_get_contents($this->cacheFile);

            if ($content === false) {
                return null;
            }

            $data = json_decode($content, true);

            if (
                !is_array($data) ||
                !isset($data['routes']) ||
                !is_array($data['routes'])
            ) {
                return null;
            }

            return $data;

        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Check whether cached files and directories are unchanged.
     */
    private function isFresh(array $manifest): bool
    {
        if (
            !isset($manifest['directories']) ||
            !isset($manifest['files'])
        ) {
            return false;
        }

        clearstatcache();

        foreach ($manifest['directories'] as $path => $mtime) {
            clearstatcache(true, $path);

            if (
                !is_dir($path) ||
                filemtime($path) !== $mtime
            ) {
                return false;
            }
        }

        foreach ($manifest['files'] as $path => $metadata) {
            clearstatcache(true, $path);

            if (!is_file($path)) {
                return false;
            }

            if (
                filemtime($path) !== ($metadata['mtime'] ?? null) ||
                filesize($path) !== ($metadata['size'] ?? null)
            ) {
                return false;
            }
        }

        return true;
    }

    /**
     * Build a manifest only when compiling the cache.
     */
    private function buildManifest(array $directories): array
    {
        $manifest = [
            'directories' => [],
            'files' => []
        ];

        foreach (array_unique($directories) as $directory) {
            if (!is_dir($directory)) {
                continue;
            }

            $this->registerDirectory($directory, $manifest);

            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator(
                    $directory,
                    FilesystemIterator::SKIP_DOTS
                ),
                RecursiveIteratorIterator::SELF_FIRST
            );

            foreach ($iterator as $item) {
                $path = $item->getPathname();

                if ($item->isDir()) {
                    $this->registerDirectory($path, $manifest);
                    continue;
                }

                if (
                    $item->isFile() &&
                    $item->getExtension() === 'php'
                ) {
                    $manifest['files'][$path] = [
                        'mtime' => filemtime($path),
                        'size' => filesize($path)
                    ];
                }
            }
        }

        ksort($manifest['directories']);
        ksort($manifest['files']);

        return $manifest;
    }

    private function registerDirectory(
        string $directory,
        array &$manifest
    ): void {
        $manifest['directories'][$directory] = filemtime($directory);
    }

    /**
     * Write cache atomically.
     */
    private function save(array $data): void
    {
        $directory = dirname($this->cacheFile);

        if (
            !is_dir($directory) &&
            !mkdir($directory, 0775, true) &&
            !is_dir($directory)
        ) {
            throw new RuntimeException(
                "Cannot create cache directory: {$directory}"
            );
        }

        $json = json_encode(
            $data,
            JSON_PRETTY_PRINT |
            JSON_UNESCAPED_SLASHES |
            JSON_THROW_ON_ERROR
        );

        $temporaryFile = $this->cacheFile . '.tmp';

        if (file_put_contents($temporaryFile, $json . PHP_EOL, LOCK_EX) === false) {
            throw new RuntimeException('Cannot write route cache.');
        }

        if (!rename($temporaryFile, $this->cacheFile)) {
            @unlink($temporaryFile);

            throw new RuntimeException('Cannot replace route cache.');
        }
    }
}
