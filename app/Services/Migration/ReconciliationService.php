<?php

declare(strict_types=1);

namespace App\Services\Migration;

use InvalidArgumentException;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

final class ReconciliationService
{
    private const SAMPLE_PERCENTAGE = 0.05;

    /**
     * @param iterable<array<string, mixed>> $sourceRecords
     * @param iterable<array<string, mixed>> $migratedRecords
     * @return array<string, mixed>
     */
    public function reconcile(
        iterable $sourceRecords,
        iterable $migratedRecords,
        string $key = 'policy_number',
    ): array {
        $databasePath = tempnam(sys_get_temp_dir(), 'rec');

        if ($databasePath === false) {
            throw new RuntimeException(
                'Unable to create reconciliation temporary database.'
            );
        }

        $pdo = null;
        $result = null;
        $failure = null;
        $cleanupFailure = false;

        try {
            $pdo = new PDO(
                'sqlite:' . $databasePath,
                null,
                null,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_PERSISTENT => false,
                ]
            );

            $pdo->exec('PRAGMA journal_mode = OFF');
            $pdo->exec('PRAGMA synchronous = OFF');
            $pdo->exec('PRAGMA temp_store = FILE');

            $pdo->exec(
                'CREATE TABLE reconciliation_records (
                    dataset TEXT NOT NULL,
                    reconciliation_key TEXT NOT NULL,
                    premium_cents INTEGER NOT NULL,
                    PRIMARY KEY (dataset, reconciliation_key)
                )'
            );

            $failure = $this->storeRecords(
                $pdo,
                $sourceRecords,
                $key,
                'source'
            );

            if ($failure === null) {
                $failure = $this->storeRecords(
                    $pdo,
                    $migratedRecords,
                    $key,
                    'migrated'
                );
            }

