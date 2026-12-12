<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class TenantPolicy
{
    public function access(User $user, Model $model): bool
    {
        $userTenantId = $user->getAttribute('tenant_id');
        $modelTenantId = $model->getAttribute('tenant_id');

        if (
            (! is_int($userTenantId) && ! is_string($userTenantId)) ||
            (! is_int($modelTenantId) && ! is_string($modelTenantId))
        ) {
            return false;
        }

        return (string) $userTenantId === (string) $modelTenantId;
    }
}
