<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\Auth\AuthService;
use App\Services\Auth\MfaChallengeService;
use App\Services\Auth\TotpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function __construct(
        protected AuthService $authService,
        protected MfaChallengeService $mfaChallengeService,
        protected TotpService $totpService,
    ) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $tenant = app('tenant');
        $tenantId = (int) $tenant->id;

        try {
            $user = $this->authService->validateCredentials(
                $tenantId,
                $validated['email'],
                $validated['password'],
            );

            if ($user->two_factor_enabled_at !== null) {
                return response()->json([
                    'mfa_required' => true,
                    'challenge_token' => $this->mfaChallengeService->issue(
                        (int) $user->id,
                        $tenantId,
                    ),
                    'expires_in' => 300,
                    'message' => 'MFA verification required.',
                ])->header('X-API-Version', 'v1');
            }

            if ($this->requiresMfa($user, $tenantId)) {
                $secret = $user->two_factor_pending_secret;

                if (! is_string($secret) || $secret === '') {
                    $secret = $this->totpService->generateSecret();
                    $user->two_factor_pending_secret = $secret;
                    $user->save();
                }

                return response()->json([
                    'mfa_setup_required' => true,
                    'challenge_token' => $this->mfaChallengeService->issue(
                        (int) $user->id,
                        $tenantId,
                    ),
                    'expires_in' => 300,
                    'secret' => $secret,
                    'provisioning_uri' => $this->totpService->provisioningUri(
                        $secret,
                        $user->email,
                    ),
                    'message' => 'MFA setup and verification required.',
                ])->header('X-API-Version', 'v1');
            }

            if ($request->hasSession()) {
                Auth::guard('web')->login($user);
                $request->session()->regenerate();

                $this->authService->recordLogin($user);

                return response()->json([
                    'user' => $user,
                    'message' => 'Logged in successfully',
                ])->header('X-API-Version', 'v1');
            }

            $result = $this->authService->login(
                $tenantId,
                $validated['email'],
                $validated['password'],
            );

            return response()->json($result)
                ->header('X-API-Version', 'v1');
        } catch (\RuntimeException $e) {
            $status = $e->getMessage() === 'User account is inactive.'
                ? 403
                : 401;

            return response()->json([
                'message' => $e->getMessage(),
            ], $status)->header('X-API-Version', 'v1');
        }
    }

    public function verifyMfa(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'challenge_token' => ['required', 'string', 'size:64'],
            'code' => ['required', 'string', 'regex:/^\d{6}$/'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Invalid MFA verification data.',
                'errors' => $validator->errors(),
            ], 422)->header('X-API-Version', 'v1');
        }

        $tenantId = (int) app('tenant')->id;
        $challengeToken = (string) $request->input('challenge_token');
        $code = (string) $request->input('code');

        $userId = $this->resolveChallengeUserId(
            $challengeToken,
            $tenantId,
        );

        if ($userId === null) {
            return response()->json([
                'message' => 'Invalid or expired MFA challenge.',
            ], 401)->header('X-API-Version', 'v1');
        }

        $user = User::query()
            ->where('tenant_id', $tenantId)
            ->whereKey($userId)
            ->first();

        if (
            ! $user ||
            $user->status !== 'active' ||
            $user->two_factor_enabled_at === null ||
            ! is_string($user->two_factor_secret) ||
            ! $this->totpService->verify($user->two_factor_secret, $code)
        ) {
            return response()->json([
                'message' => 'Invalid MFA code or challenge.',
            ], 401)->header('X-API-Version', 'v1');
        }

        if (! $this->mfaChallengeService->consume(
            $challengeToken,
            (int) $user->id,
            $tenantId,
        )) {
            return response()->json([
                'message' => 'Invalid or expired MFA challenge.',
            ], 401)->header('X-API-Version', 'v1');
        }

        if ($request->hasSession()) {
            Auth::guard('web')->login($user);
            $request->session()->regenerate();

            $this->authService->recordLogin($user);

            return response()->json([
                'user' => $user,
                'message' => 'Logged in successfully',
            ])->header('X-API-Version', 'v1');
        }

        $token = $user->createToken('api-token')->plainTextToken;
        $this->authService->recordLogin($user);

        return response()->json([
            'user' => $user,
            'token' => $token,
        ])->header('X-API-Version', 'v1');
    }

    public function confirmMfaEnrollment(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'challenge_token' => ['required', 'string', 'size:64'],
            'code' => ['required', 'string', 'regex:/^\d{6}$/'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Invalid MFA enrollment data.',
                'errors' => $validator->errors(),
            ], 422)->header('X-API-Version', 'v1');
        }

        $tenantId = (int) app('tenant')->id;
        $challengeToken = (string) $request->input('challenge_token');
        $code = (string) $request->input('code');

        $userId = $this->resolveChallengeUserId(
            $challengeToken,
            $tenantId,
        );

        if ($userId === null) {
            return response()->json([
                'message' => 'Invalid or expired MFA challenge.',
            ], 401)->header('X-API-Version', 'v1');
        }

        $user = User::query()
            ->where('tenant_id', $tenantId)
            ->whereKey($userId)
            ->first();

        if (
            ! $user ||
            $user->status !== 'active' ||
            $user->two_factor_enabled_at !== null ||
            ! $this->requiresMfa($user, $tenantId)
        ) {
            return response()->json([
                'message' => 'MFA enrollment is not available for this account.',
            ], 401)->header('X-API-Version', 'v1');
        }

        $pendingSecret = $user->two_factor_pending_secret;

        if (
            ! is_string($pendingSecret) ||
            $pendingSecret === '' ||
            ! $this->totpService->verify($pendingSecret, $code)
        ) {
            return response()->json([
                'message' => 'Invalid MFA enrollment code or challenge.',
            ], 401)->header('X-API-Version', 'v1');
        }

        if (! $this->mfaChallengeService->consume(
            $challengeToken,
            (int) $user->id,
            $tenantId,
        )) {
            return response()->json([
                'message' => 'Invalid or expired MFA challenge.',
            ], 401)->header('X-API-Version', 'v1');
        }

        $user->two_factor_secret = $pendingSecret;
        $user->two_factor_pending_secret = null;
        $user->two_factor_enabled_at = now();
        $user->save();

        if ($request->hasSession()) {
            Auth::guard('web')->login($user);
            $request->session()->regenerate();

            $this->authService->recordLogin($user);

            return response()->json([
                'user' => $user,
                'message' => 'MFA enabled and logged in successfully.',
            ])->header('X-API-Version', 'v1');
        }

        $token = $user->createToken('api-token')->plainTextToken;
        $this->authService->recordLogin($user);

        return response()->json([
            'user' => $user,
            'token' => $token,
            'message' => 'MFA enabled and logged in successfully.',
        ])->header('X-API-Version', 'v1');
    }

    private function requiresMfa(User $user, int $tenantId): bool
    {
        if (! $user->role_id) {
            return false;
        }

        $role = Role::withoutGlobalScopes()
            ->whereKey($user->role_id)
            ->first();

        if (! $role) {
            return false;
        }

        $roleTenantId = $role->tenant_id !== null
            ? (int) $role->tenant_id
            : null;

        if ($roleTenantId !== null && $roleTenantId !== $tenantId) {
            return false;
        }

        $roleCode = strtolower((string) $role->code);

        if ($roleCode === 'super_admin') {
            return $roleTenantId === null || $roleTenantId === $tenantId;
        }

        return in_array($roleCode, [
            'admin',
            'tenant_admin',
        ], true);
    }

    private function resolveChallengeUserId(
        string $challengeToken,
        int $tenantId,
    ): ?int {
        $challenge = $this->mfaChallengeService->inspect($challengeToken);

        if (
            $challenge === null ||
            $challenge['tenant_id'] !== $tenantId
        ) {
            return null;
        }

        return $challenge['user_id'];
    }

    public function logout(Request $request): JsonResponse
    {
        if ($request->hasSession()) {
            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();
        } else {
            $this->authService->logout($request);
        }

        return response()->json([
            'message' => 'Logged out successfully',
        ])->header('X-API-Version', 'v1');
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $request->user(),
        ])->header('X-API-Version', 'v1');
    }
}
