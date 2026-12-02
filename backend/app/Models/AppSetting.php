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

    public const KEY_QUIZ_DEFAULT_DURATION = 'quiz_default_duration_minutes';

    public const KEY_QUIZ_DEFAULT_PASSING_SCORE = 'quiz_default_passing_score';

    public const KEY_QUIZ_MAX_ATTEMPTS = 'quiz_max_attempts';

    public const KEY_QUIZ_COOLDOWN_MINUTES = 'quiz_cooldown_minutes';

    public const KEY_CERT_CODE_PREFIX = 'certificate_code_prefix';

    public const KEY_CERT_ORG_NAME = 'certificate_organization_name';

    public const KEY_CERT_TAGLINE = 'certificate_tagline';

    public const KEY_CERT_TITLE = 'certificate_title';

    public const KEY_CERT_EYEBROW = 'certificate_eyebrow';

    public const KEY_CERT_SIGNATORY_NAME = 'certificate_signatory_name';

    public const KEY_CERT_SIGNATORY_ROLE = 'certificate_signatory_role';

    public const KEY_CERT_CITY = 'certificate_city';

    public const KEY_CERT_AUTO_ISSUE = 'certificate_auto_issue';

    public const KEY_CERT_SHOW_SCORE = 'certificate_show_score';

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
     * @return array{default_duration_minutes: int, default_passing_score: int, max_attempts: int, cooldown_minutes: int}
     */
    public static function quizSettings(): array
    {
        $rows = self::query()
            ->whereIn('key', [
                self::KEY_QUIZ_DEFAULT_DURATION,
                self::KEY_QUIZ_DEFAULT_PASSING_SCORE,
                self::KEY_QUIZ_MAX_ATTEMPTS,
                self::KEY_QUIZ_COOLDOWN_MINUTES,
            ])
            ->pluck('value', 'key');

        return [
            'default_duration_minutes' => self::intSetting($rows->get(self::KEY_QUIZ_DEFAULT_DURATION), 15, 1, 180),
            'default_passing_score' => self::intSetting($rows->get(self::KEY_QUIZ_DEFAULT_PASSING_SCORE), 70, 1, 100),
            'max_attempts' => self::intSetting($rows->get(self::KEY_QUIZ_MAX_ATTEMPTS), 0, 0, 100),
            'cooldown_minutes' => self::intSetting($rows->get(self::KEY_QUIZ_COOLDOWN_MINUTES), 0, 0, 10080),
        ];
    }

    /**
     * @return array{
     *     code_prefix: string,
     *     organization_name: string,
     *     tagline: string,
     *     title: string,
     *     eyebrow: string,
     *     signatory_name: string,
     *     signatory_role: ?string,
     *     city: ?string,
     *     auto_issue: bool,
     *     show_score: bool
     * }
     */
    public static function certificateSettings(): array
    {
        $rows = self::query()
            ->whereIn('key', [
                self::KEY_CERT_CODE_PREFIX,
                self::KEY_CERT_ORG_NAME,
                self::KEY_CERT_TAGLINE,
                self::KEY_CERT_TITLE,
                self::KEY_CERT_EYEBROW,
                self::KEY_CERT_SIGNATORY_NAME,
                self::KEY_CERT_SIGNATORY_ROLE,
                self::KEY_CERT_CITY,
                self::KEY_CERT_AUTO_ISSUE,
                self::KEY_CERT_SHOW_SCORE,
            ])
            ->pluck('value', 'key');

        return [
            'code_prefix' => self::normalizeValue($rows->get(self::KEY_CERT_CODE_PREFIX)) ?? 'EDC',
            'organization_name' => self::normalizeValue($rows->get(self::KEY_CERT_ORG_NAME)) ?? 'Excellence Digital Center',
            'tagline' => self::normalizeValue($rows->get(self::KEY_CERT_TAGLINE)) ?? 'Former • Créer • Réussir',
            'title' => self::normalizeValue($rows->get(self::KEY_CERT_TITLE)) ?? 'Certificat de Formation',
            'eyebrow' => self::normalizeValue($rows->get(self::KEY_CERT_EYEBROW)) ?? 'Attestation officielle de réussite',
            'signatory_name' => self::normalizeValue($rows->get(self::KEY_CERT_SIGNATORY_NAME)) ?? 'Direction · Excellence Digital Center',
            'signatory_role' => self::normalizeValue($rows->get(self::KEY_CERT_SIGNATORY_ROLE)),
            'city' => self::normalizeValue($rows->get(self::KEY_CERT_CITY)),
            'auto_issue' => self::boolSetting($rows->get(self::KEY_CERT_AUTO_ISSUE), true),
            'show_score' => self::boolSetting($rows->get(self::KEY_CERT_SHOW_SCORE), true),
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

    private static function intSetting(mixed $value, int $default, int $min, int $max): int
    {
        if (! is_numeric($value)) {
            return $default;
        }

        return max($min, min($max, (int) $value));
    }

    private static function boolSetting(mixed $value, bool $default): bool
    {
        if ($value === null || $value === '') {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
