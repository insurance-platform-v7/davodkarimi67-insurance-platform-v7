<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\Policy;
use App\Services\Issuance\PdfTemplateResolver;
use App\Services\Issuance\PolicyDocumentService;
use Barryvdh\DomPDF\PDF;
use Barryvdh\DomPDF\Facade\Pdf as PdfFacade;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class PolicyDocumentStorageFailureTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_throws_exception_when_pdf_storage_fails(): void
    {
        $policy = new Policy([
            'policy_number' => 'PL-TEST-123',
        ]);

        $resolver = Mockery::mock(PdfTemplateResolver::class);
        $resolver->shouldReceive('resolve')
            ->once()
            ->with($policy)
            ->andReturn('documents.policy');

        $pdf = Mockery::mock(PDF::class);
        $pdf->shouldReceive('output')
            ->once()
            ->andReturn('%PDF-test');

        PdfFacade::shouldReceive('loadView')
            ->once()
            ->with('documents.policy', ['policy' => $policy])
            ->andReturn($pdf);

        $disk = Mockery::mock();

        $disk->shouldReceive('put')
            ->once()
            ->with('policies/PL-TEST-123.pdf', '%PDF-test')
            ->andReturn(false);

        Storage::shouldReceive('disk')
            ->once()
            ->with('local')
            ->andReturn($disk);

        $service = new PolicyDocumentService($resolver);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'Failed to store policy PDF: policies/PL-TEST-123.pdf'
        );

        $service->generate($policy);
    }

    public function test_it_deletes_pdf_when_document_creation_fails(): void
    {
        $tenantId = \App\Models\Tenant::factory()->create()->id;

        $policy = new Policy([
            'tenant_id' => $tenantId,
            'policy_number' => 'PL-TEST-456',
        ]);

        $policy->setAttribute('id', 456);

        $resolver = Mockery::mock(PdfTemplateResolver::class);
        $resolver->shouldReceive('resolve')
            ->once()
            ->with($policy)
            ->andReturn('documents.policy');

        $pdf = Mockery::mock(PDF::class);
        $pdf->shouldReceive('output')
            ->once()
            ->andReturn('%PDF-test');

        PdfFacade::shouldReceive('loadView')
            ->once()
            ->with('documents.policy', ['policy' => $policy])
            ->andReturn($pdf);

        $disk = Mockery::mock();

        $disk->shouldReceive('put')
            ->once()
            ->with('policies/PL-TEST-456.pdf', '%PDF-test')
            ->andReturn(true);

        $disk->shouldReceive('delete')
            ->once()
            ->with('policies/PL-TEST-456.pdf')
            ->andReturn(true);

        Storage::shouldReceive('disk')
            ->once()
            ->with('local')
            ->andReturn($disk);

        Document::creating(function (): void {
            throw new RuntimeException('Document creation failed');
        });

        $service = new PolicyDocumentService($resolver);

        try {
            $service->generate($policy);
            $this->fail('Expected document creation to fail.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Document creation failed',
                $exception->getMessage()
            );
        } finally {
            Document::flushEventListeners();
        }
    }
}
