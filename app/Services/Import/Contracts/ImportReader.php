<?php

declare(strict_types=1);

namespace App\Services\Import\Contracts;

interface ImportReader
{
    /**
     * @return iterable<array<string, mixed>>
     */
    public function read(string $path): iterable;
}