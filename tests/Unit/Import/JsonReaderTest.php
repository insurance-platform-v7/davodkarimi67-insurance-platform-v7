<?php

declare(strict_types=1);

namespace Tests\Unit\Import;

use App\Services\Import\Readers\JsonReader;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class JsonReaderTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'insurance-json-tests';

        if (! is_dir($this->directory)) {
            mkdir($this->directory, 0777, true);
        }
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . DIRECTORY_SEPARATOR . '*.json') ?: [] as $file) {
            unlink($file);
        }

        if (is_dir($this->directory)) {
            rmdir($this->directory);
        }

        parent::tearDown();
    }

    public function test_it_reads_json_records(): void
    {
        $path = $this->createJson(
            '[{"name":"Ali","mobile":"09123456789"},{"name":"Sara","mobile":"09987654321"}]'
        );

        $records = iterator_to_array(
            (new JsonReader())->read($path)
        );

        $this->assertCount(2, $records);
        $this->assertSame('Ali', $records[0]['name']);
        $this->assertSame('09123456789', $records[0]['mobile']);
    }

    public function test_it_accepts_empty_json_array(): void
    {
        $path = $this->createJson('[]');

        $records = iterator_to_array(
            (new JsonReader())->read($path)
        );

        $this->assertSame([], $records);
    }

    public function test_it_rejects_invalid_json(): void
    {
        $path = $this->createJson('[{"name":}]');

        $this->expectException(InvalidArgumentException::class);

        iterator_to_array((new JsonReader())->read($path));
    }

    public function test_it_rejects_empty_file(): void
    {
        $path = $this->createJson('');

        $this->expectException(InvalidArgumentException::class);

        iterator_to_array((new JsonReader())->read($path));
    }

    public function test_it_rejects_non_array_root(): void
    {
        $path = $this->createJson('{"name":"Ali"}');

        $this->expectException(InvalidArgumentException::class);

        iterator_to_array((new JsonReader())->read($path));
    }

    public function test_it_rejects_non_object_records(): void
    {
        $path = $this->createJson('["Ali", "Sara"]');

        $this->expectException(InvalidArgumentException::class);

        iterator_to_array((new JsonReader())->read($path));
    }

    public function test_it_rejects_missing_file(): void
    {
        $this->expectException(InvalidArgumentException::class);

        iterator_to_array(
            (new JsonReader())->read(
                $this->directory . DIRECTORY_SEPARATOR . 'missing.json'
            )
        );
    }

    private function createJson(string $content): string
    {
        $path = $this->directory
            . DIRECTORY_SEPARATOR
            . uniqid('import_', true)
            . '.json';

        file_put_contents($path, $content);

        return $path;
    }
}
