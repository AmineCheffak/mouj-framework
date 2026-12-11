<?php

require_once dirname(__DIR__) . '/vendor/autoload.php';

use Core\Database\Config;
use Core\Database\ORM\EntityDiscovery;
use Core\Database\ORM\SchemaManager;

$root = dirname(__DIR__);

try {
    echo "[MOUJ] Bootstrapping application...\n";

    // Load environment
    Config::load($root . '/.env');

    echo "[MOUJ] Environment loaded.\n";

    $mode = Config::get(
        'MOUJ_ORM_DDL_AUTO',
        Config::get('ASTRIX_ORM_DDL_AUTO', 'none')
    );

    if ($mode === 'none') {
        echo "[MOUJ ORM] Schema synchronization disabled.\n";
        echo "[MOUJ] Bootstrap completed successfully.\n";
        exit(0);
    }

    // Models are optional: an application without entities can still boot.
    $modelsDirectory = $root . '/app/Models';

    if (!is_dir($modelsDirectory)) {
        echo "[MOUJ ORM] Models directory not found; skipping ORM synchronization.\n";
        echo "[MOUJ] Bootstrap completed successfully.\n";
        exit(0);
    }

    echo "[MOUJ ORM] Discovering entities...\n";

    $discovery = new EntityDiscovery();

    $entities = $discovery->discover(
        $modelsDirectory,
        'App\\Models'
    );

    echo "[MOUJ ORM] Found " . count($entities) . " entities.\n";

    if (count($entities) === 0) {
        echo "[MOUJ ORM] No entities found; skipping database synchronization.\n";
    } else {
        $schemaManager = new SchemaManager();

        foreach ($entities as $entity) {
            echo "[MOUJ ORM] Synchronizing {$entity}...\n";
        }

        $schemaManager->syncAll($entities);

        echo "[MOUJ ORM] Database synchronization completed.\n";
    }

    echo "[MOUJ] Bootstrap completed successfully.\n";

} catch (Throwable $exception) {
    fwrite(
        STDERR,
        "[MOUJ ERROR] " . $exception->getMessage() . PHP_EOL
    );

    exit(1);
}
