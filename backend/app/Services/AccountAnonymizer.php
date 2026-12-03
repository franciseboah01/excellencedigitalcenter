<?php

namespace App\Services;

use App\Models\AuthVerificationCode;
use App\Models\ClientMessage;
use App\Models\ClientNotification;
use App\Models\DeviceToken;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\SessionInvalidator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Anonymise un compte utilisateur tout en conservant les lignes financières
 * et d'inscription nécessaires à la comptabilité, sans donnée personnelle.
 */
class AccountAnonymizer
{
    public function anonymize(User $user): void
    {
        DB::transaction(function () use ($user): void {
            // 1. Supprimer tous les jetons, sessions web, device tokens, OTP, notifications et messages.
            $user->tokens()->delete();
            SessionInvalidator::invalidateForUser($user);
            DeviceToken::query()->where('user_id', $user->id)->delete();
            AuthVerificationCode::query()->where('user_id', $user->id)->delete();
            ClientNotification::query()->where('user_id', $user->id)->delete();
            ClientMessage::query()->where('user_id', $user->id)->delete();

            // 2. Supprimer les pièces jointes personnelles des demandes de services (en conservant la ligne métier).
            ServiceRequest::query()
                ->where('user_id', $user->id)
                ->whereNotNull('attachment_path')
                ->get()
                ->each(function (ServiceRequest $sr): void {
                    if (is_string($sr->attachment_path) && $sr->attachment_path !== '') {
                        Storage::disk('local')->delete($sr->attachment_path);
                        Storage::disk('public')->delete($sr->attachment_path);
                    }
                    $sr->forceFill([
                        'attachment_path' => null,
                        'attachment_name' => null,
                    ])->save();
                });

            // 3. Remplacer les données personnelles par des valeurs anonymes non réversibles.
            $uniqueSuffix = $user->id.'-'.Str::lower(Str::random(12));
            $user->forceFill([
                'name' => 'Utilisateur supprimé',
                'email' => "deleted-{$uniqueSuffix}@anonymized.edc.local",
                'phone' => null,
                'password' => Str::random(40),
                'remember_token' => null,
                'is_active' => false,
                'two_factor_secret' => null,
                'two_factor_confirmed_at' => null,
                'two_factor_recovery_codes' => null,
                'anonymized_at' => now(),
            ])->save();
        });
    }
}
