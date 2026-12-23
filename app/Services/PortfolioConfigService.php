<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Sanitizer;
use PDO;
use RuntimeException;

/**
 * Manages category-specific portfolio schemas and validates/sanitizes portfolio item metadata.
 */
final class PortfolioConfigService
{
    private PDO $pdo;
    private AdminLogService $logs;

    public const ALLOWED_FIELD_TYPES = ['text', 'textarea', 'url', 'number', 'select'];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->logs = new AdminLogService($pdo);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAllForAdmin(): array
    {
        if (!$this->tableExists()) {
            return [];
        }

        $rows = $this->pdo->query(
            "SELECT c.`id` AS `category_id`, c.`name` AS `category_name`, c.`slug` AS `category_slug`, c.`is_active` AS `category_active`,
                    pcc.`id` AS `config_id`, pcc.`config_label`, pcc.`fields_json`, pcc.`allowed_media_types`,
                    COALESCE(pcc.`is_active`, 0) AS `config_active`, pcc.`updated_at`
             FROM `categories` c
             LEFT JOIN `portfolio_category_configs` pcc ON pcc.`category_id` = c.`id`
             WHERE c.`is_active` = 1 OR pcc.`id` IS NOT NULL
             ORDER BY c.`is_active` DESC, c.`sort_order` ASC, c.`name` ASC"
        )->fetchAll() ?: [];

        foreach ($rows as &$r) {
            $decoded = json_decode((string) ($r['fields_json'] ?? '[]'), true);
            $r['fields'] = is_array($decoded) ? $decoded : [];
            $r['config_label'] = $r['config_label'] ?: ($r['category_name'] . ' Portfolio');
            $r['allowed_media_types'] = $r['allowed_media_types'] ?: 'image,video,link';
        }
        unset($r);
        return $rows;
    }

