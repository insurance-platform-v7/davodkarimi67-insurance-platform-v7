<?php

declare(strict_types=1);

namespace Tests\Unit\Migration;

use App\Contracts\Migration\MigrationRecordHandler;
use App\Jobs\ProcessMigrationBatchJob;
use App\Models\Tenant;
use App\Services\Migration\BatchProcessor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class ProcessMigrationBatchJobExecutionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);

        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');

        Schema::create('tenants', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        DB::table('tenants')->insert([
            'id' => 7,
            'name' => 'Migration Test Tenant',
            'code' => 'migration-test-tenant',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::create('migration_job_test_records', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
        });

        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('event');
            $table->string('auditable_type')->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();
        });

        DB::table('migration_job_test_records')->insert([
            ['name' => 'first'],
            ['name' => 'second'],
        ]);
    }

    protected function tearDown(): void
    {
        app()->forgetInstance('tenant');

        DB::disconnect('sqlite');

        parent::tearDown();
    }

    public function test_job_processes_records_and_logs_migration_audit(): void
    {
        Log::spy();

        $handler = new SuccessfulMigrationTestHandler();

        app()->instance(SuccessfulMigrationTestHandler::class, $handler);

        $job = new ProcessMigrationBatchJob(
            MigrationJobTestRecord::class,
            SuccessfulMigrationTestHandler::class,
            migrationBatchId: 'test-batch-001',
            tenantId: 7,
            userId: 42,
        );

        $job->handle(app(BatchProcessor::class));

        $this->assertSame(2, $handler->processed);

        Log::shouldHaveReceived('info')
            ->once()
            ->with(
                'Migration batch completed.',
                Mockery::on(function (array $context): bool {
                    return $context['batch_id'] === 'test-batch-001'
                        && $context['record_count'] === 2
                        && $context['succeeded'] === 2
                        && $context['failed'] === 0
                        && $context['errors'] === []
                        && isset($context['duration_ms'])
                        && is_numeric($context['duration_ms'])
                        && $context['duration_ms'] >= 0;
                })
            );

        $audit = DB::table('audit_logs')->first();

        $this->assertNotNull($audit);
        $this->assertSame(7, $audit->tenant_id);
        $this->assertSame(42, $audit->user_id);
        $this->assertSame('migration.batch.completed', $audit->event);
        $this->assertSame(MigrationJobTestRecord::class, $audit->auditable_type);

        $metadata = json_decode($audit->new_values, true);

        $this->assertSame('test-batch-001', $metadata['batch_id']);
        $this->assertSame(2, $metadata['record_count']);
        $this->assertSame(2, $metadata['succeeded']);
        $this->assertSame(0, $metadata['failed']);
        $this->assertSame('completed', $metadata['status']);
        $this->assertSame('user', $metadata['actor_type']);
    }

    public function test_job_audits_batch_even_when_record_processing_fails(): void
    {
        $handler = new FailingMigrationTestHandler();

        app()->instance(FailingMigrationTestHandler::class, $handler);

        $job = new ProcessMigrationBatchJob(
            MigrationJobTestRecord::class,
            FailingMigrationTestHandler::class,
            migrationBatchId: 'failed-batch-001',
            tenantId: 7,
        );

        try {
            $job->handle(app(BatchProcessor::class));

            $this->fail('Expected migration batch failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Migration batch completed with 1 failed records.',
                $exception->getMessage()
            );
        }

        $audit = DB::table('audit_logs')->first();

        $this->assertNotNull($audit);

        $metadata = json_decode($audit->new_values, true);

        $this->assertSame('failed-batch-001', $metadata['batch_id']);
        $this->assertSame(1, $metadata['failed']);
        $this->assertSame('completed_with_errors', $metadata['status']);
        $this->assertSame('system', $metadata['actor_type']);
    }

    public function test_job_restores_previous_tenant_after_successful_execution(): void
    {
        DB::table('tenants')->insert([
            'id' => 8,
            'name' => 'Previous Tenant',
            'code' => 'previous-tenant',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $previousTenant = Tenant::query()->findOrFail(8);

        app()->instance('tenant', $previousTenant);

        $handler = new SuccessfulMigrationTestHandler();

        app()->instance(SuccessfulMigrationTestHandler::class, $handler);

        $job = new ProcessMigrationBatchJob(
            MigrationJobTestRecord::class,
            SuccessfulMigrationTestHandler::class,
            migrationBatchId: 'restore-success-001',
            tenantId: 7,
        );

        $job->handle(app(BatchProcessor::class));

        $this->assertSame(2, $handler->processed);
        $this->assertTrue(app()->bound('tenant'));
        $this->assertSame(8, app('tenant')->getKey());
    }

    public function test_job_restores_previous_tenant_after_failed_execution(): void
    {
        DB::table('tenants')->insert([
            'id' => 8,
            'name' => 'Previous Tenant',
            'code' => 'previous-tenant',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $previousTenant = Tenant::query()->findOrFail(8);

        app()->instance('tenant', $previousTenant);

        $handler = new FailingMigrationTestHandler();

        app()->instance(FailingMigrationTestHandler::class, $handler);

        $job = new ProcessMigrationBatchJob(
            MigrationJobTestRecord::class,
            FailingMigrationTestHandler::class,
            migrationBatchId: 'restore-failure-001',
            tenantId: 7,
        );

        try {
            $job->handle(app(BatchProcessor::class));

            $this->fail('Expected migration batch failure.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString(
                'Migration batch completed with',
                $exception->getMessage()
            );
        }

        $this->assertTrue(app()->bound('tenant'));
        $this->assertSame(8, app('tenant')->getKey());
    }

    public function test_job_rejects_execution_without_tenant_context(): void
    {
        app()->forgetInstance('tenant');

        $job = new ProcessMigrationBatchJob(
            MigrationJobTestRecord::class,
            SuccessfulMigrationTestHandler::class,
            migrationBatchId: 'missing-tenant-001',
        );

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(
            'Tenant ID is required for migration batch processing.'
        );

        $job->handle(app(BatchProcessor::class));
    }

    public function test_job_rejects_inactive_tenant(): void
    {
        DB::table('tenants')->insert([
            'id' => 8,
            'name' => 'Inactive Tenant',
            'code' => 'inactive-tenant',
            'is_active' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $previousTenant = Tenant::query()->findOrFail(7);

        app()->instance('tenant', $previousTenant);

        $job = new ProcessMigrationBatchJob(
            MigrationJobTestRecord::class,
            SuccessfulMigrationTestHandler::class,
            migrationBatchId: 'inactive-tenant-001',
            tenantId: 8,
        );

        try {
            $job->handle(app(BatchProcessor::class));

            $this->fail('Expected inactive tenant rejection.');
        } catch (LogicException $exception) {
            $this->assertSame(
                'Migration batch tenant does not exist or is inactive.',
                $exception->getMessage()
            );
        }

        $this->assertTrue(app()->bound('tenant'));
        $this->assertSame(7, app('tenant')->getKey());
    }
}

class MigrationJobTestRecord extends Model
{
    protected $table = 'migration_job_test_records';

    public $timestamps = false;

    protected $guarded = [];
}

class SuccessfulMigrationTestHandler implements MigrationRecordHandler
{
    public int $processed = 0;

    public function handle(Model $record): void
    {
        $this->processed++;
    }
}

class FailingMigrationTestHandler implements MigrationRecordHandler
{
    public function handle(Model $record): void
    {
        if ($record->id === 1) {
            throw new RuntimeException('Intentional test failure.');
        }
    }
}
