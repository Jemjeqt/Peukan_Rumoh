<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Membatasi percobaan login yang gagal, dipakai login web dan API.
 */
class LoginThrottle
{
    private const MAX_PER_ACCOUNT = 5;
    private const MAX_PER_IP = 30;

    public static function ensureAllowed(Request $request): void
    {
        foreach ([self::accountKey($request) => self::MAX_PER_ACCOUNT, self::ipKey($request) => self::MAX_PER_IP] as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw ValidationException::withMessages([
                    'email' => 'Terlalu banyak percobaan login. Coba lagi dalam ' . RateLimiter::availableIn($key) . ' detik.',
                ])->status(429);
            }
        }
    }

    public static function recordFailure(Request $request): void
    {
        RateLimiter::hit(self::accountKey($request));
        RateLimiter::hit(self::ipKey($request));
    }

    public static function clear(Request $request): void
    {
        RateLimiter::clear(self::accountKey($request));
    }

    private static function accountKey(Request $request): string
    {
        return 'login:' . Str::lower($request->input('email')) . '|' . $request->ip();
    }

    private static function ipKey(Request $request): string
    {
        return 'login-ip:' . $request->ip();
    }
}
