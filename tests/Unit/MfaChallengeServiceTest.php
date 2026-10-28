<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Auth\MfaChallengeService;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

final class MfaChallengeServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_challenge_can_be_consumed_only_once(): void
    {
        $service = app(MfaChallengeService::class);
        $token = $service->issue(10, 20);

        $this->assertTrue($service->consume($token, 10, 20));
        $this->assertFalse($service->consume($token, 10, 20));
    }

    public function test_wrong_user_does_not_consume_valid_challenge(): void
    {
        $service = app(MfaChallengeService::class);
        $token = $service->issue(10, 20);

        $this->assertFalse($service->consume($token, 11, 20));
        $this->assertTrue($service->consume($token, 10, 20));
    }

    public function test_wrong_tenant_does_not_consume_valid_challenge(): void
    {
        $service = app(MfaChallengeService::class);
        $token = $service->issue(10, 20);

        $this->assertFalse($service->consume($token, 10, 21));
        $this->assertTrue($service->consume($token, 10, 20));
    }

    public function test_expired_challenge_cannot_be_consumed(): void
    {
        $service = app(MfaChallengeService::class);
        $token = $service->issue(10, 20);

        $this->travel(301)->seconds();

        $this->assertFalse($service->consume($token, 10, 20));
    }

    public function test_malformed_challenge_is_rejected(): void
    {
        $service = app(MfaChallengeService::class);

        $this->assertFalse(
            $service->consume('invalid-token', 10, 20)
        );
    }
}
