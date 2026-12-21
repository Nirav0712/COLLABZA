<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\FollowerModel;
use PDO;

/**
 * Privacy-conscious profile view tracking & aggregated analytics (never exposes raw IPs or anonymous viewers).
 */
final class ProfileAnalyticsService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Record a deduplicated profile view (1 per viewer/visitor hash per profile per day).
     */
    public function recordView(
        int $profileUserId,
        string $profileType,
        ?int $viewerUserId,
        string $rawIp,
        string $userAgent,
        string $referrer = ''
    ): bool {
        if ($profileUserId <= 0 || ($viewerUserId !== null && $viewerUserId === $profileUserId)) {
            return false;
        }

        $today = date('Y-m-d');
        $ipHash = hash('sha256', $today . '|ip|' . $rawIp);
        $uaHash = hash('sha256', $today . '|ua|' . $userAgent);
        $type = $profileType === 'brand' ? 'brand' : 'creator';
        $source = $this->classifySource($referrer);

        if ($viewerUserId !== null) {
            $dup = $this->pdo->prepare(
                "SELECT `id` FROM `profile_views`
                 WHERE `profile_user_id` = :pid AND `viewer_user_id` = :vid AND `viewed_date` = :dt
                 LIMIT 1"
            );
            $dup->execute([':pid' => $profileUserId, ':vid' => $viewerUserId, ':dt' => $today]);
        } else {
            $dup = $this->pdo->prepare(
                "SELECT `id` FROM `profile_views`
                 WHERE `profile_user_id` = :pid AND `viewer_ip_hash` = :iph AND `viewed_date` = :dt
                 LIMIT 1"
            );
            $dup->execute([':pid' => $profileUserId, ':iph' => $ipHash, ':dt' => $today]);
        }

        if ($dup->fetchColumn()) {
            return false;
        }

        $this->pdo->prepare(
            "INSERT INTO `profile_views`
             (`profile_user_id`, `viewer_user_id`, `profile_type`, `viewer_ip_hash`, `user_agent_hash`, `source_category`, `viewed_date`)
             VALUES (:pid, :vid, :ptype, :iph, :uah, :src, :dt)"
        )->execute([
            ':pid' => $profileUserId,
            ':vid' => $viewerUserId,
            ':ptype' => $type,
            ':iph' => $ipHash,
            ':uah' => $uaHash,
            ':src' => $source,
            ':dt' => $today,
        ]);

        $this->pdo->prepare("UPDATE `profiles` SET `profile_views_count` = `profile_views_count` + 1 WHERE `user_id` = :pid")
            ->execute([':pid' => $profileUserId]);

        return true;
    }

    /**
     * Aggregated owner-only analytics (anonymous visitors remain strictly anonymous).
     *
     * @return array<string, mixed>
     */
    public function dashboardStats(int $ownerUserId): array
    {
        $totalStmt = $this->pdo->prepare("SELECT COUNT(*) FROM `profile_views` WHERE `profile_user_id` = :u");
        $totalStmt->execute([':u' => $ownerUserId]);
        $totalViews = (int) $totalStmt->fetchColumn();

        $todayStmt = $this->pdo->prepare("SELECT COUNT(*) FROM `profile_views` WHERE `profile_user_id` = :u AND `viewed_date` = CURDATE()");
        $todayStmt->execute([':u' => $ownerUserId]);
        $viewsToday = (int) $todayStmt->fetchColumn();

        $v7Stmt = $this->pdo->prepare("SELECT COUNT(*) FROM `profile_views` WHERE `profile_user_id` = :u AND `viewed_date` >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)");
        $v7Stmt->execute([':u' => $ownerUserId]);
        $views7d = (int) $v7Stmt->fetchColumn();

        $v30Stmt = $this->pdo->prepare("SELECT COUNT(*) FROM `profile_views` WHERE `profile_user_id` = :u AND `viewed_date` >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)");
        $v30Stmt->execute([':u' => $ownerUserId]);
        $views30d = (int) $v30Stmt->fetchColumn();

        $trendStmt = $this->pdo->prepare(
            "SELECT DATE_FORMAT(`viewed_date`, '%Y-%m') AS `ym`, COUNT(*) AS `views`
             FROM `profile_views`
             WHERE `profile_user_id` = :u
             GROUP BY DATE_FORMAT(`viewed_date`, '%Y-%m')
             ORDER BY `ym` DESC
             LIMIT 6"
        );
        $trendStmt->execute([':u' => $ownerUserId]);
        $monthlyTrend = $trendStmt->fetchAll();

        $followCounts = (new FollowerModel($this->pdo))->countsForUser($ownerUserId);

        $profStmt = $this->pdo->prepare("SELECT `avg_rating`, `total_reviews` FROM `profiles` WHERE `user_id` = :u LIMIT 1");
        $profStmt->execute([':u' => $ownerUserId]);
        $prof = $profStmt->fetch() ?: ['avg_rating' => 0, 'total_reviews' => 0];

        return [
            'total_views' => $totalViews,
            'views_today' => $viewsToday,
            'views_7d' => $views7d,
            'views_30d' => $views30d,
            'monthly_trend' => $monthlyTrend,
            'followers' => $followCounts['followers'],
            'following' => $followCounts['following'],
            'pending_follow_requests' => $followCounts['pending_requests'],
            'avg_rating' => round((float) $prof['avg_rating'], 2),
            'total_reviews' => (int) $prof['total_reviews'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function adminOverview(): array
    {
        $total = (int) $this->pdo->query("SELECT COUNT(*) FROM `profile_views`")->fetchColumn();
        $today = (int) $this->pdo->query("SELECT COUNT(*) FROM `profile_views` WHERE `viewed_date` = CURDATE()")->fetchColumn();
        $v30 = (int) $this->pdo->query("SELECT COUNT(*) FROM `profile_views` WHERE `viewed_date` >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)")->fetchColumn();
        $trend = $this->pdo->query(
            "SELECT DATE_FORMAT(`viewed_date`, '%Y-%m') AS `ym`, COUNT(*) AS `views`
             FROM `profile_views`
             GROUP BY DATE_FORMAT(`viewed_date`, '%Y-%m')
             ORDER BY `ym` DESC
             LIMIT 6"
        )->fetchAll();

        return ['total_views' => $total, 'views_today' => $today, 'views_30d' => $v30, 'monthly_trend' => $trend];
    }

    private function classifySource(string $referrer): string
    {
        if ($referrer === '') {
            return 'direct';
        }
        $lower = strtolower($referrer);
        if (str_contains($lower, '/creators')) {
            return 'directory';
        }
        if (str_contains($lower, '/requirements') || str_contains($lower, '/leads')) {
            return 'briefs';
        }
        if (str_contains($lower, '127.0.0.1') || str_contains($lower, 'collabza')) {
            return 'internal';
        }
        return 'external';
    }
}
