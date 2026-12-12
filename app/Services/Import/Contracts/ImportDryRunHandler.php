<?php

declare(strict_types=1);

namespace App\Services\Import\Contracts;

interface ImportDryRunHandler
{
    /**
     * Validate an import record without persisting it.
     *
     * @param array<string, mixed> $record
     */
    public function validateForDryRun(array $record): void;
}
