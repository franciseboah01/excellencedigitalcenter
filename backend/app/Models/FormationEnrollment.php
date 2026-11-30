<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['formation_id', 'status'])]
class FormationEnrollment extends Model
{
    public const STATUS_PENDING = 'en_attente';

    public const STATUS_APPROVED = 'validee';

    public const STATUS_REJECTED = 'refusee';

    protected $table = 'inscriptions_formation';

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Formation, $this>
     */
    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class);
    }
}
