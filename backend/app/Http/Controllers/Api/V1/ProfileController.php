<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\FormationPayment;
use App\Services\AccountAnonymizer;
use App\Support\PasswordPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['nullable', 'string', 'max:40'],
            'current_password' => ['nullable', 'required_with:password', 'string'],
            'password' => ['nullable', 'confirmed', ...PasswordPolicy::client()],
        ], [
            'phone.max' => 'Le numéro de téléphone ne peut pas dépasser 40 caractères.',
            'current_password.required_with' => 'Saisissez votre mot de passe actuel pour le modifier.',
            'password.min' => 'Le nouveau mot de passe doit contenir au moins 8 caractères.',
            'password.mixed' => 'Le nouveau mot de passe doit contenir au moins une majuscule et une minuscule.',
            'password.confirmed' => 'Les mots de passe ne correspondent pas.',
        ]);

        $user = $request->user();
        $passwordChanged = false;

        if (filled($validated['password'] ?? null)) {
            if (! Hash::check((string) ($validated['current_password'] ?? ''), $user->password)) {
                return response()->json([
                    'message' => 'Le mot de passe actuel est incorrect.',
                    'errors' => [
                        'current_password' => ['Le mot de passe actuel est incorrect.'],
                    ],
                ], 422);
            }

            $user->password = $validated['password'];
            $passwordChanged = true;
        }

        if (array_key_exists('phone', $validated)) {
            $phone = is_string($validated['phone']) ? trim($validated['phone']) : null;
            $user->phone = $phone === '' ? null : $phone;
        }

        $user->save();

        if ($passwordChanged) {
            AuditLog::record(
                $request,
                'auth.password_changed',
                AuditLog::CATEGORY_AUTH,
                "Changement de mot de passe API par {$user->email}.",
                $user
            );
        }

        return response()->json([
            'message' => 'Votre profil a été mis à jour.',
            'data' => UserResource::make($user->fresh()),
        ]);
    }

    public function export(Request $request): JsonResponse
    {
        $user = $request->user();

        $enrollments = $user->formationEnrollments()
            ->with('formation:id,title')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($e): array => [
                'id' => $e->id,
                'formation' => $e->formation?->title,
                'status' => $e->status,
                'created_at' => $e->created_at?->toIso8601String(),
            ]);

        $serviceRequests = $user->serviceRequests()
            ->with('service:id,title')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($sr): array => [
                'id' => $sr->id,
                'service' => $sr->service?->title,
                'description' => $sr->description,
                'status' => $sr->status,
                'quoted_price' => $sr->quoted_price,
                'created_at' => $sr->created_at?->toIso8601String(),
            ]);

        $payments = FormationPayment::query()
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (FormationPayment $p): array => [
                'id' => $p->id,
                'type' => $p->type,
                'amount' => $p->amount,
                'fee_amount' => $p->fee_amount,
                'total_amount' => $p->total_amount,
                'currency' => $p->currency,
                'status' => $p->status,
                'paid_at' => $p->paid_at?->toIso8601String(),
                'created_at' => $p->created_at?->toIso8601String(),
            ]);

        $certificates = Certificate::query()
            ->where('user_id', $user->id)
            ->with('quizAttempt:id,score')
            ->orderByDesc('issued_at')
            ->get()
            ->map(fn (Certificate $c): array => [
                'code' => $c->certificate_code,
                'score' => $c->quizAttempt?->score,
                'issued_at' => $c->issued_at?->toIso8601String(),
            ]);

        return response()->json([
            'exported_at' => now()->toIso8601String(),
            'account' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                'terms_accepted_at' => $user->terms_accepted_at?->toIso8601String(),
                'terms_version' => $user->terms_version,
                'privacy_accepted_at' => $user->privacy_accepted_at?->toIso8601String(),
                'created_at' => $user->created_at?->toIso8601String(),
            ],
            'formation_enrollments' => $enrollments,
            'service_requests' => $serviceRequests,
            'payments' => $payments,
            'certificates' => $certificates,
        ]);
    }

    public function destroy(Request $request, AccountAnonymizer $anonymizer): JsonResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string'],
        ], [
            'password.required' => 'Confirmez votre mot de passe pour supprimer votre compte.',
        ]);

        $user = $request->user();

        if (! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Le mot de passe fourni est incorrect.',
                'errors' => [
                    'password' => ['Le mot de passe fourni est incorrect.'],
                ],
            ], 422);
        }

        AuditLog::record(
            $request,
            'auth.account_deleted',
            AuditLog::CATEGORY_AUTH,
            "Suppression et anonymisation du compte par l’utilisateur #{$user->id}.",
            $user
        );

        $anonymizer->anonymize($user);

        return response()->json([
            'message' => 'Votre compte a été supprimé et vos données personnelles ont été anonymisées.',
        ]);
    }
}
