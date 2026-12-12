<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Reports\Exports\ExportService;
use Tests\TestCase;

final class ExportServiceTest extends TestCase
{
    public function test_csv_export_returns_download_with_headers_and_rows(): void
    {
        $response = app(ExportService::class)->csv(
            ['Name', 'Mobile'],
            [['Test', '09120000000']]
        );

        $this->assertStringContainsString(
            'filename=export.csv',
            $response->headers->get('Content-Disposition')
        );

        $this->assertStringContainsString(
            'text/csv',
            $response->headers->get('Content-Type')
        );

        ob_start();
        $response->sendContent();
        $content = ob_get_clean();

        $this->assertStringContainsString('Name', $content);
        $this->assertStringContainsString('Test', $content);
    }

    public function test_excel_export_returns_excel_download(): void
    {
        $response = app(ExportService::class)->excel(
            ['Name'],
            [['Test']]
        );

        $this->assertStringContainsString(
            'filename=export.xls',
            $response->headers->get('Content-Disposition')
        );

        $this->assertStringContainsString(
            'application/vnd.ms-excel',
            $response->headers->get('Content-Type')
        );
    }

    public function test_pdf_export_returns_pdf_download(): void
    {
        $response = app(ExportService::class)->pdf(
            ['Name'],
            [['Test']]
        );

        $this->assertStringContainsString(
            'application/pdf',
            $response->headers->get('Content-Type')
        );
    }
}
