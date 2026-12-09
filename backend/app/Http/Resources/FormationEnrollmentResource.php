<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FormationEnrollmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'created_at' => $this->created_at?->toISOString(),
            'can_cancel' => $this->resource->canBeCancelled(),
            'access' => $this->resource->accessAssessment(),
            'payment_summary' => $this->resource->paymentSummary(),
            'formation' => FormationResource::make($this->whenLoaded('formation')),
        ];
    }
}
