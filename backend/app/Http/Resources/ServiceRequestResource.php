<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceRequestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'description' => $this->description,
            'attachment_url' => $this->resource->attachmentUrl(),
            'attachment_name' => $this->attachment_name,
            'status' => $this->status,
            'created_at' => $this->created_at?->toISOString(),
            'can_cancel' => $this->resource->canBeCancelled(),
            'payment_summary' => $this->resource->paymentSummary(),
            'service' => [
                'id' => $this->service->id,
                'title' => $this->service->title,
                'slug' => $this->service->slug,
                'price' => $this->service->price,
            ],
        ];
    }
}
