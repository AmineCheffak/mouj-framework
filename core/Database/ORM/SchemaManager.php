<?php

namespace Core\\Database\\ORM;

use Core\\Database\\Connection;
use Core\\Database\\Config;

class SchemaManager
{
    private $db;

    private SchemaGenerator $generator;

    private ReflectionManager $reflection;

    public function __construct()
    {
        $this->db = Connection::getInstance();

        $this->generator = new SchemaGenerator();

        $this->reflection = new ReflectionManager();
    }

    public function syncAll(array $models): void
    {
        // ORM is optional: an application may have no mapped entities.
        if ($models === []) {
            return;
        }

        foreach ($models as $model) {
            $this->sync($model);
        }
    }

    public function sync(string $model): void
    {
        $mode = Config::get(
            'MOUJ_ORM_DDL_AUTO',
            Config::get('ASTRIX_ORM_DDL_AUTO', 'none')
        );

        if ($mode === 'none') {
            return;
        }

        $metadata = $this->reflection->getMetadata($model);

        switch ($mode) {

            case 'create':
                $this->create($metadata);
                return;

            case 'update':
                $this->update($metadata);
                return;

            case 'validate':
                $this->validate($metadata);
                return;

            default:
                throw new \\RuntimeException(
                    "Unknown ORM DDL mode: {$mode}"
                );
        }
    }

    private function create(array $metadata): void
    {
        $table = $metadata['table'];

        $this->db->exec("DROP TABLE IF EXISTS `$table`");

        $sql = $this->generator->createTableSQL($metadata);

        $this->db->exec($sql);
    }

    private function update(array $metadata): void
    {
        $table = $metadata['table'];

        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM information_schema.tables
            WHERE table_schema = DATABASE()
            AND table_name = :table
        ");

        $stmt->execute(['table' => $table]);

        $exists = (bool) $stmt->fetchColumn();

        if (!$exists) {
            // In update mode, a missing table is created automatically.
            $sql = $this->generator->createTableSQL($metadata);

            $this->db->exec($sql);

            return;
        }

        $columns = $this->db->query(
            "SHOW COLUMNS FROM `$table`"
        )->fetchAll();

        $existingColumns = array_column($columns, 'Field');

        foreach ($metadata['columns'] as $name => $column) {

            if (in_array($name, $existingColumns, true)) {
                continue;
            }

            if ($column['auto_increment']) {
                throw new \\RuntimeException(
                    "Adding auto-increment column `$name` to existing table `$table` requires a migration."
                );
            }

            $type = $column['type'];

            $sql = "ALTER TABLE `$table` ADD COLUMN `$name` $type";

            $sql .= $column['nullable'] ? ' NULL' : ' NOT NULL';

            $this->db->exec($sql);
        }
    }

    private function validate(array $metadata): void
    {
        $table = $metadata['table'];

        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM information_schema.tables
            WHERE table_schema = DATABASE()
            AND table_name = :table
        ");

        $stmt->execute(['table' => $table]);

        // A mapped entity does not force a physical table to exist.
        // In validate mode, skip absent tables instead of stopping app boot.
        if (!$stmt->fetchColumn()) {
            return;
        }

        $columns = $this->db->query(
            "SHOW COLUMNS FROM `$table`"
        )->fetchAll();

        $existingColumns = array_column($columns, 'Field');

        foreach ($metadata['columns'] as $name => $column) {

            if (!in_array($name, $existingColumns, true)) {
                throw new \\RuntimeException(
                    "Column `$name` is missing from table `$table`."
                );
            }
        }
    }
}