    /**
     * Returns map keyed by category_id for portfolio UI rendering.
     *
     * @return array<int, array<string, mixed>>
     */
    public function activeConfigsMap(): array
    {
        if (!$this->tableExists()) {
            return [];
        }

        $rows = $this->pdo->query(
            "SELECT pcc.*
             FROM `portfolio_category_configs` pcc
             INNER JOIN `categories` c ON c.`id` = pcc.`category_id` AND c.`is_active` = 1
             WHERE pcc.`is_active` = 1"
        )->fetchAll() ?: [];

        $map = [];
        foreach ($rows as $r) {
            $decoded = json_decode((string) ($r['fields_json'] ?? '[]'), true);
            $fields = is_array($decoded) ? $decoded : [];
            $map[(int) $r['category_id']] = [
                'category_id' => (int) $r['category_id'],
                'config_label' => (string) $r['config_label'],
                'allowed_media_types' => array_values(array_filter(explode(',', (string) $r['allowed_media_types']))),
                'fields' => $fields,
            ];
        }
        return $map;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function configForCategory(int $categoryId): ?array
    {
        if ($categoryId <= 0 || !$this->tableExists()) {
            return null;
        }
        $stmt = $this->pdo->prepare(
            "SELECT * FROM `portfolio_category_configs` WHERE `category_id` = :cid AND `is_active` = 1 LIMIT 1"
        );
        $stmt->execute([':cid' => $categoryId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $decoded = json_decode((string) ($row['fields_json'] ?? '[]'), true);
        return [
            'category_id' => (int) $row['category_id'],
            'config_label' => (string) $row['config_label'],
            'allowed_media_types' => array_values(array_filter(explode(',', (string) $row['allowed_media_types']))),
            'fields' => is_array($decoded) ? $decoded : [],
        ];
    }

    /**
     * Save or update configuration for one category from admin UI.
     *
     * @param array<string, mixed> $input
     */
    public function saveConfig(int $adminId, int $categoryId, array $input, ?string $ip = null): void
    {
        if ($categoryId <= 0) {
            throw new RuntimeException('Invalid category selected.');
        }
        $chk = $this->pdo->prepare("SELECT `id`, `name` FROM `categories` WHERE `id` = :id LIMIT 1");
        $chk->execute([':id' => $categoryId]);
        $cat = $chk->fetch();
        if (!$cat) {
            throw new RuntimeException('Category not found.');
        }

        $label = Sanitizer::cleanText((string) ($input['config_label'] ?? ''), 120);
        if ($label === '') {
            $label = (string) $cat['name'] . ' Showcase';
        }

        $mediaRaw = $input['allowed_media_types'] ?? ['image', 'video', 'link'];
        if (!is_array($mediaRaw)) {
            $mediaRaw = explode(',', (string) $mediaRaw);
        }
        $allowedMedia = [];
        foreach ($mediaRaw as $mt) {
            $mtClean = trim((string) $mt);
            if (in_array($mtClean, ['image', 'video', 'link'], true) && !in_array($mtClean, $allowedMedia, true)) {
                $allowedMedia[] = $mtClean;
            }
        }
        if ($allowedMedia === []) {
            $allowedMedia = ['image', 'video', 'link'];
        }

        $fields = $this->parseSubmittedFields($input);
        $isActive = ($input['is_active'] ?? '1') === '1' ? 1 : 0;

        $this->pdo->prepare(
            "INSERT INTO `portfolio_category_configs` (`category_id`, `config_label`, `fields_json`, `allowed_media_types`, `is_active`, `updated_by`)
             VALUES (:cid, :label, :fields, :media, :active, :uid)
             ON DUPLICATE KEY UPDATE
                `config_label` = VALUES(`config_label`),
                `fields_json` = VALUES(`fields_json`),
                `allowed_media_types` = VALUES(`allowed_media_types`),
                `is_active` = VALUES(`is_active`),
                `updated_by` = VALUES(`updated_by`)"
        )->execute([
            ':cid' => $categoryId,
            ':label' => $label,
            ':fields' => json_encode($fields, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            ':media' => implode(',', $allowedMedia),
            ':active' => $isActive,
            ':uid' => $adminId,
        ]);

        $this->logs->record(
            $adminId,
            'portfolio_config.updated',
            'category',
            $categoryId,
            ['config_label' => $label, 'field_count' => count($fields), 'allowed_media_types' => $allowedMedia, 'is_active' => $isActive],
            $ip,
            'categories',
            'Updated category portfolio schema'
        );
    }

    /**
     * Validate and sanitize submitted category metadata fields for a portfolio item.
     *
     * @param array<string, mixed> $submittedMeta
     * @return array{ok: bool, metadata: array<string, string>, errors: array<string, string>}
     */
    public function sanitizeItemMetadata(?int $categoryId, array $submittedMeta): array
    {
        if ($categoryId === null || $categoryId <= 0) {
            return ['ok' => true, 'metadata' => [], 'errors' => []];
        }
        $config = $this->configForCategory($categoryId);
        if ($config === null || empty($config['fields'])) {
            return ['ok' => true, 'metadata' => [], 'errors' => []];
        }

        $clean = [];
        $errors = [];

        foreach ($config['fields'] as $field) {
            $key = (string) ($field['key'] ?? '');
            $label = (string) ($field['label'] ?? $key);
            $type = (string) ($field['type'] ?? 'text');
            $required = !empty($field['required']);
            if ($key === '') {
                continue;
            }

            $raw = trim((string) ($submittedMeta[$key] ?? ''));
            if ($raw === '') {
                if ($required) {
                    $errors['meta_' . $key] = $label . ' is required for ' . $config['config_label'] . '.';
                }
                continue;
            }

            if ($type === 'url') {
                $safe = Sanitizer::safeUrl($raw);
                if ($safe === null) {
                    $errors['meta_' . $key] = $label . ' must be a valid HTTP or HTTPS URL.';
                    continue;
                }
                $clean[$key] = $safe;
                continue;
            }

            if ($type === 'number') {
                if (!is_numeric($raw)) {
                    $errors['meta_' . $key] = $label . ' must be a valid number.';
                    continue;
                }
                $clean[$key] = (string) $raw;
                continue;
            }

            if ($type === 'select' && !empty($field['options']) && is_array($field['options'])) {
                if (!in_array($raw, $field['options'], true)) {
                    $errors['meta_' . $key] = 'Invalid selection for ' . $label . '.';
                    continue;
                }
                $clean[$key] = $raw;
                continue;
            }

            $val = Sanitizer::cleanText($raw, $type === 'textarea' ? 1000 : 255);
            $priv = PrivacyFilterService::inspect($val);
            if (!$priv['clean']) {
                $errors['meta_' . $key] = $label . ': ' . (string) $priv['reason'];
                continue;
            }
            $clean[$key] = $val;
        }

        return [
            'ok' => $errors === [],
            'metadata' => $clean,
            'errors' => $errors,
        ];
    }

    /**
     * Format stored metadata_json into human-readable label => value pairs.
     *
     * @return array<int, array{key: string, label: string, value: string, is_url: bool}>
     */
    public static function formatItemMetadata(array $item, array $configsMap): array
    {
        $rawJson = (string) ($item['metadata_json'] ?? '');
        if ($rawJson === '') {
            return [];
        }
        $decoded = json_decode($rawJson, true);
        if (!is_array($decoded) || $decoded === []) {
            return [];
        }

        $cid = (int) ($item['category_id'] ?? 0);
        $fieldMeta = [];
        if ($cid > 0 && isset($configsMap[$cid]['fields'])) {
            foreach ($configsMap[$cid]['fields'] as $f) {
                $fieldMeta[(string) $f['key']] = $f;
            }
        }

        $out = [];
        foreach ($decoded as $k => $v) {
            $val = trim((string) $v);
            if ($val === '') {
                continue;
            }
            $def = $fieldMeta[(string) $k] ?? null;
            $label = $def ? (string) $def['label'] : ucwords(str_replace('_', ' ', (string) $k));
            $isUrl = ($def && ($def['type'] ?? '') === 'url') || (bool) preg_match('/^https?:\/\//i', $val);
            $out[] = [
                'key' => (string) $k,
                'label' => $label,
                'value' => $val,
                'is_url' => $isUrl,
            ];
        }
        return $out;
    }

    /**
     * @param array<string, mixed> $input
     * @return array<int, array<string, mixed>>
     */
    private function parseSubmittedFields(array $input): array
    {
        $keys = $input['field_key'] ?? [];
        $labels = $input['field_label'] ?? [];
        $types = $input['field_type'] ?? [];
        $placeholders = $input['field_placeholder'] ?? [];
        $optionsList = $input['field_options'] ?? [];
        $requiredMap = $input['field_required'] ?? [];

        if (!is_array($labels)) {
            return [];
        }

        $fields = [];
        $seenKeys = [];
        foreach ($labels as $idx => $rawLabel) {
            $label = Sanitizer::cleanText((string) $rawLabel, 80);
            if ($label === '') {
                continue;
            }
            $rawKey = trim((string) ($keys[$idx] ?? ''));
            $key = $rawKey !== '' ? preg_replace('/[^a-z0-9_]/', '_', strtolower($rawKey)) : preg_replace('/[^a-z0-9_]/', '_', strtolower(Sanitizer::slug($label)));
            $key = trim((string) $key, '_');
            if ($key === '' || isset($seenKeys[$key])) {
                continue;
            }
            $seenKeys[$key] = true;

            $type = (string) ($types[$idx] ?? 'text');
            if (!in_array($type, self::ALLOWED_FIELD_TYPES, true)) {
                $type = 'text';
            }

            $field = [
                'key' => substr($key, 0, 50),
                'label' => $label,
                'type' => $type,
                'placeholder' => Sanitizer::cleanText((string) ($placeholders[$idx] ?? ''), 120),
                'required' => is_array($requiredMap) && in_array((string) $idx, array_map('strval', $requiredMap), true),
            ];

            if ($type === 'select') {
                $rawOptsStr = trim((string) ($optionsList[$idx] ?? ''));
                if ($rawOptsStr === '') {
                    $rawOptsStr = (string) ($placeholders[$idx] ?? '');
                }
                $optsRaw = explode(',', $rawOptsStr);
                $opts = [];
                foreach ($optsRaw as $opt) {
                    $oClean = Sanitizer::cleanText($opt, 60);
                    if ($oClean !== '' && !in_array($oClean, $opts, true)) {
                        $opts[] = $oClean;
                    }
                }
                $field['options'] = $opts;
            }

            $fields[] = $field;
        }

        return $fields;
    }

    private function tableExists(): bool
    {
        $stmt = $this->pdo->query(
            "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'portfolio_category_configs'"
        );
        return (int) $stmt->fetchColumn() > 0;
    }
}
