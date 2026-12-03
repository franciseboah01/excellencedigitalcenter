<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Hash;

#[Fillable([
    'user_id',
    'email',
    'purpose',
    'code_hash',
    'attempts',
    'expires_at',
    'consumed_at',
])]
class AuthVerificationCode extends Model
{
    public const PURPOSE_EMAIL_VERIFICATION = 'email_verification';

    public const PURPOSE_PASSWORD_RESET = 'password_reset';

    public const MAX_ATTEMPTS = 5;

    public const DEFAULT_TTL_MINUTES = 60;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Generate a fresh 6-digit OTP valid for 60 minutes without invalidating
     * a recently sent code that may still be in transit.
     */
    public static function issue(User $user, string $purpose, int $ttlMinutes = self::DEFAULT_TTL_MINUTES): string
    {
        $plainCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        static::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'purpose' => $purpose,
            'code_hash' => Hash::make($plainCode),
            'attempts' => 0,
            'expires_at' => now()->addMinutes($ttlMinutes),
        ]);

        return $plainCode;
    }

    /**
     * Verify against any recent active code for this user & purpose, then consume all active codes.
     */
    public static function verifyAndConsume(User $user, string $purpose, string $plainCode): bool
    {
        $records = static::query()
            ->where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->where('attempts', '<', self::MAX_ATTEMPTS)
            ->latest('id')
            ->limit(5)
            ->get();

        if ($records->isEmpty()) {
            return false;
        }

        foreach ($records as $record) {
            if (Hash::check($plainCode, $record->code_hash)) {
                static::query()
                    ->where('user_id', $user->id)
                    ->where('purpose', $purpose)
                    ->whereNull('consumed_at')
                    ->update(['consumed_at' => now()]);

                return true;
            }
        }

        $records->first()->increment('attempts');

        return false;
    }

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }
}
