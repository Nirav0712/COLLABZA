<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Bootstrap;
use App\Core\Database;
use App\Core\RateLimiter;
use App\Core\Sanitizer;
use App\Models\QuotationModel;
use PDO;
use RuntimeException;

/**
 * Internal conversation lifecycle enforcing the Creator-First-Message rule.
 */
final class ConversationService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Create or fetch conversation for a creator's valid quotation.
     */
    public function openOrGetForCreator(int $creatorId, int $quotationId): int
    {
        $q = (new QuotationModel($this->pdo))->findById($quotationId);
        if ($q === null || (int) $q['creator_id'] !== $creatorId) {
            throw new RuntimeException('Quotation not found or access denied.');
        }
        if ((string) $q['status'] === 'withdrawn') {
            throw new RuntimeException('Cannot open conversation for a withdrawn quotation.');
        }

        $reqId = (int) $q['requirement_id'];
        $brandId = (int) $q['brand_id'];

        return Database::transaction(function (PDO $pdo) use ($reqId, $quotationId, $brandId, $creatorId): int {
            $find = $pdo->prepare(
                "SELECT `id` FROM `conversations`
                 WHERE `requirement_id` = :rid AND `brand_id` = :bid AND `creator_id` = :cid
                 LIMIT 1 FOR UPDATE"
            );
            $find->execute([':rid' => $reqId, ':bid' => $brandId, ':cid' => $creatorId]);
            $existingId = $find->fetchColumn();
            if ($existingId) {
                return (int) $existingId;
            }

            $ins = $pdo->prepare(
                "INSERT INTO `conversations`
                 (`requirement_id`, `quotation_id`, `brand_id`, `creator_id`, `creator_started`, `mobile_unlocked`, `status`)
                 VALUES (:rid, :qid, :bid, :cid, 0, 0, 'active')"
            );
            $ins->execute([':rid' => $reqId, ':qid' => $quotationId, ':bid' => $brandId, ':cid' => $creatorId]);
            return (int) $pdo->lastInsertId();
        });
    }

    /**
     * Send a message inside a conversation, enforcing creator-first initiation & mobile unlock.
     *
     * @return array{message_id: int, unlocked_now: bool}
     */
    public function sendMessage(int $convId, int $senderId, string $rawBody): array
    {
        $sec = Bootstrap::config('security');
        $mMax = (int) ($sec['rate_limits']['message']['max'] ?? 60);
        $mWin = (int) ($sec['rate_limits']['message']['window_seconds'] ?? 300);
        $limiter = new RateLimiter($this->pdo);
        $rKey = 'msg:' . $senderId;
        if ($limiter->tooManyAttempts($rKey, $mMax)) {
            throw new RuntimeException('Message rate limit exceeded. Please wait briefly before sending again.');
        }

        $body = trim(Sanitizer::cleanString($rawBody));
        if ($body === '' || mb_strlen($body) > 2000) {
            throw new RuntimeException('Message must be between 1 and 2000 characters.');
        }

        $res = Database::transaction(function (PDO $pdo) use ($convId, $senderId, $body): array {
            $lock = $pdo->prepare("SELECT * FROM `conversations` WHERE `id` = :cid FOR UPDATE");
            $lock->execute([':cid' => $convId]);
            $conv = $lock->fetch();
            if (!$conv) {
                throw new RuntimeException('Conversation not found.');
            }

            $brandId = (int) $conv['brand_id'];
            $creatorId = (int) $conv['creator_id'];
            if ($senderId !== $brandId && $senderId !== $creatorId) {
                throw new RuntimeException('Unauthorized conversation participant.');
            }
            if ((string) $conv['status'] !== 'active') {
                throw new RuntimeException('This conversation is closed or restricted.');
            }

            // CRITICAL RULE: Creator MUST send the first message
            if ((int) $conv['creator_started'] === 0 && $senderId === $brandId) {
                throw new RuntimeException('The creator must send the first message before the brand can reply.');
            }

            // Duplicate double-submit guard (5s window)
            $dup = $pdo->prepare(
                "SELECT `id` FROM `messages`
                 WHERE `conversation_id` = :cid AND `sender_id` = :sid AND `body` = :body
                   AND `created_at` >= DATE_SUB(NOW(), INTERVAL 5 SECOND)
                 LIMIT 1"
            );
            $dup->execute([':cid' => $convId, ':sid' => $senderId, ':body' => $body]);
            if ($dupId = $dup->fetchColumn()) {
                return ['message_id' => (int) $dupId, 'unlocked_now' => false, 'recipient_id' => null];
            }

            $ins = $pdo->prepare(
                "INSERT INTO `messages` (`conversation_id`, `sender_id`, `body`) VALUES (:cid, :sid, :body)"
            );
            $ins->execute([':cid' => $convId, ':sid' => $senderId, ':body' => $body]);
            $msgId = (int) $pdo->lastInsertId();

            $unlockedNow = false;
            if ((int) $conv['creator_started'] === 0 && $senderId === $creatorId) {
                $pdo->prepare(
                    "UPDATE `conversations`
                     SET `creator_started` = 1, `mobile_unlocked` = 1, `mobile_unlocked_at` = NOW(), `last_message_at` = NOW()
                     WHERE `id` = :id"
                )->execute([':id' => $convId]);
                $unlockedNow = true;
            } else {
                $pdo->prepare("UPDATE `conversations` SET `last_message_at` = NOW() WHERE `id` = :id")
                    ->execute([':id' => $convId]);
            }

            $recipientId = $senderId === $brandId ? $creatorId : $brandId;
            return ['message_id' => $msgId, 'unlocked_now' => $unlockedNow, 'recipient_id' => $recipientId];
        });

        $limiter->hit($rKey, $mWin);

        if ($res['recipient_id'] !== null) {
            (new NotificationService($this->pdo))->send(
                (int) $res['recipient_id'],
                $res['unlocked_now'] ? 'conversation_initiated' : 'new_message',
                $res['unlocked_now'] ? 'Creator Started a Conversation' : 'New Conversation Message',
                $res['unlocked_now']
                    ? 'A creator sent the first message on your collaboration thread.'
                    : 'You have a new message in an active collaboration conversation.',
                '/conversations/' . $convId,
                0
            );
        }

        return ['message_id' => $res['message_id'], 'unlocked_now' => $res['unlocked_now']];
    }
}
