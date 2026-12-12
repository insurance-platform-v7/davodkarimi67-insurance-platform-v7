<?php

declare(strict_types=1);

namespace App\Services\Migration;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Illuminate\Support\Collection;
use Throwable;

final class BatchProcessor
{
    public const DEFAULT_BATCH_SIZE = 1000;
    public const MIN_BATCH_SIZE = 1000;
    public const MAX_BATCH_SIZE = 5000;

    /**
     * @param Builder<Model> $query
     * @param callable(mixed): void $handler
     * @return array{
     *     total: int,
     *     succeeded: int,
     *     failed: int,
     *     errors: array<int, array{id: mixed, message: string}>
     * }
     */
    public function process(
        Builder $query,
        callable $handler,
        int $batchSize = self::DEFAULT_BATCH_SIZE,
        string $column = 'id'
    ): array {
        if (
            $batchSize < self::MIN_BATCH_SIZE ||
            $batchSize > self::MAX_BATCH_SIZE
        ) {
            throw new InvalidArgumentException(
                'Batch size must be between 1000 and 5000.'
            );
        }

        if (trim($column) === '') {
            throw new InvalidArgumentException(
                'The chunk column cannot be empty.'
            );
        }

        /**
         * @var array{
         *     total: int,
         *     succeeded: int,
         *     failed: int,
         *     errors: array<int, array{id: mixed, message: string}>
         * } $result
         */
        $result = [
            'total' => 0,
            'succeeded' => 0,
            'failed' => 0,
            'errors' => [],
        ];

        $query->chunkById(
            $batchSize,
            function (
                Collection $records
            ) use ($handler, &$result, $column): ?bool {
                foreach ($records as $record) {
                    $result['total']++;

                    try {
                        DB::transaction(
                            fn () => $handler($record)
                        );

                        $result['succeeded']++;
                    } catch (Throwable $exception) {
                        $result['failed']++;

                        $result['errors'][] = [
                            'id' => data_get($record, $column),
                            'message' => $exception->getMessage(),
                        ];
                    }
                }

                return null;
            },
            $column
        );

        return $result;
    }
}
