<?php

namespace App\Http\Resources;

use App\Models\CourseResource;
use App\Models\HomeBanner;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class FormationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $imageUrl = null;
        if (is_string($this->image_path) && trim($this->image_path) !== '') {
            $raw = trim($this->image_path);
            $imageUrl = (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://'))
                ? $raw
                : Storage::disk('public')->url($raw);
        }

        $basePrice = (int) $this->price;
        $promo = HomeBanner::activePromoForFormation((int) $this->id);
        $discountPercent = ($promo !== null && $promo->discount_percent > 0 && $basePrice > 0)
            ? (int) $promo->discount_percent
            : null;
        $effectivePrice = $discountPercent !== null
            ? HomeBanner::discountedPrice($basePrice, $discountPercent)
            : $basePrice;

        $curriculumPreview = $this->relationLoaded('resources')
            ? $this->resources
                ->take(20)
                ->map(fn (CourseResource $item): array => [
                    'title' => $item->title,
                    'section' => $item->section,
                    'section_label' => CourseResource::SECTION_LABELS[$item->section] ?? 'Cours',
                    'duration' => $item->duration,
                    'has_video' => $item->hasVideo(),
                    'has_file' => is_string($item->file_path) && trim($item->file_path) !== '',
                ])
                ->values()
                ->all()
            : [];

        $minPayment = $this->min_payment_amount !== null && (int) $this->min_payment_amount > 0
            ? min((int) $this->min_payment_amount, $effectivePrice)
            : null;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
            'objectives' => $this->resource->objectivesList(),
            'prerequisites' => is_string($this->prerequisites) && trim($this->prerequisites) !== ''
                ? trim($this->prerequisites)
                : null,
            'price' => $effectivePrice,
            'original_price' => $basePrice,
            'min_payment_amount' => ($minPayment !== null && $minPayment < $effectivePrice) ? $minPayment : null,
            'discount_percent' => $discountPercent,
            'promo_ends_at' => $promo?->ends_at?->toIso8601String(),
            'duration' => $this->duration,
            'image_url' => $imageUrl,
            'courses_count' => (int) ($this->courses_count ?? count($curriculumPreview)),
            'quizzes_count' => (int) ($this->quizzes_count ?? 0),
            'learners_count' => (int) ($this->learners_count ?? 0),
            'curriculum_preview' => $curriculumPreview,
            'module' => ModuleResource::make($this->whenLoaded('module')),
        ];
    }
}
