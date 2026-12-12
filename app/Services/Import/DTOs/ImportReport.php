<?php

declare(strict_types=1);

namespace App\Services\Import\DTOs;

final readonly class ImportReport
{
    /**
     * @param list<array{record: int, stage: string, messages: list<string>}> $errors
     */
    public function __construct(
        public int $total,
        public int $succeeded,
        public int $failed,
        public array $errors = [],
        public bool $dryRun = false,
    ) {
    }
}
