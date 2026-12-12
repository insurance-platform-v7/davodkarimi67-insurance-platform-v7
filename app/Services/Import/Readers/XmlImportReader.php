<?php

declare(strict_types=1);

namespace App\Services\Import\Readers;

use App\Services\Import\Contracts\ImportReader;
use InvalidArgumentException;
use RuntimeException;
use XMLReader;

final class XmlImportReader implements ImportReader
{
    public function read(string $path): iterable
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new InvalidArgumentException(
                'XML file does not exist or is not readable.'
            );
        }

        $reader = new XMLReader();

        $previousErrors = libxml_use_internal_errors(true);
        libxml_clear_errors();

        try {
            if (! $reader->open($path, null, LIBXML_NONET | LIBXML_COMPACT)) {
                throw new RuntimeException('Unable to open XML file.');
            }

            if (
                $reader->read() === false ||
                $reader->nodeType !== XMLReader::ELEMENT ||
                $reader->localName !== 'records'
            ) {
                throw new InvalidArgumentException(
                    'XML root element must be records.'
                );
            }

            if ($reader->isEmptyElement) {
                return;
            }

            while ($reader->read()) {
                if (
                    $reader->nodeType === XMLReader::END_ELEMENT &&
                    $reader->localName === 'records'
                ) {
                    break;
                }

                if (
                    $reader->nodeType !== XMLReader::ELEMENT ||
                    $reader->localName !== 'record'
                ) {
                    continue;
                }

                $record = [];

                if ($reader->isEmptyElement) {
                    throw new InvalidArgumentException(
                        'XML record cannot be empty.'
                    );
                }

                $recordDepth = $reader->depth;

                while ($reader->read()) {
                    if (
                        $reader->nodeType === XMLReader::END_ELEMENT &&
                        $reader->depth === $recordDepth &&
                        $reader->localName === 'record'
                    ) {
                        break;
                    }

                    if (
                        $reader->nodeType !== XMLReader::ELEMENT ||
                        $reader->depth !== $recordDepth + 1
                    ) {
                        continue;
                    }

                    $fieldName = $reader->localName;

                    if (array_key_exists($fieldName, $record)) {
                        throw new InvalidArgumentException(
                            'XML record contains duplicate fields.'
                        );
                    }

                    $record[$fieldName] = $reader->readString();
                }

                if ($record === []) {
                    throw new InvalidArgumentException(
                        'XML record must contain at least one field.'
                    );
                }

                yield $record;
            }

            $errors = libxml_get_errors();

            if ($errors !== []) {
                throw new InvalidArgumentException(
                    'XML file contains invalid XML.'
                );
            }
        } finally {
            $reader->close();
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrors);
        }
    }
}
