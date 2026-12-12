<?php

namespace Tests\Feature\Api\v1;

use App\Events\QuoteOfferCreated;
use App\Models\CompanyProduct;
use App\Models\Formula;
use App\Models\FormulaVersion;
use App\Models\InsuranceCompany;
use App\Models\InsuranceProduct;
use App\Models\ProductFormula;
use App\Models\Quote;
use App\Models\Tenant;
use App\Services\Quote\QuoteEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class QuoteCalculationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $tenant = Tenant::factory()->create();

        app()->instance('tenant', $tenant);
    }

    public function test_quote_engine_generates_offers(): void
    {
        $tenant = app('tenant');

        $company = InsuranceCompany::create([
            'name' => 'Insurance',
            'code' => 'insurance-test',
            'active' => true,
        ]);

        $product = InsuranceProduct::create([
            'name' => 'Car Insurance',
            'code' => 'car-insurance',
            'category' => 'car',
            'is_active' => true,
        ]);

        CompanyProduct::create([
            'insurance_company_id' => $company->id,
            'insurance_product_id' => $product->id,
            'is_active' => true,
        ]);

        $formula = Formula::factory()->create();

        $version = FormulaVersion::factory()->create([
            'formula_id' => $formula->id,
            'version' => 1,
            'is_active' => true,
            'formula_json' => [
                'type' => 'expression',
                'expression' => '{{car_value}} * 0.03',
            ],
        ]);

        ProductFormula::create([
            'insurance_product_id' => $product->id,
            'insurance_company_id' => $company->id,
            'formula_id' => $formula->id,
            'formula_version_id' => $version->id,
            'name' => 'Test Car Premium Formula',
            'version' => '1.0.0',
            'formula_json' => $version->formula_json,
            'is_active' => true,
        ]);

        $quote = Quote::create([
            'tenant_id' => $tenant->id,
            'insurance_product_id' => $product->id,
            'quote_number' => 'QT-001',
            'status' => 'draft',
            'input_data' => [
                'car_value' => 100000000,
            ],
        ]);

        Event::fake();

        $engine = app(QuoteEngine::class);
        $offers = $engine->generateOffers($quote);

        $this->assertCount(1, $offers);
        Event::assertDispatchedTimes(QuoteOfferCreated::class, 1);

        // Re-running the calculation must not dispatch another creation event.
        $engine->generateOffers($quote);
        Event::assertDispatchedTimes(QuoteOfferCreated::class, 1);

        $this->assertDatabaseHas('quote_offers', [
            'quote_id' => $quote->id,
            'insurance_company_id' => $company->id,
            'status' => 'offered',
        ]);
    }
}
