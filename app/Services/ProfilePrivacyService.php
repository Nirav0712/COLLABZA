<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

/**
 * Server-side authorization for profile, section, and contact visibility.
 * Ensures mobile numbers are never exposed publicly (reserved for Phase 07 conversation unlock).
 */
final class ProfilePrivacyService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Evaluate full visibility permissions for a viewer viewing an owner's profile.
     *
     * @param array<string, mixed> $profile
     * @param array<string, mixed> $privacySettings
     * @param array<string, mixed>|null $viewerUser
     * @return array<string, bool>
     */
    public function evaluate(array $profile, array $privacySettings, ?array $viewerUser): array
    {
        $ownerId = (int) ($profile['user_id'] ?? 0);
        $viewerId = $viewerUser !== null ? (int) ($viewerUser['id'] ?? 0) : 0;
        $viewerRole = $viewerUser !== null ? (string) ($viewerUser['role'] ?? '') : '';

        $isOwner = $viewerId > 0 && $viewerId === $ownerId;
        $isAdmin = in_array($viewerRole, ['admin', 'superadmin'], true);
        $isFollower = (!$isOwner && !$isAdmin && $viewerId > 0)
            ? $this->isAcceptedFollower($viewerId, $ownerId)
            : false;

        $profileVis = (string) ($privacySettings['profile_visibility'] ?? ($profile['privacy_level'] ?? 'public'));
        $aboutVis = (string) ($privacySettings['about_visibility'] ?? $profileVis);
        $portfolioVis = (string) ($privacySettings['portfolio_visibility'] ?? $profileVis);
        $socialVis = (string) ($privacySettings['social_links_visibility'] ?? $profileVis);
        $contactVis = (string) ($privacySettings['contact_visibility'] ?? 'private');

        $canViewProfile = $this->permits($profileVis, $isOwner, $isAdmin, $isFollower);

        return [
            'is_owner' => $isOwner,
            'is_admin' => $isAdmin,
            'is_follower' => $isFollower,
            'can_view_profile' => $canViewProfile,
            'can_view_about' => $canViewProfile && $this->permits($aboutVis, $isOwner, $isAdmin, $isFollower),
            'can_view_portfolio' => $canViewProfile && $this->permits($portfolioVis, $isOwner, $isAdmin, $isFollower),
            'can_view_social_links' => $canViewProfile && $this->permits($socialVis, $isOwner, $isAdmin, $isFollower),
            // Email & personal WhatsApp respect strict contact privacy + profile visibility
            'can_view_email' => $canViewProfile && $this->permits($contactVis, $isOwner, $isAdmin, $isFollower),
            'can_view_whatsapp' => $canViewProfile && $this->permits($contactVis, $isOwner, $isAdmin, $isFollower),
            // Critical rule: mobile number is NEVER exposed via public/follower profile pages in Phase 04
            'can_view_mobile' => $isOwner || $isAdmin,
        ];
    }

    public function permits(string $visibility, bool $isOwner, bool $isAdmin, bool $isFollower): bool
    {
        if ($isOwner || $isAdmin) {
            return true;
        }
        if ($visibility === 'public') {
            return true;
        }
        if ($visibility === 'followers') {
            return $isFollower;
        }
        return false;
    }

    private function isAcceptedFollower(int $followerId, int $followingId): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT `id` FROM `followers`
             WHERE `follower_id` = :follower_id AND `following_id` = :following_id AND `status` = 'accepted'
             LIMIT 1"
        );
        $stmt->execute([
            ':follower_id' => $followerId,
            ':following_id' => $followingId,
        ]);
        return (bool) $stmt->fetchColumn();
    }
}
