<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginService
{
    public function __construct(private AuditService $audit) {}

    public function login(string $email, string $password, bool $remember, string $ip): void
    {
        $email = Str::lower(trim($email));
        $key = "login|$email|$ip";

        if (RateLimiter::tooManyAttempts($key, config('ecocity.login_max_attempts'))) {
            $this->failed(null, $email, 'throttle');
            $this->fail('throttle', ['seconds' => RateLimiter::availableIn($key)]);
        }

        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($key, 60);
            $this->failed($user, $email, 'bad_credentials');
            $this->fail('bad_credentials');
        }

        if ($user->is_blocked) {
            $this->failed($user, $email, 'blocked');
            $this->fail('blocked');
        }

        RateLimiter::clear($key);
        Auth::login($user, $remember);
        $this->audit->log($user, 'auth.login', $user);
    }

    private function failed(?User $user, string $email, string $reason): void
    {
        $this->audit->log(null, 'auth.failed', $user, new: ['email' => Str::limit($email, 250), 'reason' => $reason]);
    }

    private function fail(string $message, array $replace = []): never
    {
        throw ValidationException::withMessages(['email' => __("ecocity.$message", $replace)]);
    }
}
