<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class CustomerImportTest extends TestCase
{
    use RefreshDatabase;

    private function authenticatedTenant(): array
    {
        $tenant = Tenant::factory()->create();

        $user = User::create([
            'tenant_id' => $tenant->id,
            'first_name' => 'Import',
            'last_name' => 'Tester',
            'mobile' => '09120000991',
            'email' => 'import-tester@example.test',
            'password' => 'Password123!',
            'status' => 'active',
        ]);

        return [
            $tenant,
            [
                'Authorization' => 'Bearer '.$user->createToken('customer-import-test')->plainTextToken,
                'X-Tenant-ID' => (string) $tenant->id,
            ],
        ];
    }

    public function test_csv_import_creates_customer_and_reports_invalid_rows(): void
    {
        Storage::fake('local');

        [$tenant, $headers] = $this->authenticatedTenant();

        $csv = implode("\n", [
            'first_name,last_name,mobile,email,national_code,birth_date,status',
            'Test,Customer,09120000031,,,1990-01-01,active',
            'Invalid,,09120000032,,,,active',
        ]);

        $response = $this->withHeaders($headers)
            ->post('/api/v1/customers/import', [
                'file' => UploadedFile::fake()->createWithContent(
                    'customers.csv',
                    $csv
                ),
            ]);

        $response
            ->assertOk()
            ->assertHeader('X-API-Version', 'v1')
            ->assertJsonPath('data.total', 2)
            ->assertJsonPath('data.succeeded', 1)
            ->assertJsonPath('data.failed', 1);

        $this->assertDatabaseHas('customers', [
            'tenant_id' => $tenant->id,
            'first_name' => 'Test',
            'last_name' => 'Customer',
            'mobile' => '09120000031',
        ]);

        $this->assertDatabaseMissing('customers', [
            'tenant_id' => $tenant->id,
            'mobile' => '09120000032',
        ]);
    }

    public function test_duplicate_customer_is_reported_and_not_imported(): void
    {
        Storage::fake('local');

        [$tenant, $headers] = $this->authenticatedTenant();

        Customer::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'first_name' => 'Existing',
            'last_name' => 'Customer',
            'mobile' => '09120000041',
            'status' => 'active',
        ]);

        $csv = implode("\n", [
            'first_name,last_name,mobile,email,national_code,birth_date,status',
            'Duplicate,Customer,09120000041,,,,active',
        ]);

        $response = $this->withHeaders($headers)
            ->post('/api/v1/customers/import', [
                'file' => UploadedFile::fake()->createWithContent(
                    'duplicates.csv',
                    $csv
                ),
            ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.succeeded', 0)
            ->assertJsonPath('data.failed', 1);

        $this->assertSame(
            1,
            DB::table('customers')
                ->where('tenant_id', $tenant->id)
                ->where('mobile', '09120000041')
                ->count()
        );
    }

    public function test_same_mobile_in_another_tenant_does_not_block_import(): void
    {
        Storage::fake('local');

        [$tenantA, $headers] = $this->authenticatedTenant();
        $tenantB = Tenant::factory()->create();

        Customer::withoutGlobalScopes()->create([
            'tenant_id' => $tenantB->id,
            'first_name' => 'Other',
            'last_name' => 'Tenant',
            'mobile' => '09120000051',
            'status' => 'active',
        ]);

        $csv = implode("\n", [
            'first_name,last_name,mobile,email,national_code,birth_date,status',
            'TenantA,Customer,09120000051,,,,active',
        ]);

        $response = $this->withHeaders($headers)
            ->post('/api/v1/customers/import', [
                'file' => UploadedFile::fake()->createWithContent(
                    'tenant-import.csv',
                    $csv
                ),
            ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.succeeded', 1)
            ->assertJsonPath('data.failed', 0);

        $this->assertSame(
            1,
            DB::table('customers')
                ->where('tenant_id', $tenantA->id)
                ->where('mobile', '09120000051')
                ->count()
        );

        $this->assertSame(
            1,
            DB::table('customers')
                ->where('tenant_id', $tenantB->id)
                ->where('mobile', '09120000051')
                ->count()
        );
    }
}
