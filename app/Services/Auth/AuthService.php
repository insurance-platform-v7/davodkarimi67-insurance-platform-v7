<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    public function validateCredentials(
        int $tenantId,
        string $email,
        string $password
    ): User {
        $user = User::query()
            ->where('tenant_id', $tenantId)
            ->where('email', $email)
            ->first();

        if (! $user || ! $this->verifyPassword($password, $user->password)) {
            throw new \RuntimeException('Invalid credentials');
        }

        if ($user->status !== 'active') {
            throw new \RuntimeException('User account is inactive.');
        }

        if (Hash::needsRehash($user->password)) {
            $user->password = Hash::make($password);
            $user->save();
        }

        return $user;
    }

    private function verifyPassword(string $password, string $hashedPassword): bool
    {
        if (str_starts_with($hashedPassword, '$2y$')) {
            return app('hash')
                ->driver('bcrypt')
                ->check($password, $hashedPassword);
        }

        if (str_starts_with($hashedPassword, '$argon2id$')) {
            return Hash::check($password, $hashedPassword);
        }

        return false;
    }

    /**
     * @return array{user: User, token: string}
     */
    public function login(
        int $tenantId,
        string $email,
        string $password
    ): array {
        $user = $this->validateCredentials(
            $tenantId,
            $email,
            $password
        );

        $token = $user->createToken('api-token')->plainTextToken;

        $this->recordLogin($user);

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    public function recordLogin(User $user): void
    {
        $user->update([
            'last_login_at' => now(),
        ]);
    }

    public function logout(Request $request): void
    {
        $user = $request->user();

        if ($user) {
            $user->currentAccessToken()?->delete();
        }
    }
}
