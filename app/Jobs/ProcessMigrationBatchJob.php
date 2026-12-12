<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Contracts\Migration\MigrationRecordHandler;
use App\Models\Tenant;
use App\Services\Migration\BatchProcessor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;
use RuntimeException;

final class ProcessMigrationBatchJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public string $migrationBatchId;

    public ?int $tenantId;

    public ?int $userId;

    public function __construct(
        public string $modelClass,
        public string $handlerClass,
        public int $batchSize = BatchProcessor::DEFAULT_BATCH_SIZE,
        public string $column = 'id',
        ?string $migrationBatchId = null,
        ?int $tenantId = null,
        ?int $userId = null,
    ) {
        $this->migrationBatchId = $migrationBatchId ?? (string) Str::uuid();

        $tenant = app()->bound('tenant')
            ? app('tenant')
            : null;

        $tenantKey = $tenant instanceof Tenant
            ? $tenant->getKey()
            : null;

        $this->tenantId = $tenantId
            ?? $this->toNullablePositiveInt($tenantKey);

        $this->userId = $userId
            ?? $this->toNullablePositiveInt(auth()->id());
    }

    public function handle(BatchProcessor $processor): void
    {
        if (
            ! class_exists($this->modelClass) ||
            ! is_subclass_of($this->modelClass, Model::class)
        ) {
            throw new InvalidArgumentException(
                'Invalid migration model class.'
            );
        }

        if (
            ! class_exists($this->handlerClass) ||
            ! is_subclass_of(
                $this->handlerClass,
                MigrationRecordHandler::class
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid migration handler class.'
            );
        }

        if ($this->tenantId === null || $this->tenantId <= 0) {
            throw new LogicException(
                'Tenant ID is required for migration batch processing.'
            );
        }

        $previousTenant = app()->bound('tenant')
            ? app('tenant')
            : null;

        $tenant = Tenant::query()
            ->whereKey($this->tenantId)
            ->where('is_active', true)
            ->first();

        if ($tenant === null) {
            throw new LogicException(
                'Migration batch tenant does not exist or is inactive.'
            );
        }

        app()->instance('tenant', $tenant);

        try {
            $model = new $this->modelClass();
            $handler = app($this->handlerClass);

            if (! $handler instanceof MigrationRecordHandler) {
                throw new InvalidArgumentException(
                    'Migration handler must implement MigrationRecordHandler.'
                );
            }

            $startedAt = hrtime(true);

            $result = $processor->process(
                $model->newQuery(),
                static function (Model $record) use ($handler): void {
                    $handler->handle($record);
                },
                $this->batchSize,
                $this->column
            );

            $durationMs = (hrtime(true) - $startedAt) / 1_000_000;

            logger()->info('Migration batch completed.', [
                'batch_id' => $this->migrationBatchId,
                'model' => $this->modelClass,
                'batch_size' => $this->batchSize,
                'record_count' => $result['total'],
                'succeeded' => $result['succeeded'],
                'failed' => $result['failed'],
                'errors' => $result['errors'],
                'duration_ms' => $durationMs,
            ]);

            $auditTimestamp = now();

            DB::table('audit_logs')->insert([
                'tenant_id' => $this->tenantId,
                'user_id' => $this->userId,
                'event' => 'migration.batch.completed',
                'auditable_type' => $this->modelClass,
                'auditable_id' => null,
                'old_values' => null,
                'new_values' => json_encode([
                    'batch_id' => $this->migrationBatchId,
                    'batch_size' => $this->batchSize,
                    'record_count' => $result['total'],
                    'succeeded' => $result['succeeded'],
                    'failed' => $result['failed'],
                    'status' => $result['failed'] > 0
                        ? 'completed_with_errors'
                        : 'completed',
                    'actor_type' => $this->userId !== null
                        ? 'user'
                        : 'system',
                ], JSON_THROW_ON_ERROR),
                'ip_address' => null,
                'user_agent' => null,
                'created_at' => $auditTimestamp,
                'updated_at' => $auditTimestamp,
            ]);

            if ($result['failed'] > 0) {
                throw new RuntimeException(
                    "Migration batch completed with {$result['failed']} failed records."
                );
            }
        } finally {
            app()->forgetInstance('tenant');

            if (
                $previousTenant instanceof Tenant &&
                $previousTenant->exists
            ) {
                app()->instance('tenant', $previousTenant);
            }
        }
    }

    private function toNullablePositiveInt(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }

        if (is_string($value) && ctype_digit($value)) {
            $parsed = (int) $value;

            return $parsed > 0 ? $parsed : null;
        }

        return null;
    }
}
