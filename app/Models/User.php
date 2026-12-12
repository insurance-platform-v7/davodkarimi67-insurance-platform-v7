<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

use Laravel\Sanctum\HasApiTokens;
use App\Models\Scopes\TenantScope;
use LogicException;

class User extends Authenticatable
{
    use BelongsToTenant, HasApiTokens, Notifiable;

    protected $fillable = [
        'tenant_id',
        'role_id',
        'first_name',
        'last_name',
        'mobile',
        'email',
        'national_code',
        'password',
        'status',
        'last_login_at',
        'two_factor_secret',
        'two_factor_pending_secret',
        'two_factor_enabled_at',
        'two_factor_recovery_codes',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_pending_secret',
        'two_factor_recovery_codes',
        'national_code',
    ];




    protected function casts(): array
    {
        return [
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_enabled_at' => 'datetime',
            'two_factor_secret' => 'encrypted',
            'two_factor_pending_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
        ];
    }




    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return BelongsTo<Role, $this> */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function hasPermission(string $permission): bool
    {
        $tenantId = $this->tenant_id;

        if (! $tenantId || ! $this->role_id) {
            return false;
        }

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

        if ((int) $tenant->getKey() !== (int) $tenantId) {
            return false;
        }

        $role = Role::withoutGlobalScope(TenantScope::class)
            ->find($this->role_id);

        if (! $role) {
            return false;
        }

        $isSuperAdmin = $role->code === 'SUPER_ADMIN'
            && $role->tenant_id === null;

        if (
            ! $isSuperAdmin &&
            (int) $role->tenant_id !== (int) $tenantId
        ) {
            return false;
        }

        return $role->permissions()
            ->withoutGlobalScope(TenantScope::class)
            ->where('permissions.code', $permission)
            ->where(function ($query) use ($tenantId) {
                $query->where('permissions.tenant_id', $tenantId)
                    ->orWhereNull('permissions.tenant_id');
            })
            ->exists();
    }
}
