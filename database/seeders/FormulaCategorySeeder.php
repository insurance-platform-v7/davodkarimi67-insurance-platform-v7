<?php

namespace Database\Seeders;

use App\Models\FormulaCategory;
use App\Models\Tenant;
use Database\Seeders\Concerns\UsesSystemTenantContext;
use Illuminate\Database\Seeder;

class FormulaCategorySeeder extends Seeder
{
    use UsesSystemTenantContext;

    public function run(): void
    {
        $this->withSystemTenant(function (Tenant $tenant): void {
            foreach (['CAR_INSURANCE', 'LIFE_INSURANCE', 'HEALTH_INSURANCE', 'TRAVEL_INSURANCE'] as $code) {
                FormulaCategory::firstOrCreate(
                    ['tenant_id' => $tenant->id, 'code' => $code],
                    ['name' => str_replace('_', ' ', $code), 'is_active' => true]
                );
            }
        });
    }
}
