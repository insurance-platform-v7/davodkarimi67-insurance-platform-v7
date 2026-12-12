<?php

declare(strict_types=1);

namespace Tests\Unit\Migration;

use App\Jobs\ProcessMigrationBatchJob;
use Illuminate\Queue\Failed\DatabaseUuidFailedJobProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;
use RuntimeException;

class ProcessMigrationBatchJobFailedQueueTest extends TestCase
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

        \Illuminate\Support\Facades\Schema::create(
            'failed_jobs',
            function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->id();
                $table->string('uuid')->unique();
                $table->text('connection');
                $table->text('queue');
                $table->longText('payload');
                $table->longText('exception');
                $table->timestamp('failed_at')->useCurrent();
            }
        );
    }

    protected function tearDown(): void
    {
        DB::purge('sqlite');

        parent::tearDown();
    }

    public function test_failed_migration_job_can_be_recorded(): void
    {
        $job = new ProcessMigrationBatchJob(
            \App\Models\Customer::class,
            \Tests\Unit\Migration\TestMigrationRecordHandler::class
        );

        $exception = new RuntimeException(
            'Intentional isolated migration failure.'
        );

        $provider = new DatabaseUuidFailedJobProvider(
            app('db'),
            'sqlite',
            'failed_jobs'
        );

        $provider->log(
            'database',
            'default',
            json_encode([
                'uuid' => (string) Str::uuid(),
                'displayName' => ProcessMigrationBatchJob::class,
                'data' => [
                    'command' => serialize($job),
                ],
            ], JSON_THROW_ON_ERROR),
            $exception
        );

        $this->assertSame(1, DB::table('failed_jobs')->count());

        $failedJob = DB::table('failed_jobs')->first();

        $this->assertSame('database', $failedJob->connection);
        $this->assertSame('default', $failedJob->queue);

        $this->assertStringContainsString(
            'Intentional isolated migration failure.',
            $failedJob->exception
        );
    }
}
