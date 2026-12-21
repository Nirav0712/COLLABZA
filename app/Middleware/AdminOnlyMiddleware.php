<?php

declare(strict_types=1);

namespace App\Middleware;

final class AdminOnlyMiddleware extends RoleMiddleware
{
    protected function allowedRoles(): array
    {
        return ['admin', 'superadmin'];
    }
}
