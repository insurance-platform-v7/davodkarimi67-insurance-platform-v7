<?php

namespace Tests\Feature;

use App\Models\Policy;
use App\Services\Issuance\PdfTemplateResolver;
use Tests\TestCase;

class PdfTemplateResolverTest extends TestCase
{
    private PdfTemplateResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resolver = app(PdfTemplateResolver::class);
    }

    public function test_resolves_dana_template(): void
    {
        $policy = new Policy();
        $policy->company_code = 'dana';

        $result = $this->resolver->resolve($policy);

        $this->assertSame(
            'documents.providers.dana',
            $result
        );
    }

    public function test_resolves_mellat_template(): void
    {
        $policy = new Policy();
        $policy->company_code = 'mellat';

        $result = $this->resolver->resolve($policy);

        $this->assertSame(
            'documents.providers.mellat',
            $result
        );
    }

    public function test_resolves_asia_template(): void
    {
        $policy = new Policy();
        $policy->company_code = 'asia';

        $result = $this->resolver->resolve($policy);

        $this->assertSame(
            'documents.providers.asia',
            $result
        );
    }

    public function test_uses_default_template_for_unknown_company(): void
    {
        $policy = new Policy();
        $policy->company_code = 'unknown-company';

        $result = $this->resolver->resolve($policy);

        $this->assertSame(
            'documents.policy',
            $result
        );
    }

    public function test_resolves_company_code_case_insensitively(): void
    {
        $policy = new Policy();
        $policy->company_code = 'DANA';

        $result = $this->resolver->resolve($policy);

        $this->assertSame(
            'documents.providers.dana',
            $result
        );
    }

    public function test_uses_default_template_for_non_string_company_code(): void
    {
        $policy = new Policy();
        $policy->company_code = 123;

        $result = $this->resolver->resolve($policy);

        $this->assertSame(
            'documents.policy',
            $result
        );
    }
}
