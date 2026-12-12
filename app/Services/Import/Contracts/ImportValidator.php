<?php

declare(strict_types=1);

namespace App\Services\Import\Contracts;

interface ImportValidator
{
    /**
     * @param array<string, mixed> $record
     * @return list<string>
     */
    public function validate(array $record): array;
}