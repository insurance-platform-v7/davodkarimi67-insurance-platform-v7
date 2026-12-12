<?php


declare(strict_types=1);

namespace Tests\Unit\Import;

use App\Services\Import\Contracts\ImportDryRunHandler;
use App\Services\Import\Contracts\ImportHandler;
use App\Services\Import\Contracts\ImportReader;
use App\Services\Import\Contracts\ImportTransformer;
use App\Services\Import\Contracts\ImportValidator;
use App\Services\Import\ImportWorkflow;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ImportWorkflowDryRunTest extends TestCase
{
    public function test_it_validates_records_without_calling_import_handler(): void
    {
        $records = [
            ['id' => 1, 'name' => 'Customer One'],
            ['id' => 2, 'name' => 'Customer Two'],
        ];

        $reader = $this->createMock(ImportReader::class);
        $reader->method('read')->willReturn($records);

        $validator = $this->createMock(ImportValidator::class);
        $validator->method('validate')->willReturn([]);

        $transformer = $this->createMock(ImportTransformer::class);
        $transformer->method('transform')
            ->willReturnCallback(
                static fn(array $record): array => $record
            );

        $handler = new class implements ImportHandler, ImportDryRunHandler {
            public int $importCalls = 0;

            public array $validatedRecords = [];

            public function handle(array $record): void
            {
                $this->importCalls++;
            }

            public function validateForDryRun(array $record): void
            {
                $this->validatedRecords[] = $record;
            }
        };

        $report = (new ImportWorkflow(
            $reader,
            $validator,
            $transformer,
            $handler,
        ))->run('customers.csv', true);

        $this->assertTrue($report->dryRun);
        $this->assertSame(2, $report->total);
        $this->assertSame(2, $report->succeeded);
        $this->assertSame(0, $report->failed);

        $this->assertSame(2, count($handler->validatedRecords));
        $this->assertSame(0, $handler->importCalls);
    }

    public function test_it_reports_duplicate_records_during_dry_run(): void
    {
        $reader = $this->createMock(ImportReader::class);
        $reader->method('read')->willReturn([
            ['id' => 1, 'mobile' => '09120000000'],
        ]);

        $validator = $this->createMock(ImportValidator::class);
        $validator->method('validate')->willReturn([]);

        $transformer = $this->createMock(ImportTransformer::class);
        $transformer->method('transform')
            ->willReturnCallback(
                static fn(array $record): array => $record
            );

        $handler = new class implements ImportHandler, ImportDryRunHandler {
            public int $importCalls = 0;

            public function handle(array $record): void
            {
                $this->importCalls++;
            }

            public function validateForDryRun(array $record): void
            {
                throw new RuntimeException('Duplicate customer detected.');
            }
        };

        $report = (new ImportWorkflow(
            $reader,
            $validator,
            $transformer,
            $handler,
        ))->run('customers.csv', true);

        $this->assertTrue($report->dryRun);
        $this->assertSame(1, $report->total);
        $this->assertSame(0, $report->succeeded);
        $this->assertSame(1, $report->failed);
        $this->assertSame('dry_run', $report->errors[0]['stage']);
        $this->assertSame(
            ['Duplicate customer detected.'],
            $report->errors[0]['messages']
        );
        $this->assertSame(0, $handler->importCalls);
    }

    public function test_it_rejects_dry_run_when_handler_does_not_support_it(): void
    {
        $reader = $this->createMock(ImportReader::class);
        $validator = $this->createMock(ImportValidator::class);
        $transformer = $this->createMock(ImportTransformer::class);
        $handler = $this->createMock(ImportHandler::class);

        $workflow = new ImportWorkflow(
            $reader,
            $validator,
            $transformer,
            $handler,
        );

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage(
            'The import handler does not support safe dry-run validation.'
        );

        $workflow->run('customers.csv', true);
    }
}
