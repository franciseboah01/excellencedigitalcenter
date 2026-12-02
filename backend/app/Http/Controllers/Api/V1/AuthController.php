<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Mail\VerificationCodeMail;
use App\Models\AuthVerificationCode;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Le nom est obligatoire.',
            'name.string' => 'Le nom doit être du texte.',
            'name.max' => 'Le nom ne peut pas dépasser 255 caractères.',
            'email.required' => 'L’adresse e-mail est obligatoire.',
            'email.email' => 'Saisissez une adresse e-mail valide.',
            'email.max' => 'L’adresse e-mail ne peut pas dépasser 255 caractères.',
            'email.unique' => 'Cette adresse e-mail est déjà utilisée.',
            'password.required' => 'Le mot de passe est obligatoire.',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'password.confirmed' => 'Les mots de passe ne correspondent pas.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => Str::lower($validated['email']),
            'password' => $validated['password'],
        ]);

        $code = AuthVerificationCode::issue($user, AuthVerificationCode::PURPOSE_EMAIL_VERIFICATION);
        try {
            Mail::to($user->email)->send(new VerificationCodeMail(
                $user->name,
                $code,
                AuthVerificationCode::PURPOSE_EMAIL_VERIFICATION,
            ));
        } catch (Throwable $exception) {
            report($exception);
        }

        return $this->tokenResponse($user, $request, 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'L’adresse e-mail est obligatoire.',
            'email.email' => 'Saisissez une adresse e-mail valide.',
            'password.required' => 'Le mot de passe est obligatoire.',
        ]);

        $user = User::query()
            ->where('email', Str::lower($validated['email']))
            ->first();

        if (
            ! $user
            || ! $user->is_active
            || ! Hash::check($validated['password'], $user->password)
        ) {
            return response()->json([
                'message' => 'Les identifiants fournis sont incorrects.',
            ], 422);
        }

        return $this->tokenResponse($user, $request);
    }

    public function verifyEmail(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Saisissez le code à 6 chiffres reçu par e-mail.',
            'code.digits' => 'Le code doit contenir exactement 6 chiffres.',
        ]);

        $user = $request->user();
        if ($user->email_verified_at !== null) {
            return UserResource::make($user)
                ->additional(['message' => 'Votre adresse e-mail est déjà vérifiée.'])
                ->response($request);
        }

        $verified = AuthVerificationCode::verifyAndConsume(
            $user,
            AuthVerificationCode::PURPOSE_EMAIL_VERIFICATION,
            $validated['code'],
        );

        if (! $verified) {
            return response()->json([
                'message' => 'Code invalide ou expiré. Demandez un nouveau code.',
            ], 422);
        }

        $user->forceFill(['email_verified_at' => now()])->save();

        return UserResource::make($user->fresh())
            ->additional(['message' => 'Adresse e-mail vérifiée avec succès.'])
            ->response($request);
    }

    public function resendEmailVerification(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->email_verified_at !== null) {
            return response()->json([
                'message' => 'Votre adresse e-mail est déjà vérifiée.',
            ]);
        }

        $code = AuthVerificationCode::issue($user, AuthVerificationCode::PURPOSE_EMAIL_VERIFICATION);

        try {
            Mail::to($user->email)->send(new VerificationCodeMail(
                $user->name,
                $code,
                AuthVerificationCode::PURPOSE_EMAIL_VERIFICATION,
            ));
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'Impossible d’envoyer l’e-mail pour le moment. Réessayez dans quelques instants.',
            ], 503);
        }

        return response()->json([
            'message' => 'Un nouveau code de vérification a été envoyé à votre adresse e-mail.',
        ]);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
        ], [
            'email.required' => 'Saisissez votre adresse e-mail.',
            'email.email' => 'Saisissez une adresse e-mail valide.',
        ]);

        $user = User::query()
            ->where('email', Str::lower($validated['email']))
            ->where('is_active', true)
            ->first();

        if ($user !== null) {
            $code = AuthVerificationCode::issue($user, AuthVerificationCode::PURPOSE_PASSWORD_RESET);
            try {
                Mail::to($user->email)->send(new VerificationCodeMail(
                    $user->name,
                    $code,
                    AuthVerificationCode::PURPOSE_PASSWORD_RESET,
                ));
            } catch (Throwable $exception) {
                report($exception);

                return response()->json([
                    'message' => 'Impossible d’envoyer l’e-mail de réinitialisation pour le moment.',
                ], 503);
            }
        }

        return response()->json([
            'message' => 'Si un compte actif existe avec cette adresse, un code à 6 chiffres a été envoyé par e-mail.',
        ]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.required' => 'L’adresse e-mail est obligatoire.',
            'email.email' => 'Saisissez une adresse e-mail valide.',
            'code.required' => 'Saisissez le code à 6 chiffres reçu par e-mail.',
            'code.digits' => 'Le code doit contenir exactement 6 chiffres.',
            'password.required' => 'Saisissez un nouveau mot de passe.',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'password.confirmed' => 'Les mots de passe ne correspondent pas.',
        ]);

        $user = User::query()
            ->where('email', Str::lower($validated['email']))
            ->where('is_active', true)
            ->first();

        if (
            $user === null
            || ! AuthVerificationCode::verifyAndConsume(
                $user,
                AuthVerificationCode::PURPOSE_PASSWORD_RESET,
                $validated['code'],
            )
        ) {
            return response()->json([
                'message' => 'Code invalide ou expiré.',
            ], 422);
        }

        $user->password = $validated['password'];
        if ($user->email_verified_at === null) {
            $user->email_verified_at = now();
        }
        $user->save();
        $user->tokens()->delete();

        return response()->json([
            'message' => 'Mot de passe réinitialisé avec succès. Vous pouvez maintenant vous connecter.',
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Déconnexion réussie.',
        ]);
    }

    private function tokenResponse(
        User $user,
        Request $request,
        int $status = 200,
    ): JsonResponse {
        return UserResource::make($user)
            ->additional([
                'token' => $user->createToken('edc-mobile')->plainTextToken,
            ])
            ->response($request)
            ->setStatusCode($status);
    }
}
