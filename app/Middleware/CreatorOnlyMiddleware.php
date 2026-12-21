<?php

declare(strict_types=1);

namespace App\Middleware;

final class CreatorOnlyMiddleware extends RoleMiddleware
{
    protected function allowedRoles(): array
    {
        return ['creator'];
    }
}
