<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Certificate;
use App\Services\CertificateVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CertificatePublicController extends Controller
{
    public function verifyForm(): View
    {
        return view('site.verify-certificate', [
            'contact' => AppSetting::contactSettings(),
        ]);
    }

    public function verifyLookup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'min:4', 'max:64'],
        ], [
            'code.required' => 'Saisissez le numéro du certificat à vérifier.',
            'code.min' => 'Le code saisi semble incomplet (ex. EDC-2026-AB12CD).',
        ]);

        $normalized = strtoupper(preg_replace('/\s+/', '', trim($validated['code'])) ?? '');

        $certificate = Certificate::query()
            ->whereRaw('UPPER(certificate_code) = ?', [$normalized])
            ->first(['certificate_code']);

        if ($certificate === null) {
            return back()
                ->withInput(['code' => $normalized])
                ->withErrors([
                    'code' => "Aucun certificat officiel EDC ne correspond au code « {$normalized} ». Vérifiez les caractères saisis ou scannez le QR Code imprimé sur le document.",
                ]);
        }

        return redirect()->route('certificates.show', ['code' => $certificate->certificate_code]);
    }

    public function show(string $code, CertificateVerificationService $verificationService): View
    {
        $certificate = Certificate::query()
            ->whereRaw('UPPER(certificate_code) = ?', [strtoupper(trim($code))])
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
