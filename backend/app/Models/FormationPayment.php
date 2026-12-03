<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

#[Fillable([
    'user_id',
    'formation_enrollment_id',
    'service_request_id',
    'type',
    'amount',
    'fee_amount',
    'total_amount',
    'currency',
    'provider',
    'provider_transaction_id',
    'status',
    'proof_path',
    'client_note',
    'admin_note',
    'validated_by',
    'validated_at',
    'paid_at',
])]
class FormationPayment extends Model
{
    public const TYPE_TOTAL = 'total';

    public const TYPE_PARTIAL = 'partiel';

    public const STATUS_PENDING = 'en_attente';

    public const STATUS_PAID = 'paye';

    public const STATUS_FAILED = 'echoue';

    public const STATUS_REFUNDED = 'rembourse';

    protected $table = 'paiements';

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<FormationEnrollment, $this>
     */
    public function formationEnrollment(): BelongsTo
    {
        return $this->belongsTo(FormationEnrollment::class);
    }

    /**
     * @return BelongsTo<ServiceRequest, $this>
     */
    protected static function booted(): void
    {
        static::deleting(function (self $payment): void {
            if (is_string($payment->proof_path) && trim($payment->proof_path) !== '') {
                Storage::disk('local')->delete($payment->proof_path);
            }
        });
    }

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    /**
     * @param  Builder<FormationPayment>  $query
     * @return Builder<FormationPayment>
     */
    public function scopeSuccessful(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_PAID)
            ->where('currency', 'XOF')
            ->whereNotNull('provider')
            ->whereNotNull('provider_transaction_id')
            ->whereNotNull('paid_at');
    }

    /**
     * @param  Builder<FormationPayment>  $query
     * @return Builder<FormationPayment>
     */
    public function scopeSuccessfulTotal(Builder $query): Builder
    {
        return $this->scopeSuccessful($query)
            ->where('type', self::TYPE_TOTAL);
    }

    public function proofUrl(): ?string
    {
        if (! is_string($this->proof_path) || trim($this->proof_path) === '') {
            return null;
        }

        return URL::temporarySignedRoute(
            'files.payments.proof',
            now()->addMinutes(30),
            ['payment' => $this->id],
        );
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'fee_amount' => 'integer',
            'total_amount' => 'integer',
            'paid_at' => 'datetime',
            'validated_at' => 'datetime',
        ];
    }
}
