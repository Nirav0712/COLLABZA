<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Database;
use App\Core\Sanitizer;
use App\Core\Uploader;
use PDO;
use RuntimeException;

/**
 * Support Ticketing Service: Categories, City/Partner Territory Routing,
 * User & Staff Messaging, Internal Notes Privacy, Reopening, and 24h Automatic Escalation.
 */
final class SupportService
{
    private PDO $pdo;
    private AdminLogService $logs;
    private NotificationService $notifications;

    public const STATUSES = [
        'open' => 'Open',
        'assigned' => 'Assigned',
        'in_progress' => 'In Progress',
        'waiting_user' => 'Waiting for User',
        'resolved' => 'Resolved',
        'closed' => 'Closed',
        'escalated' => 'Escalated',
    ];

    public const PRIORITIES = [
        'low' => 'Low',
        'medium' => 'Normal',
        'high' => 'High',
        'urgent' => 'Urgent',
    ];

    public const GUEST_ROLES = [
        'brand' => 'Brand',
        'creator' => 'Creator',
        'agency' => 'Agency',
        'production_team' => 'Production Team',
        'other' => 'Other',
    ];

    public const RELATED_MODULES = [
        'account' => 'Login & Account',
        'profile' => 'Profile & Categories',
        'portfolio' => 'Portfolio & Social Links',
        'membership' => 'Membership & Packages',
        'payment' => 'Manual Payments',
        'kyc' => 'KYC Verification',
        'requirements' => 'Requirements & Leads',
        'quotations' => 'Quotations',
        'conversations' => 'Conversations & Messaging',
        'ranking' => 'Hyperlocal Ranking',
        'technical' => 'Technical / Bug',
        'other' => 'Other',
    ];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->logs = new AdminLogService($pdo);
        $this->notifications = new NotificationService($pdo);
    }

    public function tablesExist(): bool
    {
        try {
            return (int) $this->pdo->query(
                "SELECT COUNT(*) FROM `information_schema`.`TABLES`
                 WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'support_tickets'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function categories(bool $activeOnly = true): array
    {
        if (!$this->tablesExist()) {
            return [];
        }
        $where = $activeOnly ? "WHERE `is_active` = 1" : "";
        return $this->pdo->query(
            "SELECT * FROM `support_categories` {$where} ORDER BY `sort_order` ASC, `id` ASC"
        )->fetchAll() ?: [];
    }

    public function saveCategory(int $actorId, ?int $id, string $name, string $description, string $defaultPriority, int $sortOrder, int $isActive, ?string $ip = null): int
    {
        $cleanName = Sanitizer::cleanText($name, 120);
        if (mb_strlen($cleanName) < 2) {
            throw new RuntimeException('Category name is required.');
        }
        if (!isset(self::PRIORITIES[$defaultPriority])) {
            $defaultPriority = 'medium';
        }
        $slug = Sanitizer::slugify($cleanName);
        $dup = $this->pdo->prepare("SELECT `id` FROM `support_categories` WHERE `slug` = :s AND `id` <> :eid LIMIT 1");
        $dup->execute([':s' => $slug, ':eid' => (int) ($id ?? 0)]);
        if ($dup->fetchColumn()) {
            throw new RuntimeException('A support category with this name already exists.');
        }

        if ($id !== null && $id > 0) {
            $this->pdo->prepare(
                "UPDATE `support_categories`
                 SET `name` = :n, `slug` = :s, `description` = :d, `default_priority` = :p, `sort_order` = :o, `is_active` = :a
                 WHERE `id` = :id"
            )->execute([
                ':n' => $cleanName,
                ':s' => $slug,
                ':d' => $description !== '' ? Sanitizer::cleanText($description, 255) : null,
                ':p' => $defaultPriority,
                ':o' => max(0, $sortOrder),
                ':a' => $isActive ? 1 : 0,
                ':id' => $id,
            ]);
            $this->logs->record($actorId, 'support.category_updated', 'support_category', $id, ['name' => $cleanName], $ip, 'support');
            return $id;
        }

        $this->pdo->prepare(
            "INSERT INTO `support_categories` (`name`, `slug`, `description`, `default_priority`, `sort_order`, `is_active`)
             VALUES (:n, :s, :d, :p, :o, :a)"
        )->execute([
            ':n' => $cleanName,
            ':s' => $slug,
            ':d' => $description !== '' ? Sanitizer::cleanText($description, 255) : null,
            ':p' => $defaultPriority,
            ':o' => max(0, $sortOrder),
            ':a' => $isActive ? 1 : 0,
        ]);
        $newId = (int) $this->pdo->lastInsertId();
        $this->logs->record($actorId, 'support.category_created', 'support_category', $newId, ['name' => $cleanName], $ip, 'support');
        return $newId;
    }

    /**
     * Smart Support Ticket Routing Priority:
     * 1. Identify user's/ticket's registered city.
     * 2. Verify city is active AND marked Acquired (`is_acquired = 1`).
     * 3. Check if an active support partner holds active territory for that locality/city.
     * 4. Assign to that partner if eligible; NEVER route to unrelated city's partner.
     * 5. Fall back directly to Superadmin if city is unassigned, unacquired, inactive, or lacks active partner.
     *
     * @return array{partner_id: ?int, queue: string, partner_name: ?string, partner_admin_user_id: ?int, routing_reason: string}
     */
    public function resolveTerritoryRouting(?int $userId, ?int $countryId, ?int $stateId, ?int $cityId, ?int $localityId): array
    {
        if (($cityId === null || $cityId <= 0) && $localityId !== null && $localityId > 0) {
            $pLoc = $this->pdo->prepare("SELECT `parent_id` FROM `locations` WHERE `id` = :lid AND `type` = 'locality' LIMIT 1");
            $pLoc->execute([':lid' => $localityId]);
            $resolvedCid = (int) $pLoc->fetchColumn();
            if ($resolvedCid > 0) {
                $cityId = $resolvedCid;
            }
        }

        if ($cityId === null || $cityId <= 0) {
            return [
                'partner_id' => null,
                'queue' => 'superadmin',
                'partner_name' => null,
                'partner_admin_user_id' => null,
                'routing_reason' => 'No registered city provided; routed directly to Superadmin.',
            ];
        }

        $cStmt = $this->pdo->prepare("SELECT `id`, `name`, `is_active`, `is_acquired` FROM `locations` WHERE `id` = :cid AND `type` = 'city' LIMIT 1");
        $cStmt->execute([':cid' => $cityId]);
        $cityRow = $cStmt->fetch();

        if (!$cityRow || (int) $cityRow['is_active'] !== 1 || (int) ($cityRow['is_acquired'] ?? 0) !== 1) {
            $cityLabel = $cityRow ? (string) $cityRow['name'] : ('#' . $cityId);
            return [
                'partner_id' => null,
                'queue' => 'superadmin',
                'partner_name' => null,
                'partner_admin_user_id' => null,
                'routing_reason' => 'City "' . $cityLabel . '" is not currently acquired/active; routed directly to Superadmin.',
            ];
        }

        // Validate locality belongs to this acquired city
        $validLocId = null;
        if ($localityId !== null && $localityId > 0) {
            $lChk = $this->pdo->prepare("SELECT `id` FROM `locations` WHERE `id` = :lid AND `parent_id` = :cid AND `type` = 'locality' AND `is_active` = 1 LIMIT 1");
            $lChk->execute([':lid' => $localityId, ':cid' => $cityId]);
            if ($lChk->fetchColumn()) {
                $validLocId = $localityId;
            }
        }

        // Match active partner strictly for this acquired city/locality (never unrelated cities)
        $locCandidates = array_values(array_unique(array_filter([$validLocId, $cityId])));
        $ph = implode(',', array_fill(0, count($locCandidates), '?'));
        $tStmt = $this->pdo->prepare(
            "SELECT p.`id`, p.`partner_name`, p.`partner_admin_user_id`
             FROM `partner_territories` pt
             INNER JOIN `partners` p ON p.`id` = pt.`partner_id` AND p.`status` = 'active'
             WHERE pt.`is_active` = 1 AND pt.`location_id` IN ({$ph})
             ORDER BY FIELD(pt.`scope_level`, 'locality', 'area', 'city', 'district', 'state', 'country') ASC, pt.`priority` ASC, pt.`id` ASC
             LIMIT 1"
        );
        $tStmt->execute($locCandidates);
        $tp = $tStmt->fetch();
        if ($tp) {
            return [
                'partner_id' => (int) $tp['id'],
                'queue' => 'partner',
                'partner_name' => (string) $tp['partner_name'],
                'partner_admin_user_id' => !empty($tp['partner_admin_user_id']) ? (int) $tp['partner_admin_user_id'] : null,
                'routing_reason' => 'Auto-routed via acquired city "' . $cityRow['name'] . '" to Partner: ' . $tp['partner_name'],
            ];
        }

        return [
            'partner_id' => null,
            'queue' => 'superadmin',
            'partner_name' => null,
            'partner_admin_user_id' => null,
            'routing_reason' => 'No active support partner assigned to "' . $cityRow['name'] . '"; routed directly to Superadmin.',
        ];
    }

    /**
     * @param array<string, mixed>|null $user Authenticated user or null for Guest support submission
     * @param array<string, mixed> $input
     * @param array<string, mixed>|null $attachmentFile
     * @return array{id: int, ticket_ref: string, assigned_queue: string, assigned_partner_id: ?int, guest_access_code: ?string}
     */
    public function createTicket(
        ?array $user,
        array $input,
        ?array $attachmentFile = null,
        ?string $storageBaseDir = null,
        bool $requireHttpUpload = true
    ): array {
        if (trim((string) ($input['support_website_hp'] ?? '')) !== '') {
            throw new RuntimeException('Invalid submission detected.');
        }

        $isGuest = $user === null || empty($user['id']);
        $userId = $isGuest ? null : (int) $user['id'];
        $guestName = null;
        $guestEmail = null;
        $guestCodePlain = null;
        $guestCodeHash = null;
        $guestCityName = null;

        if ($isGuest) {
            $guestName = Sanitizer::cleanText((string) ($input['guest_name'] ?? $input['name'] ?? ''), 120);
            $guestEmail = Sanitizer::normalizeEmail((string) ($input['guest_email'] ?? $input['email'] ?? ''));
            if (mb_strlen($guestName) < 2) {
                throw new RuntimeException('Your full name is required to submit a support ticket.');
            }
            if ($guestEmail === '' || filter_var($guestEmail, FILTER_VALIDATE_EMAIL) === false) {
                throw new RuntimeException('A valid email address is required for ticket verification.');
            }
            $rawRole = strtolower(trim((string) ($input['user_role'] ?? 'other')));
            $userRole = isset(self::GUEST_ROLES[$rawRole]) ? $rawRole : 'other';
            $guestCodePlain = strtoupper(bin2hex(random_bytes(4)));
            $guestCodeHash = hash('sha256', $guestCodePlain);
            $guestCityName = Sanitizer::cleanText((string) ($input['guest_city_name'] ?? ''), 120) ?: null;
        } else {
            $userRole = (string) ($user['role'] ?? 'creator');
        }

        $categoryId = (int) ($input['category_id'] ?? 0);
        $cChk = $this->pdo->prepare("SELECT `id`, `default_priority` FROM `support_categories` WHERE `id` = :cid AND `is_active` = 1 LIMIT 1");
        $cChk->execute([':cid' => $categoryId]);
        $catRow = $cChk->fetch();
        if (!$catRow) {
            throw new RuntimeException('Please select a valid issue category.');
        }

        $subject = Sanitizer::cleanText((string) ($input['subject'] ?? ''), 200);
        $description = Sanitizer::cleanText((string) ($input['description'] ?? ''), 4000);
        if (mb_strlen($subject) < 4) {
            throw new RuntimeException('Ticket subject must be at least 4 characters.');
        }
        if (mb_strlen($description) < 10) {
            throw new RuntimeException('Please enter a detailed description (at least 10 characters).');
        }

        $priority = strtolower(trim((string) ($input['priority'] ?? ($catRow['default_priority'] ?? 'medium'))));
        if ($priority === 'normal') {
            $priority = 'medium';
        }
        if (!isset(self::PRIORITIES[$priority])) {
            $priority = 'medium';
        }
        $relatedModule = (string) ($input['related_module'] ?? 'other');
        if (!isset(self::RELATED_MODULES[$relatedModule])) {
            $relatedModule = 'other';
        }

        $attachmentPath = null;
        if ($attachmentFile !== null && (int) ($attachmentFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $secCfg = Bootstrap::config('security')['uploads'] ?? [];
            $baseStorage = $storageBaseDir ?: (dirname(__DIR__, 2) . '/storage');
            $up = Uploader::storePrivateDocument(
                $attachmentFile,
                $baseStorage,
                'support',
                (int) ($secCfg['max_kyc_bytes'] ?? 8 * 1024 * 1024),
                $secCfg['allowed_kyc_mimes'] ?? ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'],
                $requireHttpUpload
            );
            if (!$up['ok']) {
                throw new RuntimeException((string) ($up['error'] ?? 'Attachment upload failed.'));
            }
            $attachmentPath = (string) $up['path'];
        }

        $countryId = null;
        $stateId = null;
        $cityId = null;
        $localityId = null;

        if (!$isGuest) {
            $pStmt = $this->pdo->prepare("SELECT `country_id`, `state_id`, `city_id`, `locality_id` FROM `profiles` WHERE `user_id` = :uid LIMIT 1");
            $pStmt->execute([':uid' => $userId]);
            $prof = $pStmt->fetch() ?: [];

            $countryId = !empty($prof['country_id']) ? (int) $prof['country_id'] : null;
            $stateId = !empty($prof['state_id']) ? (int) $prof['state_id'] : null;
            $cityId = !empty($prof['city_id']) ? (int) $prof['city_id'] : null;
            $localityId = !empty($prof['locality_id']) ? (int) $prof['locality_id'] : null;
        } else {
            $reqCityId = (int) ($input['city_id'] ?? 0);
            if ($reqCityId > 0) {
                $loc = (new \App\Models\LocationModel($this->pdo))->resolveCityAndLocality($reqCityId, null);
                if ($loc !== null) {
                    $countryId = $loc['country_id'];
                    $stateId = $loc['state_id'];
                    $cityId = $loc['city_id'];
                }
            }
        }

        $routing = $this->resolveTerritoryRouting($userId, $countryId, $stateId, $cityId, $localityId);
        $initialStatus = $routing['queue'] === 'partner' ? 'assigned' : 'open';
        $ticketRef = 'CZT-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

        $createdAt = date('Y-m-d H:i:s');
        $slaDeadline = date('Y-m-d H:i:s', time() + 86400);

        $stmt = $this->pdo->prepare(
            "INSERT INTO `support_tickets`
             (`ticket_ref`, `user_id`, `user_role`, `guest_name`, `guest_email`, `access_code_hash`,
              `category_id`, `related_module`, `subject`, `description`, `priority`, `status`,
              `country_id`, `state_id`, `city_id`, `locality_id`, `guest_city_name`,
              `assigned_partner_id`, `assigned_queue`, `attachment_path`, `sla_deadline_at`, `last_activity_at`, `created_at`)
             VALUES
             (:ref, :uid, :urole, :gname, :gmail, :achash,
              :cid, :mod, :sub, :desc, :prio, :st,
              :co, :state, :city, :loc, :gcity,
              :pid, :queue, :att, :sla, :lact, :cat)"
        );
        $stmt->execute([
            ':ref' => $ticketRef,
            ':uid' => $userId,
            ':urole' => $userRole,
            ':gname' => $guestName,
            ':gmail' => $guestEmail,
            ':achash' => $guestCodeHash,
            ':cid' => $categoryId,
            ':mod' => $relatedModule,
            ':sub' => $subject,
            ':desc' => $description,
            ':prio' => $priority,
            ':st' => $initialStatus,
            ':co' => $countryId,
            ':state' => $stateId,
            ':city' => $cityId,
            ':loc' => $localityId,
            ':gcity' => $guestCityName,
            ':pid' => $routing['partner_id'],
            ':queue' => $routing['queue'],
            ':att' => $attachmentPath,
            ':sla' => $slaDeadline,
            ':lact' => $createdAt,
            ':cat' => $createdAt,
        ]);
        $ticketId = (int) $this->pdo->lastInsertId();

        $this->recordAssignmentHistory(
            $ticketId,
            null,
            $routing['queue'],
            null,
            $routing['partner_id'],
            null,
            $cityId,
            $routing['routing_reason'],
            $userId
        );

        $auditActorId = $userId;
        if ($auditActorId === null || $auditActorId <= 0) {
            $auditActorId = !empty($routing['partner_admin_user_id'])
                ? (int) $routing['partner_admin_user_id']
                : (int) $this->pdo->query("SELECT `id` FROM `users` WHERE `role` = 'superadmin' AND `status` = 'active' ORDER BY `id` ASC LIMIT 1")->fetchColumn();
        }
        if ($auditActorId > 0) {
            $this->logs->record($auditActorId, 'support.ticket_routed', 'support_ticket', $ticketId, [
                'ticket_ref' => $ticketRef,
                'queue' => $routing['queue'],
                'partner_id' => $routing['partner_id'],
                'city_id' => $cityId,
                'is_guest' => $isGuest,
            ], null, 'support', $routing['routing_reason']);
        }

        if ($routing['queue'] === 'partner' && !empty($routing['partner_admin_user_id'])) {
            $this->notifications->send(
                (int) $routing['partner_admin_user_id'],
                'support_ticket',
                'New City Support Ticket: ' . $ticketRef,
                'A new support ticket was routed to your territory: ' . $subject,
                '/admin/support/' . $ticketId
            );
        } else {
            $this->notifySuperadmins(
                'support_ticket',
                'New Support Ticket: ' . $ticketRef,
                'Support ticket opened (' . $userRole . '): ' . $subject,
                '/admin/support/' . $ticketId
            );
        }

        return [
            'id' => $ticketId,
            'ticket_ref' => $ticketRef,
            'assigned_queue' => $routing['queue'],
            'assigned_partner_id' => $routing['partner_id'],
            'guest_access_code' => $guestCodePlain,
        ];
    }

    /**
     * Securely verify a guest ticket using exact ticket reference + submitted email + one-time verification code.
     *
     * @return array<string, mixed>|null
     */
    public function verifyGuestAccess(string $ticketRef, string $email, string $accessCode): ?array
    {
        if (!$this->tablesExist()) {
            return null;
        }
        $cleanRef = strtoupper(trim($ticketRef));
        $cleanEmail = Sanitizer::normalizeEmail($email);
        $cleanCode = strtoupper(trim($accessCode));
        if ($cleanRef === '' || $cleanEmail === '' || $cleanCode === '') {
            return null;
        }
        $stmt = $this->pdo->prepare(
            "SELECT `id`, `guest_email`, `access_code_hash`
             FROM `support_tickets`
             WHERE `ticket_ref` = :ref AND `user_id` IS NULL
             LIMIT 1"
        );
        $stmt->execute([':ref' => $cleanRef]);
        $row = $stmt->fetch();
        if (!$row || empty($row['access_code_hash'])) {
            return null;
        }
        if (strtolower((string) $row['guest_email']) !== strtolower($cleanEmail)) {
            return null;
        }
        if (!hash_equals((string) $row['access_code_hash'], hash('sha256', $cleanCode))) {
            return null;
        }
        return $this->findById((int) $row['id']);
    }

    public function addGuestReply(
        int $ticketId,
        string $message,
        ?array $attachmentFile = null,
        ?string $storageBaseDir = null,
        bool $requireHttpUpload = true
    ): void {
        $ticket = $this->findById($ticketId);
        if (!$ticket || $ticket['user_id'] !== null) {
            throw new RuntimeException('Guest ticket not found.');
        }
        if ((string) $ticket['status'] === 'closed') {
            throw new RuntimeException('Closed tickets cannot receive replies.');
        }
        $cleanMsg = Sanitizer::cleanText($message, 4000);
        if (mb_strlen($cleanMsg) < 2) {
            throw new RuntimeException('Reply message cannot be empty.');
        }
        $attPath = $this->storeOptionalAttachment($attachmentFile, $storageBaseDir, $requireHttpUpload);

        $this->pdo->prepare(
            "INSERT INTO `support_ticket_messages` (`ticket_id`, `sender_user_id`, `sender_role`, `is_internal`, `message`, `attachment_path`)
             VALUES (:tid, NULL, :role, 0, :msg, :att)"
        )->execute([
            ':tid' => $ticketId,
            ':role' => (string) ($ticket['user_role'] ?? 'guest'),
            ':msg' => $cleanMsg,
            ':att' => $attPath,
        ]);

        $nextStatus = (string) $ticket['status'] === 'waiting_user' ? 'in_progress' : (string) $ticket['status'];
        $this->pdo->prepare("UPDATE `support_tickets` SET `status` = :st, `last_activity_at` = NOW() WHERE `id` = :id")
            ->execute([':st' => $nextStatus, ':id' => $ticketId]);
    }

    /**
     * Strict territory & ownership check: users see only own tickets; partners see only their territory's tickets; Superadmin sees all.
     *
     * @param array<string, mixed> $actor
     * @param array<string, mixed> $ticket
     */
    public function canAccessTicket(array $actor, array $ticket): bool
    {
        $actorId = (int) ($actor['id'] ?? 0);
        $actorRole = (string) ($actor['role'] ?? '');
        if ($actorId <= 0) {
            return false;
        }
        if (!empty($ticket['user_id']) && (int) $ticket['user_id'] === $actorId) {
            return true;
        }
        if ($actorRole === 'superadmin') {
            return true;
        }
        if ($actorRole !== 'admin') {
            return false;
        }

        $ctx = (new TerritoryScopeService($this->pdo))->contextForUser($actor);
        if ($ctx['is_global']) {
            return true;
        }
        if ($ctx['partner_status'] !== 'active' || $ctx['partner_id'] === null) {
            return false;
        }
        return (int) ($ticket['assigned_partner_id'] ?? 0) === (int) $ctx['partner_id'];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $ticketId): ?array
    {
        if (!$this->tablesExist() || $ticketId <= 0) {
            return null;
        }
        $stmt = $this->pdo->prepare(
            "SELECT t.*,
                    sc.`name` AS `category_name`,
                    COALESCE(u.`full_name`, t.`guest_name`, 'Guest User') AS `user_name`,
                    COALESCE(u.`email`, t.`guest_email`, '') AS `user_email`,
                    COALESCE(p.`display_name`, u.`full_name`, t.`guest_name`, 'Guest User') AS `display_name`,
                    p.`username` AS `username`,
                    COALESCE(loc_c.`name`, t.`guest_city_name`) AS `city_name`,
                    loc_s.`name` AS `state_name`,
                    pt.`partner_name` AS `assigned_partner_name`,
                    staff.`full_name` AS `assigned_staff_name`,
                    TIMESTAMPDIFF(HOUR, t.`created_at`, NOW()) AS `age_hours`,
                    TIMESTAMPDIFF(MINUTE, t.`created_at`, NOW()) AS `age_minutes`,
                    GREATEST(0, TIMESTAMPDIFF(MINUTE, t.`sla_deadline_at`, NOW())) AS `overdue_minutes`
             FROM `support_tickets` t
             LEFT JOIN `users` u ON u.`id` = t.`user_id`
             LEFT JOIN `profiles` p ON p.`user_id` = t.`user_id`
             LEFT JOIN `support_categories` sc ON sc.`id` = t.`category_id`
             LEFT JOIN `locations` loc_c ON loc_c.`id` = t.`city_id`
             LEFT JOIN `locations` loc_s ON loc_s.`id` = t.`state_id`
             LEFT JOIN `partners` pt ON pt.`id` = t.`assigned_partner_id`
             LEFT JOIN `users` staff ON staff.`id` = t.`assigned_staff_user_id`
             WHERE t.`id` = :id LIMIT 1"
        );
        $stmt->execute([':id' => $ticketId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByReferenceAndUser(string $ref, int $userId): ?array
    {
        if (!$this->tablesExist()) {
            return null;
        }
        $stmt = $this->pdo->prepare("SELECT `id` FROM `support_tickets` WHERE `ticket_ref` = :ref AND `user_id` = :uid LIMIT 1");
        $stmt->execute([':ref' => trim($ref), ':uid' => $userId]);
        $id = (int) $stmt->fetchColumn();
        return $id > 0 ? $this->findById($id) : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listForUser(int $userId): array
    {
        if (!$this->tablesExist()) {
            return [];
        }
        $stmt = $this->pdo->prepare(
            "SELECT t.*, sc.`name` AS `category_name`, loc_c.`name` AS `city_name`, pt.`partner_name` AS `assigned_partner_name`
             FROM `support_tickets` t
             LEFT JOIN `support_categories` sc ON sc.`id` = t.`category_id`
             LEFT JOIN `locations` loc_c ON loc_c.`id` = t.`city_id`
             LEFT JOIN `partners` pt ON pt.`id` = t.`assigned_partner_id`
             WHERE t.`user_id` = :uid
             ORDER BY t.`last_activity_at` DESC, t.`id` DESC"
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Messages loader: STRICTLY excludes `is_internal = 1` when `$includeInternal` is false!
     *
     * @return array<int, array<string, mixed>>
     */
    public function messagesForTicket(int $ticketId, bool $includeInternal): array
    {
        if (!$this->tablesExist()) {
            return [];
        }
        $filterSql = $includeInternal ? "" : " AND m.`is_internal` = 0";
        $stmt = $this->pdo->prepare(
            "SELECT m.*, COALESCE(u.`full_name`, 'COLLABZA Member') AS `sender_name`
             FROM `support_ticket_messages` m
             LEFT JOIN `users` u ON u.`id` = m.`sender_user_id`
             WHERE m.`ticket_id` = :tid{$filterSql}
             ORDER BY m.`created_at` ASC, m.`id` ASC"
        );
        $stmt->execute([':tid' => $ticketId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function assignmentHistory(int $ticketId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT a.*, fp.`partner_name` AS `from_partner_name`, tp.`partner_name` AS `to_partner_name`,
                    loc.`name` AS `city_name`, act.`full_name` AS `actor_name`
             FROM `support_ticket_assignments` a
             LEFT JOIN `partners` fp ON fp.`id` = a.`from_partner_id`
             LEFT JOIN `partners` tp ON tp.`id` = a.`to_partner_id`
             LEFT JOIN `locations` loc ON loc.`id` = a.`city_id`
             LEFT JOIN `users` act ON act.`id` = a.`actor_user_id`
             WHERE a.`ticket_id` = :tid
             ORDER BY a.`created_at` ASC, a.`id` ASC"
        );
        $stmt->execute([':tid' => $ticketId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function escalationHistory(int $ticketId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT e.*, pp.`partner_name` AS `previous_partner_name`
             FROM `support_ticket_escalations` e
             LEFT JOIN `partners` pp ON pp.`id` = e.`previous_partner_id`
             WHERE e.`ticket_id` = :tid
             ORDER BY e.`escalated_at` DESC"
        );
        $stmt->execute([':tid' => $ticketId]);
        return $stmt->fetchAll() ?: [];
    }

    public function addUserReply(
        array $user,
        int $ticketId,
        string $message,
        ?array $attachmentFile = null,
        ?string $storageBaseDir = null,
        bool $requireHttpUpload = true
    ): void {
        $ticket = $this->findById($ticketId);
        if (!$ticket || (int) $ticket['user_id'] !== (int) $user['id']) {
            throw new RuntimeException('Ticket not found or access denied.');
        }
        if ((string) $ticket['status'] === 'closed') {
            throw new RuntimeException('Closed tickets cannot receive replies.');
        }
        $cleanMsg = Sanitizer::cleanText($message, 4000);
        if (mb_strlen($cleanMsg) < 2) {
            throw new RuntimeException('Reply message cannot be empty.');
        }

        $attPath = $this->storeOptionalAttachment($attachmentFile, $storageBaseDir, $requireHttpUpload);

        $this->pdo->prepare(
            "INSERT INTO `support_ticket_messages` (`ticket_id`, `sender_user_id`, `sender_role`, `is_internal`, `message`, `attachment_path`)
             VALUES (:tid, :uid, :role, 0, :msg, :att)"
        )->execute([
            ':tid' => $ticketId,
            ':uid' => (int) $user['id'],
            ':role' => (string) $user['role'],
            ':msg' => $cleanMsg,
            ':att' => $attPath,
        ]);

        $nextStatus = (string) $ticket['status'] === 'waiting_user' ? 'in_progress' : (string) $ticket['status'];
        $this->pdo->prepare("UPDATE `support_tickets` SET `status` = :st, `last_activity_at` = NOW() WHERE `id` = :id")
            ->execute([':st' => $nextStatus, ':id' => $ticketId]);
    }

    public function reopenByUser(array $user, int $ticketId, string $reason = ''): void
    {
        $ticket = $this->findById($ticketId);
        if (!$ticket || (int) $ticket['user_id'] !== (int) $user['id']) {
            throw new RuntimeException('Ticket not found or access denied.');
        }
        if ((string) $ticket['status'] !== 'resolved') {
            throw new RuntimeException('Only resolved tickets can be reopened by the requester.');
        }
        $newCycle = ((int) ($ticket['reopened_count'] ?? 0)) + 1;
        $newSla = date('Y-m-d H:i:s', time() + 86400);

        $this->pdo->prepare(
            "UPDATE `support_tickets`
             SET `status` = 'open', `reopened_count` = :rc, `sla_deadline_at` = :sla,
                 `is_escalated` = 0, `last_activity_at` = NOW(), `resolved_at` = NULL
             WHERE `id` = :id"
        )->execute([
            ':rc' => $newCycle,
            ':sla' => $newSla,
            ':id' => $ticketId,
        ]);

        $note = trim($reason) !== '' ? Sanitizer::cleanText($reason, 500) : 'Ticket reopened by user; new 24h SLA cycle started.';
        $this->pdo->prepare(
            "INSERT INTO `support_ticket_messages` (`ticket_id`, `sender_user_id`, `sender_role`, `is_internal`, `message`)
             VALUES (:tid, :uid, :role, 0, :msg)"
        )->execute([
            ':tid' => $ticketId,
            ':uid' => (int) $user['id'],
            ':role' => (string) $user['role'],
            ':msg' => '[Reopened] ' . $note,
        ]);
    }

    public function staffAction(
        array $actor,
        int $ticketId,
        array $input,
        ?array $attachmentFile = null,
        ?string $storageBaseDir = null,
        ?string $ip = null,
        bool $requireHttpUpload = true
    ): void {
        $ticket = $this->findById($ticketId);
        if (!$ticket || !$this->canAccessTicket($actor, $ticket)) {
            throw new RuntimeException('You are not authorized to access this ticket.');
        }

        $actorId = (int) $actor['id'];
        $isInternal = ((string) ($input['is_internal'] ?? '0')) === '1' ? 1 : 0;
        $msg = Sanitizer::cleanText((string) ($input['message'] ?? ''), 4000);
        $newStatus = trim((string) ($input['status'] ?? (string) $ticket['status']));
        if (!isset(self::STATUSES[$newStatus])) {
            $newStatus = (string) $ticket['status'];
        }
        $newPriority = trim((string) ($input['priority'] ?? (string) $ticket['priority']));
        if (!isset(self::PRIORITIES[$newPriority])) {
            $newPriority = (string) $ticket['priority'];
        }

        $attPath = $this->storeOptionalAttachment($attachmentFile, $storageBaseDir, $requireHttpUpload);

        if ($msg !== '') {
            $this->pdo->prepare(
                "INSERT INTO `support_ticket_messages` (`ticket_id`, `sender_user_id`, `sender_role`, `is_internal`, `message`, `attachment_path`)
                 VALUES (:tid, :uid, :role, :intl, :msg, :att)"
            )->execute([
                ':tid' => $ticketId,
                ':uid' => $actorId,
                ':role' => (string) $actor['role'],
                ':intl' => $isInternal,
                ':msg' => $msg,
                ':att' => $attPath,
            ]);
        }

        $resolvedAt = $ticket['resolved_at'];
        $closedAt = $ticket['closed_at'];
        $reopenedCount = (int) ($ticket['reopened_count'] ?? 0);
        $slaDeadline = (string) $ticket['sla_deadline_at'];
        $isEscalated = (int) ($ticket['is_escalated'] ?? 0);

        if ($newStatus === 'resolved' && $resolvedAt === null) {
            $resolvedAt = date('Y-m-d H:i:s');
        } elseif ($newStatus === 'closed') {
            $closedAt = $closedAt ?? date('Y-m-d H:i:s');
            $resolvedAt = $resolvedAt ?? $closedAt;
        } elseif (in_array((string) $ticket['status'], ['resolved', 'closed'], true) && in_array($newStatus, ['open', 'in_progress', 'assigned'], true)) {
            $reopenedCount++;
            $slaDeadline = date('Y-m-d H:i:s', time() + 86400);
            $resolvedAt = null;
            $closedAt = null;
            $isEscalated = 0;
        }

        $this->pdo->prepare(
            "UPDATE `support_tickets`
             SET `status` = :st, `priority` = :prio, `resolved_at` = :res_at, `closed_at` = :cls_at,
                 `reopened_count` = :rc, `sla_deadline_at` = :sla, `is_escalated` = :esc, `last_activity_at` = NOW()
             WHERE `id` = :id"
        )->execute([
            ':st' => $newStatus,
            ':prio' => $newPriority,
            ':res_at' => $resolvedAt,
            ':cls_at' => $closedAt,
            ':rc' => $reopenedCount,
            ':sla' => $slaDeadline,
            ':esc' => $isEscalated,
            ':id' => $ticketId,
        ]);

        // Notify requester strictly on public replies or resolved/closed transitions
        if ($msg !== '' && $isInternal === 0 && !empty($ticket['user_id'])) {
            $this->notifications->send(
                (int) $ticket['user_id'],
                'support_reply',
                'Support Reply on ' . $ticket['ticket_ref'],
                'Support updated your ticket (' . self::STATUSES[$newStatus] . '): ' . mb_substr($msg, 0, 120),
                '/dashboard/support/' . $ticketId
            );
        }

        $this->logs->record($actorId, 'support.ticket_updated', 'support_ticket', $ticketId, [
            'status' => $newStatus,
            'priority' => $newPriority,
            'internal_note' => $isInternal === 1,
        ], $ip, 'support', 'Staff updated ticket');
    }

    public function reassignTicket(
        array $actor,
        int $ticketId,
        string $toQueue,
        ?int $partnerId,
        ?int $staffUserId,
        string $reason,
        ?string $ip = null
    ): void {
        $ticket = $this->findById($ticketId);
        if (!$ticket || !$this->canAccessTicket($actor, $ticket)) {
            throw new RuntimeException('Ticket not accessible.');
        }
        $cleanReason = Sanitizer::cleanText($reason, 255);
        if (mb_strlen($cleanReason) < 3) {
            throw new RuntimeException('Reassignment reason is required.');
        }
        if (!in_array($toQueue, ['partner', 'superadmin'], true)) {
            throw new RuntimeException('Invalid destination queue.');
        }
        if ($toQueue === 'superadmin') {
            $partnerId = null;
        }

        // Non-global partners may only assign staff inside their own partner, never reassign to another city/partner
        $ctx = (new TerritoryScopeService($this->pdo))->contextForUser($actor);
        if (!$ctx['is_global'] && $toQueue === 'partner' && (int) $partnerId !== (int) $ctx['partner_id']) {
            throw new RuntimeException('Partners cannot transfer tickets to a different city partner.');
        }

        $this->pdo->prepare(
            "UPDATE `support_tickets`
             SET `assigned_queue` = :q, `assigned_partner_id` = :pid, `assigned_staff_user_id` = :sid, `last_activity_at` = NOW()
             WHERE `id` = :id"
        )->execute([
            ':q' => $toQueue,
            ':pid' => $partnerId,
            ':sid' => $staffUserId,
            ':id' => $ticketId,
        ]);

        $this->recordAssignmentHistory(
            $ticketId,
            (string) $ticket['assigned_queue'],
            $toQueue,
            !empty($ticket['assigned_partner_id']) ? (int) $ticket['assigned_partner_id'] : null,
            $partnerId,
            $staffUserId,
            !empty($ticket['city_id']) ? (int) $ticket['city_id'] : null,
            $cleanReason,
            (int) $actor['id']
        );

        $this->logs->record((int) $actor['id'], 'support.ticket_reassigned', 'support_ticket', $ticketId, [
            'to_queue' => $toQueue,
            'partner_id' => $partnerId,
            'staff_user_id' => $staffUserId,
        ], $ip, 'support', $cleanReason);
    }

    /**
     * Automatic 24-hour SLA escalation executed via CLI/Cron. Idempotent and duplicate-safe.
     *
     * @return array{checked_due: int, escalated_count: int}
     */
    public function escalateOverdueTickets(): array
    {
        if (!$this->tablesExist()) {
            return ['checked_due' => 0, 'escalated_count' => 0];
        }

        $dueRows = $this->pdo->query(
            "SELECT t.*
             FROM `support_tickets` t
             LEFT JOIN `support_ticket_escalations` e
               ON e.`ticket_id` = t.`id` AND e.`reopen_cycle` = t.`reopened_count`
             WHERE t.`status` IN ('open', 'assigned', 'in_progress', 'waiting_user')
               AND t.`sla_deadline_at` <= NOW()
               AND e.`id` IS NULL
             ORDER BY t.`sla_deadline_at` ASC
             LIMIT 100"
        )->fetchAll() ?: [];

        $escalated = 0;
        $reason = 'Auto-escalated: unresolved after 24-hour SLA deadline.';

        foreach ($dueRows as $t) {
            $tid = (int) $t['id'];
            $cycle = (int) ($t['reopened_count'] ?? 0);
            $slaTs = strtotime((string) $t['sla_deadline_at']) ?: time();
            $overdueMins = max(1, (int) floor((time() - $slaTs) / 60));

            Database::setInstance($this->pdo);
            $didEscalate = Database::transaction(function (PDO $db) use ($t, $tid, $cycle, $overdueMins, $reason): bool {
                $ins = $db->prepare(
                    "INSERT IGNORE INTO `support_ticket_escalations`
                     (`ticket_id`, `reopen_cycle`, `previous_queue`, `previous_partner_id`, `sla_deadline_at`, `escalated_at`, `overdue_minutes`, `reason`)
                     VALUES (:tid, :cyc, :pq, :ppid, :sla, NOW(), :mins, :rsn)"
                );
                $ins->execute([
                    ':tid' => $tid,
                    ':cyc' => $cycle,
                    ':pq' => (string) $t['assigned_queue'],
                    ':ppid' => !empty($t['assigned_partner_id']) ? (int) $t['assigned_partner_id'] : null,
                    ':sla' => (string) $t['sla_deadline_at'],
                    ':mins' => $overdueMins,
                    ':rsn' => $reason,
                ]);
                if ($ins->rowCount() === 0) {
                    return false;
                }

                $db->prepare(
                    "UPDATE `support_tickets`
                     SET `status` = 'escalated',
                         `assigned_queue` = 'superadmin',
                         `is_escalated` = 1,
                         `escalated_at` = NOW(),
                         `escalation_reason` = :rsn,
                         `last_activity_at` = NOW()
                     WHERE `id` = :id"
                )->execute([':rsn' => $reason, ':id' => $tid]);

                $db->prepare(
                    "INSERT INTO `support_ticket_assignments`
                     (`ticket_id`, `from_queue`, `to_queue`, `from_partner_id`, `to_partner_id`, `city_id`, `reason`, `actor_user_id`)
                     VALUES (:tid, :fq, 'superadmin', :fpid, NULL, :cid, :rsn, NULL)"
                )->execute([
                    ':tid' => $tid,
                    ':fq' => (string) $t['assigned_queue'],
                    ':fpid' => !empty($t['assigned_partner_id']) ? (int) $t['assigned_partner_id'] : null,
                    ':cid' => !empty($t['city_id']) ? (int) $t['city_id'] : null,
                    ':rsn' => $reason,
                ]);

                return true;
            });

            if ($didEscalate) {
                $escalated++;
                $this->notifySuperadmins(
                    'support_escalated',
                    'ESCALATED Ticket: ' . $t['ticket_ref'],
                    'Ticket ' . $t['ticket_ref'] . ' (' . $t['subject'] . ') exceeded 24h SLA and escalated to Superadmin.',
                    '/admin/support/' . $tid
                );
            }
        }

        return ['checked_due' => count($dueRows), 'escalated_count' => $escalated];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{metrics: array<string, mixed>, items: array<int, array<string, mixed>>}
     */
    public function adminDashboard(array $actor, array $filters = []): array
    {
        if (!$this->tablesExist()) {
            return [
                'metrics' => ['total' => 0, 'open' => 0, 'in_progress' => 0, 'waiting_user' => 0, 'resolved' => 0, 'escalated' => 0, 'overdue' => 0, 'avg_resolution_hours' => 0],
                'items' => [],
            ];
        }

        $ctx = (new TerritoryScopeService($this->pdo))->contextForUser($actor);
        $scopeSql = "1=1";
        $scopeParams = [];
        if (!$ctx['is_global']) {
            if ($ctx['partner_status'] !== 'active' || $ctx['partner_id'] === null) {
                return [
                    'metrics' => ['total' => 0, 'open' => 0, 'in_progress' => 0, 'waiting_user' => 0, 'resolved' => 0, 'escalated' => 0, 'overdue' => 0, 'avg_resolution_hours' => 0],
                    'items' => [],
                ];
            }
            $scopeSql = "t.`assigned_partner_id` = :scope_pid";
            $scopeParams[':scope_pid'] = (int) $ctx['partner_id'];
        }

        $mStmt = $this->pdo->prepare(
            "SELECT COUNT(*) AS `total`,
                    SUM(CASE WHEN t.`status` IN ('open', 'assigned') THEN 1 ELSE 0 END) AS `open_cnt`,
                    SUM(CASE WHEN t.`status` = 'in_progress' THEN 1 ELSE 0 END) AS `in_progress_cnt`,
                    SUM(CASE WHEN t.`status` = 'waiting_user' THEN 1 ELSE 0 END) AS `waiting_cnt`,
                    SUM(CASE WHEN t.`status` IN ('resolved', 'closed') THEN 1 ELSE 0 END) AS `resolved_cnt`,
                    SUM(CASE WHEN t.`status` = 'escalated' OR t.`is_escalated` = 1 THEN 1 ELSE 0 END) AS `escalated_cnt`,
                    SUM(CASE WHEN t.`status` IN ('open','assigned','in_progress','waiting_user','escalated') AND t.`sla_deadline_at` <= NOW() THEN 1 ELSE 0 END) AS `overdue_cnt`,
                    AVG(CASE WHEN t.`resolved_at` IS NOT NULL THEN TIMESTAMPDIFF(MINUTE, t.`created_at`, t.`resolved_at`) END) AS `avg_mins`
             FROM `support_tickets` t
             WHERE {$scopeSql}"
        );
        $mStmt->execute($scopeParams);
        $mRow = $mStmt->fetch() ?: [];

        $where = [$scopeSql];
        $params = $scopeParams;

        if (!empty($filters['ref'])) {
            $where[] = "t.`ticket_ref` LIKE :fref";
            $params[':fref'] = '%' . trim((string) $filters['ref']) . '%';
        }
        if (!empty($filters['city_id'])) {
            $where[] = "t.`city_id` = :fcity";
            $params[':fcity'] = (int) $filters['city_id'];
        }
        if (!empty($filters['partner_id']) && $ctx['is_global']) {
            $where[] = "t.`assigned_partner_id` = :fpid";
            $params[':fpid'] = (int) $filters['partner_id'];
        }
        if (!empty($filters['user_q'])) {
            $where[] = "(u.`full_name` LIKE :uq1 OR u.`email` LIKE :uq2 OR t.`guest_name` LIKE :uq3 OR t.`guest_email` LIKE :uq4 OR t.`subject` LIKE :uq5)";
            $like = '%' . trim((string) $filters['user_q']) . '%';
            $params[':uq1'] = $like;
            $params[':uq2'] = $like;
            $params[':uq3'] = $like;
            $params[':uq4'] = $like;
            $params[':uq5'] = $like;
        }
        if (!empty($filters['priority']) && isset(self::PRIORITIES[$filters['priority']])) {
            $where[] = "t.`priority` = :fprio";
            $params[':fprio'] = (string) $filters['priority'];
        }
        if (!empty($filters['status']) && isset(self::STATUSES[$filters['status']])) {
            $where[] = "t.`status` = :fst";
            $params[':fst'] = (string) $filters['status'];
        }
        if (($filters['escalated_only'] ?? '') === '1') {
            $where[] = "(t.`is_escalated` = 1 OR t.`status` = 'escalated')";
        }
        if (!empty($filters['date_from'])) {
            $where[] = "DATE(t.`created_at`) >= :df";
            $params[':df'] = (string) $filters['date_from'];
        }

        $whereSql = implode(' AND ', $where);
        $listStmt = $this->pdo->prepare(
            "SELECT t.*,
                    sc.`name` AS `category_name`,
                    COALESCE(u.`full_name`, t.`guest_name`, 'Guest User') AS `user_name`,
                    COALESCE(loc_c.`name`, t.`guest_city_name`) AS `city_name`,
                    pt.`partner_name` AS `assigned_partner_name`,
                    TIMESTAMPDIFF(HOUR, t.`created_at`, NOW()) AS `age_hours`,
                    GREATEST(0, TIMESTAMPDIFF(MINUTE, t.`sla_deadline_at`, NOW())) AS `overdue_minutes`
             FROM `support_tickets` t
             LEFT JOIN `users` u ON u.`id` = t.`user_id`
             LEFT JOIN `support_categories` sc ON sc.`id` = t.`category_id`
             LEFT JOIN `locations` loc_c ON loc_c.`id` = t.`city_id`
             LEFT JOIN `partners` pt ON pt.`id` = t.`assigned_partner_id`
             WHERE {$whereSql}
             ORDER BY (t.`status` = 'escalated') DESC, (t.`sla_deadline_at` <= NOW() AND t.`status` NOT IN ('resolved','closed')) DESC, t.`created_at` DESC
             LIMIT 100"
        );
        $listStmt->execute($params);

        return [
            'metrics' => [
                'total' => (int) ($mRow['total'] ?? 0),
                'open' => (int) ($mRow['open_cnt'] ?? 0),
                'in_progress' => (int) ($mRow['in_progress_cnt'] ?? 0),
                'waiting_user' => (int) ($mRow['waiting_cnt'] ?? 0),
                'resolved' => (int) ($mRow['resolved_cnt'] ?? 0),
                'escalated' => (int) ($mRow['escalated_cnt'] ?? 0),
                'overdue' => (int) ($mRow['overdue_cnt'] ?? 0),
                'avg_resolution_hours' => !empty($mRow['avg_mins']) ? round(((float) $mRow['avg_mins']) / 60, 1) : 0.0,
            ],
            'items' => $listStmt->fetchAll() ?: [],
        ];
    }

    /**
     * City-wise support ticket breakdown scoped strictly to actor territory or global Superadmin.
     *
     * @return array<int, array<string, mixed>>
     */
    public function cityBreakdown(array $actor): array
    {
        if (!$this->tablesExist()) {
            return [];
        }
        $ctx = (new TerritoryScopeService($this->pdo))->contextForUser($actor);
        $scopeSql = "1=1";
        $params = [];
        if (!$ctx['is_global']) {
            if ($ctx['partner_status'] !== 'active' || $ctx['partner_id'] === null) {
                return [];
            }
            $scopeSql = "t.`assigned_partner_id` = :spid";
            $params[':spid'] = (int) $ctx['partner_id'];
        }
        $stmt = $this->pdo->prepare(
            "SELECT COALESCE(loc.`id`, 0) AS `city_id`,
                    COALESCE(loc.`name`, NULLIF(t.`guest_city_name`, ''), 'Unassigned City') AS `city_name`,
                    COUNT(*) AS `total_tickets`,
                    SUM(CASE WHEN t.`status` IN ('open', 'assigned') THEN 1 ELSE 0 END) AS `open_tickets`,
                    SUM(CASE WHEN t.`status` IN ('in_progress', 'waiting_user') THEN 1 ELSE 0 END) AS `in_progress_tickets`,
                    SUM(CASE WHEN t.`status` = 'escalated' OR t.`is_escalated` = 1 THEN 1 ELSE 0 END) AS `escalated_tickets`,
                    SUM(CASE WHEN t.`status` IN ('open','assigned','in_progress','waiting_user','escalated') AND t.`sla_deadline_at` <= NOW() THEN 1 ELSE 0 END) AS `overdue_tickets`,
                    SUM(CASE WHEN t.`status` IN ('resolved', 'closed') THEN 1 ELSE 0 END) AS `resolved_tickets`
             FROM `support_tickets` t
             LEFT JOIN `locations` loc ON loc.`id` = t.`city_id`
             WHERE {$scopeSql}
             GROUP BY COALESCE(loc.`id`, 0), COALESCE(loc.`name`, NULLIF(t.`guest_city_name`, ''), 'Unassigned City')
             ORDER BY `total_tickets` DESC, `city_name` ASC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    private function storeOptionalAttachment(?array $file, ?string $storageBaseDir, bool $requireHttpUpload): ?string
    {
        if ($file === null || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        $secCfg = Bootstrap::config('security')['uploads'] ?? [];
        $baseStorage = $storageBaseDir ?: (dirname(__DIR__, 2) . '/storage');
        $up = Uploader::storePrivateDocument(
            $file,
            $baseStorage,
            'support',
            (int) ($secCfg['max_kyc_bytes'] ?? 8 * 1024 * 1024),
            $secCfg['allowed_kyc_mimes'] ?? ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'],
            $requireHttpUpload
        );
        if (!$up['ok']) {
            throw new RuntimeException((string) ($up['error'] ?? 'Attachment upload failed.'));
        }
        return (string) $up['path'];
    }

    private function recordAssignmentHistory(
        int $ticketId,
        ?string $fromQueue,
        string $toQueue,
        ?int $fromPartnerId,
        ?int $toPartnerId,
        ?int $staffUserId,
        ?int $cityId,
        string $reason,
        ?int $actorId
    ): void {
        $this->pdo->prepare(
            "INSERT INTO `support_ticket_assignments`
             (`ticket_id`, `from_queue`, `to_queue`, `from_partner_id`, `to_partner_id`, `assigned_staff_user_id`, `city_id`, `reason`, `actor_user_id`)
             VALUES (:tid, :fq, :tq, :fpid, :tpid, :sid, :cid, :rsn, :aid)"
        )->execute([
            ':tid' => $ticketId,
            ':fq' => $fromQueue,
            ':tq' => $toQueue,
            ':fpid' => $fromPartnerId,
            ':tpid' => $toPartnerId,
            ':sid' => $staffUserId,
            ':cid' => $cityId,
            ':rsn' => Sanitizer::cleanText($reason, 255),
            ':aid' => $actorId,
        ]);
    }

    private function notifySuperadmins(string $type, string $title, string $message, string $linkUrl): void
    {
        $ids = $this->pdo->query("SELECT `id` FROM `users` WHERE `role` = 'superadmin' AND `status` = 'active'")->fetchAll(PDO::FETCH_COLUMN) ?: [];
        foreach ($ids as $sid) {
            $this->notifications->send((int) $sid, $type, $title, $message, $linkUrl, 5);
        }
    }
}
