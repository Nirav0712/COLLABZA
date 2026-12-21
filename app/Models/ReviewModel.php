<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

/**
 * Mutual collaboration review queries, public averages, and moderation logs.
 */
final class ReviewModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array{
     *   items: array<int, array<string, mixed>>,
     *   total: int,
     *   page: int,
     *   pages: int,
     *   average: float,
     *   distribution: array<int, int>
     * }
     */
    public function publicForUser(int $revieweeId, int $page = 1, int $perPage = 10): array
    {
        $page = max(1, $page);
        $perPage = max(5, min(30, $perPage));

        $sumStmt = $this->pdo->prepare(
            "SELECT COUNT(*) AS `cnt`, COALESCE(AVG(`rating`), 0) AS `avg_r`
             FROM `reviews` WHERE `reviewee_id` = :uid AND `status` = 'published'"
        );
        $sumStmt->execute([':uid' => $revieweeId]);
        $sum = $sumStmt->fetch() ?: ['cnt' => 0, 'avg_r' => 0];
        $total = (int) $sum['cnt'];
        $average = round((float) $sum['avg_r'], 2);

        $dist = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        $distStmt = $this->pdo->prepare(
            "SELECT `rating`, COUNT(*) AS `c` FROM `reviews`
             WHERE `reviewee_id` = :uid AND `status` = 'published' GROUP BY `rating`"
        );
        $distStmt->execute([':uid' => $revieweeId]);
        foreach ($distStmt->fetchAll() as $dr) {
            $star = (int) $dr['rating'];
            if (isset($dist[$star])) {
                $dist[$star] = (int) $dr['c'];
            }
        }

        $pages = max(1, (int) ceil($total / $perPage));
        $offset = ($page - 1) * $perPage;

        $stmt = $this->pdo->prepare(
            "SELECT rv.`id`, rv.`rating`, rv.`communication_rating`, rv.`professionalism_rating`,
                    rv.`quality_rating`, rv.`timeliness_rating`, rv.`title`, rv.`comment`, rv.`created_at`,
                    rp.`display_name` AS `reviewer_name`, rp.`username` AS `reviewer_username`,
                    u.`role` AS `reviewer_role`, req.`title` AS `requirement_title`
             FROM `reviews` rv
             JOIN `users` u ON rv.`reviewer_id` = u.`id`
             JOIN `profiles` rp ON rp.`user_id` = rv.`reviewer_id`
             LEFT JOIN `requirements` req ON rv.`requirement_id` = req.`id`
             WHERE rv.`reviewee_id` = :uid AND rv.`status` = 'published'
             ORDER BY rv.`created_at` DESC, rv.`id` DESC
             LIMIT :lim OFFSET :off"
        );
        $stmt->bindValue(':uid', $revieweeId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'average' => $average,
            'distribution' => $dist,
        ];
    }

    /**
     * Completed collaborations where $userId is Brand or Creator and can submit a mutual review.
     *
     * @return array<int, array<string, mixed>>
     */
    public function eligibleCollaborationsForUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT q.`id` AS `quotation_id`, q.`requirement_id`, q.`completed_at`,
                    r.`title` AS `requirement_title`, r.`brand_id`, q.`creator_id`,
                    bp.`display_name` AS `brand_name`, cp.`display_name` AS `creator_name`,
                    (SELECT rv.`id` FROM `reviews` rv
                     WHERE rv.`requirement_id` = q.`requirement_id`
                       AND rv.`reviewer_id` = :u_rev
                       AND rv.`reviewee_id` = CASE WHEN r.`brand_id` = :u_case THEN q.`creator_id` ELSE r.`brand_id` END
                     LIMIT 1) AS `my_review_id`
             FROM `quotations` q
             JOIN `requirements` r ON q.`requirement_id` = r.`id`
             JOIN `profiles` bp ON bp.`user_id` = r.`brand_id`
             JOIN `profiles` cp ON cp.`user_id` = q.`creator_id`
             WHERE q.`status` = 'completed'
               AND (r.`brand_id` = :u_b OR q.`creator_id` = :u_c)
             ORDER BY q.`completed_at` DESC, q.`id` DESC"
        );
        $stmt->execute([
            ':u_rev' => $userId,
            ':u_case' => $userId,
            ':u_b' => $userId,
            ':u_c' => $userId,
        ]);
        return $stmt->fetchAll();
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function adminList(array $filters = [], int $limit = 60): array
    {
        $where = ["1=1"];
        $params = [];
        if (!empty($filters['status'])) {
            $where[] = "rv.`status` = :st";
            $params[':st'] = (string) $filters['status'];
        }
        if (!empty($filters['rating'])) {
            $where[] = "rv.`rating` = :rt";
            $params[':rt'] = (int) $filters['rating'];
        }
        if (!empty($filters['search'])) {
            $where[] = "(rv.`comment` LIKE :q1 OR rvr.`display_name` LIKE :q2 OR rve.`display_name` LIKE :q3)";
            $q = '%' . trim((string) $filters['search']) . '%';
            $params[':q1'] = $q;
            $params[':q2'] = $q;
            $params[':q3'] = $q;
        }

        $sql = "SELECT rv.*, rvr.`display_name` AS `reviewer_name`, rve.`display_name` AS `reviewee_name`,
                       req.`title` AS `requirement_title`
                FROM `reviews` rv
                JOIN `profiles` rvr ON rvr.`user_id` = rv.`reviewer_id`
                JOIN `profiles` rve ON rve.`user_id` = rv.`reviewee_id`
                LEFT JOIN `requirements` req ON rv.`requirement_id` = req.`id`
                WHERE " . implode(' AND ', $where) . "
                ORDER BY FIELD(rv.`status`, 'flagged', 'published', 'hidden'), rv.`created_at` DESC
                LIMIT :lim";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function recentModerationLogs(int $limit = 30): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT rml.*, u.`full_name` AS `admin_name`
             FROM `review_moderation_logs` rml
             JOIN `users` u ON rml.`admin_id` = u.`id`
             ORDER BY rml.`created_at` DESC, rml.`id` DESC
             LIMIT :lim"
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>
     */
    public function adminSummary(): array
    {
        $total = (int) $this->pdo->query("SELECT COUNT(*) FROM `reviews`")->fetchColumn();
        $published = (int) $this->pdo->query("SELECT COUNT(*) FROM `reviews` WHERE `status` = 'published'")->fetchColumn();
        $hidden = (int) $this->pdo->query("SELECT COUNT(*) FROM `reviews` WHERE `status` = 'hidden'")->fetchColumn();
        $flagged = (int) $this->pdo->query("SELECT COUNT(*) FROM `reviews` WHERE `status` = 'flagged'")->fetchColumn();
        $avg = round((float) $this->pdo->query("SELECT COALESCE(AVG(`rating`), 0) FROM `reviews` WHERE `status` = 'published'")->fetchColumn(), 2);

        return ['total' => $total, 'published' => $published, 'hidden' => $hidden, 'flagged' => $flagged, 'avg_rating' => $avg];
    }
}
