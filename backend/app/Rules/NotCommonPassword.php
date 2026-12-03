<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

/**
 * Vérifie localement (sans appel réseau) qu'un mot de passe ne figure pas
 * dans la liste des mots de passe les plus courants.
 */
class NotCommonPassword implements ValidationRule
{
    /**
     * @var array<string, true>|null
     */
    private static ?array $cachedList = null;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            return;
        }

        $normalized = Str::lower(trim($value));
        $list = self::commonPasswords();

        if (isset($list[$normalized])) {
            $fail('Ce mot de passe est trop courant. Choisissez un mot de passe plus sûr.');
        }
    }

    /**
     * @return array<string, true>
     */
    private static function commonPasswords(): array
    {
        if (self::$cachedList !== null) {
            return self::$cachedList;
        }

        $path = resource_path('security/common-passwords.txt');
        if (! is_file($path)) {
            self::$cachedList = [];

            return self::$cachedList;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        $map = [];
        foreach ($lines as $line) {
            $trimmed = Str::lower(trim($line));
            if ($trimmed !== '' && ! str_starts_with($trimmed, '#')) {
                $map[$trimmed] = true;
            }
        }

        self::$cachedList = $map;

        return self::$cachedList;
    }
}
