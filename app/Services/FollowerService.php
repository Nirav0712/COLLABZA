<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\RateLimiter;
use App\Models\PrivacySettingsModel;
use PDO;
use RuntimeException;

/**
 * Privacy-respecting Follow & Follow Request lifecycle service.
 */
final class FollowerService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array{status: string, message: string}
     */
    public function follow(int $actorId, int $targetUserId): array
    {
        if ($actorId <= 0 || $targetUserId <= 0 || $actorId === $targetUserId) {
            throw new RuntimeException('You cannot follow yourself or an invalid account.');
        }

        $limiter = new RateLimiter($this->pdo);
        $rKey = 'follow:' . $actorId;
        if ($limiter->tooManyAttempts($rKey, 60)) {
            throw new RuntimeException('Too many follow actions. Please wait a moment.');
        }

        $stmt = $this->pdo->prepare(
            "SELECT u.`id`, u.`role`, u.`status`, p.`display_name`, p.`username`, p.`privacy_level`
             FROM `users` u
             JOIN `profiles` p ON p.`user_id` = u.`id`
             WHERE u.`id` = :tid AND u.`status` = 'active' AND u.`role` IN ('brand', 'creator')
             LIMIT 1"
        );
        $stmt->execute([':tid' => $targetUserId]);
        $target = $stmt->fetch();
        if (!$target) {
            throw new RuntimeException('Target account not found or unavailable.');
        }

        $privacy = (new PrivacySettingsModel($this->pdo))->getOrDefault(
            $targetUserId,
            (string) ($target['privacy_level'] ?? 'public')
        );
        $requiresApproval = ($privacy['profile_visibility'] ?? 'public') !== 'public';
        $desiredStatus = $requiresApproval ? 'pending' : 'accepted';

        $outcome = Database::transaction(function (PDO $pdo) use ($actorId, $targetUserId, $desiredStatus): string {
            $lock = $pdo->prepare(
                "SELECT `id`, `status` FROM `followers` WHERE `follower_id` = :fid AND `following_id` = :tid LIMIT 1 FOR UPDATE"
            );
            $lock->execute([':fid' => $actorId, ':tid' => $targetUserId]);
            $existing = $lock->fetch();

            if ($existing) {
                $cur = (string) $existing['status'];
                if ($cur === 'accepted' || $cur === 'pending') {
                    return $cur;
                }
                if ($cur === 'blocked') {
                    throw new RuntimeException('You cannot follow this account.');
                }
                $pdo->prepare("UPDATE `followers` SET `status` = :st WHERE `id` = :id")
                    ->execute([':st' => $desiredStatus, ':id' => (int) $existing['id']]);
                return $desiredStatus;
            }

            $pdo->prepare(
                "INSERT INTO `followers` (`follower_id`, `following_id`, `status`) VALUES (:fid, :tid, :st)"
            )->execute([':fid' => $actorId, ':tid' => $targetUserId, ':st' => $desiredStatus]);
            return $desiredStatus;
        });

        $limiter->hit($rKey, 300);

        $notif = new NotificationService($this->pdo);
        if ($outcome === 'accepted') {
            $notif->send(
                $targetUserId,
                'new_follower',
                'New Follower',
                'A COLLABZA member started following your profile.',
                '/followers',
                60
            );
            return ['status' => 'accepted', 'message' => 'You are now following ' . (string) $target['display_name'] . '.'];
        }

        $notif->send(
            $targetUserId,
            'follow_request_received',
            'New Follow Request',
            'You received a new follow request awaiting approval.',
            '/followers',
            60
        );
        return ['status' => 'pending', 'message' => 'Follow request sent to ' . (string) $target['display_name'] . '.'];
    }

    public function respondToRequest(int $followId, int $ownerId, string $decision): void
    {
        if (!in_array($decision, ['accepted', 'rejected'], true)) {
            throw new RuntimeException('Invalid follow request decision.');
        }

        $followerId = Database::transaction(function (PDO $pdo) use ($followId, $ownerId, $decision): int {
            $lock = $pdo->prepare("SELECT * FROM `followers` WHERE `id` = :id LIMIT 1 FOR UPDATE");
            $lock->execute([':id' => $followId]);
            $row = $lock->fetch();
            if (!$row || (int) $row['following_id'] !== $ownerId) {
                throw new RuntimeException('Follow request not found or access denied.');
            }
            if ((string) $row['status'] !== 'pending') {
                throw new RuntimeException('This follow request has already been processed.');
            }

            $pdo->prepare("UPDATE `followers` SET `status` = :st WHERE `id` = :id")
                ->execute([':st' => $decision, ':id' => $followId]);
            return (int) $row['follower_id'];
        });

        (new NotificationService($this->pdo))->send(
            $followerId,
            $decision === 'accepted' ? 'follow_request_accepted' : 'follow_request_rejected',
            $decision === 'accepted' ? 'Follow Request Accepted' : 'Follow Request Declined',
            $decision === 'accepted'
                ? 'Your follow request was accepted.'
                : 'Your follow request was declined.',
            '/following',
            10
        );
    }

    public function cancelOrUnfollow(int $actorId, int $targetUserId): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE `followers` SET `status` = 'cancelled'
             WHERE `follower_id` = :fid AND `following_id` = :tid AND `status` IN ('pending', 'accepted')"
        );
        $stmt->execute([':fid' => $actorId, ':tid' => $targetUserId]);
    }

    public function removeFollower(int $ownerId, int $followerUserId): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE `followers` SET `status` = 'cancelled'
             WHERE `following_id` = :oid AND `follower_id` = :fid AND `status` = 'accepted'"
        );
        $stmt->execute([':oid' => $ownerId, ':fid' => $followerUserId]);
    }
}
