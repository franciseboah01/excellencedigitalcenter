<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
        $totalPrice = ($rawPrice !== null && (int) $rawPrice > 0) ? (int) $rawPrice : null;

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

        if ($totalPrice === null) {
            return [
                'total_price' => null,
                'paid_amount' => $paidAmount,
                'remaining_amount' => null,
                'is_fully_paid' => false,
            ];
        }

        $remainingAmount = max(0, (int) $totalPrice - $paidAmount);

        return [
            'total_price' => (int) $totalPrice,
            'paid_amount' => $paidAmount,
            'remaining_amount' => $remainingAmount,
            'is_fully_paid' => $paidAmount >= (int) $totalPrice,
        ];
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
