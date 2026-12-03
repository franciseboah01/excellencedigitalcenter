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
    'previous_hash',
    'entry_hash',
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

        $createdAt = now();
        $previousHash = static::query()->orderByDesc('id')->value('entry_hash');
        $payload = [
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
            'previous_hash' => $previousHash,
            'created_at' => $createdAt,
        ];
        $payload['entry_hash'] = self::computeHash($payload);

        static::create($payload);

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

    /**
     * Calcule l'empreinte SHA-256 chaînée d'une entrée d'audit.
     *
     * @param  array<string, mixed>  $data
     */
    public static function computeHash(array $data): string
    {
        $created = $data['created_at'] ?? null;
        $createdStr = $created instanceof \DateTimeInterface
            ? $created->format('Y-m-d H:i:s')
            : (string) $created;

        $canonical = json_encode([
            'previous_hash' => $data['previous_hash'] ?? null,
            'user_id' => $data['user_id'] ?? null,
            'actor_name' => $data['actor_name'] ?? null,
            'actor_role' => $data['actor_role'] ?? null,
            'action' => $data['action'] ?? null,
            'category' => $data['category'] ?? null,
            'subject_type' => $data['subject_type'] ?? null,
            'subject_id' => $data['subject_id'] ?? null,
            'description' => $data['description'] ?? null,
            'ip_address' => $data['ip_address'] ?? null,
            'created_at' => $createdStr,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return hash('sha256', (string) $canonical);
    }

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
