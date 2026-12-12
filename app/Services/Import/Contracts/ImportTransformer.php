<?php

declare(strict_types=1);

namespace App\Services\Import\Contracts;

interface ImportTransformer
{
    /**
     * @param array<string, mixed> $record
     * @return array<string, mixed>
     */
    public function transform(array $record): array;
}