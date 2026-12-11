<?php

namespace Core\Database;

use PDO;
use PDOException;
use RuntimeException;

require_once __DIR__ . '/Config.php';

class Connection
{
    private static ?PDO $connection = null;

    private function __construct() {}

    public static function getInstance(): PDO
    {
        if (self::$connection !== null) {
            return self::$connection;
        }

        Config::load(dirname(__DIR__, 2) . '/.env');

        // MOUJ Database Configuration
        $driver = Config::get(
            'MOUJ_DB_CONNECTION',
            Config::get('ASTRIX_DB_CONNECTION', 'mysql')
        );

        $host = Config::get(
            'MOUJ_DB_HOST',
            Config::get('ASTRIX_DB_HOST', '127.0.0.1')
        );

        $port = Config::get(
            'MOUJ_DB_PORT',
            Config::get('ASTRIX_DB_PORT', '3306')
        );

        $database = Config::get(
            'MOUJ_DB_DATABASE',
            Config::get('ASTRIX_DB_DATABASE')
        );

        $username = Config::get(
            'MOUJ_DB_USERNAME',
            Config::get('ASTRIX_DB_USERNAME')
        );

        $password = Config::get(
            'MOUJ_DB_PASSWORD',
            Config::get('ASTRIX_DB_PASSWORD', '')
        );

        $charset = Config::get(
            'MOUJ_DB_CHARSET',
            Config::get('ASTRIX_DB_CHARSET', 'utf8mb4')
        );

        if (!$database || !$username) {
            throw new RuntimeException(
                'MOUJ Database configuration is incomplete.'
            );
        }

        if ($driver !== 'mysql') {
            throw new RuntimeException(
                "Unsupported MOUJ database driver: {$driver}"
            );
        }

        if (!preg_match('/^[a-zA-Z0-9_]+$/', $charset)) {
            throw new RuntimeException(
                'Invalid MOUJ database charset.'
            );
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $host,
            $port,
            $database,
            $charset
        );

        try {
            self::$connection = new PDO(
                $dsn,
                $username,
                $password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );

            return self::$connection;

        } catch (PDOException $e) {
            throw new RuntimeException(
                'MOUJ Database connection failed.',
                0,
                $e
            );
        }
    }
}