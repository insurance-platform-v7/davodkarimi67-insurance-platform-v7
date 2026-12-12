<?php

declare(strict_types=1);

namespace App\Services\Import\Handlers;

use App\Models\Customer;
use App\Models\Tenant;
use App\Services\Import\Contracts\ImportHandler;
use App\Services\Import\Contracts\ImportDryRunHandler;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class CustomerImportHandler implements ImportHandler, ImportDryRunHandler
{
    /** @param array<string, mixed> $record */
    public function validateForDryRun(array $record): void
    {
        $this->assertCanImport($record);
    }

    /** @param array<string, mixed> $record */
    public function handle(array $record): void
    {
        DB::transaction(function () use ($record): void {
            $this->assertCanImport($record);

            /** @var Tenant $tenant */
            $tenant = app('tenant');

            Customer::query()->create([
                ...$record,
                'tenant_id' => $tenant->id,
            ]);
        });
    }

    /** @param array<string, mixed> $record */
    private function assertCanImport(array $record): void
    {
        if (
            ! app()->bound('tenant') ||
            ! app('tenant') instanceof Tenant
        ) {
            throw new RuntimeException(
                'A valid tenant context is required for customer import.'
            );
        }

        $duplicate = Customer::query()
            ->where(function ($query) use ($record): void {
                $query->where('mobile', $record['mobile']);

                if (! empty($record['national_code'])) {
                    $query->orWhere(
                        'national_code',
                        $record['national_code']
                    );
                }
            })
            ->exists();

        if ($duplicate) {
            throw new RuntimeException(
                'A customer with this mobile number or national code already exists.'
            );
        }
    }
}
