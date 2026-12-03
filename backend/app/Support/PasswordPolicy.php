<?php

namespace App\Support;

use App\Rules\NotCommonPassword;
use Illuminate\Validation\Rules\Password;

class PasswordPolicy
{
    /**
     * Règles pour les comptes administrateurs et formateurs :
     * minimum 12 caractères, majuscule, minuscule, chiffre et symbole.
     *
     * @return list<mixed>
     */
    public static function admin(): array
    {
        return [
            'string',
            Password::min(12)->mixedCase()->numbers()->symbols(),
            new NotCommonPassword,
        ];
    }

    /**
     * Règles pour les comptes clients :
     * minimum 8 caractères + vérification locale contre la liste de mots de passe courants.
     *
     * @return list<mixed>
     */
    public static function client(): array
    {
        return [
            'string',
            Password::min(8),
            new NotCommonPassword,
        ];
    }
}
