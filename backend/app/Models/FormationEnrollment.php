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
     * @return array{
     *     total_price: int,
     *     min_payment_amount: ?int,
     *     paid_amount: int,
     *     remaining_amount: int,
     *     has_payment: bool,
     *     is_fully_paid: bool
     * }
     */
    public function paymentSummary(): array
    {
        $totalPrice = (int) ($this->formation?->price ?? 0);

        if ($this->relationLoaded('payments')) {
            $paidAmount = (int) $this->payments
                ->filter(fn (FormationPayment $payment): bool => $payment->status === FormationPayment::STATUS_PAID
                    && $payment->currency === 'XOF'
                    && $payment->provider !== null
                    && $payment->provider_transaction_id !== null
                    && $payment->paid_at !== null)
                ->sum('amount');
        } else {
            $paidAmount = (int) $this->payments()->successful()->sum('amount');
        }

        $remainingAmount = max(0, $totalPrice - $paidAmount);

        return [
            'total_price' => $totalPrice,
            'min_payment_amount' => $this->formation?->min_payment_amount,
            'paid_amount' => $paidAmount,
            'remaining_amount' => $remainingAmount,
            'has_payment' => $paidAmount > 0 || $totalPrice === 0,
            'is_fully_paid' => $paidAmount >= $totalPrice,
        ];
    }

    /**
     * Cours & Quiz accessibles dès le 1er paiement validé ; Certificat uniquement après paiement total.
     *
     * @return array{granted: bool, reason: ?string, certificate_eligible: bool}
     */
    public function accessAssessment(): array
    {
        $formation = $this->formation;

        if (! $formation->is_active || ! $formation->module->is_active) {
            return [
                'granted' => false,
                'reason' => self::ACCESS_REASON_FORMATION_UNAVAILABLE,
                'certificate_eligible' => false,
            ];
        }

        if ($this->status !== self::STATUS_APPROVED) {
            return [
                'granted' => false,
                'reason' => self::ACCESS_REASON_ENROLLMENT_PENDING,
                'certificate_eligible' => false,
            ];
        }

        $summary = $this->paymentSummary();

        if (! $summary['has_payment']) {
            return [
                'granted' => false,
                'reason' => self::ACCESS_REASON_PAYMENT_REQUIRED,
                'certificate_eligible' => false,
            ];
        }

        return [
            'granted' => true,
            'reason' => null,
            'certificate_eligible' => $summary['is_fully_paid'],
        ];
    }
}
