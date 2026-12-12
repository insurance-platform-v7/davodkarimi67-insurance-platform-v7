<?php

declare(strict_types=1);

namespace App\Services\Auth;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

final class MfaChallengeService
{
    private const TTL_SECONDS = 300;
    private const CACHE_PREFIX = 'mfa:login-challenge:';

    /**
     * Create a short-lived, opaque MFA challenge.
     */
    public function issue(int $userId, int $tenantId): string
    {
        if ($userId < 1 || $tenantId < 1) {
            throw new InvalidArgumentException(
                'A valid user and tenant are required.'
            );
        }

        $token = bin2hex(random_bytes(32));

        $stored = Cache::add(
            $this->cacheKey($token),
            [
                'user_id' => $userId,
                'tenant_id' => $tenantId,
                'issued_at' => now()->timestamp,
            ],
            self::TTL_SECONDS,
        );

        if (! $stored) {
            throw new \RuntimeException(
                'Unable to create MFA challenge.'
            );
        }

        return $token;
    }

    /**
     * Inspect a challenge without consuming it.
     *
     * Returns the associated IDs only when the challenge is valid.
     *
     * @return array{user_id:int, tenant_id:int}|null
     */
    public function inspect(string $token): ?array
    {
        if (! preg_match('/^[a-f0-9]{64}$/D', $token)) {
            return null;
        }

        $challenge = Cache::get($this->cacheKey($token));

        if (
            ! is_array($challenge) ||
            ! isset($challenge['user_id'], $challenge['tenant_id'])
        ) {
            return null;
        }

        $userId = $this->positiveIntFromMixed($challenge['user_id']);
        $tenantId = $this->positiveIntFromMixed($challenge['tenant_id']);

        if ($userId === null || $tenantId === null) {
            return null;
        }

        return [
            'user_id' => $userId,
            'tenant_id' => $tenantId,
        ];
    }

    /**
     * Consume a challenge once for its expected user and tenant.
     */
    public function consume(
        string $token,
        int $userId,
        int $tenantId,
    ): bool {
        if (
            ! preg_match('/^[a-f0-9]{64}$/D', $token) ||
            $userId < 1 ||
            $tenantId < 1
        ) {
            return false;
        }

        $key = $this->cacheKey($token);

        try {
            $consumed = Cache::lock($key . ':consume-lock', 5)
                ->block(1, function () use (
                    $key,
                    $userId,
                    $tenantId,
                ): bool {
                    $challenge = Cache::get($key);

                    if (
                        ! is_array($challenge) ||
                        ! isset(
                            $challenge['user_id'],
                            $challenge['tenant_id'],
                        )
                    ) {
                        return false;
                    }

                    $storedUserId = $this->positiveIntFromMixed(
                        $challenge['user_id']
                    );
                    $storedTenantId = $this->positiveIntFromMixed(
                        $challenge['tenant_id']
                    );

                    if (
                        $storedUserId !== $userId ||
                        $storedTenantId !== $tenantId
                    ) {
                        return false;
                    }

                    Cache::forget($key);

                    return true;
                });

            return is_bool($consumed) ? $consumed : false;
        } catch (LockTimeoutException) {
            return false;
        }
    }

    private function cacheKey(string $token): string
    {
        return self::CACHE_PREFIX . hash('sha256', $token);
    }
    private function positiveIntFromMixed(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }

        if (is_string($value) && ctype_digit($value)) {
            $parsed = (int) $value;

            return $parsed > 0 ? $parsed : null;
        }

        return null;
    }
}
