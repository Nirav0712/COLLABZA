<?php

declare(strict_types=1);

namespace App\Core;

use Env;
use PDO;
use Throwable;

/**
 * Application bootstrapper initializing config, autoloading, timezone, logging, and session.
 */
final class Bootstrap
{
    /** @var array<string, mixed> */
    private static array $config = [];

    public static function init(string $rootDir): void
    {
        require_once $rootDir . '/config/env.php';
        Env::load($rootDir . '/.env');

        require_once $rootDir . '/app/Core/Autoloader.php';
        Autoloader::register($rootDir);

        require_once $rootDir . '/app/Core/Helpers.php';

        $appConfig = require $rootDir . '/config/app.php';
        $dbConfig = require $rootDir . '/config/database.php';
        $secConfig = require $rootDir . '/config/security.php';

        self::$config = [
            'app' => $appConfig,
            'db' => $dbConfig,
            'security' => $secConfig,
        ];

        date_default_timezone_set((string) ($appConfig['timezone'] ?? 'Asia/Kolkata'));
        Logger::init((string) ($appConfig['paths']['logs'] ?? ($rootDir . '/storage/logs')));

        $isDebug = (bool) ($appConfig['debug'] ?? false);
        ini_set('display_errors', $isDebug ? '1' : '0');
        error_reporting(E_ALL);

        set_exception_handler(static function (Throwable $e) use ($isDebug): void {
            Logger::error($e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            $msg = $isDebug
                ? $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine()
                : 'An unexpected error occurred. Please try again shortly.';

            Response::html(View::renderSafeError(500, 'Server Error', $msg), 500);
            exit;
        });

        Session::start($secConfig['session'] ?? []);
        Auth::resetCache();
        View::init((string) $appConfig['paths']['views'], [
            'appName' => $appConfig['name'],
            'appTagline' => $appConfig['tagline'],
        ]);
    }

    public static function db(): PDO
    {
        return Database::connect(self::$config['db'] ?? []);
    }

    /**
     * @return array<string, mixed>
     */
    public static function config(?string $section = null): array
    {
        if ($section === null) {
            return self::$config;
        }
        return self::$config[$section] ?? [];
    }
}
