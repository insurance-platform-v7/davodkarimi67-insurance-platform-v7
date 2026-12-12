<?php

declare(strict_types=1);

namespace App\Services\Tenancy;

use App\Models\Tenant;
use Closure;
use InvalidArgumentException;

class TenantContextRunner
{
    public function run(int $tenantId, Closure $callback): mixed
    {
        if ($tenantId < 1) {
            throw new InvalidArgumentException('Invalid tenant ID.');
        }

        $hadTenant = app()->bound('tenant');
        $previousTenant = $hadTenant ? app('tenant') : null;

        try {
            $tenant = Tenant::query()->findOrFail($tenantId);

            app()->instance('tenant', $tenant);

            return $callback();
        } finally {
            if ($hadTenant) {
                app()->instance('tenant', $previousTenant);
            } else {
                app()->forgetInstance('tenant');
            }
        }
    }
}