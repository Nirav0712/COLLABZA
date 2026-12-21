<?php

declare(strict_types=1);

namespace App\Middleware;

final class BrandOnlyMiddleware extends RoleMiddleware
{
    protected function allowedRoles(): array
    {
        return ['brand'];
    }
}
