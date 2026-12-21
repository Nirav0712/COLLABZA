<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Services\LocationIntelligenceService;

/**
 * Provides server-side Reverse Geocoding (protecting server API keys) and graceful fallback.
 */
final class LocationApiController
{
    public function reverseGeocode(Request $request): void
    {
        $lat = (float) $request->query('lat', 999);
        $lng = (float) $request->query('lng', 999);
        $result = (new LocationIntelligenceService(Bootstrap::db()))->reverseGeocode($lat, $lng);
        Response::json($result);
    }
}
