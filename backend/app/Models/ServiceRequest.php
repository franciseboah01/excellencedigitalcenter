<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['service_id', 'description', 'status'])]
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
}
