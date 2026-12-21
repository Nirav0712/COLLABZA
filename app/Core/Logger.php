<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Simple file-based logger for application, security, and cron events.
 */
final class Logger
{
    private static string $logDir = '';

    public static function init(string $logDir): void
    {
        self::$logDir = rtrim($logDir, '/\\');
        if (!is_dir(self::$logDir)) {
            @mkdir(self::$logDir, 0755, true);
        }
    }

    /**
     * @param array<string, mixed> $context
     */
    public static function info(string $message, array $context = [], string $channel = 'app'): void
    {
        self::write('INFO', $message, $context, $channel);
    }

    /**
     * @param array<string, mixed> $context
     */
    public static function error(string $message, array $context = [], string $channel = 'error'): void
    {
        self::write('ERROR', $message, $context, $channel);
    }

    /**
     * @param array<string, mixed> $context
     */
    private static function write(string $level, string $message, array $context, string $channel): void
    {
        if (self::$logDir === '') {
            return;
        }

        $safeChannel = preg_replace('/[^a-z0-9_-]/i', '', $channel) ?: 'app';
        $file = self::$logDir . DIRECTORY_SEPARATOR . $safeChannel . '.log';
        $timestamp = date('Y-m-d H:i:s');
        $contextJson = $context !== [] ? ' ' . json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '';
        $line = sprintf("[%s] [%s] %s%s%s", $timestamp, $level, $message, $contextJson, PHP_EOL);

        @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
    }
}
