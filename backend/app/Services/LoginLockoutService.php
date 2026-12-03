<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Verrouillage progressif par couple (email + IP) pour /admin/login et /api/v1/auth/login.
 * 5 échecs -> 15 min, 10 -> 30 min, 15 -> 60 min, 20+ -> 120 min.
 */
class LoginLockoutService
{
    public const FAILURE_THRESHOLD = 5;

    public function secondsRemaining(string $context, string $email, string $ip): int
    {
        $lockedUntil = (int) Cache::get($this->lockKey($context, $email, $ip), 0);
        $remaining = $lockedUntil - time();

        return $remaining > 0 ? $remaining : 0;
    }

    public function isLocked(string $context, string $email, string $ip): bool
    {
        return $this->secondsRemaining($context, $email, $ip) > 0;
    }

    /**
     * Enregistre un échec et retourne [locked => bool, attempts => int, lock_seconds => int].
     *
     * @return array{locked: bool, attempts: int, lock_seconds: int}
     */
    public function recordFailure(string $context, string $email, string $ip): array
    {
        $attemptsKey = $this->attemptsKey($context, $email, $ip);
        $attempts = ((int) Cache::get($attemptsKey, 0)) + 1;
        Cache::put($attemptsKey, $attempts, now()->addHours(4));

        if ($attempts >= self::FAILURE_THRESHOLD && $attempts % self::FAILURE_THRESHOLD === 0) {
            $tier = (int) ($attempts / self::FAILURE_THRESHOLD);
            $lockSeconds = match (true) {
                $tier === 1 => 15 * 60,
                $tier === 2 => 30 * 60,
                $tier === 3 => 60 * 60,
                default => 120 * 60,
            };

            Cache::put($this->lockKey($context, $email, $ip), time() + $lockSeconds, now()->addSeconds($lockSeconds));

            return [
                'locked' => true,
                'attempts' => $attempts,
                'lock_seconds' => $lockSeconds,
            ];
        }

        return [
            'locked' => false,
            'attempts' => $attempts,
            'lock_seconds' => 0,
        ];
    }

    public function clear(string $context, string $email, string $ip): void
    {
        Cache::forget($this->attemptsKey($context, $email, $ip));
        Cache::forget($this->lockKey($context, $email, $ip));
    }

    private function fingerprint(string $context, string $email, string $ip): string
    {
        return hash('sha256', $context.'|'.Str::lower(trim($email)).'|'.trim($ip));
    }

    private function attemptsKey(string $context, string $email, string $ip): string
    {
        return 'auth_lockout_attempts:'.$this->fingerprint($context, $email, $ip);
    }

    private function lockKey(string $context, string $email, string $ip): string
    {
        return 'auth_lockout_until:'.$this->fingerprint($context, $email, $ip);
    }
}
