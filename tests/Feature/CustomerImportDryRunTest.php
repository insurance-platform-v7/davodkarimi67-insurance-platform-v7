<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Tenant;
use App\Services\Import\Handlers\CustomerImportHandler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

final class CustomerImportDryRunTest extends TestCase
{
    use RefreshDatabase;

    public function test_dry_run_validates_customer_without_creating_record(): void
    {
        $tenant = Tenant::factory()->create();

        app()->instance('tenant', $tenant);

        $handler = app(CustomerImportHandler::class);

        $record = [
            'first_name' => 'DryRun',
            'last_name' => 'Customer',
            'mobile' => '09120000881',
            'email' => null,
            'national_code' => null,
            'birth_date' => null,
            'status' => 'active',
        ];

        $before = DB::table('customers')
            ->where('tenant_id', $tenant->id)
            ->count();

        $handler->validateForDryRun($record);

        $after = DB::table('customers')
            ->where('tenant_id', $tenant->id)
            ->count();

        $this->assertSame($before, $after);

        $this->assertDatabaseMissing('customers', [
            'tenant_id' => $tenant->id,
            'mobile' => '09120000881',
        ]);
    }

    public function test_dry_run_rejects_existing_duplicate_customer_without_creating_record(): void
    {
        $tenant = Tenant::factory()->create();

        app()->instance('tenant', $tenant);

        Customer::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'first_name' => 'Existing',
            'last_name' => 'Customer',
            'mobile' => '09120000882',
            'status' => 'active',
        ]);

        $handler = app(CustomerImportHandler::class);

        $record = [
            'first_name' => 'Duplicate',
            'last_name' => 'Customer',
            'mobile' => '09120000882',
            'email' => null,
            'national_code' => null,
            'birth_date' => null,
            'status' => 'active',
        ];

        $before = DB::table('customers')
            ->where('tenant_id', $tenant->id)
            ->count();

        try {
            $handler->validateForDryRun($record);
            $this->fail('Expected duplicate customer validation to fail.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'A customer with this mobile number or national code already exists.',
                $exception->getMessage()
            );
        }

        $after = DB::table('customers')
            ->where('tenant_id', $tenant->id)
            ->count();

        $this->assertSame($before, $after);
    }
}
