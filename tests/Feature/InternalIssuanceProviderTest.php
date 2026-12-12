<?php

namespace Tests\Feature;

use App\Models\Policy;
use App\Services\Issuance\Providers\InternalIssuanceProvider;
use RuntimeException;
use Tests\TestCase;

class InternalIssuanceProviderTest extends TestCase
{
    public function test_it_issues_policy_with_valid_policy_number(): void
    {
        $policy = new Policy([
            'policy_number' => 'POL-TEST-001',
        ]);

        $result = app(InternalIssuanceProvider::class)->issue($policy);

        $this->assertSame('POL-TEST-001', $result['policy_number']);
        $this->assertSame('internal', $result['provider']);
        $this->assertArrayHasKey('issued_at', $result);
    }

    public function test_it_rejects_policy_without_policy_number(): void
    {
        $policy = new Policy([
            'policy_number' => null,
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'Cannot issue a policy without a policy number.'
        );

        app(InternalIssuanceProvider::class)->issue($policy);
    }
}