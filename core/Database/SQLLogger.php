<?php

namespace Core\Database;

use Core\Logging\Logger;
use PDO;
use PDOException;
use PDOStatement;
use Throwable;

class SQLLogger
{
    private static function isEnabled(): bool
    {
        return filter_var(
            Config::get(
                'MOUJ_ORM_SHOW_SQL',
                Config::get('ASTRIX_ORM_SHOW_SQL', 'false')
            ),
            FILTER_VALIDATE_BOOLEAN
        );
    }

    private static function formatSQL(string $sql): string
    {
        $format = filter_var(
            Config::get(
                'MOUJ_ORM_FORMAT_SQL',
                Config::get('ASTRIX_ORM_FORMAT_SQL', 'true')
            ),
            FILTER_VALIDATE_BOOLEAN
        );

        if (!$format) {
            return trim($sql);
        }

        $keywords = [
            'SELECT',
            'INSERT INTO',
            'UPDATE',
            'DELETE FROM',
            'CREATE TABLE',
            'ALTER TABLE',
            'DROP TABLE',
            'INNER JOIN',
            'LEFT JOIN',
            'RIGHT JOIN',
            'FROM',
            'WHERE',
            'VALUES',
            'SET',
            'AND',
            'OR',
            'ORDER BY',
            'GROUP BY',
            'LIMIT'
        ];

        foreach ($keywords as $keyword) {
            $sql = preg_replace(
                '/\b' . preg_quote($keyword, '/') . '\b/i',
                "\n" . strtoupper($keyword),
                $sql
            );
        }

        return trim($sql);
    }

    public static function execute(
        PDO $db,
        string $sql,
        array $params = []
    ): PDOStatement {
        $start = microtime(true);

        if (self::isEnabled()) {
            Logger::sql(
                'MOUJ DATA',
                self::formatSQL($sql)
            );
        }

        try {
            $statement = $db->prepare($sql);

            $statement->execute($params);

            $duration = round(
                (microtime(true) - $start) * 1000,
                2
            );

            Logger::log(
                'INFO',
                'MOUJ DATA',
                'Query executed successfully',
                [
                    'duration_ms' => $duration,
                    'rows' => $statement->rowCount()
                ]
            );

            return $statement;

        } catch (Throwable $e) {
            $duration = round(
                (microtime(true) - $start) * 1000,
                2
            );

            Logger::log(
                'ERROR',
                'MOUJ DATA',
                'Query execution failed',
                [
                    'duration_ms' => $duration,
                    'sqlstate' => $e instanceof PDOException
                        ? ($e->errorInfo[0] ?? null)
                        : null,
                    'exception' => get_class($e),
                    'message' => $e->getMessage()
                ]
            );

            throw $e;
        }
    }
}