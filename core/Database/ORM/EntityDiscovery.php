<?php

namespace Core\Database\ORM;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use Core\Database\Attributes\Entity;

class EntityDiscovery
{
    public function discover(string $directory, string $namespace): array
    {
        // Models are optional. An application without a Models directory
        // simply has no entities to synchronize.
        if (!is_dir($directory)) {
            return [];
        }

        $entities = [];

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(
                $directory,
                RecursiveDirectoryIterator::SKIP_DOTS
            )
        );

        foreach ($iterator as $file) {

            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $relativePath = substr(
                $file->getPathname(),
                strlen(rtrim($directory, DIRECTORY_SEPARATOR)) + 1
            );

            $className = $namespace . '\\' . str_replace(
                DIRECTORY_SEPARATOR,
                '\\',
                substr($relativePath, 0, -4)
            );

            if (!class_exists($className)) {
                continue;
            }

            $reflection = new ReflectionClass($className);

            if ($reflection->isAbstract()) {
                continue;
            }

            if (empty($reflection->getAttributes(Entity::class))) {
                continue;
            }

            $entities[] = $className;
        }

        sort($entities);

        return $entities;
    }
}