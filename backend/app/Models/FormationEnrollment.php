<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['formation_id', 'status'])]
class FormationEnrollment extends Model
{
    public const STATUS_PENDING = 'en_attente';

    public const STATUS_APPROVED = 'validee';

    public const STATUS_REJECTED = 'refusee';

    public const ACCESS_REASON_ENROLLMENT_PENDING = 'inscription_non_validee';

    public const ACCESS_REASON_PAYMENT_REQUIRED = 'paiement_requis';

    public const ACCESS_REASON_FORMATION_UNAVAILABLE = 'formation_indisponible';

    protected $table = 'inscriptions_formation';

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
     * @return HasMany<FormationPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(FormationPayment::class);
    }

    /**
     * @return array{granted: bool, reason: ?string}
     */
    public function accessAssessment(): array
    {
        $formation = $this->formation;

        if (! $formation->is_active || ! $formation->module->is_active) {
            return [
                'granted' => false,
                'reason' => self::ACCESS_REASON_FORMATION_UNAVAILABLE,
            ];
        }

        if ($this->status !== self::STATUS_APPROVED) {
            return [
                'granted' => false,
                'reason' => self::ACCESS_REASON_ENROLLMENT_PENDING,
            ];
        }

        if ($this->relationLoaded('payments')) {
            $hasFullPayment = $this->payments->contains(
                fn (FormationPayment $payment): bool => $payment->amount >= $formation->price
            );
        } else {
            $hasFullPayment = $this->payments()
                ->successfulTotal()
                ->where('amount', '>=', $formation->price)
                ->exists();
        }

        if (! $hasFullPayment) {
            return [
                'granted' => false,
                'reason' => self::ACCESS_REASON_PAYMENT_REQUIRED,
            ];
        }

        return ['granted' => true, 'reason' => null];
    }
}
