<?php

declare(strict_types=1);

/**
 * COLLABZA CLI Database Migration & Seed Runner
 *
 * Usage:
 *   php database/migrate.php
 *   php database/migrate.php --seed
 */

require_once dirname(__DIR__) . '/config/env.php';
require_once dirname(__DIR__) . '/app/Core/Database.php';

use App\Core\Database;

Env::load(dirname(__DIR__) . '/.env');

$dbConfig = require dirname(__DIR__) . '/config/database.php';

try {
    $pdo = Database::connect($dbConfig);
} catch (Throwable $e) {
    fwrite(STDERR, "[ERROR] Database connection failed: " . $e->getMessage() . PHP_EOL);
    exit(1);
}

$migrationsDir = __DIR__ . '/migrations';
$migrationFiles = glob($migrationsDir . '/*.sql');
sort($migrationFiles);

if (empty($migrationFiles)) {
    echo "No migration files found.\n";
    exit(0);
}

// Ensure schema_migrations exists before querying it
$pdo->exec("
    CREATE TABLE IF NOT EXISTS `schema_migrations` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `migration` VARCHAR(191) NOT NULL,
        `batch` INT UNSIGNED NOT NULL DEFAULT 1,
        `executed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_schema_migrations_migration` (`migration`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

$executed = $pdo->query("SELECT `migration` FROM `schema_migrations`")->fetchAll(PDO::FETCH_COLUMN);
$batch = ((int) $pdo->query("SELECT COALESCE(MAX(`batch`), 0) FROM `schema_migrations`")->fetchColumn()) + 1;

$execSqlFile = static function (PDO $db, string $sqlContent): void {
    $length = strlen($sqlContent);
    $buffer = '';
    $inSingleQuote = false;
    $inDoubleQuote = false;
    $inLineComment = false;
    $inBlockComment = false;

    for ($i = 0; $i < $length; $i++) {
        $char = $sqlContent[$i];
        $next = ($i + 1 < $length) ? $sqlContent[$i + 1] : '';

        if ($inLineComment) {
            if ($char === "\n") {
                $inLineComment = false;
            }
            continue;
        }

        if ($inBlockComment) {
            if ($char === '*' && $next === '/') {
                $inBlockComment = false;
                $i++;
            }
            continue;
        }

        if (!$inSingleQuote && !$inDoubleQuote) {
            if ($char === '-' && $next === '-') {
                $inLineComment = true;
                $i++;
                continue;
            }
            if ($char === '/' && $next === '*') {
                $inBlockComment = true;
                $i++;
                continue;
            }
        }

        if ($char === "'" && !$inDoubleQuote) {
            $escaped = $i > 0 && $sqlContent[$i - 1] === '\\';
            if (!$escaped) {
                $inSingleQuote = !$inSingleQuote;
            }
        } elseif ($char === '"' && !$inSingleQuote) {
            $escaped = $i > 0 && $sqlContent[$i - 1] === '\\';
            if (!$escaped) {
                $inDoubleQuote = !$inDoubleQuote;
            }
        }

        if ($char === ';' && !$inSingleQuote && !$inDoubleQuote) {
            $statement = trim($buffer);
            $buffer = '';
            if ($statement !== '') {
                $db->exec($statement);
            }
            continue;
        }

        $buffer .= $char;
    }

    $remaining = trim($buffer);
    if ($remaining !== '') {
        $db->exec($remaining);
    }
};

foreach ($migrationFiles as $file) {
    $name = basename($file);
    if (in_array($name, $executed, true)) {
        echo "[SKIP] {$name} already executed.\n";
        continue;
    }

    $sql = file_get_contents($file);
    if ($sql === false) {
        fwrite(STDERR, "[ERROR] Unable to read {$file}\n");
        exit(1);
    }

    echo "[RUN ] Executing {$name}...\n";
    $execSqlFile($pdo, $sql);

    $stmt = $pdo->prepare("INSERT INTO `schema_migrations` (`migration`, `batch`) VALUES (:migration, :batch)");
    $stmt->execute([
        ':migration' => $name,
        ':batch' => $batch,
    ]);
    echo "[DONE] {$name}\n";
}

if (in_array('--seed', $argv ?? [], true)) {
    $seedFiles = glob(__DIR__ . '/seeds/*.sql');
    sort($seedFiles);
    foreach ($seedFiles as $seedFile) {
        $seedName = basename($seedFile);
        $sql = file_get_contents($seedFile);
        if ($sql !== false) {
            echo "[SEED] Running {$seedName}...\n";
            $execSqlFile($pdo, $sql);
            echo "[DONE] {$seedName}\n";
        }
    }
}

echo "Migration runner completed.\n";
