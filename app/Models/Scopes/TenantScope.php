<?php

declare(strict_types=1);

namespace App\Models\Scopes;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use LogicException;

class TenantScope implements Scope
{
    /**
     * @param Builder<Model> $builder
     */
    public function apply(
        Builder $builder,
        Model $model
    ): void {
        if (! app()->bound('tenant')) {
            throw new LogicException(
                'Tenant context is required for tenant-scoped queries.'
            );
        }

        $tenant = app('tenant');

        if (
            ! $tenant instanceof Tenant ||
            ! $tenant->exists ||
            $tenant->getKey() === null
        ) {
            throw new LogicException(
                'A valid persisted tenant is required.'
            );
        }

        $builder->where(
            $model->getTable().'.tenant_id',
            $tenant->getKey()
        );
    }
}
