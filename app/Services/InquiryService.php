<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Bootstrap;
use App\Core\Sanitizer;
use App\Core\Uploader;
use PDO;
use RuntimeException;

/**
 * Contact & Partnership Inquiry Management Service.
 * All submissions route strictly to Superadmin (never exposed publicly, never routed to city partners).
 */
final class InquiryService
{
    private PDO $pdo;
    private AdminLogService $logs;
    private NotificationService $notifications;

    public const USER_TYPES = [
        'brand' => 'Brand',
        'creator' => 'Creator',
        'agency' => 'Agency',
        'production_team' => 'Production Team',
        'other' => 'Other',
    ];

    public const INQUIRY_TYPES = [
        'general' => 'General Inquiry',
        'brand_partnership' => 'Brand Partnership',
        'creator_partnership' => 'Creator Partnership',
        'business_collaboration' => 'Business Collaboration',
        'membership' => 'Membership Inquiry',
        'media_press' => 'Media & Press',
        'other' => 'Other',
    ];

    public const STATUSES = [
        'new' => 'New',
        'under_review' => 'Under Review',
        'in_progress' => 'In Progress',
        'replied' => 'Replied',
        'responded' => 'Responded',
        'resolved' => 'Resolved',
        'closed' => 'Closed',
        'archived' => 'Archived',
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
                 WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'contact_inquiries'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed>|null $attachmentFile
     * @return array{id: int, inquiry_ref: string}
     */
    public function submitPublic(
        array $input,
        ?string $ip = null,
        ?array $attachmentFile = null,
        ?string $storageBaseDir = null,
        bool $requireHttpUpload = true
    ): array {
        if (trim((string) ($input['company_website_hp'] ?? '')) !== '') {
            throw new RuntimeException('Invalid submission detected.');
        }

        $name = Sanitizer::cleanText((string) ($input['name'] ?? ''), 120);
        $email = Sanitizer::normalizeEmail((string) ($input['email'] ?? ''));
        $mobileRaw = trim((string) ($input['mobile_number'] ?? ''));
        $mobile = '';
        if ($mobileRaw !== '') {
            $mobileClean = preg_replace('/[^0-9+\-\s()]/', '', $mobileRaw) ?? '';
            $digitsOnly = preg_replace('/\D+/', '', $mobileClean) ?? '';
            if (strlen($digitsOnly) < 7 || strlen($digitsOnly) > 15) {
                throw new RuntimeException('If provided, please enter a valid mobile number (7 to 15 digits).');
            }
            $mobile = substr(trim($mobileClean), 0, 30);
        }

        $org = Sanitizer::cleanText((string) ($input['organization'] ?? ''), 150);
        $userType = strtolower(trim((string) ($input['user_type'] ?? 'other')));
        if (!isset(self::USER_TYPES[$userType])) {
            $userType = 'other';
        }
        $type = (string) ($input['inquiry_type'] ?? 'general');
        $subject = Sanitizer::cleanText((string) ($input['subject'] ?? ''), 200);
        $city = Sanitizer::cleanText((string) ($input['city_name'] ?? ''), 120);
        $message = Sanitizer::cleanText((string) ($input['message'] ?? ''), 4000);

        if (mb_strlen($name) < 2) {
            throw new RuntimeException('Your name is required.');
        }
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('Please provide a valid email address.');
        }
        if (!isset(self::INQUIRY_TYPES[$type])) {
            $type = 'general';
        }
        if (mb_strlen($subject) < 4) {
            throw new RuntimeException('Please enter a subject (minimum 4 characters).');
        }
        if (mb_strlen($message) < 10) {
            throw new RuntimeException('Please enter your message (minimum 10 characters).');
        }

        $attPath = null;
        if ($attachmentFile !== null && (int) ($attachmentFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $secCfg = Bootstrap::config('security')['uploads'] ?? [];
            $baseStorage = $storageBaseDir ?: (dirname(__DIR__, 2) . '/storage');
            $up = Uploader::storePrivateDocument(
                $attachmentFile,
                $baseStorage,
                'inquiries',
                (int) ($secCfg['max_kyc_bytes'] ?? 8 * 1024 * 1024),
                $secCfg['allowed_kyc_mimes'] ?? ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'],
                $requireHttpUpload
            );
            if (!$up['ok']) {
                throw new RuntimeException((string) ($up['error'] ?? 'Attachment upload failed.'));
            }
            $attPath = (string) $up['path'];
        }

        $ref = 'CZI-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $stmt = $this->pdo->prepare(
            "INSERT INTO `contact_inquiries`
             (`inquiry_ref`, `name`, `email`, `mobile_number`, `organization`, `user_type`, `inquiry_type`, `subject`, `city_name`, `message`, `attachment_path`, `status`, `submitter_ip`)
             VALUES (:ref, :name, :email, :mob, :org, :utype, :type, :sub, :city, :msg, :att, 'new', :ip)"
        );
        $stmt->execute([
            ':ref' => $ref,
            ':name' => $name,
            ':email' => $email,
            ':mob' => $mobile !== '' ? $mobile : null,
            ':org' => $org !== '' ? $org : null,
            ':utype' => $userType,
            ':type' => $type,
            ':sub' => $subject,
            ':city' => $city !== '' ? $city : null,
            ':msg' => $message,
            ':att' => $attPath,
            ':ip' => $ip ? substr($ip, 0, 45) : null,
        ]);
        $inqId = (int) $this->pdo->lastInsertId();

        // Notify active Superadmins directly (never partners, never public)
        $superIds = $this->pdo->query("SELECT `id` FROM `users` WHERE `role` = 'superadmin' AND `status` = 'active'")->fetchAll(PDO::FETCH_COLUMN) ?: [];
        foreach ($superIds as $sid) {
            $this->notifications->send(
                (int) $sid,
                'contact_inquiry',
                'New Inquiry: ' . $ref,
                self::USER_TYPES[$userType] . ' — ' . self::INQUIRY_TYPES[$type] . ($city !== '' ? ' (' . $city . ')' : '') . ': ' . $subject,
                '/admin/inquiries/' . $inqId,
                2
            );
        }

        return ['id' => $inqId, 'inquiry_ref' => $ref];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function listForAdmin(array $filters = []): array
    {
        if (!$this->tablesExist()) {
            return [];
        }
        $where = [];
        $params = [];
        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $where[] = "(i.`inquiry_ref` LIKE :q1 OR i.`name` LIKE :q2 OR i.`email` LIKE :q3 OR i.`subject` LIKE :q4 OR i.`city_name` LIKE :q5)";
            $like = '%' . $q . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
            $params[':q5'] = $like;
        }
        $st = trim((string) ($filters['status'] ?? ''));
        if ($st !== '' && isset(self::STATUSES[$st])) {
            $where[] = "i.`status` = :st";
            $params[':st'] = $st;
        }
        $tp = trim((string) ($filters['type'] ?? ''));
        if ($tp !== '' && isset(self::INQUIRY_TYPES[$tp])) {
            $where[] = "i.`inquiry_type` = :tp";
            $params[':tp'] = $tp;
        }

        $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';
        $stmt = $this->pdo->prepare(
            "SELECT i.*, u.`full_name` AS `assigned_admin_name`
             FROM `contact_inquiries` i
             LEFT JOIN `users` u ON u.`id` = i.`assigned_admin_id`
             {$whereSql}
             ORDER BY FIELD(i.`status`, 'new', 'under_review', 'in_progress', 'replied', 'responded', 'resolved', 'closed', 'archived'), i.`created_at` DESC
             LIMIT 150"
        );
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        if (!$this->tablesExist() || $id <= 0) {
            return null;
        }
        $stmt = $this->pdo->prepare(
            "SELECT i.*, u.`full_name` AS `assigned_admin_name`
             FROM `contact_inquiries` i
             LEFT JOIN `users` u ON u.`id` = i.`assigned_admin_id`
             WHERE i.`id` = :id LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function notesForInquiry(int $inquiryId): array
    {
        if (!$this->tablesExist()) {
            return [];
        }
        $stmt = $this->pdo->prepare(
            "SELECT n.*, u.`full_name` AS `actor_name`
             FROM `contact_inquiry_notes` n
             LEFT JOIN `users` u ON u.`id` = n.`actor_user_id`
             WHERE n.`inquiry_id` = :iid
             ORDER BY n.`created_at` ASC, n.`id` ASC"
        );
        $stmt->execute([':iid' => $inquiryId]);
        return $stmt->fetchAll() ?: [];
    }

    public function updateStatusAndNotes(
        int $actorId,
        int $inquiryId,
        string $status,
        ?int $assignedAdminId,
        string $note,
        ?string $ip = null
    ): void {
        $inq = $this->findById($inquiryId);
        if (!$inq) {
            throw new RuntimeException('Inquiry record not found.');
        }
        if (!isset(self::STATUSES[$status])) {
            throw new RuntimeException('Invalid inquiry status.');
        }
        if ($assignedAdminId !== null && $assignedAdminId > 0) {
            $aChk = $this->pdo->prepare("SELECT `id` FROM `users` WHERE `id` = :uid AND `role` IN ('superadmin', 'admin') AND `status` = 'active' LIMIT 1");
            $aChk->execute([':uid' => $assignedAdminId]);
            if (!$aChk->fetchColumn()) {
                $assignedAdminId = null;
            }
        } else {
            $assignedAdminId = null;
        }

        $respondedAt = $inq['responded_at'];
        if (in_array($status, ['replied', 'responded', 'resolved'], true) && $respondedAt === null) {
            $respondedAt = date('Y-m-d H:i:s');
        }

        $this->pdo->prepare(
            "UPDATE `contact_inquiries`
             SET `status` = :st, `assigned_admin_id` = :aid, `responded_at` = :rat
             WHERE `id` = :id"
        )->execute([
            ':st' => $status,
            ':aid' => $assignedAdminId,
            ':rat' => $respondedAt,
            ':id' => $inquiryId,
        ]);

        $cleanNote = Sanitizer::cleanText($note, 2000);
        if ($assignedAdminId !== $inq['assigned_admin_id']) {
            $assigneeLabel = $assignedAdminId ? ('Admin ID #' . $assignedAdminId) : 'Unassigned (Superadmin Queue)';
            $this->pdo->prepare(
                "INSERT INTO `contact_inquiry_notes` (`inquiry_id`, `actor_user_id`, `note_type`, `status_after`, `note`)
                 VALUES (:iid, :uid, 'assignment', :sa, :note)"
            )->execute([
                ':iid' => $inquiryId,
                ':uid' => $actorId,
                ':sa' => $status,
                ':note' => 'Assignment updated to: ' . $assigneeLabel,
            ]);
        }
        if ($cleanNote !== '' || $status !== $inq['status']) {
            $noteType = $status !== $inq['status'] ? 'status_change' : 'internal_note';
            $text = $cleanNote !== '' ? $cleanNote : ('Status updated from ' . $inq['status'] . ' to ' . $status . '.');
            $this->pdo->prepare(
                "INSERT INTO `contact_inquiry_notes` (`inquiry_id`, `actor_user_id`, `note_type`, `status_after`, `note`)
                 VALUES (:iid, :uid, :nt, :sa, :note)"
            )->execute([
                ':iid' => $inquiryId,
                ':uid' => $actorId,
                ':nt' => $noteType,
                ':sa' => $status,
                ':note' => $text,
            ]);
        }

        $this->logs->record($actorId, 'inquiry.updated', 'contact_inquiry', $inquiryId, [
            'status' => $status,
            'assigned_admin_id' => $assignedAdminId,
        ], $ip, 'inquiries', 'Updated inquiry status/note');
    }
}
