<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

/**
 * Authoritative backend gatekeeper for COLLABZA's conversation-specific mobile unlock rule.
 *
 * Mobile numbers unlock ONLY inside a specific active conversation when:
 * 1. Viewer is an actual participant (brand_id or creator_id).
 * 2. Conversation links a valid requirement and non-withdrawn quotation.
 * 3. The creator has sent at least one actual message in that exact conversation.
 */
final class ConversationContactUnlockService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array{
     *   unlocked: bool,
     *   other_name: ?string,
     *   other_mobile: ?string,
     *   unlocked_at: ?string,
     *   reason: string
     * }
     */
    public function evaluateUnlock(int $conversationId, int $viewerUserId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT c.*, q.`status` AS `quotation_status`
             FROM `conversations` c
             LEFT JOIN `quotations` q ON c.`quotation_id` = q.`id`
             WHERE c.`id` = :cid
             LIMIT 1"
        );
        $stmt->execute([':cid' => $conversationId]);
        $conv = $stmt->fetch();

        if (!$conv) {
            return ['unlocked' => false, 'other_name' => null, 'other_mobile' => null, 'unlocked_at' => null, 'reason' => 'Conversation not found.'];
        }

        $brandId = (int) $conv['brand_id'];
        $creatorId = (int) $conv['creator_id'];
        if ($viewerUserId !== $brandId && $viewerUserId !== $creatorId) {
            return ['unlocked' => false, 'other_name' => null, 'other_mobile' => null, 'unlocked_at' => null, 'reason' => 'Unauthorized participant.'];
        }

        if ((string) $conv['status'] !== 'active') {
            return ['unlocked' => false, 'other_name' => null, 'other_mobile' => null, 'unlocked_at' => null, 'reason' => 'Conversation is not active; contact visibility revoked.'];
        }

        if (empty($conv['requirement_id']) || empty($conv['quotation_id']) || (string) ($conv['quotation_status'] ?? '') === 'withdrawn') {
            return ['unlocked' => false, 'other_name' => null, 'other_mobile' => null, 'unlocked_at' => null, 'reason' => 'Valid collaboration quotation required.'];
        }

        // Verify both flag AND actual creator message record in this exact conversation
        if ((int) $conv['creator_started'] !== 1) {
            return ['unlocked' => false, 'other_name' => null, 'other_mobile' => null, 'unlocked_at' => null, 'reason' => 'Locked until the creator sends the first message.'];
        }

        $msgStmt = $this->pdo->prepare(
            "SELECT `id` FROM `messages` WHERE `conversation_id` = :cid AND `sender_id` = :creator_id LIMIT 1"
        );
        $msgStmt->execute([':cid' => $conversationId, ':creator_id' => $creatorId]);
        if (!$msgStmt->fetchColumn()) {
            return ['unlocked' => false, 'other_name' => null, 'other_mobile' => null, 'unlocked_at' => null, 'reason' => 'Locked until the creator sends the first message.'];
        }

        $otherUserId = $viewerUserId === $brandId ? $creatorId : $brandId;
        $profStmt = $this->pdo->prepare(
            "SELECT p.`display_name`, p.`mobile_number`
             FROM `users` u
             JOIN `profiles` p ON p.`user_id` = u.`id`
             WHERE u.`id` = :uid AND u.`status` = 'active'
             LIMIT 1"
        );
        $profStmt->execute([':uid' => $otherUserId]);
        $other = $profStmt->fetch();

        if (!$other || empty($other['mobile_number'])) {
            return ['unlocked' => false, 'other_name' => $other['display_name'] ?? null, 'other_mobile' => null, 'unlocked_at' => null, 'reason' => 'Participant contact unavailable.'];
        }

        return [
            'unlocked' => true,
            'other_name' => (string) $other['display_name'],
            'other_mobile' => (string) $other['mobile_number'],
            'unlocked_at' => (string) ($conv['mobile_unlocked_at'] ?? ''),
            'reason' => 'Contact unlocked for this collaboration.',
        ];
    }
}
