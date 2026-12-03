<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'formation_id',
    'title',
    'description',
    'platform',
    'meeting_url',
    'scheduled_at',
    'duration_minutes',
    'is_active',
])]
class VideoSession extends Model
{
    /**
     * @var array<string, string>
     */
    public const PLATFORM_LABELS = [
        'google_meet' => 'Google Meet',
        'zoom' => 'Zoom',
        'jitsi' => 'Jitsi Meet',
        'autre' => 'Autre',
    ];

    /**
     * @return BelongsTo<Formation, $this>
     */
    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class);
    }

    public function platformLabel(): string
    {
        return self::PLATFORM_LABELS[$this->platform] ?? ucfirst($this->platform);
    }

    public function isLive(): bool
    {
        if ($this->scheduled_at === null) {
            return false;
        }

        $start = $this->scheduled_at->copy()->subMinutes(15);
        $end = $this->scheduled_at->copy()->addMinutes(max(15, $this->duration_minutes));

        return now()->between($start, $end);
    }

    public function isPast(): bool
    {
        if ($this->scheduled_at === null) {
            return false;
        }

        return $this->scheduled_at->copy()->addMinutes(max(15, $this->duration_minutes))->isPast();
    }

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'duration_minutes' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
