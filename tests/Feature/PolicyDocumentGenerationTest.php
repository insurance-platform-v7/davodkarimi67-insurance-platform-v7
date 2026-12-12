<?php

namespace Tests\Feature;

use App\Models\CompanyProduct;
use App\Models\Document;
use App\Models\InsuranceCompany;
use App\Models\InsuranceProduct;
use App\Models\Policy;
use App\Models\Quote;
use App\Models\QuoteOffer;
use App\Models\Tenant;
use App\Services\Issuance\PolicyDocumentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PolicyDocumentGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_policy_pdf_is_generated_and_document_is_saved(): void
    {
        Storage::fake('local');

        $tenant = Tenant::create([
            'name' => 'Tenant',
            'code' => 'tenant-1',
        ]);

        $product = InsuranceProduct::factory()->create();
        $company = InsuranceCompany::factory()->create();

        $companyProduct = CompanyProduct::create([
            'insurance_company_id' => $company->id,
            'insurance_product_id' => $product->id,
            'is_active' => true,
            'config' => [],
        ]);

        $quote = Quote::create([
            'tenant_id' => $tenant->id,
            'insurance_product_id' => $product->id,
            'quote_number' => 'Q-' . uniqid(),
            'input_data' => [
                'driver_age' => 30,
                'car_value' => 50000,
            ],
            'status' => 'draft',
        ]);

        $offer = QuoteOffer::create([
            'tenant_id' => $tenant->id,
            'quote_id' => $quote->id,
            'insurance_company_id' => $company->id,
            'company_product_id' => $companyProduct->id,
            'premium' => 1000,
            'status' => 'offered',
        ]);

        $policy = Policy::create([
            'tenant_id' => $tenant->id,
            'quote_id' => $quote->id,
            'quote_offer_id' => $offer->id,
            'policy_number' => 'PL-TEST-123',
            'premium' => 1000,
            'status' => 'issued',
            'meta' => [],
        ]);

        $document = app(PolicyDocumentService::class)->generate($policy);

        $this->assertSame(
    $policy->getMorphClass(),
    $document->documentable_type
);

        Storage::disk('local')->assertExists(
            'policies/PL-TEST-123.pdf'
        );

        $this->assertDatabaseHas('documents', [
            'id' => $document->id,
            'type' => 'policy_pdf',
            'disk' => 'local',
            'path' => 'policies/PL-TEST-123.pdf',
        ]);

        $this->assertSame(
            'application/pdf',
            Storage::disk('local')->mimeType(
                'policies/PL-TEST-123.pdf'
            )
        );



        $this->assertSame(
            $policy->getKey(),
            $document->documentable_id
        );
    }
}
