<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

#[Fillable(['service_id', 'description', 'attachment_path', 'attachment_name', 'quoted_price', 'status'])]
class ServiceRequest extends Model
{
    public const STATUS_PENDING = 'en_attente';

    public const STATUS_IN_PROGRESS = 'en_cours';

    public const STATUS_COMPLETED = 'termine';

    public const STATUS_CANCELLED = 'annule';

    protected $table = 'demandes_service';

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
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
     *     total_price: ?int,
     *     paid_amount: int,
     *     remaining_amount: ?int,
     *     is_fully_paid: bool
     * }
     */
    public function paymentSummary(): array
    {
        $rawPrice = $this->quoted_price ?? $this->service?->price;
        $basePrice = ($rawPrice !== null && (int) $rawPrice > 0) ? (int) $rawPrice : null;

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

        if ($basePrice === null) {
            return [
                'total_price' => null,
                'original_price' => null,
                'discount_percent' => null,
                'paid_amount' => $paidAmount,
                'remaining_amount' => null,
                'payable_amount' => null,
                'is_fully_paid' => false,
                ...$workflow,
            ];
        }

        // Si une promo a déjà été figée sur la demande, ou si le client a déjà payé une partie avant la promo :
        // on garde le prix de base/figé (aucune nouvelle promo ne s'applique).
        $discountPercent = $this->applied_discount_percent;
        $totalPrice = $basePrice;

        if ($discountPercent === null && $paidAmount === 0 && $this->service_id) {
            $promo = HomeBanner::activePromoForService((int) $this->service_id);
            if ($promo !== null && $promo->discount_percent > 0) {
                $totalPrice = HomeBanner::discountedPrice($basePrice, (int) $promo->discount_percent);
                $discountPercent = (int) $promo->discount_percent;
            }
        }

        $remainingAmount = max(0, $totalPrice - $paidAmount);
        $payableAmount = max(0, $remainingAmount - $workflow['pending_amount']);

        return [
            'total_price' => $totalPrice,
            'original_price' => $basePrice,
            'discount_percent' => $discountPercent,
            'paid_amount' => $paidAmount,
            'remaining_amount' => $remainingAmount,
            'payable_amount' => $payableAmount,
            'is_fully_paid' => $paidAmount >= $totalPrice,
            ...$workflow,
        ];
    }

    public function canBeCancelled(): bool
    {
        if (in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_CANCELLED], true)) {
            return false;
        }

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

    public function cancelAndDelete(): void
    {
        DB::transaction(function (): void {
            $this->payments()->delete();
            $this->delete();
        });
    }

    protected static function booted(): void
    {
        static::deleting(function (self $request): void {
            if (is_string($request->attachment_path) && trim($request->attachment_path) !== '') {
                Storage::disk('local')->delete($request->attachment_path);
            }
        });
    }

    public function attachmentUrl(): ?string
    {
        if (! is_string($this->attachment_path) || trim($this->attachment_path) === '') {
            return null;
        }

        return URL::temporarySignedRoute(
            'files.service-requests.attachment',
            now()->addMinutes(30),
            ['serviceRequest' => $this->id],
        );
    }

    protected function casts(): array
    {
        return [
            'quoted_price' => 'integer',
        ];
    }
}
