<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'title',
    'subtitle',
    'cta_label',
    'image_path',
    'target_type',
    'formation_id',
    'service_id',
    'action_url',
    'discount_percent',
    'starts_at',
    'ends_at',
    'sort_order',
    'is_active',
])]
class HomeBanner extends Model
{
    public const TARGET_FORMATION = 'formation';

    public const TARGET_SERVICE = 'service';

    public const TARGET_URL = 'url';

    /**
     * @var array<string, string>
     */
    public const TARGET_LABELS = [
        self::TARGET_FORMATION => 'Formation',
        self::TARGET_SERVICE => 'Service',
        self::TARGET_URL => 'Lien externe',
    ];

    /**
     * @return BelongsTo<Formation, $this>
     */
    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class);
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * Bannières actives et dans leur fenêtre de validité actuelle.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActiveNow(Builder $query): Builder
    {
        $now = now();

        return $query
            ->where('is_active', true)
            ->where(function (Builder $q) use ($now): void {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function (Builder $q) use ($now): void {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            });
    }

    public static function activePromoForFormation(int $formationId): ?self
    {
        return static::query()
            ->activeNow()
            ->where('target_type', self::TARGET_FORMATION)
            ->where('formation_id', $formationId)
            ->whereNotNull('discount_percent')
            ->where('discount_percent', '>', 0)
            ->orderByDesc('discount_percent')
            ->first();
    }

    public static function activePromoForService(int $serviceId): ?self
    {
        return static::query()
            ->activeNow()
            ->where('target_type', self::TARGET_SERVICE)
            ->where('service_id', $serviceId)
            ->whereNotNull('discount_percent')
            ->where('discount_percent', '>', 0)
            ->orderByDesc('discount_percent')
            ->first();
    }

    /**
     * Calcule le prix remisé arrondi au multiple de 5 FCFA inférieur.
     */
    public static function discountedPrice(int $originalPrice, int $discountPercent): int
    {
        if ($originalPrice <= 0 || $discountPercent <= 0) {
            return max(0, $originalPrice);
        }

        $clamped = min(95, max(1, $discountPercent));
        $raw = $originalPrice * (100 - $clamped) / 100;

        return max(0, (int) (floor($raw / 5) * 5));
    }

    public function imageUrl(): ?string
    {
        if (! is_string($this->image_path) || trim($this->image_path) === '') {
            return null;
        }

        $raw = trim($this->image_path);

        return (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://'))
            ? $raw
            : Storage::disk('public')->url($raw);
    }

    public function isCurrentlyRunning(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $now = now();
        if ($this->starts_at !== null && $this->starts_at->gt($now)) {
            return false;
        }
        if ($this->ends_at !== null && $this->ends_at->lt($now)) {
            return false;
        }

        return true;
    }

    protected static function booted(): void
    {
        static::deleting(function (self $banner): void {
            if (is_string($banner->image_path) && trim($banner->image_path) !== '' && ! str_starts_with($banner->image_path, 'http')) {
                Storage::disk('public')->delete($banner->image_path);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'discount_percent' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
