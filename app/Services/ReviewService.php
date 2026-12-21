<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\RateLimiter;
use App\Core\Sanitizer;
use PDO;
use RuntimeException;

/**
 * Mutual review submission (strictly gated on completed collaborations) & Admin moderation.
 */
final class ReviewService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @param array<string, mixed> $input
     */
    public function submitReview(int $reviewerId, int $quotationId, array $input): int
    {
        $limiter = new RateLimiter($this->pdo);
        $rKey = 'review:' . $reviewerId;
        if ($limiter->tooManyAttempts($rKey, 10)) {
            throw new RuntimeException('Too many review submissions. Please wait before trying again.');
        }

        $overall = (int) ($input['rating'] ?? 0);
        $comm = (int) ($input['communication_rating'] ?? $overall);
        $prof = (int) ($input['professionalism_rating'] ?? $overall);
        $qual = (int) ($input['quality_rating'] ?? $overall);
        $time = (int) ($input['timeliness_rating'] ?? $overall);

        foreach ([$overall, $comm, $prof, $qual, $time] as $rVal) {
            if ($rVal < 1 || $rVal > 5) {
                throw new RuntimeException('All ratings must be between 1 and 5 stars.');
            }
        }

        $comment = trim(Sanitizer::cleanString((string) ($input['comment'] ?? '')));
        if (mb_strlen($comment) < 10 || mb_strlen($comment) > 2000) {
            throw new RuntimeException('Review feedback must be between 10 and 2000 characters.');
        }
        $title = trim(Sanitizer::cleanString((string) ($input['title'] ?? '')));
        $title = $title !== '' ? mb_substr($title, 0, 160) : null;

        $result = Database::transaction(function (PDO $pdo) use (
            $reviewerId,
            $quotationId,
            $overall,
            $comm,
            $prof,
            $qual,
            $time,
            $title,
            $comment
        ): array {
            $qStmt = $pdo->prepare(
                "SELECT q.`id`, q.`requirement_id`, q.`creator_id`, q.`status`, r.`brand_id`, r.`title` AS `req_title`
                 FROM `quotations` q
                 JOIN `requirements` r ON q.`requirement_id` = r.`id`
                 WHERE q.`id` = :qid
                 LIMIT 1 FOR UPDATE"
            );
            $qStmt->execute([':qid' => $quotationId]);
            $q = $qStmt->fetch();

            if (!$q) {
                throw new RuntimeException('Collaboration quotation not found.');
            }
            if ((string) $q['status'] !== 'completed') {
                throw new RuntimeException('Reviews can only be submitted after the collaboration is marked completed.');
            }

            $brandId = (int) $q['brand_id'];
            $creatorId = (int) $q['creator_id'];
            if ($reviewerId === $brandId) {
                $revieweeId = $creatorId;
            } elseif ($reviewerId === $creatorId) {
                $revieweeId = $brandId;
            } else {
                throw new RuntimeException('You are not a participant of this collaboration.');
            }

            $reqId = (int) $q['requirement_id'];
            $dupStmt = $pdo->prepare(
                "SELECT `id` FROM `reviews`
                 WHERE `requirement_id` = :rid AND `reviewer_id` = :rvr AND `reviewee_id` = :rve
                 LIMIT 1 FOR UPDATE"
            );
            $dupStmt->execute([':rid' => $reqId, ':rvr' => $reviewerId, ':rve' => $revieweeId]);
            if ($dupStmt->fetchColumn()) {
                throw new RuntimeException('You have already reviewed this participant for this collaboration.');
            }

            $ins = $pdo->prepare(
                "INSERT INTO `reviews`
                 (`requirement_id`, `quotation_id`, `reviewer_id`, `reviewee_id`, `rating`,
                  `communication_rating`, `professionalism_rating`, `quality_rating`, `timeliness_rating`,
                  `title`, `comment`, `status`)
                 VALUES
                 (:rid, :qid, :rvr, :rve, :rat, :comm, :prof, :qual, :tim, :title, :comment, 'published')"
            );
            $ins->execute([
                ':rid' => $reqId,
                ':qid' => $quotationId,
                ':rvr' => $reviewerId,
                ':rve' => $revieweeId,
                ':rat' => $overall,
                ':comm' => $comm,
                ':prof' => $prof,
                ':qual' => $qual,
                ':tim' => $time,
                ':title' => $title,
                ':comment' => $comment,
            ]);
            $reviewId = (int) $pdo->lastInsertId();

            $this->recomputeUserRating($pdo, $revieweeId);
            return ['review_id' => $reviewId, 'reviewee_id' => $revieweeId, 'req_title' => (string) $q['req_title']];
        });

        $limiter->hit($rKey, 3600);

        (new NotificationService($this->pdo))->send(
            $result['reviewee_id'],
            'new_review',
            'New Collaboration Review Received',
            "You received a {$overall}-star review for '{$result['req_title']}'.",
            '/reviews',
            10
        );

        return $result['review_id'];
    }

    public function moderate(int $reviewId, int $adminId, string $action, string $reason, string $ip = '0.0.0.0'): void
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new RuntimeException('A moderation reason is mandatory.');
        }

        $newStatus = $action === 'hide' ? 'hidden' : ($action === 'restore' ? 'published' : '');
        if ($newStatus === '') {
            throw new RuntimeException('Invalid review moderation action.');
        }

        $info = Database::transaction(function (PDO $pdo) use ($reviewId, $adminId, $newStatus, $reason): array {
            $lock = $pdo->prepare("SELECT * FROM `reviews` WHERE `id` = :id LIMIT 1 FOR UPDATE");
            $lock->execute([':id' => $reviewId]);
            $row = $lock->fetch();
            if (!$row) {
                throw new RuntimeException('Review not found.');
            }

            $prev = (string) $row['status'];
            $pdo->prepare(
                "UPDATE `reviews`
                 SET `status` = :st, `moderation_reason` = :reason, `moderated_by` = :aby, `moderated_at` = NOW()
                 WHERE `id` = :id"
            )->execute([':st' => $newStatus, ':reason' => $reason, ':aby' => $adminId, ':id' => $reviewId]);

            $pdo->prepare(
                "INSERT INTO `review_moderation_logs` (`review_id`, `admin_id`, `previous_status`, `new_status`, `reason`)
                 VALUES (:rid, :aid, :prev, :new, :reason)"
            )->execute([
                ':rid' => $reviewId,
                ':aid' => $adminId,
                ':prev' => $prev,
                ':new' => $newStatus,
                ':reason' => $reason,
            ]);

            $this->recomputeUserRating($pdo, (int) $row['reviewee_id']);
            return ['prev' => $prev, 'reviewee_id' => (int) $row['reviewee_id'], 'reviewer_id' => (int) $row['reviewer_id']];
        });

        (new AdminLogService($this->pdo))->record($adminId, 'review.' . $action, 'review', $reviewId, [
            'previous_status' => $info['prev'],
            'new_status' => $newStatus,
            'reason' => $reason,
        ], $ip);

        (new NotificationService($this->pdo))->send(
            $info['reviewer_id'],
            'review_moderated',
            'Review Moderation Update',
            "Your review status was updated to {$newStatus}: {$reason}",
            '/reviews',
            5
        );
    }

    private function recomputeUserRating(PDO $pdo, int $userId): void
    {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) AS `cnt`, COALESCE(AVG(`rating`), 0) AS `avg_r`
             FROM `reviews` WHERE `reviewee_id` = :uid AND `status` = 'published'"
        );
        $stmt->execute([':uid' => $userId]);
        $row = $stmt->fetch() ?: ['cnt' => 0, 'avg_r' => 0];

        $pdo->prepare(
            "UPDATE `profiles` SET `avg_rating` = :avg, `total_reviews` = :cnt WHERE `user_id` = :uid"
        )->execute([
            ':avg' => round((float) $row['avg_r'], 2),
            ':cnt' => (int) $row['cnt'],
            ':uid' => $userId,
        ]);
    }
}
