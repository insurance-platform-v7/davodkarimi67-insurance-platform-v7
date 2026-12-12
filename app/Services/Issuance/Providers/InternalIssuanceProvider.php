<?php

namespace App\Services\Issuance\Providers;

use App\Models\Policy;
use App\Services\Issuance\Contracts\IssuanceProviderInterface;
use RuntimeException;

class InternalIssuanceProvider implements IssuanceProviderInterface
{
    /**
     * @return array<string, mixed>
     */
    public function issue(Policy $policy): array
    {
        $policyNumber = $policy->policy_number;

        if (blank($policyNumber)) {
            throw new RuntimeException(
                'Cannot issue a policy without a policy number.'
            );
        }

        return [
            'policy_number' => $policyNumber,
            'issued_at' => now(),
            'provider' => 'internal',
        ];
    }
}
