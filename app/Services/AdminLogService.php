<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

/**
 * Records and queries immutable administrative decisions in admin_logs.
 */
final class AdminLogService
{
    private PDO $pdo;

    private const REDACT_KEYS = [
        'password', 'password_hash', 'confirm_password', 'token', 'csrf',
        '_csrf', 'secret', 'reset_token_hash', 'session_id',
    ];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @param array<string, mixed> $details
     */
    public function record(
        int $adminId,
        string $action,
        ?string $targetType = null,
        ?int $targetId = null,
        array $details = [],
        ?string $ipAddress = null,
        string $module = 'system',
        ?string $reason = null,
        ?string $requestId = null
    ): void {
        $cleanDetails = $this->redact($details);
        if ($reason === null && isset($cleanDetails['reason']) && is_string($cleanDetails['reason'])) {
            $reason = $cleanDetails['reason'];
        }
        $reqId = $requestId ?: ($_SERVER['HTTP_X_REQUEST_ID'] ?? bin2hex(random_bytes(8)));

        $stmt = $this->pdo->prepare(
            "INSERT INTO `admin_logs` (`admin_id`, `action`, `module`, `target_type`, `target_id`, `reason`, `details_json`, `ip_address`, `request_id`)
             VALUES (:admin_id, :action, :module, :target_type, :target_id, :reason, :details_json, :ip_address, :request_id)"
        );
        $stmt->execute([
            ':admin_id' => $adminId,
            ':action' => $action,
            ':module' => mb_substr(trim($module) ?: 'system', 0, 64),
            ':target_type' => $targetType,
            ':target_id' => $targetId,
            ':reason' => $reason !== null ? mb_substr($reason, 0, 255) : null,
            ':details_json' => $cleanDetails !== [] ? json_encode($cleanDetails, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            ':ip_address' => $ipAddress,
            ':request_id' => mb_substr((string) $reqId, 0, 64),
        ]);
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{items: array<int, array<string, mixed>>, total: int}
     */
    public function listLogs(array $filters = [], int $page = 1, int $perPage = 30): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['module'])) {
            $where[] = 'l.`module` = :module';
            $params[':module'] = (string) $filters['module'];
        }
        if (!empty($filters['action'])) {
            $where[] = 'l.`action` LIKE :action';
            $params[':action'] = '%' . trim((string) $filters['action']) . '%';
        }
        if (!empty($filters['admin_id'])) {
            $where[] = 'l.`admin_id` = :admin_id';
            $params[':admin_id'] = (int) $filters['admin_id'];
        }

        $whereSql = implode(' AND ', $where);
        $cnt = $this->pdo->prepare("SELECT COUNT(*) FROM `admin_logs` l WHERE {$whereSql}");
        $cnt->execute($params);
        $total = (int) $cnt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->pdo->prepare(
            "SELECT l.*, u.`full_name` AS `admin_name`, u.`email` AS `admin_email`
             FROM `admin_logs` l
             LEFT JOIN `users` u ON u.`id` = l.`admin_id`
             WHERE {$whereSql}
             ORDER BY l.`created_at` DESC, l.`id` DESC
             LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($params);

        return [
            'items' => $stmt->fetchAll() ?: [],
            'total' => $total,
        ];
    }

    /**
     * @return array<int, string>
     */
    public function distinctModules(): array
    {
        return $this->pdo->query("SELECT DISTINCT `module` FROM `admin_logs` ORDER BY `module` ASC")->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function redact(array $data): array
    {
        $out = [];
        foreach ($data as $k => $v) {
            $lk = strtolower((string) $k);
            $sensitive = false;
            foreach (self::REDACT_KEYS as $bad) {
                if (str_contains($lk, $bad)) {
                    $sensitive = true;
                    break;
                }
            }
            if ($sensitive) {
                $out[$k] = '[REDACTED]';
            } elseif (is_array($v)) {
                $out[$k] = $this->redact($v);
            } else {
                $out[$k] = $v;
            }
        }
        return $out;
    }
}
