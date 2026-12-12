<?php

namespace App\Events;

use App\Models\Policy;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use LogicException;

class PolicyIssued implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public readonly int $policyId;
    public readonly int $tenantId;

    public function __construct(Policy $policy)
    {
        $policyId = $policy->getKey();
        $tenantId = $policy->getAttribute('tenant_id');

        if (
            ! $policy->exists ||
            ! is_numeric($policyId) ||
            (int) $policyId < 1 ||
            ! is_numeric($tenantId) ||
            (int) $tenantId < 1
        ) {
            throw new LogicException(
                'PolicyIssued requires a persisted policy with a valid tenant.'
            );
        }

        $this->policyId = (int) $policyId;
        $this->tenantId = (int) $tenantId;
    }
}