<?php

namespace App\Services\Issuance;

use App\Models\Document;
use App\Models\Policy;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class PolicyDocumentService
{
    public function __construct(
        protected PdfTemplateResolver $templateResolver
    ) {
    }

    public function generate(Policy $policy): Document
    {
        $template = $this->templateResolver->resolve($policy);

        $pdf = Pdf::loadView($template, [
            'policy' => $policy,
        ]);

        $contents = $pdf->output();

        $path = 'policies/'.$policy->policy_number.'.pdf';
        $disk = Storage::disk('local');

        if (! $disk->put($path, $contents)) {
            throw new RuntimeException(
                "Failed to store policy PDF: {$path}"
            );
        }

        try {
            return Document::create([
                'tenant_id' => $policy->tenant_id,
                'documentable_type' => $policy->getMorphClass(),
                'documentable_id' => $policy->getKey(),
                'type' => 'policy_pdf',
                'title' => 'Policy '.$policy->policy_number,
                'disk' => 'local',
                'path' => $path,
                'mime_type' => 'application/pdf',
                'size' => strlen($contents),
                'status' => 'uploaded',
                'meta' => [
                    'template' => $template,
                    'generated_at' => now()->toIso8601String(),
                ],
            ]);
        } catch (Throwable $exception) {
            $disk->delete($path);

            throw $exception;
        }
    }
}
