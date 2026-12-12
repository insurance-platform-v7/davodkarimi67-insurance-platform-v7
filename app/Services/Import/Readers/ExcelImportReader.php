<?php

declare(strict_types=1);

namespace App\Services\Import\Readers;

use App\Services\Import\Contracts\ImportReader;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;
use Throwable;

final class ExcelImportReader implements ImportReader
{
    public function read(string $path): iterable
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new InvalidArgumentException(
                'Excel file does not exist or is not readable.'
            );
        }

        try {
            $reader = IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(true);

            $spreadsheet = $reader->load($path);

            try {
                $sheet = $spreadsheet->getActiveSheet();
                $rows = $sheet->toArray(null, true, true, false);

                if ($rows === []) {
                    throw new InvalidArgumentException(
                        'Excel file is empty.'
                    );
                }

                $headers = array_shift($rows);

                $headers = array_map(
                    static fn (mixed $header): string => is_scalar($header)
                        ? trim((string) $header)
                        : '',
                    $headers
                );

                if (
                    $headers === [] ||
                    in_array('', $headers, true) ||
                    count($headers) !== count(array_unique($headers))
                ) {
                    throw new InvalidArgumentException(
                        'Excel headers must be non-empty and unique.'
                    );
                }

                foreach ($rows as $row) {
                    if ($row === [null]) {
                        continue;
                    }

                    if (count($row) !== count($headers)) {
                        throw new InvalidArgumentException(
                            'Excel row column count does not match its headers.'
                        );
                    }

                    yield array_combine($headers, $row);
                }
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        } catch (InvalidArgumentException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new RuntimeException(
                'Unable to read Excel file.',
                previous: $exception
            );
        }
    }
}
