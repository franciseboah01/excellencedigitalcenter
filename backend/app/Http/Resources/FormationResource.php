<?php

namespace App\Http\Resources;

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

        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
            'price' => $this->price,
            'duration' => $this->duration,
            'image_url' => $imageUrl,
            'module' => ModuleResource::make($this->whenLoaded('module')),
        ];
    }
}
