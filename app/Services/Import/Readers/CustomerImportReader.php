<?php
declare(strict_types=1);

namespace App\Services\Import\Readers;

use App\Services\Import\Contracts\ImportReader;
use InvalidArgumentException;

final class CustomerImportReader implements ImportReader
{
    public function __construct(
        private readonly CsvReader $csv,
        private readonly ExcelImportReader $excel,
        private readonly JsonReader $json,
        private readonly XmlImportReader $xml,
    ) {
    }

    public function read(string $path): iterable
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        $reader = match ($extension) {
            'csv' => $this->csv,
            'xls', 'xlsx' => $this->excel,
            'json' => $this->json,
            'xml' => $this->xml,
            default => throw new InvalidArgumentException(
                'Unsupported import file format.'
            ),
        };

        return $reader->read($path);
    }
}
