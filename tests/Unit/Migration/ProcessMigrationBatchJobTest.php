<?php

declare(strict_types=1);

namespace Tests\Unit\Migration;

use App\Contracts\Migration\MigrationRecordHandler;
use App\Jobs\ProcessMigrationBatchJob;
use App\Models\Customer;
use App\Services\Migration\BatchProcessor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Queue;
use InvalidArgumentException;
use Tests\TestCase;

class ProcessMigrationBatchJobTest extends TestCase
{
    public function test_migration_job_can_be_dispatched_to_queue(): void
    {
        Queue::fake();

        ProcessMigrationBatchJob::dispatch(
            Customer::class,
            TestMigrationRecordHandler::class
        );

        Queue::assertPushed(ProcessMigrationBatchJob::class);
    }

    public function test_job_uses_single_attempt(): void
    {
        $job = new ProcessMigrationBatchJob(
            Customer::class,
            TestMigrationRecordHandler::class
        );

        $this->assertSame(1, $job->tries);
    }

    public function test_job_rejects_invalid_model_class(): void
    {
        $job = new ProcessMigrationBatchJob(
            \stdClass::class,
            TestMigrationRecordHandler::class
        );

        $this->expectException(InvalidArgumentException::class);

        $job->handle(new BatchProcessor());
    }

    public function test_job_rejects_invalid_handler_class(): void
    {
        $job = new ProcessMigrationBatchJob(
            Customer::class,
            \stdClass::class
        );

        $this->expectException(InvalidArgumentException::class);

        $job->handle(new BatchProcessor());
    }

    public function test_job_uses_default_batch_size(): void
    {
        $job = new ProcessMigrationBatchJob(
            Customer::class,
            TestMigrationRecordHandler::class
        );

        $this->assertSame(
            BatchProcessor::DEFAULT_BATCH_SIZE,
            $job->batchSize
        );
    }
}

class TestMigrationRecordHandler implements MigrationRecordHandler
{
    public function handle(Model $record): void
    {
        // Test handler.
    }
}