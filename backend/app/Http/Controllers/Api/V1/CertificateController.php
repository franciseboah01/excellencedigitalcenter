<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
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

    public function verify(string $code): JsonResponse
    {
        $certificate = Certificate::query()
            ->where('certificate_code', $code)
            ->with(['user:id,name', 'formation.module:id,name'])
            ->first();

        if ($certificate === null) {
            return response()->json([
                'valid' => false,
                'message' => 'Certificat introuvable.',
            ], 404);
        }

        return response()->json([
            'valid' => true,
            'data' => [
                'certificate_code' => $certificate->certificate_code,
                'learner_name' => $certificate->user?->name ?? '',
                'formation_title' => $certificate->formation?->title ?? '',
                'module_name' => $certificate->formation?->module?->name ?? '',
                'issued_at' => $certificate->issued_at?->toIso8601String(),
            ],
        ]);
    }
}
