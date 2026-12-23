<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Sanitizer;
use App\Models\TaxonomyModel;
use PDO;
use RuntimeException;

/**
 * Peer-to-peer Creator Recommendation workflow attached to public brand briefs.
 * Never auto-submits quotations or unlocks private contact information.
 */
final class RecommendationService
{
    private PDO $pdo;
    private AdminLogService $logs;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->logs = new AdminLogService($pdo);
    }

    public function tablesExist(): bool
    {
        $stmt = $this->pdo->query("SHOW TABLES LIKE 'creator_recommendations'");
        return $stmt !== false && $stmt->fetchColumn() !== false;
    }

    /**
     * Search active, public/follower-visible creators eligible for recommendations.
     * Returns privacy-safe public display fields only (never emails or mobile numbers).
     *
     * @return array<int, array<string, mixed>>
     */
    public function searchEligibleCreators(string $query = '', int $excludeUserId = 0, int $limit = 40): array
    {
        $sql = "SELECT p.`user_id`, p.`display_name`, p.`username`, p.`account_type`,
                       c.`name` AS `category_name`, ci.`name` AS `city_name`, st.`name` AS `state_name`
                FROM `profiles` p
                JOIN `users` u ON u.`id` = p.`user_id`
                LEFT JOIN `categories` c ON c.`id` = p.`category_id`
                LEFT JOIN `locations` ci ON ci.`id` = p.`city_id`
                LEFT JOIN `locations` st ON st.`id` = p.`state_id`
                WHERE u.`role` = 'creator'
                  AND u.`status` = 'active'
                  AND p.`moderation_status` = 'approved'
                  AND p.`privacy_level` IN ('public', 'followers')";

        $params = [];
        if ($excludeUserId > 0) {
            $sql .= " AND p.`user_id` <> :exuid";
            $params[':exuid'] = $excludeUserId;
        }
        $cleanQ = trim($query);
        if ($cleanQ !== '') {
            $sql .= " AND (p.`display_name` LIKE :q1 OR p.`username` LIKE :q2 OR ci.`name` LIKE :q3 OR c.`name` LIKE :q4)";
            $like = '%' . $cleanQ . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
        }

        $sql .= " ORDER BY p.`is_verified` DESC, p.`display_name` ASC LIMIT " . max(1, min(100, $limit));
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * @return array{id: int, requirement_id: int, creator_user_id: int}
     */
    public function recommendCreator(
        int $requirementId,
        int $recommenderUserId,
        int $creatorUserId,
        string $message = '',
        ?string $ip = null
    ): array {
        if (!$this->tablesExist()) {
            throw new RuntimeException('Recommendations module is not yet initialized in this database.');
        }
        if ($requirementId <= 0 || $creatorUserId <= 0) {
            throw new RuntimeException('Please choose a valid creator to recommend.');
        }
        if ($recommenderUserId === $creatorUserId) {
            throw new RuntimeException('You cannot recommend your own profile.');
        }

        $reqStmt = $this->pdo->prepare(
            "SELECT r.`id`, r.`title`, r.`slug`, r.`status`, r.`brand_id`,
                    COALESCE(bp.`display_name`, 'A Brand') AS `brand_name`
             FROM `requirements` r
             INNER JOIN `users` bu ON bu.`id` = r.`brand_id` AND bu.`status` = 'active'
             LEFT JOIN `profiles` bp ON bp.`user_id` = r.`brand_id`
             WHERE r.`id` = :rid
             LIMIT 1"
        );
        $reqStmt->execute([':rid' => $requirementId]);
        $req = $reqStmt->fetch();
        if (!$req || !in_array((string) $req['status'], ['open', 'in_progress'], true)) {
            throw new RuntimeException('This brief is not currently open for recommendations.');
        }

        $cStmt = $this->pdo->prepare(
            "SELECT p.`user_id`, p.`display_name`, p.`username`, p.`moderation_status`, p.`privacy_level`
             FROM `profiles` p
             JOIN `users` u ON u.`id` = p.`user_id`
             WHERE p.`user_id` = :cid
               AND u.`role` = 'creator'
               AND u.`status` = 'active'
               AND p.`moderation_status` = 'approved'
               AND p.`privacy_level` IN ('public', 'followers')
             LIMIT 1"
        );
        $cStmt->execute([':cid' => $creatorUserId]);
        $creator = $cStmt->fetch();
        if (!$creator) {
            throw new RuntimeException('Selected creator profile is unavailable or not eligible for public recommendations.');
        }

        $rateStmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM `creator_recommendations`
             WHERE `recommender_user_id` = :uid
               AND `created_at` >= DATE_SUB(NOW(), INTERVAL 1 HOUR)"
        );
        $rateStmt->execute([':uid' => $recommenderUserId]);
        if ((int) $rateStmt->fetchColumn() >= 15) {
            throw new RuntimeException('You have reached the hourly recommendation limit. Please try again later.');
        }

        $dupStmt = $this->pdo->prepare(
            "SELECT `id` FROM `creator_recommendations`
             WHERE `requirement_id` = :rid
               AND `recommender_user_id` = :ruid
               AND `creator_user_id` = :cuid
             LIMIT 1"
        );
        $dupStmt->execute([
            ':rid' => $requirementId,
            ':ruid' => $recommenderUserId,
            ':cuid' => $creatorUserId,
        ]);
        if ($dupStmt->fetchColumn()) {
            throw new RuntimeException('You have already recommended this creator for this brief.');
        }

        $cleanMsg = Sanitizer::cleanText($message, 500);
        $ins = $this->pdo->prepare(
            "INSERT INTO `creator_recommendations`
             (`requirement_id`, `recommender_user_id`, `creator_user_id`, `message`, `status`)
             VALUES (:rid, :ruid, :cuid, :msg, 'pending')"
        );
        $ins->execute([
            ':rid' => $requirementId,
            ':ruid' => $recommenderUserId,
            ':cuid' => $creatorUserId,
            ':msg' => $cleanMsg !== '' ? $cleanMsg : null,
        ]);
        $recId = (int) $this->pdo->lastInsertId();

        $briefTitle = Sanitizer::cleanText((string) $req['title'], 120);
        $notifMessage = 'You have been recommended for a collaboration opportunity: ' . $briefTitle;
        (new NotificationService($this->pdo))->send(
            $creatorUserId,
            'creator_recommendation',
            'You have been recommended for a collaboration opportunity',
            $notifMessage,
            '/creator/recommendations',
            0
        );

        $this->logs->record($recommenderUserId, 'recommendation.created', 'creator_recommendation', $recId, [
            'requirement_id' => $requirementId,
            'creator_user_id' => $creatorUserId,
        ], $ip, 'recommendations', 'Recommended creator for brand brief');

        return [
            'id' => $recId,
            'requirement_id' => $requirementId,
            'creator_user_id' => $creatorUserId,
        ];
    }

    /**
     * Incoming recommendations for an authenticated creator. Never exposes recommender contact info.
     *
     * @return array<int, array<string, mixed>>
     */
    public function forCreator(int $creatorUserId, int $limit = 50): array
    {
        if (!$this->tablesExist()) {
            return [];
        }
        $stmt = $this->pdo->prepare(
            "SELECT cr.`id`, cr.`requirement_id`, cr.`message`, cr.`status`, cr.`viewed_at`, cr.`created_at`,
                    r.`title` AS `brief_title`, r.`slug` AS `brief_slug`, r.`status` AS `brief_status`,
                    r.`budget_min`, r.`budget_max`, r.`currency`, r.`deadline`, r.`project_duration`, r.`is_remote`,
                    c.`name` AS `category_name`,
                    ci.`name` AS `city_name`, st.`name` AS `state_name`,
                    COALESCE(bp.`display_name`, 'Verified Brand') AS `brand_name`,
                    COALESCE(rp.`display_name`, u.`full_name`, 'COLLABZA Member') AS `recommender_name`,
                    u.`role` AS `recommender_role`
             FROM `creator_recommendations` cr
             JOIN `requirements` r ON r.`id` = cr.`requirement_id`
             JOIN `users` u ON u.`id` = cr.`recommender_user_id`
             LEFT JOIN `profiles` rp ON rp.`user_id` = cr.`recommender_user_id`
             LEFT JOIN `profiles` bp ON bp.`user_id` = r.`brand_id`
             LEFT JOIN `categories` c ON c.`id` = r.`category_id`
             LEFT JOIN `locations` ci ON ci.`id` = r.`city_id`
             LEFT JOIN `locations` st ON st.`id` = r.`state_id`
             WHERE cr.`creator_user_id` = :cuid
               AND cr.`status` <> 'flagged'
             ORDER BY FIELD(cr.`status`, 'pending', 'viewed', 'applied', 'dismissed'), cr.`created_at` DESC
             LIMIT :lim"
        );
        $stmt->bindValue(':cuid', $creatorUserId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', max(1, min(100, $limit)), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }

    public function countPendingForCreator(int $creatorUserId): int
    {
        if (!$this->tablesExist()) {
            return 0;
        }
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM `creator_recommendations`
             WHERE `creator_user_id` = :cuid AND `status` = 'pending'"
        );
        $stmt->execute([':cuid' => $creatorUserId]);
        return (int) $stmt->fetchColumn();
    }

    public function updateCreatorStatus(int $recommendationId, int $creatorUserId, string $status): void
    {
        if (!$this->tablesExist() || !in_array($status, ['viewed', 'dismissed'], true)) {
            return;
        }
        $stmt = $this->pdo->prepare(
            "UPDATE `creator_recommendations`
             SET `status` = :st,
                 `viewed_at` = COALESCE(`viewed_at`, NOW()),
                 `updated_at` = NOW()
             WHERE `id` = :id
               AND `creator_user_id` = :cuid
               AND `status` <> 'flagged'"
        );
        $stmt->execute([
            ':st' => $status,
            ':id' => $recommendationId,
            ':cuid' => $creatorUserId,
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listForAdmin(string $status = '', int $limit = 100): array
    {
        if (!$this->tablesExist()) {
            return [];
        }
        $sql = "SELECT cr.*,
                       r.`title` AS `brief_title`, r.`slug` AS `brief_slug`, r.`status` AS `brief_status`,
                       COALESCE(cp.`display_name`, cu.`full_name`) AS `creator_name`, cp.`username` AS `creator_username`,
                       cp.`account_type` AS `creator_type`,
                       COALESCE(rp.`display_name`, ru.`full_name`) AS `recommender_name`, ru.`role` AS `recommender_role`
                FROM `creator_recommendations` cr
                JOIN `requirements` r ON r.`id` = cr.`requirement_id`
                JOIN `users` cu ON cu.`id` = cr.`creator_user_id`
                LEFT JOIN `profiles` cp ON cp.`user_id` = cr.`creator_user_id`
                JOIN `users` ru ON ru.`id` = cr.`recommender_user_id`
                LEFT JOIN `profiles` rp ON rp.`user_id` = cr.`recommender_user_id`
                WHERE 1=1";
        $params = [];
        if ($status !== '' && in_array($status, ['pending', 'viewed', 'applied', 'dismissed', 'flagged'], true)) {
            $sql .= " AND cr.`status` = :st";
            $params[':st'] = $status;
        }
        $sql .= " ORDER BY cr.`created_at` DESC, cr.`id` DESC LIMIT " . max(1, min(200, $limit));
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll() ?: [];
        $types = TaxonomyModel::creatorTypes();
        foreach ($rows as &$row) {
            $t = (string) ($row['creator_type'] ?? 'influencer');
            $row['creator_type_label'] = $types[$t] ?? ucwords(str_replace('_', ' ', $t));
        }
        unset($row);
        return $rows;
    }

    public function moderate(int $adminUserId, int $recommendationId, string $status, string $note = '', ?string $ip = null): void
    {
        if (!$this->tablesExist()) {
            throw new RuntimeException('Recommendations table unavailable.');
        }
        if (!in_array($status, ['pending', 'viewed', 'dismissed', 'flagged'], true)) {
            throw new RuntimeException('Invalid recommendation status.');
        }
        $cleanNote = Sanitizer::cleanText($note, 255);
        $stmt = $this->pdo->prepare(
            "UPDATE `creator_recommendations`
             SET `status` = :st, `moderation_note` = :note, `updated_at` = NOW()
             WHERE `id` = :id"
        );
        $stmt->execute([
            ':st' => $status,
            ':note' => $cleanNote !== '' ? $cleanNote : null,
            ':id' => $recommendationId,
        ]);
        $this->logs->record($adminUserId, 'recommendation.moderated', 'creator_recommendation', $recommendationId, [
            'status' => $status,
            'moderation_note' => $cleanNote,
        ], $ip, 'recommendations', 'Moderated creator recommendation');
    }
}
