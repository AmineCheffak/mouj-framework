<?php

namespace Core\Database\ORM;

class SchemaGenerator
{
    public function createTableSQL(array $metadata): string
    {
        $table = $metadata['table'];

        $this->validateIdentifier($table);

        $definitions = [];
        $primaryKey = null;

        foreach ($metadata['columns'] as $name => $column) {

            $this->validateIdentifier($name);

            $type = $column['type'];

            // Allow only supported SQL types
            if (!preg_match(
                '/^(INT|BIGINT|SMALLINT|DOUBLE|FLOAT|BOOLEAN|TEXT|VARCHAR\(\d+\))$/i',
                $type
            )) {
                throw new \RuntimeException("Invalid SQL type: $type");
            }

            $sql = "`$name` $type";

            if ($column['auto_increment']) {
                $sql .= ' AUTO_INCREMENT';
            }

            if ($column['nullable']) {
                $sql .= ' NULL';
            } else {
                $sql .= ' NOT NULL';
            }

            if ($column['unique'] && !$column['primary']) {
                $sql .= ' UNIQUE';
            }

            $definitions[] = $sql;

            if ($column['primary']) {
                if ($primaryKey !== null) {
                    throw new \RuntimeException('Multiple primary keys are not supported yet.');
                }

                $primaryKey = $name;
            }
        }

        if ($primaryKey === null) {
            throw new \RuntimeException('Model must define #[Id].');
        }

        $definitions[] = "PRIMARY KEY (`$primaryKey`)";

        return "CREATE TABLE `$table` (
            " . implode(",\n", $definitions) . "
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    }

    private function validateIdentifier(string $identifier): void
    {
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $identifier)) {
            throw new \InvalidArgumentException(
                "Invalid SQL identifier: $identifier"
            );
        }
    }
}