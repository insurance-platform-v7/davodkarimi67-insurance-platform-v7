<?php

namespace App\Listeners;

use App\Events\PolicyIssued;
use App\Models\Policy;
use App\Services\Tenancy\TenantContextRunner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class SendPolicyNotification implements ShouldQueue
{
    public function __construct(
        protected TenantContextRunner $tenantContextRunner
    ) {}

    public function handle(PolicyIssued $event): void
    {
        $this->tenantContextRunner->run(
            $event->tenantId,
            function () use ($event): void {
                $policy = Policy::query()->findOrFail($event->policyId);

                Log::info('Policy issued notification', [
                    'policy_id' => $policy->id,
                    'policy_number' => $policy->policy_number,
                ]);
            }
        );
    }
}