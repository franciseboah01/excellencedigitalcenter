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

    public const PURPOSE_ADMIN_LOGIN = 'admin_login_otp';

    public const MAX_ATTEMPTS = 5;

    public const DEFAULT_TTL_MINUTES = 15;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Génère un code OTP à 6 chiffres valable 15 minutes et invalide
     * immédiatement tous les codes précédents du même usage.
     */
    public static function issue(User $user, string $purpose, int $ttlMinutes = self::DEFAULT_TTL_MINUTES): string
    {
        static::query()
            ->where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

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
     * Vérifie le dernier code actif à temps constant (Hash::check) puis le marque consommé.
     */
    public static function verifyAndConsume(User $user, string $purpose, string $plainCode): bool
    {
        $record = static::query()
            ->where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->where('attempts', '<', self::MAX_ATTEMPTS)
            ->latest('id')
            ->first();

        if ($record === null) {
            return false;
        }

        // Comparaison à temps constant via bcrypt (Hash::check) + hash_equals sur empreinte fixe.
        $matches = Hash::check($plainCode, $record->code_hash);
        if (hash_equals('1', $matches ? '1' : '0')) {
            $record->forceFill(['consumed_at' => now()])->save();

            return true;
        }

        $record->increment('attempts');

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
