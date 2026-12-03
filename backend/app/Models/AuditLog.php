<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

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

    public const CATEGORY_AUTH = 'auth';

    /**
     * @var array<string, string>
     */
    public const CATEGORY_LABELS = [
        self::CATEGORY_PAYMENT => 'Paiement',
        self::CATEGORY_USER => 'Utilisateur',
        self::CATEGORY_CONFIG => 'Configuration',
        self::CATEGORY_OPERATION => 'Opération',
        self::CATEGORY_AUTH => 'Authentification',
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
        $userAgent = Str::limit((string) $request->userAgent(), 255, '');
        if ($userAgent !== '' && ! array_key_exists('user_agent', $metadata)) {
            $metadata['user_agent'] = $userAgent;
        }

        // Ne jamais enregistrer de mot de passe ou secret dans les métadonnées.
        unset($metadata['password'], $metadata['password_confirmation'], $metadata['secret'], $metadata['token']);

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

        if ($category === self::CATEGORY_AUTH) {
            Log::channel('security')->info($action, [
                'actor_id' => $actor?->id,
                'actor_role' => $actor?->role ?? 'guest',
                'description' => $description,
                'ip' => $request->ip(),
                'user_agent' => $userAgent,
                'metadata' => $metadata,
            ]);
        }
    }

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