            if ($failure === null) {
                $result = $this->buildResult($pdo);
            }
        } catch (Throwable $exception) {
            $failure = [
                'class' => $exception instanceof InvalidArgumentException
                    ? InvalidArgumentException::class
                    : RuntimeException::class,
                'message' => $exception->getMessage(),
            ];

            unset($exception);
        } finally {
            $pdo = null;
            gc_collect_cycles();
        }

        if (is_file($databasePath)) {
            $deleted = false;

            for ($attempt = 0; $attempt < 10; $attempt++) {
                if (@unlink($databasePath)) {
                    $deleted = true;
                    break;
                }

                gc_collect_cycles();
                usleep(100000);
            }

            $cleanupFailure = !$deleted;
        }

        if ($failure !== null) {
            if ($failure['class'] === InvalidArgumentException::class) {
                throw new InvalidArgumentException($failure['message']);
            }

            throw new RuntimeException($failure['message']);
        }

        if ($cleanupFailure) {
            throw new RuntimeException(
                'Unable to remove reconciliation temporary database.'
            );
        }

        if ($result === null) {
            throw new RuntimeException('Reconciliation result was not produced.');
        }

        return $result;
    }

    /**
     * @param iterable<array<string, mixed>> $records
     * @return array{class: class-string<Throwable>, message: string}|null
     */
    private function storeRecords(
        PDO $pdo,
        iterable $records,
        string $key,
        string $dataset,
    ): ?array {
        $statement = null;
        $failure = null;

        try {
            $statement = $pdo->prepare(
                'INSERT INTO reconciliation_records
                    (dataset, reconciliation_key, premium_cents)
                 VALUES
                    (:dataset, :reconciliation_key, :premium_cents)'
            );

            if (! ($statement instanceof \PDOStatement)) {
                throw new RuntimeException('Unable to prepare reconciliation insert.');
            }

            foreach ($records as $record) {
                if (
                    !isset($record[$key]) ||
                    !is_scalar($record[$key]) ||
                    trim((string) $record[$key]) === ''
                ) {
                    throw new InvalidArgumentException(
                        "Missing or invalid reconciliation key: {$key}"
                    );
                }

                $identifier = (string) $record[$key];

                if (!array_key_exists('premium', $record)) {
                    throw new InvalidArgumentException(
                        "Missing premium for record: {$identifier}"
                    );
                }

                $premiumCents = $this->toCents($record['premium']);

                try {
                    $statement->execute([
                        'dataset' => $dataset,
                        'reconciliation_key' => $identifier,
                        'premium_cents' => $premiumCents,
                    ]);
                } catch (PDOException $exception) {
                    $isDuplicate = str_contains(
                        strtolower($exception->getMessage()),
                        'unique constraint'
                    );

                    if ($isDuplicate) {
                        throw new InvalidArgumentException(
                            "Duplicate reconciliation key: {$identifier}"
                        );
                    }

                    throw $exception;
                }
            }
        } catch (Throwable $exception) {
            $failure = [
                'class' => $exception instanceof InvalidArgumentException
                    ? InvalidArgumentException::class
                    : RuntimeException::class,
                'message' => $exception->getMessage(),
            ];

            unset($exception);
        } finally {
            if ($statement instanceof \PDOStatement) {
                $statement->closeCursor();
                $statement = null;
            }
        }

        return $failure;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildResult(PDO $pdo): array
    {
        $source = $this->getDatasetSummary($pdo, 'source');
        $migrated = $this->getDatasetSummary($pdo, 'migrated');

        $countPassed = $source['count'] === $migrated['count'];
        $financialPassed = $source['total'] === $migrated['total'];

        $sample = $this->validateSample($pdo, $source['count']);

        return [
            'passed' => $countPassed
                && $financialPassed
                && $sample['passed'],

            'checks' => [
                'count' => [
                    'passed' => $countPassed,
                    'source' => $source['count'],
                    'migrated' => $migrated['count'],
                    'difference' => $migrated['count'] - $source['count'],
                ],

                'financial' => [
                    'passed' => $financialPassed,
                    'source_total' => $this->formatCents($source['total']),
                    'migrated_total' => $this->formatCents($migrated['total']),
                    'difference' => $this->formatCents(
                        $migrated['total'] - $source['total']
                    ),
                ],

                'sample' => $sample,
            ],
        ];
    }

    /**
     * @return array{count: int, total: int}
     */
    private function getDatasetSummary(
        PDO $pdo,
        string $dataset,
    ): array {
        $statement = null;

        try {
            $statement = $pdo->prepare(
                'SELECT
                    COUNT(*) AS record_count,
                    COALESCE(SUM(premium_cents), 0) AS total_cents
                 FROM reconciliation_records
                 WHERE dataset = :dataset'
            );

            if (! ($statement instanceof \PDOStatement)) {
                throw new RuntimeException('Unable to prepare reconciliation summary.');
            }

            $statement->execute(['dataset' => $dataset]);

            $result = $statement->fetch();

            if (! is_array($result)) {
                throw new RuntimeException('Unable to read reconciliation summary.');
            }

            return [
                'count' => $this->databaseInt($result['record_count'] ?? null),
                'total' => $this->databaseInt($result['total_cents'] ?? null),
            ];
        } finally {
            if ($statement instanceof \PDOStatement) {
                $statement->closeCursor();
                $statement = null;
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function validateSample(
        PDO $pdo,
        int $sourceCount,
    ): array {
        $sampleSize = $sourceCount === 0
            ? 0
            : max(1, (int) ceil(
                $sourceCount * self::SAMPLE_PERCENTAGE
            ));

        $mismatches = [];
        $sourceStatement = null;
        $migratedStatement = null;

        try {
            $sourceStatement = $pdo->prepare(
                'SELECT reconciliation_key, premium_cents
                 FROM reconciliation_records
                 WHERE dataset = :dataset
                 ORDER BY reconciliation_key COLLATE BINARY
                 LIMIT 1 OFFSET :record_offset'
            );

            if (! ($sourceStatement instanceof \PDOStatement)) {
                throw new RuntimeException('Unable to prepare source sample query.');
            }

            $sourceStatement->bindValue(
                ':dataset',
                'source',
                PDO::PARAM_STR
            );

            $migratedStatement = $pdo->prepare(
                'SELECT premium_cents
                 FROM reconciliation_records
                 WHERE dataset = :dataset
                   AND reconciliation_key = :reconciliation_key'
            );

            if (! ($migratedStatement instanceof \PDOStatement)) {
                throw new RuntimeException('Unable to prepare migrated sample query.');
            }

            for ($i = 0; $i < $sampleSize; $i++) {
                $position = $sampleSize === 1
                    ? (int) floor(($sourceCount - 1) / 2)
                    : (int) round(
                        $i * ($sourceCount - 1) / ($sampleSize - 1)
                    );

                $sourceStatement->bindValue(
                    ':record_offset',
                    $position,
                    PDO::PARAM_INT
                );

                $sourceStatement->execute();
                $sourceRecord = $sourceStatement->fetch();

                if ($sourceRecord === false) {
                    throw new RuntimeException(
                        'Unable to read reconciliation sample.'
                    );
                }

                if (! is_array($sourceRecord)) {
                    throw new RuntimeException(
                        'Invalid source reconciliation record.'
                    );
                }

                $identifierValue = $sourceRecord['reconciliation_key'] ?? null;

                if (! is_string($identifierValue) && ! is_int($identifierValue)) {
                    throw new RuntimeException('Invalid reconciliation sample key.');
                }

                $identifier = (string) $identifierValue;

                $migratedStatement->execute([
                    'dataset' => 'migrated',
                    'reconciliation_key' => $identifier,
                ]);

                $migratedRecord = $migratedStatement->fetch();

                if ($migratedRecord === false) {
                    $mismatches[] = [
                        'key' => $identifier,
                        'reason' => 'missing_in_migrated',
                    ];

                    continue;
                }

                if (! is_array($migratedRecord)) {
                    throw new RuntimeException(
                        'Invalid migrated reconciliation record.'
                    );
                }

                $sourcePremium = $this->databaseInt(
                    $sourceRecord['premium_cents'] ?? null
                );
                $migratedPremium = $this->databaseInt(
                    $migratedRecord['premium_cents'] ?? null
                );

                if ($sourcePremium !== $migratedPremium) {
                    $mismatches[] = [
                        'key' => $identifier,
                        'reason' => 'premium_mismatch',
                    ];
                }
            }

            return [
                'passed' => $mismatches === [],
                'required_percentage' => 5,
                'actual_percentage' => $sourceCount === 0
                    ? 0
                    : round(($sampleSize / $sourceCount) * 100, 2),
                'sample_size' => $sampleSize,
                'checked' => $sampleSize,
                'mismatches' => $mismatches,
            ];
        } finally {
            if ($sourceStatement instanceof \PDOStatement) {
                $sourceStatement->closeCursor();
                $sourceStatement = null;
            }

            if ($migratedStatement instanceof \PDOStatement) {
                $migratedStatement->closeCursor();
                $migratedStatement = null;
            }
        }
    }

    private function databaseInt(mixed $value): int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && preg_match('/^-?\\d+$/', $value) === 1) {
            return (int) $value;
        }

        throw new RuntimeException('Invalid integer value returned by reconciliation database.');
    }

    private function toCents(mixed $amount): int
    {
        if (!is_string($amount) && !is_int($amount)) {
            throw new InvalidArgumentException(
                'Premium must be a decimal string or integer.'
            );
        }

        $value = (string) $amount;

        if (!preg_match('/^\d+(?:\.\d{1,2})?$/', $value)) {
            throw new InvalidArgumentException(
                "Invalid premium amount: {$value}"
            );
        }

        [$whole, $fraction] = array_pad(
            explode('.', $value, 2),
            2,
            '0'
        );

        return ((int) $whole * 100)
            + (int) str_pad($fraction, 2, '0');
    }

    private function formatCents(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $absolute = abs($cents);

        return sprintf(
            '%s%d.%02d',
            $sign,
            intdiv($absolute, 100),
            $absolute % 100
        );
    }
}
