<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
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
    'webhook_delivery_id',
    'payer_phone',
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

    /**
     * Résume les paiements en attente ou refusés pour guider l'UI mobile.
     *
     * @param  Collection<int, self>  $payments
     * @return array{
     *     pending_amount: int,
     *     has_any_payment: bool,
     *     has_rejected_payment: bool,
     *     latest_pending_payment: ?array{
     *         id: int,
     *         amount: int,
     *         fee_amount: int,
     *         total_amount: int,
     *         payer_phone: ?string,
     *         has_proof: bool,
     *         created_at: ?string
     *     }
     * }
     */
    public static function summarizeWorkflowState(Collection $payments): array
    {
        $sorted = $payments->sortByDesc('id')->values();
        // Les intentions Chariow en attente (client parti sur Chariow sans payer) ne demandent
        // jamais de preuve manuelle et ne bloquent pas le solde tant que le Pulse n'a pas validé.
        $pendingPayments = $sorted->filter(
            fn (self $p): bool => $p->status === self::STATUS_PENDING
                && strtolower((string) $p->provider) !== 'chariow',
        );
        $latestPending = $pendingPayments->first();
        $latestOverall = $sorted
            ->reject(fn (self $p): bool => $p->status === self::STATUS_PENDING && strtolower((string) $p->provider) === 'chariow')
            ->first();

        return [
            'pending_amount' => (int) $pendingPayments->sum('amount'),
            'has_any_payment' => $sorted->isNotEmpty(),
            'has_rejected_payment' => $latestPending === null
                && $latestOverall !== null
                && $latestOverall->status === self::STATUS_FAILED,
            'latest_pending_payment' => $latestPending !== null ? [
                'id' => $latestPending->id,
                'amount' => (int) $latestPending->amount,
                'fee_amount' => (int) $latestPending->fee_amount,
                'total_amount' => (int) ($latestPending->total_amount > 0 ? $latestPending->total_amount : $latestPending->amount),
                'payer_phone' => $latestPending->payer_phone,
                'has_proof' => is_string($latestPending->proof_path) && trim($latestPending->proof_path) !== '',
                'created_at' => $latestPending->created_at?->toIso8601String(),
            ] : null,
        ];
    }

    public function receiptNumber(): string
    {
        $year = ($this->paid_at ?? $this->created_at ?? now())->format('Y');

        return sprintf('REC-%s-%05d', $year, $this->id);
    }

    public function receiptUrl(): ?string
    {
        if ($this->status !== self::STATUS_PAID) {
            return null;
        }

        return URL::temporarySignedRoute(
            'files.payments.receipt',
            now()->addMinutes(60),
            ['payment' => $this->id],
        );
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
