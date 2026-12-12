<?php

namespace Tests\Feature;

use App\Domain\Policy\EloquentPolicyHistoryRepository;
use App\Models\PolicyAuditLog;
use App\Models\Tenant;
use App\Services\Audit\AuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuditPayloadRedactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_service_redacts_nested_sensitive_payload_fields(): void
    {
        $tenant = Tenant::factory()->create();
        app()->instance('tenant', $tenant);

        app(AuditService::class)->log(
            entityType: 'policy',
            entityId: 321,
            action: 'pii_test',
            payload: [
                'email' => 'private@example.com',
                'profile' => [
                    'mobile' => '09120000000',
                    'birth_date' => '1367-10-11',
                    'name' => 'Non-sensitive',
                ],
            ]
        );

        $row = DB::table('policy_audit_logs')
            ->where('tenant_id', $tenant->id)
            ->where('entity_id', 321)
            ->where('action', 'pii_test')
            ->first();

        $this->assertNotNull($row);

        $payload = json_decode($row->payload, true);

        $this->assertSame('[REDACTED]', $payload['email']);
        $this->assertSame('[REDACTED]', $payload['profile']['mobile']);
        $this->assertSame('[REDACTED]', $payload['profile']['birth_date']);
        $this->assertSame('Non-sensitive', $payload['profile']['name']);
    }

    public function test_policy_history_repository_redacts_sensitive_payload_fields(): void
    {
        $log = (new EloquentPolicyHistoryRepository)->create(
            policyId: 987,
            action: 'pii_test',
            payload: [
                'national_code' => '0012345678',
                'details' => [
                    'phone' => '09120000000',
                    'status' => 'active',
                ],
            ]
        );

        $this->assertInstanceOf(PolicyAuditLog::class, $log);
        $this->assertSame('[REDACTED]', $log->payload['national_code']);
        $this->assertSame('[REDACTED]', $log->payload['details']['phone']);
        $this->assertSame('active', $log->payload['details']['status']);
    }
}