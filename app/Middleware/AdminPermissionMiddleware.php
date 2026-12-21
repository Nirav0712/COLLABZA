<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;

/**
 * Reusable RBAC permission guard for granular Admin capabilities.
 */
final class AdminPermissionMiddleware
{
    private string $permission;

    public function __construct(string $permission)
    {
        $this->permission = $permission;
    }

    public function handle(Request $request): void
    {
        (new AdminOnlyMiddleware())->handle($request);

        if (!Auth::hasPermission($this->permission)) {
            if ($request->isAjax()) {
                Response::json(['error' => 'Forbidden: Missing permission ' . $this->permission], 403);
                exit;
            }

            Response::html(
                View::renderSafeError(403, 'Insufficient Permissions', 'Your admin role does not grant permission for this action.'),
                403
            );
            exit;
        }
    }
}
