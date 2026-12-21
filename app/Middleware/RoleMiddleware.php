<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;

/**
 * Base role enforcement helper returning 403 Forbidden for unauthorized roles.
 */
abstract class RoleMiddleware
{
    /**
     * @return array<int, string>
     */
    abstract protected function allowedRoles(): array;

    public function handle(Request $request): void
    {
        if (!Auth::check()) {
            Session::flash('info', 'Please sign in to continue.');
            Response::redirect('/login');
        }

        $allowed = $this->allowedRoles();
        if (!Auth::hasRole(...$allowed)) {
            Logger::info('Unauthorized role access attempt', [
                'user_id' => Auth::id(),
                'role' => Auth::role(),
                'path' => $request->path(),
            ], 'security');

            if ($request->isAjax()) {
                Response::json(['error' => 'Forbidden: You do not have permission to access this resource.'], 403);
                exit;
            }

            $roleLabel = ucfirst((string) (Auth::role() ?? 'unknown'));
            $allowedLabel = implode(' or ', array_map('ucfirst', $allowed));
            Response::html(
                View::renderSafeError(403, 'Access Denied', "You are currently signed in as {$roleLabel}. You do not have permission to access this {$allowedLabel} section of COLLABZA."),
                403
            );
            exit;
        }
    }
}
