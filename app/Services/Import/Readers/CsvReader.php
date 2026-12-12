<?php
declare(strict_types=1);

namespace App\Services\Import\Readers;

use App\Services\Import\Contracts\ImportReader;
use InvalidArgumentException;
use RuntimeException;

final class CsvReader implements ImportReader
{
    public function read(string $path): iterable
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new InvalidArgumentException(
                'CSV file does not exist or is not readable.'
            );
        }

        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new RuntimeException('Unable to open CSV file.');
        }

        try {
            $headers = fgetcsv($handle);

            if ($headers === false || $headers === [null]) {
                throw new InvalidArgumentException(
                    'CSV file is empty or has no header row.'
                );
            }

            $headers = array_map(
                static fn ($header): string => trim(
                    trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $header) ?? '')
                ),
                $headers
            );

            if (
                in_array('', $headers, true) ||
                count($headers) !== count(array_unique($headers))
            ) {
                throw new InvalidArgumentException(
                    'CSV headers must be non-empty and unique.'
                );
            }

            while (($row = fgetcsv($handle)) !== false) {
                if ($row === [null]) {
                    continue;
                }

                if (count($row) !== count($headers)) {
                    throw new InvalidArgumentException(
                        'CSV row column count does not match the header count.'
                    );
                }

                yield array_combine($headers, $row);
            }
        } finally {
            fclose($handle);
        }
    }
}
