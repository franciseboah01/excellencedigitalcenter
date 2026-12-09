<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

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

    public const KEY_QUIZ_REQUIRE_COURSE_COMPLETION = 'quiz_require_course_completion';

    public const KEY_QUIZ_REQUIRED_COURSE_SCOPE = 'quiz_required_course_scope';

    public const KEY_QUIZ_MIN_COURSE_READ_SECONDS = 'quiz_min_course_read_seconds';

    public const KEY_QUIZ_SEQUENTIAL_COURSES = 'quiz_sequential_courses';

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

    public const KEY_CERT_BACKGROUND_PATH = 'certificate_background_path';

    public const KEY_PAYMENT_PROVIDER_NAME = 'payment_provider_name';

    public const KEY_PAYMENT_BASE_URL = 'payment_base_url';

    public const KEY_PAYMENT_FEE_PERCENT = 'payment_fee_percent';

    public const KEY_PAYMENT_INSTRUCTIONS = 'payment_instructions';

    public const KEY_PAYMENT_CHARIOW_ENABLED = 'payment_chariow_enabled';

    public const KEY_PAYMENT_CHARIOW_FLEXIBLE_URL = 'payment_chariow_flexible_url';

    public const KEY_PAYMENT_CHARIOW_FLEXIBLE_PRODUCT_ID = 'payment_chariow_flexible_product_id';

    public const KEY_PAYMENT_CHARIOW_MIN_AMOUNT = 'payment_chariow_min_amount';

    public const KEY_PAYMENT_UNPAID_ENROLLMENT_EXPIRY_DAYS = 'payment_unpaid_enrollment_expiry_days';

    public const KEY_AUTH_REQUIRE_EMAIL_VERIFICATION = 'auth_require_email_verification';

    public const KEY_MOBILE_MIN_APP_VERSION = 'mobile_min_app_version';

    public const KEY_MOBILE_LATEST_APP_VERSION = 'mobile_latest_app_version';

    public const KEY_MOBILE_UPDATE_URL = 'mobile_update_url';

    /**
     * @return array{require_email_verification: bool, min_app_version: string, latest_app_version: string, update_url: string}
     */
    public static function authSettings(): array
    {
        $rows = self::query()
            ->whereIn('key', [
                self::KEY_AUTH_REQUIRE_EMAIL_VERIFICATION,
                self::KEY_MOBILE_MIN_APP_VERSION,
                self::KEY_MOBILE_LATEST_APP_VERSION,
                self::KEY_MOBILE_UPDATE_URL,
            ])
            ->pluck('value', 'key');

        $raw = $rows->get(self::KEY_AUTH_REQUIRE_EMAIL_VERIFICATION);
        $minVersion = self::normalizeValue($rows->get(self::KEY_MOBILE_MIN_APP_VERSION)) ?? '0.8.0';
        $latestVersion = self::normalizeValue($rows->get(self::KEY_MOBILE_LATEST_APP_VERSION)) ?? $minVersion;

        return [
            'require_email_verification' => $raw === null
                ? true
                : filter_var($raw, FILTER_VALIDATE_BOOL),
            'min_app_version' => $minVersion,
            'latest_app_version' => $latestVersion,
            'update_url' => self::normalizeValue($rows->get(self::KEY_MOBILE_UPDATE_URL))
                ?? rtrim((string) config('app.url', 'https://excellencedc.alwaysdata.net'), '/').'/telecharger',
        ];
    }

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
     * @return array{
     *     default_duration_minutes: int,
     *     default_passing_score: int,
     *     max_attempts: int,
     *     cooldown_minutes: int,
     *     require_course_completion: bool,
     *     required_course_scope: string,
     *     min_course_read_seconds: int,
     *     sequential_courses: bool
     * }
     */
    public static function quizSettings(): array
    {
        $rows = self::query()
            ->whereIn('key', [
                self::KEY_QUIZ_DEFAULT_DURATION,
                self::KEY_QUIZ_DEFAULT_PASSING_SCORE,
                self::KEY_QUIZ_MAX_ATTEMPTS,
                self::KEY_QUIZ_COOLDOWN_MINUTES,
                self::KEY_QUIZ_REQUIRE_COURSE_COMPLETION,
                self::KEY_QUIZ_REQUIRED_COURSE_SCOPE,
                self::KEY_QUIZ_MIN_COURSE_READ_SECONDS,
                self::KEY_QUIZ_SEQUENTIAL_COURSES,
            ])
            ->pluck('value', 'key');

        $scope = self::normalizeValue($rows->get(self::KEY_QUIZ_REQUIRED_COURSE_SCOPE));

        return [
            'default_duration_minutes' => self::intSetting($rows->get(self::KEY_QUIZ_DEFAULT_DURATION), 15, 1, 180),
            'default_passing_score' => self::intSetting($rows->get(self::KEY_QUIZ_DEFAULT_PASSING_SCORE), 70, 1, 100),
            'max_attempts' => self::intSetting($rows->get(self::KEY_QUIZ_MAX_ATTEMPTS), 0, 0, 100),
            'cooldown_minutes' => self::intSetting($rows->get(self::KEY_QUIZ_COOLDOWN_MINUTES), 0, 0, 10080),
            'require_course_completion' => self::boolSetting($rows->get(self::KEY_QUIZ_REQUIRE_COURSE_COMPLETION), true),
            'required_course_scope' => $scope === 'all' ? 'all' : 'cours',
            'min_course_read_seconds' => self::intSetting($rows->get(self::KEY_QUIZ_MIN_COURSE_READ_SECONDS), 180, 0, 600),
            'sequential_courses' => self::boolSetting($rows->get(self::KEY_QUIZ_SEQUENTIAL_COURSES), true),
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
                self::KEY_CERT_BACKGROUND_PATH,
            ])
            ->pluck('value', 'key');

        $backgroundPath = self::normalizeValue($rows->get(self::KEY_CERT_BACKGROUND_PATH));
        $backgroundUrl = ($backgroundPath !== null && Storage::disk('public')->exists($backgroundPath))
            ? Storage::disk('public')->url($backgroundPath)
            : asset('images/certificate-bg.png');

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
            'background_path' => $backgroundPath,
            'background_url' => $backgroundUrl,
        ];
    }

    /**
     * @return array{
     *     provider_name: string,
     *     base_url: ?string,
     *     fee_percent: float,
     *     instructions: ?string,
     *     chariow_enabled: bool,
     *     chariow_flexible_url: ?string,
     *     chariow_flexible_product_id: ?string
     * }
     */
    public static function paymentSettings(): array
    {
        $rows = self::query()
            ->whereIn('key', [
                self::KEY_PAYMENT_PROVIDER_NAME,
                self::KEY_PAYMENT_BASE_URL,
                self::KEY_PAYMENT_FEE_PERCENT,
                self::KEY_PAYMENT_INSTRUCTIONS,
                self::KEY_PAYMENT_CHARIOW_ENABLED,
                self::KEY_PAYMENT_CHARIOW_FLEXIBLE_URL,
                self::KEY_PAYMENT_CHARIOW_FLEXIBLE_PRODUCT_ID,
                self::KEY_PAYMENT_CHARIOW_MIN_AMOUNT,
                self::KEY_PAYMENT_UNPAID_ENROLLMENT_EXPIRY_DAYS,
            ])
            ->pluck('value', 'key');

        $rawFee = $rows->get(self::KEY_PAYMENT_FEE_PERCENT);
        $feePercent = is_numeric($rawFee) ? max(0.0, min(50.0, (float) $rawFee)) : 0.0;
        $chariowFlexibleUrl = self::normalizeValue($rows->get(self::KEY_PAYMENT_CHARIOW_FLEXIBLE_URL));
        $chariowToggle = self::boolSetting(
            $rows->get(self::KEY_PAYMENT_CHARIOW_ENABLED),
            (bool) config('services.chariow.enabled', false),
        );
        $hasChariowChannel = trim((string) config('services.chariow.api_key', '')) !== '' || $chariowFlexibleUrl !== null;

        return [
            'provider_name' => self::normalizeValue($rows->get(self::KEY_PAYMENT_PROVIDER_NAME)) ?? 'Wave',
            'base_url' => self::normalizeValue($rows->get(self::KEY_PAYMENT_BASE_URL)),
            'fee_percent' => $feePercent,
            'instructions' => self::normalizeValue($rows->get(self::KEY_PAYMENT_INSTRUCTIONS)),
            'chariow_enabled' => $chariowToggle && $hasChariowChannel,
            'chariow_flexible_url' => $chariowFlexibleUrl,
            'chariow_flexible_product_id' => self::normalizeValue($rows->get(self::KEY_PAYMENT_CHARIOW_FLEXIBLE_PRODUCT_ID)),
            'chariow_min_amount' => self::intSetting($rows->get(self::KEY_PAYMENT_CHARIOW_MIN_AMOUNT), 5000, 0, 1000000),
            'unpaid_enrollment_expiry_days' => self::intSetting($rows->get(self::KEY_PAYMENT_UNPAID_ENROLLMENT_EXPIRY_DAYS), 3, 0, 365),
        ];
    }

    /**
     * Calcule les frais et le total à payer, arrondi au multiple de 5 FCFA supérieur (sans décimale).
     *
     * @return array{net_amount: int, fee_amount: int, total_amount: int}
     */
    public static function calculatePaymentAmounts(int $netAmount, float $feePercent): array
    {
        if ($netAmount <= 0) {
            return ['net_amount' => 0, 'fee_amount' => 0, 'total_amount' => 0];
        }

        if ($feePercent <= 0) {
            $rounded = (int) (ceil($netAmount / 5) * 5);

            return [
                'net_amount' => $netAmount,
                'fee_amount' => $rounded - $netAmount,
                'total_amount' => $rounded,
            ];
        }

        $rawTotal = $netAmount * (1 + ($feePercent / 100));
        $totalAmount = (int) (ceil(($rawTotal - 0.000001) / 5) * 5);
        $feeAmount = max(0, $totalAmount - $netAmount);

        return [
            'net_amount' => $netAmount,
            'fee_amount' => $feeAmount,
            'total_amount' => $totalAmount,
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
