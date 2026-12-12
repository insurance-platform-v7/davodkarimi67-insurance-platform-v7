<?php

declare(strict_types=1);

namespace App\Services\Import\Contracts;

interface ImportHandler
{
    /** @param array<string, mixed> $record */
    public function handle(array $record): void;
}
