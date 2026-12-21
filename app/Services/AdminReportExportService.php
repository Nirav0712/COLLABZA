<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use RuntimeException;

/**
 * Generates server-filtered, formula-injection-safe CSV reports and logs every export.
 */
final class AdminReportExportService
{
    private PDO $pdo;
    private AdminLogService $logs;

    public const MODULES = [
        'users' => 'User Registrations',
        'brands' => 'Brand Registrations',
        'creators' => 'Creator Registrations',
        'payments' => 'Payments & Collections',
        'kyc' => 'KYC Status Summary',
        'requirements' => 'Brand Requirements',
        'quotations' => 'Creator Quotations',
        'distributions' => 'Lead Distributions',
        'reviews' => 'Reviews & Ratings',
        'followers' => 'Follower Relationships',
        'profile_views' => 'Profile View Analytics (Daily)',
        'audit_logs' => 'Admin Activity Logs',
    ];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->logs = new AdminLogService($pdo);
    }

    /**
     * @return array<string, int>
     */
    public function summaryCounts(): array
    {
        return [
            'users' => (int) $this->pdo->query("SELECT COUNT(*) FROM `users`")->fetchColumn(),
            'brands' => (int) $this->pdo->query("SELECT COUNT(*) FROM `users` WHERE `role` = 'brand'")->fetchColumn(),
            'creators' => (int) $this->pdo->query("SELECT COUNT(*) FROM `users` WHERE `role` = 'creator'")->fetchColumn(),
            'payments' => (int) $this->pdo->query("SELECT COUNT(*) FROM `payments`")->fetchColumn(),
            'kyc' => (int) $this->pdo->query("SELECT COUNT(*) FROM `verifications`")->fetchColumn(),
            'requirements' => (int) $this->pdo->query("SELECT COUNT(*) FROM `requirements`")->fetchColumn(),
            'quotations' => (int) $this->pdo->query("SELECT COUNT(*) FROM `quotations`")->fetchColumn(),
            'distributions' => (int) $this->pdo->query("SELECT COUNT(*) FROM `lead_distributions`")->fetchColumn(),
            'reviews' => (int) $this->pdo->query("SELECT COUNT(*) FROM `reviews`")->fetchColumn(),
            'followers' => (int) $this->pdo->query("SELECT COUNT(*) FROM `followers`")->fetchColumn(),
            'profile_views' => (int) $this->pdo->query("SELECT COUNT(*) FROM `profile_views`")->fetchColumn(),
            'audit_logs' => (int) $this->pdo->query("SELECT COUNT(*) FROM `admin_logs`")->fetchColumn(),
        ];
    }

    /**
     * @return array{filename: string, headers: array<int, string>, rows: array<int, array<int, scalar|null>>}
     */
    public function buildDataset(string $module, int $adminId, ?string $ip = null, int $limit = 1000): array
    {
        if (!isset(self::MODULES[$module])) {
            throw new RuntimeException('Unknown report module.');
        }

        $safeLimit = max(1, min(5000, $limit));
        $headers = [];
        $rows = [];

        switch ($module) {
            case 'users':
            case 'brands':
            case 'creators':
                $roleSql = $module === 'brands' ? "WHERE u.`role` = 'brand'" : ($module === 'creators' ? "WHERE u.`role` = 'creator'" : '');
                $headers = ['ID', 'Full Name', 'Role', 'Status', 'Display Name', 'City', 'Verified', 'Created At'];
                $rows = $this->pdo->query(
                    "SELECT u.`id`, u.`full_name`, u.`role`, u.`status`, p.`display_name`, l.`name`, p.`is_verified`, u.`created_at`
                     FROM `users` u
                     LEFT JOIN `profiles` p ON p.`user_id` = u.`id`
                     LEFT JOIN `locations` l ON l.`id` = p.`city_id`
                     {$roleSql}
                     ORDER BY u.`id` DESC LIMIT {$safeLimit}"
                )->fetchAll(PDO::FETCH_NUM) ?: [];
                break;

            case 'payments':
                $headers = ['ID', 'User ID', 'Package', 'Amount', 'Method', 'Status', 'Created At'];
                $rows = $this->pdo->query(
                    "SELECT `id`, `user_id`, `package_name_snapshot`, `amount`, `payment_method`, `status`, `created_at`
                     FROM `payments` ORDER BY `id` DESC LIMIT {$safeLimit}"
                )->fetchAll(PDO::FETCH_NUM) ?: [];
                break;

            case 'kyc':
                $headers = ['ID', 'User ID', 'Document Type', 'Status', 'Submitted At', 'Reviewed At'];
                $rows = $this->pdo->query(
                    "SELECT `id`, `user_id`, `document_type`, `status`, `submitted_at`, `reviewed_at`
                     FROM `verifications` ORDER BY `id` DESC LIMIT {$safeLimit}"
                )->fetchAll(PDO::FETCH_NUM) ?: [];
                break;

            case 'requirements':
                $headers = ['ID', 'Brand ID', 'Title', 'Status', 'Distribution Status', 'Budget Min', 'Budget Max', 'Created At'];
                $rows = $this->pdo->query(
                    "SELECT `id`, `brand_id`, `title`, `status`, `distribution_status`, `budget_min`, `budget_max`, `created_at`
                     FROM `requirements` ORDER BY `id` DESC LIMIT {$safeLimit}"
                )->fetchAll(PDO::FETCH_NUM) ?: [];
                break;

            case 'quotations':
                $headers = ['ID', 'Requirement ID', 'Creator ID', 'Proposal Title', 'Price', 'Status', 'Created At'];
                $rows = $this->pdo->query(
                    "SELECT `id`, `requirement_id`, `creator_id`, `proposal_title`, `proposed_price`, `status`, `created_at`
                     FROM `quotations` ORDER BY `id` DESC LIMIT {$safeLimit}"
                )->fetchAll(PDO::FETCH_NUM) ?: [];
                break;

            case 'distributions':
                $headers = ['ID', 'Requirement ID', 'Creator ID', 'Stage', 'Delivered At'];
                $rows = $this->pdo->query(
                    "SELECT `id`, `requirement_id`, `creator_id`, `stage`, `delivered_at`
                     FROM `lead_distributions` ORDER BY `id` DESC LIMIT {$safeLimit}"
                )->fetchAll(PDO::FETCH_NUM) ?: [];
                break;

            case 'reviews':
                $headers = ['ID', 'Reviewer ID', 'Reviewee ID', 'Rating', 'Status', 'Created At'];
                $rows = $this->pdo->query(
                    "SELECT `id`, `reviewer_id`, `reviewee_id`, `rating`, `status`, `created_at`
                     FROM `reviews` ORDER BY `id` DESC LIMIT {$safeLimit}"
                )->fetchAll(PDO::FETCH_NUM) ?: [];
                break;

            case 'followers':
                $headers = ['ID', 'Follower ID', 'Following ID', 'Status', 'Created At'];
                $rows = $this->pdo->query(
                    "SELECT `id`, `follower_id`, `following_id`, `status`, `created_at`
                     FROM `followers` ORDER BY `id` DESC LIMIT {$safeLimit}"
                )->fetchAll(PDO::FETCH_NUM) ?: [];
                break;

            case 'profile_views':
                $headers = ['Date', 'Profile User ID', 'Profile Type', 'Views'];
                $rows = $this->pdo->query(
                    "SELECT `viewed_date`, `profile_user_id`, `profile_type`, COUNT(*)
                     FROM `profile_views` GROUP BY `viewed_date`, `profile_user_id`, `profile_type`
                     ORDER BY `viewed_date` DESC LIMIT {$safeLimit}"
                )->fetchAll(PDO::FETCH_NUM) ?: [];
                break;

            case 'audit_logs':
                $headers = ['ID', 'Admin ID', 'Module', 'Action', 'Target Type', 'Target ID', 'Reason', 'Created At'];
                $rows = $this->pdo->query(
                    "SELECT `id`, `admin_id`, `module`, `action`, `target_type`, `target_id`, `reason`, `created_at`
                     FROM `admin_logs` ORDER BY `id` DESC LIMIT {$safeLimit}"
                )->fetchAll(PDO::FETCH_NUM) ?: [];
                break;
        }

        $this->logs->record($adminId, 'report.exported', 'report', null, [
            'module' => $module,
            'row_count' => count($rows),
        ], $ip, 'reports', "Exported {$module} CSV");

        return [
            'filename' => "collabza_{$module}_" . date('Ymd_His') . '.csv',
            'headers' => $headers,
            'rows' => $rows,
        ];
    }

    /**
     * Neutralizes Excel/Google Sheets CSV formula injection (=, +, -, @, \t, \r).
     */
    public static function escapeCsvCell(mixed $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
            return "'" . $str;
        }
        return $str;
    }

    /**
     * @param array<int, string> $headers
     * @param array<int, array<int, mixed>> $rows
     */
    public static function renderCsvString(array $headers, array $rows): string
    {
        $fp = fopen('php://temp', 'r+');
        fputcsv($fp, array_map([self::class, 'escapeCsvCell'], $headers));
        foreach ($rows as $row) {
            fputcsv($fp, array_map([self::class, 'escapeCsvCell'], $row));
        }
        rewind($fp);
        $csv = (string) stream_get_contents($fp);
        fclose($fp);
        return $csv;
    }
}
