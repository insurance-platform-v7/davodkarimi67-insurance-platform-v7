<?php

declare(strict_types=1);

namespace App\Services\Import\Readers;

use App\Services\Import\Contracts\ImportReader;
use InvalidArgumentException;
use RuntimeException;

final class JsonReader implements ImportReader
{
    public function read(string $path): iterable
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new InvalidArgumentException(
                'JSON file does not exist or is not readable.'
            );
        }

        $content = file_get_contents($path);

        if ($content === false) {
            throw new RuntimeException('Unable to read JSON file.');
        }

        if (trim($content) === '') {
            throw new InvalidArgumentException('JSON file is empty.');
        }

        try {
            $records = json_decode(
                $content,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (\JsonException $exception) {
            throw new InvalidArgumentException(
                'JSON file contains invalid JSON.',
                previous: $exception
            );
        }

        if (! is_array($records) || ! array_is_list($records)) {
            throw new InvalidArgumentException(
                'JSON root must be an array of records.'
            );
        }

        foreach ($records as $record) {
            if (! is_array($record) || array_is_list($record)) {
                throw new InvalidArgumentException(
                    'Each JSON record must be an object.'
                );
            }

            $normalizedRecord = [];

            foreach ($record as $field => $value) {
                if (! is_string($field)) {
                    throw new InvalidArgumentException(
                        'JSON record field names must be strings.'
                    );
                }

                $normalizedRecord[$field] = $value;
            }

            /** @var array<string, mixed> $normalizedRecord */
            yield $normalizedRecord;
        }
    }
}
