<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'module_id',
    'title',
    'slug',
    'description',
    'objectives',
    'prerequisites',
    'price',
    'min_payment_amount',
    'chariow_product_id',
    'duration',
    'image_path',
    'is_active',
    'sort_order',
])]
class Formation extends Model
{
    /**
     * @return BelongsTo<Module, $this>
     */
    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    /**
     * @return HasMany<FormationEnrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(FormationEnrollment::class);
    }

    /**
     * @return HasMany<CourseResource, $this>
     */
    public function resources(): HasMany
    {
        return $this->hasMany(CourseResource::class);
    }

    /**
     * @return HasMany<Quiz, $this>
     */
    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class);
    }

    /**
     * Retourne la liste nettoyée des objectifs pédagogiques (1 ligne = 1 point).
     *
     * @return list<string>
     */
    public function objectivesList(): array
    {
        if (! is_string($this->objectives) || trim($this->objectives) === '') {
            return [];
        }

        $lines = preg_split('/\r\n|\r|\n/', $this->objectives) ?: [];
        $items = [];
        foreach ($lines as $line) {
            $clean = trim((string) preg_replace('/^[\-\•\*\d\.\)\s]+/u', '', trim($line)));
            if ($clean !== '') {
                $items[] = $clean;
            }
        }

        return $items;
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

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'min_payment_amount' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
