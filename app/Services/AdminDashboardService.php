<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

/**
 * Aggregates live platform KPIs and growth trends for the centralized Admin Dashboard.
 */
final class AdminDashboardService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array{range: string, start: string, end: string, label: string}
     */
    public function resolveDateRange(string $range, ?string $customFrom = null, ?string $customTo = null): array
    {
        $today = date('Y-m-d');
        return match ($range) {
            'today' => ['range' => 'today', 'start' => $today . ' 00:00:00', 'end' => $today . ' 23:59:59', 'label' => 'Today'],
            '7d' => ['range' => '7d', 'start' => date('Y-m-d 00:00:00', strtotime('-6 days')), 'end' => $today . ' 23:59:59', 'label' => 'Last 7 Days'],
            '90d' => ['range' => '90d', 'start' => date('Y-m-d 00:00:00', strtotime('-89 days')), 'end' => $today . ' 23:59:59', 'label' => 'Last 90 Days'],
            'custom' => [
                'range' => 'custom',
                'start' => (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $customFrom) ? $customFrom : date('Y-m-d', strtotime('-29 days'))) . ' 00:00:00',
                'end' => (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $customTo) ? $customTo : $today) . ' 23:59:59',
                'label' => 'Custom Range',
            ],
            default => ['range' => '30d', 'start' => date('Y-m-d 00:00:00', strtotime('-29 days')), 'end' => $today . ' 23:59:59', 'label' => 'Last 30 Days'],
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function overview(string $range = '30d', ?string $customFrom = null, ?string $customTo = null): array
    {
        $window = $this->resolveDateRange($range, $customFrom, $customTo);

        $kpis = [
            'total_users' => (int) $this->pdo->query("SELECT COUNT(*) FROM `users` WHERE `role` IN ('brand', 'creator')")->fetchColumn(),
            'total_brands' => (int) $this->pdo->query("SELECT COUNT(*) FROM `users` WHERE `role` = 'brand'")->fetchColumn(),
            'total_creators' => (int) $this->pdo->query("SELECT COUNT(*) FROM `users` WHERE `role` = 'creator'")->fetchColumn(),
            'active_creators' => (int) $this->pdo->query("SELECT COUNT(*) FROM `users` WHERE `role` = 'creator' AND `status` = 'active'")->fetchColumn(),
            'verified_creators' => (int) $this->pdo->query("SELECT COUNT(*) FROM `users` u INNER JOIN `profiles` p ON p.`user_id` = u.`id` WHERE u.`role` = 'creator' AND p.`is_verified` = 1")->fetchColumn(),
            'pending_kyc' => (int) $this->pdo->query("SELECT COUNT(*) FROM `verifications` WHERE `status` IN ('pending_review', 'reupload_required')")->fetchColumn(),
            'active_memberships' => (int) $this->pdo->query("SELECT COUNT(*) FROM `memberships` WHERE `status` = 'active'")->fetchColumn(),
            'expired_memberships' => (int) $this->pdo->query("SELECT COUNT(*) FROM `memberships` WHERE `status` = 'expired'")->fetchColumn(),
            'pending_payments' => (int) $this->pdo->query("SELECT COUNT(*) FROM `payments` WHERE `status` IN ('pending', 'under_review')")->fetchColumn(),
            'approved_payments' => (int) $this->pdo->query("SELECT COUNT(*) FROM `payments` WHERE `status` = 'approved'")->fetchColumn(),
            'total_requirements' => (int) $this->pdo->query("SELECT COUNT(*) FROM `requirements`")->fetchColumn(),
            'active_requirements' => (int) $this->pdo->query("SELECT COUNT(*) FROM `requirements` WHERE `status` IN ('open', 'in_progress')")->fetchColumn(),
            'pending_moderation' => (int) $this->pdo->query("SELECT COUNT(*) FROM `requirements` WHERE `status` = 'pending_review'")->fetchColumn(),
            'total_quotations' => (int) $this->pdo->query("SELECT COUNT(*) FROM `quotations`")->fetchColumn(),
            'active_conversations' => (int) $this->pdo->query("SELECT COUNT(*) FROM `conversations` WHERE `status` IN ('active', 'pending_creator_message')")->fetchColumn(),
            'total_followers' => (int) $this->pdo->query("SELECT COUNT(*) FROM `followers` WHERE `status` = 'accepted'")->fetchColumn(),
            'total_reviews' => (int) $this->pdo->query("SELECT COUNT(*) FROM `reviews` WHERE `status` = 'published'")->fetchColumn(),
            'avg_rating' => (float) ($this->pdo->query("SELECT COALESCE(ROUND(AVG(`rating`), 2), 0) FROM `reviews` WHERE `status` = 'published'")->fetchColumn() ?: 0),
            'total_profile_views' => (int) $this->pdo->query("SELECT COUNT(*) FROM `profile_views`")->fetchColumn(),
            'new_inquiries' => $this->safeScalar("SELECT COUNT(*) FROM `contact_inquiries` WHERE `status` = 'new'"),
            'open_tickets' => $this->safeScalar("SELECT COUNT(*) FROM `support_tickets` WHERE `status` IN ('open', 'assigned', 'in_progress', 'waiting_user', 'escalated')"),
            'partner_tickets' => $this->safeScalar("SELECT COUNT(*) FROM `support_tickets` WHERE `assigned_queue` = 'partner' AND `status` NOT IN ('resolved', 'closed')"),
            'unassigned_tickets' => $this->safeScalar("SELECT COUNT(*) FROM `support_tickets` WHERE `assigned_queue` = 'superadmin' AND `status` NOT IN ('resolved', 'closed')"),
            'overdue_tickets' => $this->safeScalar("SELECT COUNT(*) FROM `support_tickets` WHERE `status` IN ('open','assigned','in_progress','waiting_user','escalated') AND `sla_deadline_at` <= NOW()"),
            'escalated_tickets' => $this->safeScalar("SELECT COUNT(*) FROM `support_tickets` WHERE (`status` = 'escalated' OR `is_escalated` = 1) AND `status` NOT IN ('resolved', 'closed')"),
            'acquired_cities' => $this->safeScalar("SELECT COUNT(*) FROM `locations` WHERE `type` = 'city' AND `is_active` = 1 AND `is_acquired` = 1"),
        ];

        $cityCreatorStats = [];
        try {
            $cityCreatorStats = $this->pdo->query(
                "SELECT c.`id`, c.`name`, c.`is_acquired`,
                        COUNT(DISTINCT CASE WHEN u.`role` = 'creator' AND u.`status` = 'active' THEN u.`id` END) AS `active_creators`
                 FROM `locations` c
                 LEFT JOIN `profiles` p ON p.`city_id` = c.`id`
                 LEFT JOIN `users` u ON u.`id` = p.`user_id`
                 WHERE c.`type` = 'city' AND c.`is_active` = 1
                 GROUP BY c.`id`, c.`name`, c.`is_acquired`
                 HAVING `active_creators` > 0 OR c.`is_acquired` = 1
                 ORDER BY c.`is_acquired` DESC, `active_creators` DESC, c.`name` ASC
                 LIMIT 8"
            )->fetchAll() ?: [];
        } catch (\Throwable $e) {
            $cityCreatorStats = [];
        }

        $trends = [
            'new_brands' => $this->countInWindow("SELECT COUNT(*) FROM `users` WHERE `role` = 'brand' AND `created_at` BETWEEN :s AND :e", $window),
            'new_creators' => $this->countInWindow("SELECT COUNT(*) FROM `users` WHERE `role` = 'creator' AND `created_at` BETWEEN :s AND :e", $window),
            'new_memberships' => $this->countInWindow("SELECT COUNT(*) FROM `memberships` WHERE `created_at` BETWEEN :s AND :e", $window),
            'payment_collection' => $this->sumInWindow("SELECT COALESCE(SUM(`amount`), 0) FROM `payments` WHERE `status` = 'approved' AND `created_at` BETWEEN :s AND :e", $window),
            'new_requirements' => $this->countInWindow("SELECT COUNT(*) FROM `requirements` WHERE `created_at` BETWEEN :s AND :e", $window),
            'new_quotations' => $this->countInWindow("SELECT COUNT(*) FROM `quotations` WHERE `created_at` BETWEEN :s AND :e", $window),
            'accepted_quotations' => $this->countInWindow("SELECT COUNT(*) FROM `quotations` WHERE `status` IN ('accepted', 'completed') AND `created_at` BETWEEN :s AND :e", $window),
            'profile_views' => $this->countInWindow("SELECT COUNT(*) FROM `profile_views` WHERE `created_at` BETWEEN :s AND :e", $window),
        ];

        return [
            'window' => $window,
            'kpis' => $kpis,
            'trends' => $trends,
            'cityCreatorStats' => $cityCreatorStats,
        ];
    }

    private function safeScalar(string $sql): int
    {
        try {
            return (int) $this->pdo->query($sql)->fetchColumn();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * @param array<string, string> $window
     */
    private function countInWindow(string $sql, array $window): int
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':s' => $window['start'], ':e' => $window['end']]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @param array<string, string> $window
     */
    private function sumInWindow(string $sql, array $window): float
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':s' => $window['start'], ':e' => $window['end']]);
        return (float) $stmt->fetchColumn();
    }
}
