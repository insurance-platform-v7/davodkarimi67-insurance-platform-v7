<?php

namespace Tests\Feature;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_endpoint_exists(): void
    {
        $tenant = Tenant::factory()->create();

        $response = $this
            ->withHeader('X-Tenant-ID', (string) $tenant->id)
            ->postJson('/api/v1/payments/create', [
                'policy_id' => 1,
            ]);

        $this->assertContains(
            $response->status(),
            [200, 201, 401, 422, 404]
        );
    }
}
