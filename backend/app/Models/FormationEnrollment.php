<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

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
        $basePrice = (int) ($this->formation?->price ?? 0);

        $payments = $this->relationLoaded('payments')
            ? $this->payments
            : $this->payments()->get();

        $paidAmount = (int) $payments
            ->filter(fn (FormationPayment $payment): bool => $payment->status === FormationPayment::STATUS_PAID
                && $payment->currency === 'XOF'
                && $payment->provider !== null
                && $payment->provider_transaction_id !== null
                && $payment->paid_at !== null)
            ->sum('amount');

        $workflow = FormationPayment::summarizeWorkflowState($payments);

        // Règle métier :
        // 1. Si un prix a déjà été figé (locked_price), on le conserve.
        // 2. Si le client a déjà payé une partie (paidAmount > 0) avant la promo, la promo NE s'applique PAS.
        // 3. Si le client n'a encore rien payé (paidAmount === 0), la promo active s'applique automatiquement.
        $discountPercent = $this->applied_discount_percent;
        if ($this->locked_price !== null) {
            $totalPrice = (int) $this->locked_price;
        } elseif ($paidAmount > 0) {
            $totalPrice = $basePrice;
            $discountPercent = null;
        } else {
            $promo = $this->formation_id ? HomeBanner::activePromoForFormation((int) $this->formation_id) : null;
            if ($promo !== null && $promo->discount_percent > 0 && $basePrice > 0) {
                $totalPrice = HomeBanner::discountedPrice($basePrice, (int) $promo->discount_percent);
                $discountPercent = (int) $promo->discount_percent;
            } else {
                $totalPrice = $basePrice;
                $discountPercent = null;
            }
        }

        $remainingAmount = max(0, $totalPrice - $paidAmount);
        $payableAmount = max(0, $remainingAmount - $workflow['pending_amount']);

        return [
            'total_price' => $totalPrice,
            'original_price' => $basePrice,
            'discount_percent' => $discountPercent,
            'min_payment_amount' => $this->formation?->min_payment_amount,
            'paid_amount' => $paidAmount,
            'remaining_amount' => $remainingAmount,
            'payable_amount' => $payableAmount,
            'has_payment' => $paidAmount > 0 || $totalPrice === 0,
            'is_fully_paid' => $paidAmount >= $totalPrice,
            ...$workflow,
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

    /**
     * Une inscription peut être annulée/supprimée uniquement si aucun paiement n'a été validé
     * et qu'aucune preuve de paiement n'est en cours de vérification.
     */
    public function canBeCancelled(): bool
    {
        $payments = $this->relationLoaded('payments')
            ? $this->payments
            : $this->payments()->get();

        foreach ($payments as $payment) {
            if ($payment->status === FormationPayment::STATUS_PAID && (int) $payment->amount > 0) {
                return false;
            }

            if (
                $payment->status === FormationPayment::STATUS_PENDING
                && is_string($payment->proof_path)
                && trim($payment->proof_path) !== ''
            ) {
                return false;
            }
        }

        return true;
    }

    /**
     * Supprime proprement les paiements liés (avec nettoyage des preuves) puis l'inscription.
     */
    public function cancelAndDelete(): void
    {
        DB::transaction(function (): void {
            $this->payments()->get()->each->delete();
            $this->delete();
        });
    }
}
