<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\CourseResource;
use App\Models\FormationEnrollment;
use App\Models\FormationPayment;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateFileController extends Controller
{
    public const SIGNED_URL_TTL_MINUTES = 30;

    // ------------------------------------------------------------------
    // Signed temporary download routes (used by mobile / external open)
    // ------------------------------------------------------------------

    public function downloadSignedPaymentProof(FormationPayment $payment): StreamedResponse
    {
        return $this->streamPrivateFile(
            $payment->proof_path,
            'preuve-paiement-'.$payment->id,
        );
    }

    public function signedPaymentReceipt(FormationPayment $payment): View
    {
        return $this->renderReceiptView($payment);
    }

    public function downloadSignedServiceAttachment(ServiceRequest $serviceRequest): StreamedResponse
    {
        return $this->streamPrivateFile(
            $serviceRequest->attachment_path,
            $serviceRequest->attachment_name ?: 'piece-jointe-demande-'.$serviceRequest->id,
        );
    }

    public function downloadSignedCourseFile(CourseResource $course): StreamedResponse
    {
        return $this->streamPrivateFile(
            $course->file_path,
            'support-cours-'.$course->id,
        );
    }

    // ------------------------------------------------------------------
    // Authenticated Admin web download routes
    // ------------------------------------------------------------------

    public function adminPaymentProof(FormationPayment $payment): StreamedResponse
    {
        return $this->streamPrivateFile(
            $payment->proof_path,
            'preuve-paiement-'.$payment->id,
        );
    }

    public function adminPaymentReceipt(FormationPayment $payment): View
    {
        return $this->renderReceiptView($payment);
    }

    private function renderReceiptView(FormationPayment $payment): View
    {
        if ($payment->status !== FormationPayment::STATUS_PAID) {
            abort(404, 'Le reçu n’est disponible que pour un paiement validé.');
        }

        $payment->loadMissing([
            'user',
            'formationEnrollment.user',
            'formationEnrollment.formation',
            'formationEnrollment.payments',
            'serviceRequest.user',
            'serviceRequest.service',
            'serviceRequest.payments',
        ]);

        $client = $payment->user
            ?? $payment->formationEnrollment?->user
            ?? $payment->serviceRequest?->user;
        $isFormation = $payment->formation_enrollment_id !== null;
        $targetTitle = $isFormation
            ? ($payment->formationEnrollment?->formation?->title ?? 'Formation EDC')
            : ($payment->serviceRequest?->service?->title ?? 'Service EDC');
        $summary = $isFormation
            ? $payment->formationEnrollment?->paymentSummary()
            : $payment->serviceRequest?->paymentSummary();

        return view('receipts.payment', [
            'payment' => $payment,
            'receiptNumber' => $payment->receiptNumber(),
            'client' => $client,
            'isFormation' => $isFormation,
            'targetTitle' => $targetTitle,
            'summary' => $summary,
            'contact' => AppSetting::contactSettings(),
        ]);
    }

    public function adminServiceAttachment(ServiceRequest $serviceRequest): StreamedResponse
    {
        return $this->streamPrivateFile(
            $serviceRequest->attachment_path,
            $serviceRequest->attachment_name ?: 'piece-jointe-demande-'.$serviceRequest->id,
        );
    }

    public function adminCourseFile(Request $request, CourseResource $course): StreamedResponse
    {
        $user = $request->user();
        if ($user->isInstructor() && ! in_array((int) $course->formation_id, $user->assignedFormationIds(), true)) {
            abort(403, 'Cette formation ne vous est pas assignée.');
        }

        return $this->streamPrivateFile(
            $course->file_path,
            'support-cours-'.$course->id,
        );
    }

    // ------------------------------------------------------------------
    // Authenticated API routes (direct download + temporary signed URL)
    // ------------------------------------------------------------------

    public function apiPaymentProof(Request $request, FormationPayment $payment): StreamedResponse
    {
        $this->authorizePaymentOwnerOrAdmin($request->user(), $payment);

        return $this->streamPrivateFile(
            $payment->proof_path,
            'preuve-paiement-'.$payment->id,
        );
    }

    public function apiPaymentProofUrl(Request $request, FormationPayment $payment): JsonResponse
    {
        $this->authorizePaymentOwnerOrAdmin($request->user(), $payment);
        $this->ensureFileExists($payment->proof_path);

        $expiresAt = now()->addMinutes(self::SIGNED_URL_TTL_MINUTES);

        return response()->json([
            'data' => [
                'url' => URL::temporarySignedRoute('files.payments.proof', $expiresAt, ['payment' => $payment->id]),
                'expires_at' => $expiresAt->toIso8601String(),
            ],
        ]);
    }

    public function apiServiceAttachment(Request $request, ServiceRequest $serviceRequest): StreamedResponse
    {
        $this->authorizeServiceRequestOwnerOrAdmin($request->user(), $serviceRequest);

        return $this->streamPrivateFile(
            $serviceRequest->attachment_path,
            $serviceRequest->attachment_name ?: 'piece-jointe-demande-'.$serviceRequest->id,
        );
    }

    public function apiServiceAttachmentUrl(Request $request, ServiceRequest $serviceRequest): JsonResponse
    {
        $this->authorizeServiceRequestOwnerOrAdmin($request->user(), $serviceRequest);
        $this->ensureFileExists($serviceRequest->attachment_path);

        $expiresAt = now()->addMinutes(self::SIGNED_URL_TTL_MINUTES);

        return response()->json([
            'data' => [
                'url' => URL::temporarySignedRoute('files.service-requests.attachment', $expiresAt, ['serviceRequest' => $serviceRequest->id]),
                'expires_at' => $expiresAt->toIso8601String(),
            ],
        ]);
    }

    public function apiCourseFile(Request $request, CourseResource $course): StreamedResponse
    {
        $this->authorizeCourseAccess($request->user(), $course);

        return $this->streamPrivateFile(
            $course->file_path,
            'support-cours-'.$course->id,
        );
    }

    public function apiCourseFileUrl(Request $request, CourseResource $course): JsonResponse
    {
        $this->authorizeCourseAccess($request->user(), $course);
        $this->ensureFileExists($course->file_path);

        $expiresAt = now()->addMinutes(self::SIGNED_URL_TTL_MINUTES);

        return response()->json([
            'data' => [
                'url' => URL::temporarySignedRoute('files.courses.file', $expiresAt, ['course' => $course->id]),
                'expires_at' => $expiresAt->toIso8601String(),
            ],
        ]);
    }

    // ------------------------------------------------------------------
    // Authorization & streaming helpers
    // ------------------------------------------------------------------

    private function authorizePaymentOwnerOrAdmin(User $user, FormationPayment $payment): void
    {
        if ($user->canAccessAdminSection('payments')) {
            return;
        }

        $payment->loadMissing(['formationEnrollment', 'serviceRequest']);
        $ownerId = $payment->user_id
            ?? $payment->formationEnrollment?->user_id
            ?? $payment->serviceRequest?->user_id;

        if ((int) $ownerId !== (int) $user->id) {
            abort(403, 'Accès non autorisé à cette preuve de paiement.');
        }
    }

    private function authorizeServiceRequestOwnerOrAdmin(User $user, ServiceRequest $serviceRequest): void
    {
        if ($user->canAccessAdminSection('service_requests')) {
            return;
        }

        if ((int) $serviceRequest->user_id !== (int) $user->id) {
            abort(403, 'Accès non autorisé à cette pièce jointe.');
        }
    }

    private function authorizeCourseAccess(User $user, CourseResource $course): void
    {
        if ($user->isSuperAdmin() || ($user->isAdmin() && ! $user->isInstructor() && $user->canAccessAdminSection('courses'))) {
            return;
        }

        if ($user->isInstructor()) {
            if ($user->canAccessAdminSection('courses') && in_array((int) $course->formation_id, $user->assignedFormationIds(), true)) {
                return;
            }
            abort(403, 'Cette formation ne vous est pas assignée.');
        }

        if (! $course->is_active) {
            abort(404);
        }

        $enrollment = FormationEnrollment::query()
            ->where('user_id', $user->id)
            ->where('formation_id', $course->formation_id)
            ->with(['formation.module', 'payments' => fn ($q) => $q->successful()])
            ->first();

        if ($enrollment === null || ! $enrollment->accessAssessment()['granted']) {
            abort(403, 'Accès réservé aux apprenants inscrits ayant effectué le paiement requis.');
        }
    }

    private function ensureFileExists(?string $path): void
    {
        if (! is_string($path) || trim($path) === '' || ! Storage::disk('local')->exists($path)) {
            abort(404, 'Fichier introuvable.');
        }
    }

    private function streamPrivateFile(?string $path, string $downloadBaseName): StreamedResponse
    {
        $this->ensureFileExists($path);

        $disk = Storage::disk('local');
        $mimeType = $disk->mimeType($path) ?: 'application/octet-stream';
        $extension = pathinfo((string) $path, PATHINFO_EXTENSION);
        $cleanName = preg_replace('/[^A-Za-z0-9._-]+/', '-', $downloadBaseName) ?: 'fichier';
        if ($extension !== '' && ! str_ends_with(strtolower($cleanName), '.'.strtolower($extension))) {
            $cleanName .= '.'.$extension;
        }

        return $disk->download($path, $cleanName, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'attachment; filename="'.$cleanName.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
