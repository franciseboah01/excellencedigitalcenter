<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Certificate;
use App\Services\CertificateEligibilityService;
use Illuminate\View\View;

class CertificatePublicController extends Controller
{
    public function show(string $code): View
    {
        $certificate = Certificate::query()
            ->where('certificate_code', $code)
            ->with(['user:id,name', 'formation.module:id,name', 'quizAttempt:id,score'])
            ->firstOrFail();

        if ($certificate->downloaded_at === null) {
            $certificate->forceFill(['downloaded_at' => now()])->save();
        }

        $eligibility = CertificateEligibilityService::evaluate(
            (int) $certificate->user_id,
            (int) $certificate->formation_id,
        );

        return view('certificates.show', [
            'certificate' => $certificate,
            'settings' => AppSetting::certificateSettings(),
            'verifyUrl' => route('certificates.show', ['code' => $certificate->certificate_code]),
            'displayScore' => $eligibility['weighted_score'] ?? $certificate->quizAttempt?->score,
        ]);
    }
}
