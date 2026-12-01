<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'value'])]
class AppSetting extends Model
{
    public const KEY_CONTACT_WHATSAPP = 'contact_whatsapp';

    public const KEY_CONTACT_PHONE = 'contact_phone';

    public const KEY_CONTACT_EMAIL = 'contact_email';

    public const KEY_CONTACT_ADDRESS = 'contact_address';

    /**
     * @return array{whatsapp: ?string, phone: ?string, email: ?string, address: ?string}
     */
    public static function contactSettings(): array
    {
        $rows = self::query()
            ->whereIn('key', [
                self::KEY_CONTACT_WHATSAPP,
                self::KEY_CONTACT_PHONE,
                self::KEY_CONTACT_EMAIL,
                self::KEY_CONTACT_ADDRESS,
            ])
            ->pluck('value', 'key');

        return [
            'whatsapp' => self::normalizeValue($rows->get(self::KEY_CONTACT_WHATSAPP)),
            'phone' => self::normalizeValue($rows->get(self::KEY_CONTACT_PHONE)),
            'email' => self::normalizeValue($rows->get(self::KEY_CONTACT_EMAIL)),
            'address' => self::normalizeValue($rows->get(self::KEY_CONTACT_ADDRESS)),
        ];
    }

    /**
     * @param  array<string, ?string>  $values
     */
    public static function putMany(array $values): void
    {
        foreach ($values as $key => $value) {
            self::query()->updateOrCreate(
                ['key' => $key],
                ['value' => self::normalizeValue($value)],
            );
        }
    }

    private static function normalizeValue(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
