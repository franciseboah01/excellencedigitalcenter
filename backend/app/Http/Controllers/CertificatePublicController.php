<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Certificate;
use App\Services\CertificateVerificationService;
use Illuminate\View\View;

class CertificatePublicController extends Controller
{
    public function show(string $code, CertificateVerificationService $verificationService): View
    {
        $certificate = Certificate::query()
            ->where('certificate_code', $code)
            ->with(['user:id,name', 'formation:id,module_id,title,duration', 'formation.module:id,name', 'quizAttempt:id,quiz_id,score,correct_count,total_questions,completed_at'])
            ->firstOrFail();

        if ($certificate->downloaded_at === null) {
            $certificate->forceFill(['downloaded_at' => now()])->save();
        }

        $transcript = $verificationService->build($certificate);

        return view('certificates.show', [
            'certificate' => $certificate,
            'settings' => AppSetting::certificateSettings(),
            'verifyUrl' => route('certificates.show', ['code' => $certificate->certificate_code]),
            'displayScore' => $transcript['overall_score'],
            'transcript' => $transcript,
        ]);
    }
}
