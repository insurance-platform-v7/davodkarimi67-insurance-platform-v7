<?php

namespace Tests\Feature;

use App\Enums\PolicyStatus;
use App\Models\Policy;
use App\Models\Tenant;
use App\Services\Issuance\IssuanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IssuanceServiceTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create();

        app()->instance('tenant', $this->tenant);
    }

    protected function tearDown(): void
    {
        app()->forgetInstance('tenant');

        parent::tearDown();
    }

    public function test_paid_policy_can_be_issued(): void
    {
        $policy = Policy::factory()->create([
            'status' => PolicyStatus::PAID,
        ]);

        $service = app(IssuanceService::class);

        $result = $service->issue($policy->id);

        $this->assertSame(
            PolicyStatus::ISSUED,
            $result->status
        );

        $this->assertNotEmpty($result->policy_number);

        $this->assertDatabaseHas('policies', [
            'id' => $policy->id,
            'tenant_id' => $this->tenant->id,
            'status' => PolicyStatus::ISSUED->value,
        ]);
    }

    public function test_unpaid_policy_cannot_be_issued(): void
    {
        $policy = Policy::factory()->create([
            'status' => PolicyStatus::QUOTE_CREATED,
        ]);

        $service = app(IssuanceService::class);

        $this->expectException(\RuntimeException::class);

        $service->issue($policy->id);
    }

    public function test_policy_issuance_creates_audit_log(): void
    {
        $policy = Policy::factory()->create([
            'status' => PolicyStatus::PAID,
        ]);

        $service = app(IssuanceService::class);

        $service->issue($policy->id);

        $this->assertDatabaseHas('policy_audit_logs', [
            'entity_type' => 'policy',
            'entity_id' => $policy->id,
            'action' => 'issued',
        ]);
    }
}
