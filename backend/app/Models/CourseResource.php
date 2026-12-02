<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'formation_id',
    'section',
    'title',
    'description',
    'duration',
    'resource_url',
    'file_path',
    'sort_order',
    'is_active',
])]
class CourseResource extends Model
{
    public const SECTION_LESSON = 'lecon';

    public const SECTION_RESOURCE = 'ressource';

    public const SECTION_EXERCISE = 'exercice';

    /**
     * @var array<string, string>
     */
    public const SECTION_LABELS = [
        self::SECTION_LESSON => 'Leçon',
        self::SECTION_RESOURCE => 'Ressource',
        self::SECTION_EXERCISE => 'Exercice',
    ];

    /**
     * @return BelongsTo<Formation, $this>
     */
    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class);
    }

    /**
     * @return HasMany<CourseResourceProgress, $this>
     */
    public function progressEntries(): HasMany
    {
        return $this->hasMany(CourseResourceProgress::class);
    }

    public function fileUrl(): ?string
    {
        if (! is_string($this->file_path) || trim($this->file_path) === '') {
            return null;
        }

        return Storage::disk('public')->url($this->file_path);
    }

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
