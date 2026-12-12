<?php


declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Auth\TotpService;
use PHPUnit\Framework\TestCase;

final class TotpServiceTest extends TestCase
{
    private TotpService $totp;

    protected function setUp(): void
    {
        parent::setUp();

        $this->totp = new TotpService();
    }

    public function test_generates_six_digit_code_from_rfc_6238_sha1_vector(): void
    {
        // RFC 6238 SHA-1 test secret, encoded as Base32.
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

        $this->assertSame(
            '287082',
            $this->totp->codeAt($secret, 59)
        );
    }

    public function test_verifies_valid_code_at_fixed_timestamp(): void
    {
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';
        $code = $this->totp->codeAt($secret, 59);

        $this->assertTrue(
            $this->totp->verify($secret, $code, 59, 0)
        );
    }

    public function test_rejects_invalid_code(): void
    {
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

        $this->assertFalse(
            $this->totp->verify($secret, '000000', 59, 0)
        );
    }

    public function test_rejects_non_six_digit_code(): void
    {
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

        $this->assertFalse(
            $this->totp->verify($secret, '12345', 59)
        );
    }

    public function test_generates_valid_base32_secret(): void
    {
        $secret = $this->totp->generateSecret();

        $this->assertMatchesRegularExpression(
            '/^[A-Z2-7]+$/',
            $secret
        );

        $this->assertSame(32, strlen($secret));
    }

    public function test_generates_provisioning_uri(): void
    {
        $secret = $this->totp->generateSecret();

        $uri = $this->totp->provisioningUri(
            $secret,
            'user@example.com'
        );

        $this->assertStringStartsWith(
            'otpauth://totp/',
            $uri
        );

        $this->assertStringContainsString(
            'algorithm=SHA1',
            $uri
        );

        $this->assertStringContainsString(
            'digits=6',
            $uri
        );

        $this->assertStringContainsString(
            'period=30',
            $uri
        );
    }

    public function test_rejects_invalid_secret(): void
    {
        $this->assertFalse(
            $this->totp->verify('INVALID0SECRET', '123456')
        );
    }
}
