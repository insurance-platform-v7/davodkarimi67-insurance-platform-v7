<?php

namespace App\Listeners;

use App\Events\PolicyIssued;
use App\Models\Policy;
use App\Services\Notification\NotificationService;
use App\Services\Tenancy\TenantContextRunner;

class SendPolicyEmailListener
{
    public function __construct(
        protected NotificationService $notificationService,
        protected TenantContextRunner $tenantContextRunner
    ) {}

    public function handle(PolicyIssued $event): void
    {
        $this->tenantContextRunner->run(
            $event->tenantId,
            function () use ($event): void {
                $policy = Policy::query()
                    ->with('customer')
                    ->findOrFail($event->policyId);

                $email = $policy->customer?->email ?? 'test@example.com';

                $this->notificationService->email(
                    $email,
                    'Your insurance policy has been issued.',
                    'Your insurance policy '
                        .$policy->policy_number
                        .' has been issued successfully.'
                );
            }
        );
    }
}