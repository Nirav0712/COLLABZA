<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Database-backed rate limiter compatible with shared hosting.
 */
final class RateLimiter
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function tooManyAttempts(string $key, int $maxAttempts): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT `attempts`, `reset_at` FROM `rate_limits` WHERE `rate_key` = :key LIMIT 1"
        );
        $stmt->execute([':key' => $key]);
        $row = $stmt->fetch();

        if (!$row) {
            return false;
        }

        if (strtotime((string) $row['reset_at']) <= time()) {
            $this->clear($key);
            return false;
        }

        return (int) $row['attempts'] >= $maxAttempts;
    }

    public function hit(string $key, int $windowSeconds): int
    {
        $now = date('Y-m-d H:i:s');
        $resetAt = date('Y-m-d H:i:s', time() + $windowSeconds);

        $stmt = $this->pdo->prepare(
            "SELECT `attempts`, `reset_at` FROM `rate_limits` WHERE `rate_key` = :key LIMIT 1"
        );
        $stmt->execute([':key' => $key]);
        $row = $stmt->fetch();

        if (!$row) {
            $ins = $this->pdo->prepare(
                "INSERT INTO `rate_limits` (`rate_key`, `attempts`, `reset_at`, `updated_at`) VALUES (:key, 1, :reset_at, :updated_at)"
            );
            $ins->execute([
                ':key' => $key,
                ':reset_at' => $resetAt,
                ':updated_at' => $now,
            ]);
            return 1;
        }

        if (strtotime((string) $row['reset_at']) <= time()) {
            $upd = $this->pdo->prepare(
                "UPDATE `rate_limits` SET `attempts` = 1, `reset_at` = :reset_at, `updated_at` = :updated_at WHERE `rate_key` = :key"
            );
            $upd->execute([
                ':reset_at' => $resetAt,
                ':updated_at' => $now,
                ':key' => $key,
            ]);
            return 1;
        }

        $newAttempts = ((int) $row['attempts']) + 1;
        $upd = $this->pdo->prepare(
            "UPDATE `rate_limits` SET `attempts` = :attempts, `updated_at` = :updated_at WHERE `rate_key` = :key"
        );
        $upd->execute([
            ':attempts' => $newAttempts,
            ':updated_at' => $now,
            ':key' => $key,
        ]);
        return $newAttempts;
    }

    public function remainingSeconds(string $key): int
    {
        $stmt = $this->pdo->prepare("SELECT `reset_at` FROM `rate_limits` WHERE `rate_key` = :key LIMIT 1");
        $stmt->execute([':key' => $key]);
        $resetAt = $stmt->fetchColumn();
        if (!is_string($resetAt) || $resetAt === '') {
            return 0;
        }
        return max(0, strtotime($resetAt) - time());
    }

    public function clear(string $key): void
    {
        $stmt = $this->pdo->prepare("DELETE FROM `rate_limits` WHERE `rate_key` = :key");
        $stmt->execute([':key' => $key]);
    }
}
