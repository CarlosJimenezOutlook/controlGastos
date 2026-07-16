<?php

namespace App\Support\Tenancy;

use Closure;

class Tenancy
{
    public static function run(int $tenantId, Closure $callback): mixed
    {
        /** @var CurrentTenant $currentTenant */
        $currentTenant = app(CurrentTenant::class);

        $previousId = $currentTenant->hasContext() ? $currentTenant->id() : null;

        $currentTenant->set($tenantId);

        try {
            return $callback();
        } finally {
            if ($previousId !== null) {
                $currentTenant->set($previousId);
            } else {
                $currentTenant->clear();
            }
        }
    }
}
