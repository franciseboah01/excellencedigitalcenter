<?php

namespace App\Http\Resources;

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

        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
            'price' => $this->price,
            'icon' => $this->icon,
            'image_url' => $imageUrl,
            'category' => CategoryResource::make($this->whenLoaded('category')),
        ];
    }
}
