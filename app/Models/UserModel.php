<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Sanitizer;
use PDO;

/**
 * User account persistence and transactional Brand/Creator registration.
 */
final class UserModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT `id`, `uuid`, `full_name`, `email`, `password_hash`, `role`, `admin_role_id`, `status`,
                    `email_verified_at`, `terms_accepted_at`, `last_login_at`, `created_at`
             FROM `users`
             WHERE `email` = :email
             LIMIT 1"
        );
        $stmt->execute([':email' => Sanitizer::normalizeEmail($email)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function emailExists(string $email): bool
    {
        $stmt = $this->pdo->prepare("SELECT `id` FROM `users` WHERE `email` = :email LIMIT 1");
        $stmt->execute([':email' => Sanitizer::normalizeEmail($email)]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findActiveWithRoleAndProfile(int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT u.`id`, u.`uuid`, u.`full_name`, u.`email`, u.`role`, u.`admin_role_id`, u.`status`,
                    u.`email_verified_at`, u.`terms_accepted_at`, u.`last_login_at`, u.`created_at`,
                    ar.`name` AS `admin_role_name`, ar.`slug` AS `admin_role_slug`, ar.`permissions_json`,
                    p.`id` AS `profile_id`, p.`display_name`, p.`username`, p.`account_type`
             FROM `users` u
             LEFT JOIN `admin_roles` ar ON u.`admin_role_id` = ar.`id`
             LEFT JOIN `profiles` p ON p.`user_id` = u.`id`
             WHERE u.`id` = :id AND u.`status` = 'active'
             LIMIT 1"
        );
        $stmt->execute([':id' => $userId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $perms = [];
        if (is_string($row['permissions_json'] ?? null) && $row['permissions_json'] !== '') {
            $decoded = json_decode($row['permissions_json'], true);
            if (is_array($decoded)) {
                $perms = $decoded;
            }
        }
        $row['admin_permissions'] = $perms;
        unset($row['permissions_json']);

        return $row;
    }

    /**
     * Transactional Brand registration (strictly enforces role = 'brand', account_type = 'brand').
     *
     * @param array<string, mixed> $data
     */
    public function registerBrand(array $data): int
    {
        return $this->createAccountWithProfile($data, 'brand', 'brand');
    }

    /**
     * Transactional Creator registration (strictly enforces role = 'creator').
     *
     * @param array<string, mixed> $data
     */
    public function registerCreator(array $data, string $accountType = 'influencer'): int
    {
        $allowedCreatorTypes = ['influencer', 'designer', 'photographer', 'videographer', 'production_team', 'agency', 'other'];
        $safeAccountType = in_array($accountType, $allowedCreatorTypes, true) ? $accountType : 'influencer';
        return $this->createAccountWithProfile($data, 'creator', $safeAccountType);
    }

    public function touchLastLogin(int $userId): void
    {
        $stmt = $this->pdo->prepare("UPDATE `users` SET `last_login_at` = NOW() WHERE `id` = :id");
        $stmt->execute([':id' => $userId]);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function createAccountWithProfile(array $data, string $role, string $accountType): int
    {
        Database::setInstance($this->pdo);

        return Database::transaction(function (PDO $db) use ($data, $role, $accountType): int {
            $uuid = Sanitizer::uuidV4();
            $email = Sanitizer::normalizeEmail((string) $data['email']);
            $passwordHash = password_hash((string) $data['password'], PASSWORD_DEFAULT);

            $hasConsentCols = (int) $db->query(
                "SELECT COUNT(*) FROM `information_schema`.`COLUMNS`
                 WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'users' AND `COLUMN_NAME` = 'terms_version'"
            )->fetchColumn() > 0;

            if ($hasConsentCols) {
                $termsVer = Sanitizer::cleanText((string) ($data['terms_version'] ?? 'v1.0'), 40) ?: 'v1.0';
                $privacyVer = Sanitizer::cleanText((string) ($data['privacy_version'] ?? 'v1.0'), 40) ?: 'v1.0';
                $mktConsent = !empty($data['marketing_consent']) ? 1 : 0;
                $mktAt = $mktConsent === 1 ? date('Y-m-d H:i:s') : null;

                $userStmt = $db->prepare(
                    "INSERT INTO `users`
                     (`uuid`, `full_name`, `email`, `password_hash`, `role`, `status`,
                      `terms_accepted_at`, `terms_version`, `privacy_accepted_at`, `privacy_version`, `marketing_consent`, `marketing_consent_at`)
                     VALUES
                     (:uuid, :full_name, :email, :password_hash, :role, 'active',
                      NOW(), :tver, NOW(), :pver, :mkt, :mkt_at)"
                );
                $userStmt->execute([
                    ':uuid' => $uuid,
                    ':full_name' => Sanitizer::cleanString((string) $data['full_name']),
                    ':email' => $email,
                    ':password_hash' => $passwordHash,
                    ':role' => $role,
                    ':tver' => $termsVer,
                    ':pver' => $privacyVer,
                    ':mkt' => $mktConsent,
                    ':mkt_at' => $mktAt,
                ]);
            } else {
                $userStmt = $db->prepare(
                    "INSERT INTO `users` (`uuid`, `full_name`, `email`, `password_hash`, `role`, `status`, `terms_accepted_at`)
                     VALUES (:uuid, :full_name, :email, :password_hash, :role, 'active', NOW())"
                );
                $userStmt->execute([
                    ':uuid' => $uuid,
                    ':full_name' => Sanitizer::cleanString((string) $data['full_name']),
                    ':email' => $email,
                    ':password_hash' => $passwordHash,
                    ':role' => $role,
                ]);
            }

            $userId = (int) $db->lastInsertId();
            $displayName = Sanitizer::cleanString((string) $data['display_name']);
            $username = $this->generateUniqueUsername($db, $displayName, $userId);

            $profileStmt = $db->prepare(
                "INSERT INTO `profiles`
                 (`user_id`, `display_name`, `username`, `account_type`, `bio`, `mobile_number`,
                  `country_id`, `state_id`, `city_id`, `locality_id`, `category_id`, `privacy_level`)
                 VALUES
                 (:user_id, :display_name, :username, :account_type, :bio, :mobile_number,
                  :country_id, :state_id, :city_id, :locality_id, :category_id, 'public')"
            );
            $profileStmt->execute([
                ':user_id' => $userId,
                ':display_name' => $displayName,
                ':username' => $username,
                ':account_type' => $accountType,
                ':bio' => isset($data['bio']) && trim((string) $data['bio']) !== ''
                    ? Sanitizer::cleanString((string) $data['bio'])
                    : null,
                ':mobile_number' => $data['mobile_number'],
                ':country_id' => $data['country_id'] ?? null,
                ':state_id' => $data['state_id'] ?? null,
                ':city_id' => $data['city_id'] ?? null,
                ':locality_id' => $data['locality_id'] ?? null,
                ':category_id' => $data['category_id'] ?? null,
            ]);

            (new \App\Services\TerritoryAssignmentService($db))->assignUserAuto(
                $userId,
                isset($data['country_id']) ? (int) $data['country_id'] : null,
                isset($data['state_id']) ? (int) $data['state_id'] : null,
                isset($data['city_id']) ? (int) $data['city_id'] : null,
                isset($data['locality_id']) ? (int) $data['locality_id'] : null
            );

            return $userId;
        });
    }

    private function generateUniqueUsername(PDO $db, string $baseName, int $userId): string
    {
        $slug = Sanitizer::slugify($baseName);
        $slug = substr($slug, 0, 50);
        $candidate = $slug;

        $check = $db->prepare("SELECT `id` FROM `profiles` WHERE `username` = :username LIMIT 1");
        $check->execute([':username' => $candidate]);
        if (!$check->fetchColumn()) {
            return $candidate;
        }

        return substr($slug, 0, 40) . '-' . $userId;
    }
}
