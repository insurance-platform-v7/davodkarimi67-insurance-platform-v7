<?php

namespace Database\Seeders;

use App\Models\Formula;
use App\Models\FormulaCategory;
use App\Models\FormulaVersion;
use App\Models\Tenant;
use Database\Seeders\Concerns\UsesSystemTenantContext;
use Illuminate\Database\Seeder;

class FormulaSeeder extends Seeder
{
    use UsesSystemTenantContext;

    public function run(): void
    {
        $this->withSystemTenant(function (Tenant $tenant): void {
            $category = FormulaCategory::query()
                ->where('tenant_id', $tenant->id)
                ->where('code', 'CAR_INSURANCE')
                ->firstOrFail();

            $formula = Formula::firstOrCreate(
                [
                    'tenant_id' => $tenant->id,
                    'code' => 'BASE_CAR_FORMULA',
                ],
                [
                    'formula_category_id' => $category->id,
                    'name' => 'Base Car Formula',
                    'description' => 'Default pricing formula',
                    'is_active' => true,
                ]
            );

            FormulaVersion::firstOrCreate(
                [
                    'formula_id' => $formula->id,
                    'version' => '1',
                ],
                [
                    'formula_json' => [
                        'type' => 'expression',
                        'expression' => '{{car_value}} * 0.02',
                    ],
                    'is_active' => true,
                ]
            );
        });
    }
}
