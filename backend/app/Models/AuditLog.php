<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;

#[Fillable([
    'user_id',
    'actor_name',
    'actor_role',
    'action',
    'category',
    'subject_type',
    'subject_id',
    'description',
    'metadata',
    'ip_address',
    'created_at',
])]
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    public const CATEGORY_PAYMENT = 'paiement';

    public const CATEGORY_USER = 'utilisateur';

    public const CATEGORY_CONFIG = 'configuration';

    public const CATEGORY_OPERATION = 'operation';

    /**
     * @var array<string, string>
     */
    public const CATEGORY_LABELS = [
        self::CATEGORY_PAYMENT => 'Paiement',
        self::CATEGORY_USER => 'Utilisateur',
        self::CATEGORY_CONFIG => 'Configuration',
        self::CATEGORY_OPERATION => 'Opération',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public static function record(
        Request $request,
        string $action,
        string $category,
        string $description,
        ?Model $subject = null,
        array $metadata = [],
    ): void {
        $actor = $request->user();

        static::create([
            'user_id' => $actor?->id,
            'actor_name' => $actor?->name ?? 'Système',
            'actor_role' => $actor?->role ?? 'system',
            'action' => $action,
            'category' => $category,
            'subject_type' => $subject !== null ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'metadata' => $metadata !== [] ? $metadata : null,
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);
    }

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
