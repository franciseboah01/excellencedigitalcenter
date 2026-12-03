<?php

namespace App\Http\Resources;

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

        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
            'price' => $effectivePrice,
            'original_price' => $basePrice,
            'discount_percent' => $discountPercent,
            'promo_ends_at' => $promo?->ends_at?->toIso8601String(),
            'duration' => $this->duration,
            'image_url' => $imageUrl,
            'module' => ModuleResource::make($this->whenLoaded('module')),
        ];
    }
}
