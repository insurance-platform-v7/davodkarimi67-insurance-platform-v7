<?php

declare(strict_types=1);

namespace App\Modules\Reports\Exports;

use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExportService
{
    /**
     * @param array<int|string, scalar|null> $headers
     * @param list<array<int|string, scalar|null>> $rows
     */
    public function csv(array $headers, array $rows, string $filename = 'export.csv'): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows): void {
            $output = fopen('php://output', 'w');

            if ($output === false) {
                throw new \RuntimeException('Unable to open CSV output stream.');
            }

            // UTF-8 BOM for Excel compatibility.
            fwrite($output, "\xEF\xBB\xBF");

            fputcsv($output, $headers);

            foreach ($rows as $row) {
                fputcsv($output, $row);
            }

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param array<int|string, scalar|null> $headers
     * @param list<array<int|string, scalar|null>> $rows
     */
    public function excel(array $headers, array $rows, string $filename = 'export.xls'): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows): void {
            echo '<?xml version="1.0" encoding="UTF-8"?>';
            echo '<?mso-application progid="Excel.Sheet"?>';
            echo '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
                xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">';
            echo '<Worksheet ss:Name="Export"><Table>';

            $this->writeExcelRow($headers);

            foreach ($rows as $row) {
                $this->writeExcelRow($row);
            }

            echo '</Table></Worksheet></Workbook>';
        }, $filename, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ]);
    }

    /**
     * @param array<int|string, scalar|null> $headers
     * @param list<array<int|string, scalar|null>> $rows
     */
    public function pdf(array $headers, array $rows, string $filename = 'export.pdf'): \Symfony\Component\HttpFoundation\Response
    {
        $html = '<!DOCTYPE html><html><head><meta charset="UTF-8">
            <style>
                body { font-family: sans-serif; font-size: 12px; }
                table { width: 100%; border-collapse: collapse; }
                th, td { border: 1px solid #999; padding: 6px; text-align: left; }
                th { background: #eee; }
            </style></head><body><table><thead><tr>';

        foreach ($headers as $header) {
            $html .= '<th>' . e((string) $header) . '</th>';
        }

        $html .= '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $html .= '<tr>';

            foreach ($row as $value) {
                $html .= '<td>' . e((string) ($value ?? '')) . '</td>';
            }

            $html .= '</tr>';
        }

        $html .= '</tbody></table></body></html>';

        return Pdf::loadHTML($html)->download($filename);
    }

    /** @param array<int|string, scalar|null> $values */
    private function writeExcelRow(array $values): void
    {
        echo '<Row>';

        foreach ($values as $value) {
            echo '<Cell><Data ss:Type="String">'
                . htmlspecialchars((string) ($value ?? ''), ENT_XML1 | ENT_QUOTES, 'UTF-8')
                . '</Data></Cell>';
        }

        echo '</Row>';
    }
}
