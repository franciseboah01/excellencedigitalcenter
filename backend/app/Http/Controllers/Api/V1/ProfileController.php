<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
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
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ], [
            'phone.max' => 'Le numéro de téléphone ne peut pas dépasser 40 caractères.',
            'current_password.required_with' => 'Saisissez votre mot de passe actuel pour le modifier.',
            'password.min' => 'Le nouveau mot de passe doit contenir au moins 8 caractères.',
            'password.confirmed' => 'Les mots de passe ne correspondent pas.',
        ]);

        $user = $request->user();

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
        }

        if (array_key_exists('phone', $validated)) {
            $phone = is_string($validated['phone']) ? trim($validated['phone']) : null;
            $user->phone = $phone === '' ? null : $phone;
        }

        $user->save();

        return response()->json([
            'message' => 'Votre profil a été mis à jour.',
            'data' => UserResource::make($user->fresh()),
        ]);
    }
}
