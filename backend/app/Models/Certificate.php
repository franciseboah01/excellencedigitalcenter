<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'user_id',
    'formation_id',
    'quiz_attempt_id',
    'certificate_code',
    'issued_at',
    'downloaded_at',
])]
class Certificate extends Model
{
    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Formation, $this>
     */
    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class);
    }

    /**
     * @return BelongsTo<QuizAttempt, $this>
     */
    public function quizAttempt(): BelongsTo
    {
        return $this->belongsTo(QuizAttempt::class);
    }

    public static function generateCode(): string
    {
        $prefix = Str::upper(AppSetting::certificateSettings()['code_prefix']);
        $year = now()->format('Y');
        do {
            $code = $prefix.'-'.$year.'-'.Str::upper(Str::random(8));
        } while (self::query()->where('certificate_code', $code)->exists());

        return $code;
    }

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'downloaded_at' => 'datetime',
        ];
    }
}
