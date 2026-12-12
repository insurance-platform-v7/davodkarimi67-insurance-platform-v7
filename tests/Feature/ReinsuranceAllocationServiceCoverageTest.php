<?php

namespace Tests\Feature;

use App\Models\Policy;
use App\Models\ReinsuranceAllocation;
use App\Models\ReinsuranceContract;
use App\Models\Tenant;
use App\Services\Reinsurance\ReinsuranceAllocationService;
use App\Services\Reinsurance\ReinsuranceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReinsuranceAllocationServiceCoverageTest extends TestCase
{
    use RefreshDatabase;

    public function test_allocate_creates_allocation_from_calculated_values(): void
    {
        $tenant = Tenant::factory()->create();

        app()->instance('tenant', $tenant);

        $policy = Policy::factory()->create([
            'tenant_id' => $tenant->id,
            'premium' => 1000,
        ]);

        $contract = ReinsuranceContract::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Allocation Test Contract',
            'type' => 'quota_share',
            'retention_limit' => 700,
            'cession_rate' => 50,
            'active' => true,
        ]);

        $reinsuranceService = $this->createMock(ReinsuranceService::class);

        $reinsuranceService->expects($this->once())
            ->method('calculate')
            ->with($policy, $contract)
            ->willReturn([
                'premium' => 1000.00,
                'retention' => 700.00,
                'ceded_amount' => 300.00,
                'reinsurer_share' => 150.00,
            ]);

        $allocationService = new ReinsuranceAllocationService(
            $reinsuranceService
        );

        $allocation = $allocationService->allocate(
            $policy,
            $contract
        );

        $this->assertInstanceOf(
            ReinsuranceAllocation::class,
            $allocation
        );

        $this->assertDatabaseHas('reinsurance_allocations', [
            'id' => $allocation->id,
            'tenant_id' => $tenant->id,
            'policy_id' => $policy->id,
            'reinsurance_contract_id' => $contract->id,
            'premium' => 1000.00,
            'retention' => 700.00,
            'ceded_amount' => 300.00,
            'reinsurer_share' => 150.00,
        ]);
    }
}