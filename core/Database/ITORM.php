<?php

namespace Core\Database;

use PDO;
use Core\Database\SQLLogger;

abstract class ITORM
{
    protected PDO $db;
    protected string $table;

    public function __construct()
    {
        $this->db = Connection::getInstance();

        if (!isset($this->table)) {
            throw new \RuntimeException(
                'Model table is not defined.'
            );
        }

        $this->validateIdentifier($this->table);
    }

    /**
     * Get all records.
     */
    public function findAll(): array
    {
        $sql = "SELECT * FROM `{$this->table}`";

        $stmt = SQLLogger::execute(
            $this->db,
            $sql
        );

        return $stmt->fetchAll();
    }

    /**
     * Find record by ID.
     */
    public function findById(int $id): array|false
    {
        $sql = "SELECT * FROM `{$this->table}` WHERE id = :id";

        $stmt = SQLLogger::execute(
            $this->db,
            $sql,
            ['id' => $id]
        );

        return $stmt->fetch();
    }

    /**
     * Insert new record.
     */
    public function create(array $data): int
    {
        if (empty($data)) {
            throw new \InvalidArgumentException(
                'Insert data cannot be empty.'
            );
        }

        $columns = array_keys($data);

        foreach ($columns as $column) {
            $this->validateIdentifier($column);
        }

        $columnNames = implode(', ', array_map(
            fn($column) => "`{$column}`",
            $columns
        ));

        $placeholders = implode(', ', array_map(
            fn($column) => ":{$column}",
            $columns
        ));

        $sql = "INSERT INTO `{$this->table}`
                ({$columnNames})
                VALUES ({$placeholders})";

        SQLLogger::execute(
            $this->db,
            $sql,
            $data
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * Update record by ID.
     */
    public function updateById(int $id, array $data): bool
    {
        if (empty($data)) {
            throw new \InvalidArgumentException(
                'Update data cannot be empty.'
            );
        }

        $sets = [];
        $params = [];

        foreach ($data as $column => $value) {

            $this->validateIdentifier($column);

            if ($column === '__orm_id') {
                throw new \InvalidArgumentException(
                    'Reserved column name.'
                );
            }

            $sets[] = "`{$column}` = :{$column}";

            $params[$column] = $value;
        }

        $params['__orm_id'] = $id;

        $sql = "UPDATE `{$this->table}`
                SET " . implode(', ', $sets) . "
                WHERE id = :__orm_id";

        $stmt = SQLLogger::execute(
            $this->db,
            $sql,
            $params
        );

        return $stmt->rowCount() > 0;
    }

    /**
     * Delete record by ID.
     */
    public function deleteById(int $id): bool
    {
        $sql = "DELETE FROM `{$this->table}`
                WHERE id = :id";

        $stmt = SQLLogger::execute(
            $this->db,
            $sql,
            ['id' => $id]
        );

        return $stmt->rowCount() > 0;
    }

    /**
     * Check if record exists.
     */
    public function existsById(int $id): bool
    {
        $sql = "SELECT EXISTS(
                    SELECT 1
                    FROM `{$this->table}`
                    WHERE id = :id
                )";

        $stmt = SQLLogger::execute(
            $this->db,
            $sql,
            ['id' => $id]
        );

        return (bool) $stmt->fetchColumn();
    }

    /**
     * Validate SQL identifiers.
     */
    private function validateIdentifier(string $identifier): void
    {
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $identifier)) {
            throw new \InvalidArgumentException(
                "Invalid SQL identifier: {$identifier}"
            );
        }
    }
}
