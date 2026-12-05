<?php

namespace App\Support;

use App\Rules\NotCommonPassword;
use Illuminate\Validation\Rules\Password;

class PasswordPolicy
{
    /**
     * Règles pour les comptes administrateurs et formateurs :
     * minimum 8 caractères avec au moins une majuscule et une minuscule.
     *
     * @return list<mixed>
     */
    public static function admin(): array
    {
        return [
            'string',
            Password::min(8)->mixedCase(),
            new NotCommonPassword,
        ];
    }

    /**
     * Règles pour les comptes clients :
     * minimum 8 caractères avec au moins une majuscule et une minuscule.
     *
     * @return list<mixed>
     */
    public static function client(): array
    {
        return [
            'string',
            Password::min(8)->mixedCase(),
            new NotCommonPassword,
        ];
    }
}
