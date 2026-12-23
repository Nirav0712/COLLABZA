<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\GujaratCityService;

/**
 * Public Gujarat Acquired Cities Directory Controller (/cities).
 * Strictly list/card-based (NO public map) showing only Superadmin-acquired active cities and live DB counts.
 */
final class CityDirectoryController
{
    public function index(Request $request): void
    {
        $search = trim((string) $request->query('q', ''));
        $cities = (new GujaratCityService(Bootstrap::db()))->publicDirectory($search !== '' ? $search : null);

        Response::html(View::render('public/cities', [
            'pageTitle' => 'Gujarat City Directory — Acquired Cities | COLLABZA',
            'metaDescription' => 'Explore COLLABZA active and acquired Gujarat cities with live creator, paid member, and brand counts.',
            'currentPath' => '/cities',
            'search' => $search,
            'cities' => $cities,
        ]));
    }
}
