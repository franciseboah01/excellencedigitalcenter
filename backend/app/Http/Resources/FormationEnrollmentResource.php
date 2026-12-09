<?php

namespace App\Http\Resources;

use App\Models\AppSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FormationEnrollmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $canCancel = $this->resource->canBeCancelled();
        $expiryDays = AppSetting::paymentSettings()['unpaid_enrollment_expiry_days'];
        $formationPrice = (int) ($this->formation?->price ?? 0);
        $expiresAt = ($canCancel && $expiryDays > 0 && $formationPrice > 0 && $this->created_at !== null)
            ? $this->created_at->copy()->addDays($expiryDays)->toISOString()
            : null;

        return [
            'id' => $this->id,
            'status' => $this->status,
            'created_at' => $this->created_at?->toISOString(),
            'can_cancel' => $canCancel,
            'expires_at' => $expiresAt,
            'access' => $this->resource->accessAssessment(),
            'payment_summary' => $this->resource->paymentSummary(),
            'formation' => FormationResource::make($this->whenLoaded('formation')),
        ];
    }
}
