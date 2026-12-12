<?php

namespace App\Services\Issuance;

use App\Enums\PolicyStatus;
use App\Events\PolicyIssued;
use App\Models\Policy;
use App\Models\Tenant;
use App\Services\Audit\AuditService;
use App\Services\Issuance\Contracts\IssuanceProviderInterface;
use App\Services\Policy\PolicyWorkflowService;
use Illuminate\Support\Facades\DB;
use LogicException;
use RuntimeException;

class IssuanceService
{
    public function __construct(
        private IssuanceProviderInterface $provider,
        private PolicyWorkflowService $workflow,
        private AuditService $audit,
    ) {}

    public function issue(int $policyId): Policy
    {
        return DB::transaction(function () use ($policyId): Policy {
            $this->assertTenantContext();

            $policy = $this->loadPolicy($policyId);

            $this->validatePolicy($policy);

            $result = $this->provider->issue($policy);

            $this->updatePolicy($policy, $result);

            $policy = $this->workflow->issue($policy->id);

            $this->auditIssue($policy, $result);

            return $this->finalizePolicy($policy);
        });
    }

    private function assertTenantContext(): void
    {
        if (! app()->bound('tenant')) {
            throw new LogicException(
                'Tenant context is required before policy issuance.'
            );
        }

        if (! app('tenant') instanceof Tenant) {
            throw new LogicException(
                'Invalid tenant context for policy issuance.'
            );
        }
    }

    private function loadPolicy(int $policyId): Policy
    {
        return Policy::query()
            ->lockForUpdate()
            ->findOrFail($policyId);
    }

    private function validatePolicy(Policy $policy): void
    {
        if ($policy->status !== PolicyStatus::PAID) {
            throw new RuntimeException(
                'Policy must be paid before issuance.'
            );
        }
    }

    /**
     * @param array<string, mixed> $result
     */
    private function updatePolicy(
        Policy $policy,
        array $result
    ): void {
        $policy->update([
            'policy_number' => $result['policy_number']
                ?? $policy->policy_number,

            'meta' => array_merge(
                $policy->meta ?? [],
                [
                    'issuance' => $result,
                ]
            ),
        ]);
    }

    /**
     * @param array<string, mixed> $result
     */
    private function auditIssue(
        Policy $policy,
        array $result
    ): void {
        $this->audit->log(
            'policy',
            $policy->id,
            'issued',
            [
                'policy_number' => $policy->policy_number,
                'provider' => $result['provider'] ?? null,
                'issued_at' => $result['issued_at'] ?? null,
            ]
        );
    }

    private function finalizePolicy(Policy $policy): Policy
    {
        $policy = $policy->refresh();

        PolicyIssued::dispatch($policy);

        return $policy;
    }
}
