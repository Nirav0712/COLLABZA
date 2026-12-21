<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

/**
 * PDO database wrapper supporting prepared statements and transactions.
 */
final class Database
{
    private static ?PDO $instance = null;

    /**
     * @param array<string, mixed> $config
     */
    public static function connect(array $config): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        $driver = (string) ($config['driver'] ?? 'mysql');
        $charset = (string) ($config['charset'] ?? 'utf8mb4');

        if ($driver === 'sqlite') {
            $dsn = 'sqlite:' . (string) ($config['database'] ?? ':memory:');
            $pdo = new PDO($dsn);
        } else {
            $host = (string) ($config['host'] ?? '127.0.0.1');
            $port = (int) ($config['port'] ?? 3306);
            $dbname = (string) ($config['database'] ?? 'collabza');
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $dbname, $charset);
            $pdo = new PDO(
                $dsn,
                (string) ($config['username'] ?? 'root'),
                (string) ($config['password'] ?? ''),
                [
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'",
                ]
            );
        }

        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        if ($driver !== 'sqlite') {
            $pdo->exec("SET time_zone = '+05:30'");
        }

        self::$instance = $pdo;
        return self::$instance;
    }

    public static function get(): PDO
    {
        if (!self::$instance instanceof PDO) {
            throw new RuntimeException('Database connection has not been initialized.');
        }
        return self::$instance;
    }

    public static function setInstance(?PDO $pdo): void
    {
        self::$instance = $pdo;
    }

    /**
     * Execute a callback inside a database transaction.
     *
     * @template T
     * @param callable(PDO): T $callback
     * @return T
     */
    public static function transaction(callable $callback)
    {
        $pdo = self::get();
        $pdo->beginTransaction();

        try {
            $result = $callback($pdo);
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
