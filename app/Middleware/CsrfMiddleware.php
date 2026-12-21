<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Bootstrap;
use App\Core\Csrf;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;

/**
 * Enforces CSRF token verification on state-changing requests.
 */
final class CsrfMiddleware
{
    public function handle(Request $request): void
    {
        if (!$request->isPost()) {
            return;
        }

        $sec = Bootstrap::config('security');
        $ttl = (int) ($sec['csrf']['ttl'] ?? 7200);
        $token = $request->input('_csrf');

        if (!Csrf::verify(is_string($token) ? $token : null, $ttl)) {
            Logger::info('CSRF verification failed', [
                'path' => $request->path(),
                'ip' => $request->ip(),
            ], 'security');

            if ($request->isAjax()) {
                Response::json(['error' => 'Security token expired or invalid. Please refresh and try again.'], 419);
                exit;
            }

            Response::html(
                View::renderSafeError(419, 'Session Expired', 'Your security token expired or is invalid. Please go back, refresh the page, and try again.'),
                419
            );
            exit;
        }
    }
}
