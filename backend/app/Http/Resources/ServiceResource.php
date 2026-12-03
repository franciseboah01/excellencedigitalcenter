<?php

namespace App\Http\Resources;

use App\Models\HomeBanner;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ServiceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $imageUrl = null;
        if (is_string($this->icon) && trim($this->icon) !== '') {
            $raw = trim($this->icon);
            if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://')) {
                $imageUrl = $raw;
            } elseif (str_contains($raw, '/')) {
                $imageUrl = Storage::disk('public')->url($raw);
            }
        }

        $basePrice = $this->price !== null ? (int) $this->price : null;
        $promo = HomeBanner::activePromoForService((int) $this->id);
        $discountPercent = ($promo !== null && $promo->discount_percent > 0 && $basePrice !== null && $basePrice > 0)
            ? (int) $promo->discount_percent
            : null;
        $effectivePrice = ($discountPercent !== null && $basePrice !== null)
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
            'icon' => $this->icon,
            'image_url' => $imageUrl,
            'category' => CategoryResource::make($this->whenLoaded('category')),
        ];
    }
}
