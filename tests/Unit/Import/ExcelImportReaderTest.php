<?php

declare(strict_types=1);

namespace Tests\Unit\Import;

use App\Services\Import\Readers\ExcelImportReader;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PHPUnit\Framework\TestCase;

final class ExcelImportReaderTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'insurance-excel-tests';

        if (! is_dir($this->directory)) {
            mkdir($this->directory, 0777, true);
        }
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . DIRECTORY_SEPARATOR . '*.xlsx') ?: [] as $file) {
            unlink($file);
        }

        if (is_dir($this->directory)) {
            rmdir($this->directory);
        }

        parent::tearDown();
    }

    public function test_it_reads_excel_rows_using_headers(): void
    {
        $path = $this->createExcel([
            ['name', 'mobile'],
            ['Ali', '09123456789'],
            ['Sara', '09987654321'],
        ]);

        $records = iterator_to_array(
            (new ExcelImportReader())->read($path)
        );

        $this->assertCount(2, $records);
        $this->assertSame('Ali', $records[0]['name']);
        $this->assertSame('09123456789', $records[0]['mobile']);
        $this->assertSame('Sara', $records[1]['name']);
    }

    public function test_it_rejects_empty_excel_file(): void
    {
        $path = $this->createExcel([]);

        $this->expectException(InvalidArgumentException::class);

        iterator_to_array((new ExcelImportReader())->read($path));
    }

    public function test_it_rejects_duplicate_headers(): void
    {
        $path = $this->createExcel([
            ['name', 'name'],
            ['Ali', 'Sara'],
        ]);

        $this->expectException(InvalidArgumentException::class);

        iterator_to_array((new ExcelImportReader())->read($path));
    }

    public function test_it_rejects_empty_headers(): void
    {
        $path = $this->createExcel([
            ['name', null],
            ['Ali', '09123456789'],
        ]);

        $this->expectException(InvalidArgumentException::class);

        iterator_to_array((new ExcelImportReader())->read($path));
    }

    public function test_it_rejects_missing_file(): void
    {
        $this->expectException(InvalidArgumentException::class);

        iterator_to_array(
            (new ExcelImportReader())->read(
                $this->directory . DIRECTORY_SEPARATOR . 'missing.xlsx'
            )
        );
    }

    private function createExcel(array $rows): string
    {
        $path = $this->directory
            . DIRECTORY_SEPARATOR
            . uniqid('import_', true)
            . '.xlsx';

        $spreadsheet = new Spreadsheet();

        try {
            $sheet = $spreadsheet->getActiveSheet();

            foreach ($rows as $rowIndex => $row) {
                foreach ($row as $columnIndex => $value) {
                    $sheet->setCellValue(
                        [$columnIndex + 1, $rowIndex + 1],
                        $value
                    );
                }
            }

            (new Xlsx($spreadsheet))->save($path);
        } finally {
            $spreadsheet->disconnectWorksheets();
        }

        return $path;
    }
}
