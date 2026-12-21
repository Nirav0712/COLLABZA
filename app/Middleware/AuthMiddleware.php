<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

/**
 * Requires an authenticated active user session.
 */
final class AuthMiddleware
{
    public function handle(Request $request): void
    {
        if (Auth::check()) {
            return;
        }

        if ($request->isAjax()) {
            Response::json(['error' => 'Authentication required.'], 401);
            exit;
        }

        Session::flash('info', 'Please sign in to access your COLLABZA dashboard.');
        Response::redirect('/login');
    }
}
