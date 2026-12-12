<?php

declare(strict_types=1);

namespace App\Services\Import;

use App\Services\Import\Contracts\ImportHandler;
use App\Services\Import\Contracts\ImportReader;
use App\Services\Import\Contracts\ImportTransformer;
use App\Services\Import\Contracts\ImportValidator;
use App\Services\Import\Contracts\ImportDryRunHandler;
use App\Services\Import\DTOs\ImportReport;
use LogicException;
use Throwable;

final class ImportWorkflow
{
    public function __construct(
        private readonly ImportReader $reader,
        private readonly ImportValidator $validator,
        private readonly ImportTransformer $transformer,
        private readonly ImportHandler $handler,
    ) {
    }

    public function run(string $path, bool $dryRun = false): ImportReport
    {
        if ($dryRun && ! ($this->handler instanceof ImportDryRunHandler)) {
            throw new LogicException(
                'The import handler does not support safe dry-run validation.'
            );
        }

        $total = 0;
        $succeeded = 0;
        $errors = [];

        foreach ($this->reader->read($path) as $record) {
            $total++;
            $stage = 'validate';

            try {
                $validationErrors = $this->validator->validate($record);

                if ($validationErrors !== []) {
                    $errors[] = [
                        'record' => $total,
                        'stage' => $stage,
                        'messages' => $validationErrors,
                    ];

                    continue;
                }

                $stage = 'transform';
                $transformed = $this->transformer->transform($record);

                if ($dryRun) {
                    $stage = 'dry_run';
                    $this->handler->validateForDryRun($transformed);
                } else {
                    $stage = 'import';
                    $this->handler->handle($transformed);
                }

                $succeeded++;
            } catch (Throwable $exception) {
                $errors[] = [
                    'record' => $total,
                    'stage' => $stage,
                    'messages' => [$exception->getMessage()],
                ];
            }
        }

        return new ImportReport(
            total: $total,
            succeeded: $succeeded,
            failed: $total - $succeeded,
            errors: $errors,
            dryRun: $dryRun,
        );
    }
}
