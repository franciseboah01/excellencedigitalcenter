<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Services\CertificateVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CertificateController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $items = Certificate::query()
            ->where('user_id', $request->user()->id)
            ->with('formation.module:id,name')
            ->orderByDesc('issued_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Certificate $cert): array => [
                'id' => $cert->id,
                'certificate_code' => $cert->certificate_code,
                'formation_title' => $cert->formation?->title ?? '',
                'module_name' => $cert->formation?->module?->name ?? '',
                'issued_at' => $cert->issued_at?->toIso8601String(),
                'printable_url' => route('certificates.show', ['code' => $cert->certificate_code]),
                'verify_url' => url("/api/v1/certificats/verify/{$cert->certificate_code}"),
            ]);

        return response()->json(['data' => $items]);
    }

    public function verify(string $code, CertificateVerificationService $verificationService): JsonResponse
    {
        $certificate = Certificate::query()
            ->where('certificate_code', $code)
            ->with(['user:id,name', 'formation:id,module_id,title,duration', 'formation.module:id,name', 'quizAttempt'])
            ->first();

        if ($certificate === null) {
            return response()->json([
                'valid' => false,
                'message' => 'Certificat introuvable.',
            ], 404);
        }

        $transcript = $verificationService->build($certificate);

        return response()->json([
            'valid' => true,
            'data' => [
                'certificate_code' => $certificate->certificate_code,
                'learner_name' => $certificate->user?->name ?? '',
                'formation_title' => $certificate->formation?->title ?? '',
                'formation_duration' => $certificate->formation?->duration,
                'module_name' => $certificate->formation?->module?->name ?? '',
                'issued_at' => $certificate->issued_at?->toIso8601String(),
                'overall_score' => $transcript['show_score'] ? $transcript['overall_score'] : null,
                'mention' => $transcript['show_score'] ? $transcript['mention'] : null,
                'quizzes_passed' => $transcript['quizzes_passed'],
                'quizzes_total' => $transcript['quizzes_total'],
                'quizzes' => array_map(
                    fn (array $q): array => [
                        'title' => $q['title'],
                        'score' => $transcript['show_score'] ? $q['score'] : null,
                        'correct_count' => $transcript['show_score'] ? $q['correct_count'] : null,
                        'total_questions' => $transcript['show_score'] ? $q['total_questions'] : null,
                        'passing_score' => $transcript['show_score'] ? $q['passing_score'] : null,
                        'passed_at' => $q['passed_at']?->toIso8601String(),
                    ],
                    $transcript['quizzes'],
                ),
                'courses_completed' => $transcript['courses_completed'],
                'courses_total' => $transcript['courses_total'],
                'completed_courses' => array_map(
                    fn (array $c): array => [
                        'title' => $c['title'],
                        'section' => $c['section_label'],
                        'completed_at' => $c['completed_at']?->toIso8601String(),
                    ],
                    $transcript['courses'],
                ),
            ],
        ]);
    }
}
