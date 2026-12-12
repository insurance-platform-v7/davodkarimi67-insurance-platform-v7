<?php

namespace Tests\Feature;

use App\Models\ProductFormula;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductFormulaFactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_factory_creates_consistent_tenant_scoped_formula(): void
    {
        $tenant = Tenant::factory()->create();
        app()->instance('tenant', $tenant);

        $productFormula = ProductFormula::factory()->create();

        $this->assertSame($tenant->id, $productFormula->tenant_id);
        $this->assertSame($tenant->id, $productFormula->product->tenant_id);
        $this->assertSame($tenant->id, $productFormula->formula->tenant_id);
        $this->assertSame('expression', $productFormula->formula_json['type']);
        $this->assertSame('1.0.0', $productFormula->version);
        $this->assertNull($productFormula->formula_version_id);
    }
}
