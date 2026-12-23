<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\GujaratCityService;

/**
 * Public Active City Directory Controller (/cities — India-wide).
 * Strictly list/card-based (no public map), displaying only active/acquired cities with real registered community counts.
 */
final class CityDirectoryController
{
    public function index(Request $request): void
    {
        $search = trim((string) $request->query('q', ''));
        $stateId = $request->query('state_id') ? (int) $request->query('state_id') : null;
        $svc = new GujaratCityService(Bootstrap::db());
        $cities = $svc->publicDirectory($search !== '' ? $search : null, $stateId);
        $states = $svc->publicStatesWithCities();
        $appUrl = rtrim((string) (Bootstrap::config('app')['url'] ?? 'http://127.0.0.1:8080'), '/');

        Response::html(View::render('public/cities', [
            'pageTitle' => 'City Directory — Active COLLABZA Communities Across India',
            'metaDescription' => 'Browse active COLLABZA cities across India with real database counts for creators, influencers, models, food bloggers, creative agencies, and brands.',
            'canonicalUrl' => $appUrl . '/cities',
            'currentPath' => '/cities',
            'search' => $search,
            'stateId' => $stateId ?? 0,
            'states' => $states,
            'cities' => $cities,
        ]));
    }
}
