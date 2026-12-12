<?php

declare(strict_types=1);

namespace Tests\Unit\Import;

use App\Services\Import\Readers\XmlImportReader;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class XmlImportReaderTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'insurance-xml-tests';

        if (! is_dir($this->directory)) {
            mkdir($this->directory, 0777, true);
        }
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . DIRECTORY_SEPARATOR . '*.xml') ?: [] as $file) {
            unlink($file);
        }

        if (is_dir($this->directory)) {
            rmdir($this->directory);
        }

        parent::tearDown();
    }

    public function test_it_reads_xml_records(): void
    {
        $path = $this->createXml(
            '<?xml version="1.0" encoding="UTF-8"?>
            <records>
                <record>
                    <name>Ali</name>
                    <mobile>09123456789</mobile>
                </record>
                <record>
                    <name>Sara</name>
                    <mobile>09987654321</mobile>
                </record>
            </records>'
        );

        $records = iterator_to_array(
            (new XmlImportReader())->read($path)
        );

        $this->assertCount(2, $records);
        $this->assertSame('Ali', $records[0]['name']);
        $this->assertSame('09123456789', $records[0]['mobile']);
        $this->assertSame('Sara', $records[1]['name']);
    }

    public function test_it_accepts_empty_records_element(): void
    {
        $path = $this->createXml('<records></records>');

        $records = iterator_to_array(
            (new XmlImportReader())->read($path)
        );

        $this->assertSame([], $records);
    }

    public function test_it_rejects_invalid_xml(): void
    {
        $path = $this->createXml(
            '<records><record><name>Ali</record></records>'
        );

        $this->expectException(InvalidArgumentException::class);

        iterator_to_array((new XmlImportReader())->read($path));
    }

    public function test_it_rejects_wrong_root_element(): void
    {
        $path = $this->createXml(
            '<customers><record><name>Ali</name></record></customers>'
        );

        $this->expectException(InvalidArgumentException::class);

        iterator_to_array((new XmlImportReader())->read($path));
    }

    public function test_it_rejects_empty_record(): void
    {
        $path = $this->createXml(
            '<records><record></record></records>'
        );

        $this->expectException(InvalidArgumentException::class);

        iterator_to_array((new XmlImportReader())->read($path));
    }

    public function test_it_rejects_duplicate_fields(): void
    {
        $path = $this->createXml(
            '<records>
                <record>
                    <name>Ali</name>
                    <name>Sara</name>
                </record>
            </records>'
        );

        $this->expectException(InvalidArgumentException::class);

        iterator_to_array((new XmlImportReader())->read($path));
    }

    public function test_it_rejects_missing_file(): void
    {
        $this->expectException(InvalidArgumentException::class);

        iterator_to_array(
            (new XmlImportReader())->read(
                $this->directory . DIRECTORY_SEPARATOR . 'missing.xml'
            )
        );
    }

    private function createXml(string $content): string
    {
        $path = $this->directory
            . DIRECTORY_SEPARATOR
            . uniqid('import_', true)
            . '.xml';

        file_put_contents($path, $content);

        return $path;
    }
}
