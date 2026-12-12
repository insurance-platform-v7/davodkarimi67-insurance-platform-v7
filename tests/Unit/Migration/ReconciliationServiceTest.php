<?php

declare(strict_types=1);

namespace Tests\Unit\Migration;

use App\Services\Migration\ReconciliationService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ReconciliationServiceTest extends TestCase
{
    private ReconciliationService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new ReconciliationService();
    }

    public function test_it_passes_when_all_reconciliation_checks_match(): void
    {
        $records = [
            ['policy_number' => 'P-001', 'premium' => '1000.00'],
            ['policy_number' => 'P-002', 'premium' => '2000.00'],
            ['policy_number' => 'P-003', 'premium' => '3000.00'],
        ];

        $result = $this->service->reconcile($records, $records);

        $this->assertTrue($result['passed']);
        $this->assertTrue($result['checks']['count']['passed']);
        $this->assertTrue($result['checks']['financial']['passed']);
        $this->assertTrue($result['checks']['sample']['passed']);
        $this->assertSame(
            '6000.00',
            $result['checks']['financial']['source_total']
        );
    }

    public function test_it_detects_record_count_mismatch(): void
    {
        $source = [
            ['policy_number' => 'P-001', 'premium' => '1000.00'],
            ['policy_number' => 'P-002', 'premium' => '2000.00'],
        ];

        $migrated = [
            ['policy_number' => 'P-001', 'premium' => '1000.00'],
        ];

        $result = $this->service->reconcile($source, $migrated);

        $this->assertFalse($result['passed']);
        $this->assertFalse($result['checks']['count']['passed']);
        $this->assertSame(-1, $result['checks']['count']['difference']);
    }

    public function test_it_detects_financial_mismatch(): void
    {
        $source = [
            ['policy_number' => 'P-001', 'premium' => '1000.00'],
        ];

        $migrated = [
            ['policy_number' => 'P-001', 'premium' => '1100.00'],
        ];

        $result = $this->service->reconcile($source, $migrated);

        $this->assertFalse($result['passed']);
        $this->assertFalse($result['checks']['financial']['passed']);
        $this->assertSame(
            '100.00',
            $result['checks']['financial']['difference']
        );
    }

    public function test_it_detects_sample_premium_mismatch(): void
    {
        $source = [
            ['policy_number' => 'P-001', 'premium' => '1000.00'],
            ['policy_number' => 'P-002', 'premium' => '2000.00'],
        ];

        $migrated = [
            ['policy_number' => 'P-001', 'premium' => '1500.00'],
            ['policy_number' => 'P-002', 'premium' => '1500.00'],
        ];

        $result = $this->service->reconcile($source, $migrated);

        $this->assertFalse($result['passed']);
        $this->assertFalse($result['checks']['sample']['passed']);
        $this->assertNotEmpty(
            $result['checks']['sample']['mismatches']
        );
    }

    public function test_sample_validation_covers_at_least_five_percent(): void
    {
        $records = [];

        for ($i = 1; $i <= 100; $i++) {
            $records[] = [
                'policy_number' => sprintf('P-%03d', $i),
                'premium' => '1000.00',
            ];
        }

        $result = $this->service->reconcile($records, $records);

        $this->assertSame(5, $result['checks']['sample']['sample_size']);
        $this->assertSame(
            5.0,
            $result['checks']['sample']['actual_percentage']
        );
    }

    public function test_it_rejects_duplicate_reconciliation_keys(): void
    {
        $records = [
            ['policy_number' => 'P-001', 'premium' => '1000.00'],
            ['policy_number' => 'P-001', 'premium' => '2000.00'],
        ];

        $this->expectException(InvalidArgumentException::class);

        $this->service->reconcile($records, []);
    }

    public function test_it_rejects_invalid_premium_precision(): void
    {
        $records = [
            ['policy_number' => 'P-001', 'premium' => '1000.123'],
        ];

        $this->expectException(InvalidArgumentException::class);

        $this->service->reconcile($records, $records);
    }

    public function test_it_handles_empty_sources(): void
    {
        $result = $this->service->reconcile([], []);

        $this->assertTrue($result['passed']);
        $this->assertSame(0, $result['checks']['count']['source']);
        $this->assertSame(0, $result['checks']['sample']['sample_size']);
    }

    public function test_it_formats_negative_financial_difference_correctly(): void
    {
        $source = [
            ['policy_number' => 'P-001', 'premium' => '1000.00'],
        ];

        $migrated = [
            ['policy_number' => 'P-001', 'premium' => '999.99'],
        ];

        $result = $this->service->reconcile($source, $migrated);

        $this->assertSame(
            '-0.01',
            $result['checks']['financial']['difference']
        );
    }

    public function test_sample_validation_checks_records_across_the_entire_dataset(): void
    {
        $source = [];
        $migrated = [];

        for ($i = 1; $i <= 100; $i++) {
            $record = [
                'policy_number' => sprintf('P-%03d', $i),
                'premium' => '1000.00',
            ];

            $source[] = $record;
            $migrated[] = $record;
        }

        // The last source record must be included in the 5% sample.
        $migrated[99]['premium'] = '2000.00';

        $result = $this->service->reconcile($source, $migrated);

        $this->assertFalse($result['passed']);
        $this->assertFalse($result['checks']['sample']['passed']);

        $this->assertContains(
            [
                'key' => 'P-100',
                'reason' => 'premium_mismatch',
            ],
            $result['checks']['sample']['mismatches']
        );
    }

}
