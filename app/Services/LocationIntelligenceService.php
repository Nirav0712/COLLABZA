<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Bootstrap;
use App\Core\Sanitizer;
use PDO;

/**
 * Location Intelligence: Google Places normalization, Place ID deduplication,
 * server-side Reverse Geocoding, and graceful manual fallback.
 */
final class LocationIntelligenceService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public static function browserMapsKey(): string
    {
        $cfg = Bootstrap::config('app');
        return trim((string) ($cfg['google_maps']['browser_key'] ?? ''));
    }

    public static function serverGeocodingKey(): string
    {
        $cfg = Bootstrap::config('app');
        $key = trim((string) ($cfg['google_maps']['geocoding_key'] ?? ''));
        if ($key === '') {
            $key = trim((string) ($cfg['google_maps']['api_key'] ?? ''));
        }
        return $key;
    }

    /**
     * Reverse geocodes coordinates using server-side Google Geocoding API when configured,
     * falling back gracefully when key is missing or API is unreachable.
     *
     * @return array<string, mixed>
     */
    public function reverseGeocode(float $lat, float $lng): array
    {
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            return ['ok' => false, 'fallback' => true, 'error' => 'Invalid coordinates.'];
        }

        $apiKey = self::serverGeocodingKey();
        if ($apiKey === '') {
            return [
                'ok' => false,
                'fallback' => true,
                'error' => 'Google Geocoding API key is not configured. Please confirm or select your city manually.',
                'latitude' => $lat,
                'longitude' => $lng,
            ];
        }

        $url = 'https://maps.googleapis.com/maps/api/geocode/json?latlng=' . urlencode($lat . ',' . $lng) . '&key=' . urlencode($apiKey);
        $ctx = stream_context_create(['http' => ['timeout' => 5, 'ignore_errors' => true]]);
        $raw = @file_get_contents($url, false, $ctx);
        if ($raw === false) {
            return ['ok' => false, 'fallback' => true, 'error' => 'Unable to reach Google Geocoding API. Use manual entry.'];
        }

        $json = json_decode($raw, true);
        if (!is_array($json) || ($json['status'] ?? '') !== 'OK' || empty($json['results'][0])) {
            return [
                'ok' => false,
                'fallback' => true,
                'error' => 'Google Geocoding returned status: ' . (string) ($json['status'] ?? 'UNKNOWN'),
            ];
        }

        return [
            'ok' => true,
            'fallback' => false,
            'location' => $this->normalizeGoogleResult($json['results'][0]),
        ];
    }

    /**
     * Normalizes a Google Geocoding / Places result safely even when optional components are missing.
     *
     * @param array<string, mixed> $result
     * @return array<string, mixed>
     */
    public function normalizeGoogleResult(array $result): array
    {
        $components = [
            'country' => null,
            'country_code' => null,
            'state' => null,
            'district' => null,
            'city' => null,
            'locality' => null,
            'postal_code' => null,
        ];

        foreach ($result['address_components'] ?? [] as $comp) {
            $types = $comp['types'] ?? [];
            $long = Sanitizer::cleanText((string) ($comp['long_name'] ?? ''), 120);
            $short = Sanitizer::cleanText((string) ($comp['short_name'] ?? ''), 16);
            if (in_array('country', $types, true)) {
                $components['country'] = $long;
                $components['country_code'] = $short;
            } elseif (in_array('administrative_area_level_1', $types, true)) {
                $components['state'] = $long;
            } elseif (in_array('administrative_area_level_2', $types, true)) {
                $components['district'] = $long;
            } elseif (in_array('locality', $types, true)) {
                $components['city'] = $long;
            } elseif (in_array('sublocality_level_1', $types, true) || in_array('sublocality', $types, true) || in_array('neighborhood', $types, true)) {
                $components['locality'] ??= $long;
            } elseif (in_array('postal_code', $types, true)) {
                $components['postal_code'] = $long;
            }
        }

        $loc = $result['geometry']['location'] ?? [];
        return array_merge([
            'google_place_id' => Sanitizer::cleanText((string) ($result['place_id'] ?? ''), 191) ?: null,
            'formatted_address' => Sanitizer::cleanText((string) ($result['formatted_address'] ?? ''), 255) ?: null,
            'latitude' => isset($loc['lat']) ? (float) $loc['lat'] : null,
            'longitude' => isset($loc['lng']) ? (float) $loc['lng'] : null,
        ], $components);
    }

    /**
     * Upserts normalized Country -> State -> City -> Locality hierarchy without creating duplicates.
     *
     * @param array<string, mixed> $norm
     * @return array{country_id: ?int, state_id: ?int, city_id: ?int, locality_id: ?int}
     */
    public function upsertHierarchy(array $norm): array
    {
        $countryId = !empty($norm['country'])
            ? $this->findOrCreateNode('country', null, (string) $norm['country'], (string) ($norm['country_code'] ?? ''))
            : null;
        $stateId = (!empty($norm['state']) && $countryId)
            ? $this->findOrCreateNode('state', $countryId, (string) $norm['state'])
            : null;
        $cityId = (!empty($norm['city']) && $stateId)
            ? $this->findOrCreateNode('city', $stateId, (string) $norm['city'])
            : null;
        $localityId = (!empty($norm['locality']) && $cityId)
            ? $this->findOrCreateNode(
                'locality',
                $cityId,
                (string) $norm['locality'],
                '',
                $norm['postal_code'] ?? null,
                $norm['google_place_id'] ?? null,
                $norm['latitude'] ?? null,
                $norm['longitude'] ?? null,
                $norm['formatted_address'] ?? null
            )
            : null;

        return [
            'country_id' => $countryId,
            'state_id' => $stateId,
            'city_id' => $cityId,
            'locality_id' => $localityId,
        ];
    }

    private function findOrCreateNode(
        string $type,
        ?int $parentId,
        string $name,
        string $code = '',
        ?string $postalCode = null,
        ?string $placeId = null,
        ?float $lat = null,
        ?float $lng = null,
        ?string $formatted = null
    ): int {
        if ($placeId !== null && $placeId !== '') {
            $pStmt = $this->pdo->prepare("SELECT `id` FROM `locations` WHERE `google_place_id` = :pid LIMIT 1");
            $pStmt->execute([':pid' => $placeId]);
            $existingByPlace = $pStmt->fetchColumn();
            if ($existingByPlace) {
                return (int) $existingByPlace;
            }
        }

        $slug = Sanitizer::slugify($name);
        $parentKey = $parentId ?? 0;
        $stmt = $this->pdo->prepare("SELECT `id` FROM `locations` WHERE `parent_key` = :pk AND `type` = :t AND `slug` = :s LIMIT 1");
        $stmt->execute([':pk' => $parentKey, ':t' => $type, ':s' => $slug]);
        $existing = $stmt->fetchColumn();
        if ($existing) {
            return (int) $existing;
        }

        $this->pdo->prepare(
            "INSERT INTO `locations` (`parent_id`, `type`, `name`, `slug`, `code`, `postal_code`, `google_place_id`, `latitude`, `longitude`, `formatted_address`, `is_active`)
             VALUES (:pid, :t, :n, :s, :c, :pc, :gpid, :lat, :lng, :addr, 1)"
        )->execute([
            ':pid' => $parentId,
            ':t' => $type,
            ':n' => Sanitizer::cleanText($name, 120),
            ':s' => $slug,
            ':c' => $code !== '' ? $code : null,
            ':pc' => $postalCode,
            ':gpid' => $placeId ?: null,
            ':lat' => $lat,
            ':lng' => $lng,
            ':addr' => $formatted,
        ]);

        return (int) $this->pdo->lastInsertId();
    }
}
