<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\CustomServiceRequestService;
use RuntimeException;

/**
 * Handles creator & brand submissions of pending custom service requests.
 */
final class CustomServiceRequestController
{
    public function store(Request $request): void
    {
        $user = Auth::user();
        $userId = (int) ($user['id'] ?? 0);
        $role = (string) ($user['role'] ?? '');
        $fallbackRedirect = $role === 'brand' ? '/brand/requirements/create' : '/creator/profile';
        $returnTo = (string) $request->input('return_to', '');
        if (!str_starts_with($returnTo, '/') || str_starts_with($returnTo, '//')) {
            $returnTo = $fallbackRedirect;
        }

        try {
            (new CustomServiceRequestService(Bootstrap::db()))->submitRequest(
                $userId,
                $role,
                (int) $request->input('parent_category_id', 0),
                (string) $request->input('requested_name', ''),
                (string) $request->input('description', '')
            );
            Session::flash('success', 'Custom service request submitted for Superadmin approval. It will become selectable once approved.');
        } catch (\Throwable $e) {
            Session::flash(
                'error',
                ($e instanceof RuntimeException && !($e instanceof \PDOException))
                    ? $e->getMessage()
                    : 'Unable to submit custom service request right now.'
            );
        }

        Response::redirect($returnTo);
    }
}
