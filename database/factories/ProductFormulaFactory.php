<?php

namespace Database\Factories;

use App\Models\Formula;
use App\Models\InsuranceProduct;
use App\Models\ProductFormula;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFormulaFactory extends Factory
{
    protected $model = ProductFormula::class;

    public function definition(): array
    {
        $tenantId = app()->bound('tenant')
            ? app('tenant')->id
            : null;

        return [
            'tenant_id' => $tenantId,
            'insurance_product_id' => InsuranceProduct::factory()
                ->state(['tenant_id' => $tenantId]),
            'insurance_company_id' => null,
            'formula_id' => Formula::factory()
                ->state(['tenant_id' => $tenantId]),
            'formula_version_id' => null,
            'name' => 'Test Product Formula',
            'version' => '1.0.0',
            'formula_json' => [
                'type' => 'expression',
                'expression' => '{{car_value}} * 0.03',
            ],
            'is_active' => true,
        ];
    }
}
