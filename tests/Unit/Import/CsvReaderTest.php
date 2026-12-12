<?php

declare(strict_types=1);

namespace Tests\Unit\Import;

use App\Services\Import\Readers\CsvReader;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class CsvReaderTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'insurance-csv-tests';

        if (! is_dir($this->directory)) {
            mkdir($this->directory, 0777, true);
        }
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . DIRECTORY_SEPARATOR . '*.csv') ?: [] as $file) {
            unlink($file);
        }

        if (is_dir($this->directory)) {
            rmdir($this->directory);
        }

        parent::tearDown();
    }

    public function test_it_reads_csv_rows_using_headers(): void
    {
        $path = $this->createCsv(
            "name,mobile\nAli,09123456789\nSara,09987654321\n"
        );

        $rows = iterator_to_array(
            (new CsvReader())->read($path)
        );

        $this->assertCount(2, $rows);
        $this->assertSame('Ali', $rows[0]['name']);
        $this->assertSame('09123456789', $rows[0]['mobile']);
        $this->assertSame('Sara', $rows[1]['name']);
    }

    public function test_it_removes_utf8_bom_from_first_header(): void
    {
        $path = $this->createCsv(
            "\xEF\xBB\xBFname,mobile\nAli,09123456789\n"
        );

        $rows = iterator_to_array(
            (new CsvReader())->read($path)
        );

        $this->assertArrayHasKey('name', $rows[0]);
    }

    public function test_it_rejects_empty_csv_file(): void
    {
        $path = $this->createCsv('');

        $this->expectException(InvalidArgumentException::class);

        iterator_to_array((new CsvReader())->read($path));
    }

    public function test_it_rejects_duplicate_headers(): void
    {
        $path = $this->createCsv(
            "name,name\nAli,Reza\n"
        );

        $this->expectException(InvalidArgumentException::class);

        iterator_to_array((new CsvReader())->read($path));
    }

    public function test_it_rejects_empty_headers(): void
    {
        $path = $this->createCsv(
            "name,\nAli,Reza\n"
        );

        $this->expectException(InvalidArgumentException::class);

        iterator_to_array((new CsvReader())->read($path));
    }

    public function test_it_rejects_rows_with_wrong_column_count(): void
    {
        $path = $this->createCsv(
            "name,mobile\nAli\n"
        );

        $this->expectException(InvalidArgumentException::class);

        iterator_to_array((new CsvReader())->read($path));
    }

    public function test_it_rejects_missing_file(): void
    {
        $this->expectException(InvalidArgumentException::class);

        iterator_to_array(
            (new CsvReader())->read(
                $this->directory . DIRECTORY_SEPARATOR . 'missing.csv'
            )
        );
    }

    private function createCsv(string $content): string
    {
        $path = $this->directory
            . DIRECTORY_SEPARATOR
            . uniqid('import_', true)
            . '.csv';

        file_put_contents($path, $content);

        return $path;
    }
}
