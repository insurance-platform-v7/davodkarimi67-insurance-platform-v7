<?php

declare(strict_types=1);

namespace Tests\Unit\Migration;

use App\Services\Migration\BatchProcessor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Mockery;
use RuntimeException;
use Tests\TestCase;

final class BatchProcessorTest extends TestCase
{
    public function test_it_processes_records_in_batches(): void
    {
        $builder = Mockery::mock(Builder::class);

        $builder->shouldReceive('chunkById')
            ->once()
            ->with(1000, Mockery::type(\Closure::class), 'id')
            ->andReturnUsing(function ($size, $callback): bool {
                $callback(collect([
                    (object) ['id' => 1],
                    (object) ['id' => 2],
                ]));

                return true;
            });

        DB::shouldReceive('transaction')
            ->twice()
            ->andReturnUsing(fn (callable $callback) => $callback());

        $result = app(BatchProcessor::class)->process(
            $builder,
            static function ($record): void {
            }
        );

        $this->assertSame(2, $result['total']);
        $this->assertSame(2, $result['succeeded']);
        $this->assertSame(0, $result['failed']);
        $this->assertSame([], $result['errors']);
    }

    public function test_it_continues_after_a_record_failure(): void
    {
        $builder = Mockery::mock(Builder::class);

        $builder->shouldReceive('chunkById')
            ->once()
            ->andReturnUsing(function ($size, $callback): bool {
                $callback(collect([
                    (object) ['id' => 1],
                    (object) ['id' => 2],
                ]));

                return true;
            });

        DB::shouldReceive('transaction')
            ->twice()
            ->andReturnUsing(fn (callable $callback) => $callback());

        $result = app(BatchProcessor::class)->process(
            $builder,
            static function ($record): void {
                if ($record->id === 1) {
                    throw new RuntimeException('Record processing failed.');
                }
            }
        );

        $this->assertSame(2, $result['total']);
        $this->assertSame(1, $result['succeeded']);
        $this->assertSame(1, $result['failed']);
        $this->assertSame(1, $result['errors'][0]['id']);
        $this->assertSame(
            'Record processing failed.',
            $result['errors'][0]['message']
        );
    }

    public function test_it_rejects_batch_size_below_minimum(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(BatchProcessor::class)->process(
            Mockery::mock(Builder::class),
            static function ($record): void {
            },
            999
        );
    }

    public function test_it_rejects_batch_size_above_maximum(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(BatchProcessor::class)->process(
            Mockery::mock(Builder::class),
            static function ($record): void {
            },
            5001
        );
    }

    public function test_it_rejects_an_empty_chunk_column(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(BatchProcessor::class)->process(
            Mockery::mock(Builder::class),
            static function ($record): void {
            },
            1000,
            ''
        );
    }
}