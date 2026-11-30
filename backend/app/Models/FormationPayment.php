<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'formation_enrollment_id',
    'type',
    'amount',
    'currency',
    'provider',
    'provider_transaction_id',
    'status',
    'paid_at',
])]
class FormationPayment extends Model
{
    public const TYPE_TOTAL = 'total';

    public const STATUS_PENDING = 'en_attente';

    public const STATUS_PAID = 'paye';

    public const STATUS_FAILED = 'echoue';

    public const STATUS_REFUNDED = 'rembourse';

    protected $table = 'paiements';

    /**
     * @return BelongsTo<FormationEnrollment, $this>
     */
    public function formationEnrollment(): BelongsTo
    {
        return $this->belongsTo(FormationEnrollment::class);
    }

    /**
     * @param  Builder<FormationPayment>  $query
     * @return Builder<FormationPayment>
     */
    public function scopeSuccessfulTotal(Builder $query): Builder
    {
        return $query
            ->where('type', self::TYPE_TOTAL)
            ->where('status', self::STATUS_PAID)
            ->where('currency', 'XOF')
            ->whereNotNull('provider')
            ->whereNotNull('provider_transaction_id')
            ->whereNotNull('paid_at');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'paid_at' => 'datetime',
        ];
    }
}
