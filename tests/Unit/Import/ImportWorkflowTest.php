<?php

declare(strict_types=1);

namespace Tests\Unit\Import;

use App\Services\Import\Contracts\ImportHandler;
use App\Services\Import\Contracts\ImportReader;
use App\Services\Import\Contracts\ImportTransformer;
use App\Services\Import\Contracts\ImportValidator;
use App\Services\Import\ImportWorkflow;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ImportWorkflowTest extends TestCase
{
    public function test_it_processes_records_and_reports_individual_failures(): void
    {
        $records = [
            ['id' => 1],
            ['id' => 2],
            ['id' => 3],
            ['id' => 4],
        ];

        $reader = $this->createMock(ImportReader::class);
        $reader->method('read')->with('import.csv')->willReturn($records);

        $validator = $this->createMock(ImportValidator::class);
        $validator->expects($this->exactly(4))
            ->method('validate')
            ->willReturnCallback(
                fn (array $record): array => $record['id'] === 2
                    ? ['Invalid record']
                    : []
            );

        $transformer = $this->createMock(ImportTransformer::class);
        $transformer->expects($this->exactly(3))
            ->method('transform')
            ->willReturnCallback(
                function (array $record): array {
                    if ($record['id'] === 3) {
                        throw new RuntimeException('Transform failed');
                    }

                    return $record;
                }
            );

        $handler = $this->createMock(ImportHandler::class);
        $handler->expects($this->exactly(2))
            ->method('handle')
            ->willReturnCallback(
                function (array $record): void {
                    if ($record['id'] === 4) {
                        throw new RuntimeException('Import failed');
                    }
                }
            );

        $report = (new ImportWorkflow(
            $reader,
            $validator,
            $transformer,
            $handler,
        ))->run('import.csv');

        $this->assertSame(4, $report->total);
        $this->assertSame(1, $report->succeeded);
        $this->assertSame(3, $report->failed);
        $this->assertSame(
            [
                [
                    'record' => 2,
                    'stage' => 'validate',
                    'messages' => ['Invalid record'],
                ],
                [
                    'record' => 3,
                    'stage' => 'transform',
                    'messages' => ['Transform failed'],
                ],
                [
                    'record' => 4,
                    'stage' => 'import',
                    'messages' => ['Import failed'],
                ],
            ],
            $report->errors,
        );
    }

    public function test_it_returns_an_empty_report_when_there_are_no_records(): void
    {
        $reader = $this->createMock(ImportReader::class);
        $reader->method('read')->willReturn([]);

        $validator = $this->createMock(ImportValidator::class);
        $validator->expects($this->never())->method('validate');

        $transformer = $this->createMock(ImportTransformer::class);
        $transformer->expects($this->never())->method('transform');

        $handler = $this->createMock(ImportHandler::class);
        $handler->expects($this->never())->method('handle');

        $report = (new ImportWorkflow(
            $reader,
            $validator,
            $transformer,
            $handler,
        ))->run('empty.csv');

        $this->assertSame(0, $report->total);
        $this->assertSame(0, $report->succeeded);
        $this->assertSame(0, $report->failed);
        $this->assertSame([], $report->errors);
    }
}
