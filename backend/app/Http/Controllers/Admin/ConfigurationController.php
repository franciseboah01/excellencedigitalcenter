<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ConfigurationController extends Controller
{
    public function index(Request $request): View
    {
        $activeTab = $request->query('tab', 'contact');
        if (! in_array($activeTab, ['contact', 'paiement', 'quiz', 'certificat', 'securite'], true)) {
            $activeTab = 'contact';
        }

        return view('admin.configuration.index', [
            'activeTab' => $activeTab,
            'contact' => AppSetting::contactSettings(),
            'payment' => AppSetting::paymentSettings(),
            'quiz' => AppSetting::quizSettings(),
            'certificate' => AppSetting::certificateSettings(),
            'auth' => AppSetting::authSettings(),
        ]);
    }

    public function updateContact(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'whatsapp' => ['nullable', 'string', 'max:40'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'string', 'email:rfc', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
        ], [
            'whatsapp.max' => 'Le numéro WhatsApp ne peut pas dépasser 40 caractères.',
            'phone.max' => 'Le numéro de téléphone ne peut pas dépasser 40 caractères.',
            'email.email' => 'Saisissez une adresse e-mail de contact valide.',
            'address.max' => 'L’adresse ne peut pas dépasser 255 caractères.',
        ]);

        AppSetting::putMany([
            AppSetting::KEY_CONTACT_WHATSAPP => $validated['whatsapp'] ?? null,
            AppSetting::KEY_CONTACT_PHONE => $validated['phone'] ?? null,
            AppSetting::KEY_CONTACT_EMAIL => $validated['email'] ?? null,
            AppSetting::KEY_CONTACT_ADDRESS => $validated['address'] ?? null,
        ]);

        AuditLog::record(
            $request,
            'config.contact_updated',
            AuditLog::CATEGORY_CONFIG,
            'Mise à jour des coordonnées de contact EDC.',
        );

        return redirect()
            ->route('admin.configuration.index', ['tab' => 'contact'])
            ->with('success', 'Les informations de contact ont été enregistrées.');
    }

    public function updatePayment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'provider_name' => ['required', 'string', 'max:60'],
            'base_url' => ['nullable', 'url:http,https', 'max:2048'],
            'fee_percent' => ['required', 'numeric', 'min:0', 'max:50'],
            'instructions' => ['nullable', 'string', 'max:1000'],
        ], [
            'provider_name.required' => 'Indiquez le nom du moyen de paiement (ex. Wave).',
            'base_url.url' => 'Saisissez un lien de paiement valide commençant par https://.',
            'fee_percent.required' => 'Indiquez le taux des frais de transaction (0 pour aucun frais).',
        ]);

        AppSetting::putMany([
            AppSetting::KEY_PAYMENT_PROVIDER_NAME => $validated['provider_name'],
            AppSetting::KEY_PAYMENT_BASE_URL => $validated['base_url'] ?? null,
            AppSetting::KEY_PAYMENT_FEE_PERCENT => (string) $validated['fee_percent'],
            AppSetting::KEY_PAYMENT_INSTRUCTIONS => $validated['instructions'] ?? null,
        ]);

        AuditLog::record(
            $request,
            'config.payment_updated',
            AuditLog::CATEGORY_CONFIG,
            "Mise à jour de la configuration paiement ({$validated['provider_name']}, frais {$validated['fee_percent']}%).",
        );

        return redirect()
            ->route('admin.configuration.index', ['tab' => 'paiement'])
            ->with('success', 'Les paramètres de paiement ont été enregistrés.');
    }

    public function updateSecurity(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'require_email_verification' => ['required', 'boolean'],
            'min_app_version' => ['nullable', 'string', 'max:20', 'regex:/^\d+\.\d+\.\d+$/'],
            'update_url' => ['nullable', 'url:https', 'max:255'],
        ], [
            'min_app_version.regex' => 'Utilisez le format sémantique X.Y.Z (ex. 1.0.0).',
            'update_url.url' => 'L’URL de mise à jour doit commencer par https://.',
        ]);

        AppSetting::putMany([
            AppSetting::KEY_AUTH_REQUIRE_EMAIL_VERIFICATION => ((bool) $validated['require_email_verification']) ? '1' : '0',
            AppSetting::KEY_MOBILE_MIN_APP_VERSION => filled($validated['min_app_version'] ?? null)
                ? trim((string) $validated['min_app_version'])
                : '1.0.0',
            AppSetting::KEY_MOBILE_UPDATE_URL => filled($validated['update_url'] ?? null)
                ? trim((string) $validated['update_url'])
                : rtrim((string) config('app.url', 'https://excellencedc.alwaysdata.net'), '/').'/telecharger',
        ]);

        AuditLog::record(
            $request,
            'config.security_updated',
            AuditLog::CATEGORY_CONFIG,
            'Modification du mode d’inscription : '.(((bool) $validated['require_email_verification']) ? 'avec code e-mail' : 'sans code (automatique)').'.',
        );

        return redirect()
            ->route('admin.configuration.index', ['tab' => 'securite'])
            ->with('success', 'Les paramètres d’inscription ont été enregistrés.');
    }

    public function updateQuiz(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'default_duration_minutes' => ['required', 'integer', 'min:1', 'max:180'],
            'default_passing_score' => ['required', 'integer', 'min:1', 'max:100'],
            'max_attempts' => ['required', 'integer', 'min:0', 'max:100'],
            'cooldown_minutes' => ['required', 'integer', 'min:0', 'max:10080'],
        ], [
            'default_duration_minutes.required' => 'Indiquez la durée par défaut en minutes.',
            'default_passing_score.required' => 'Indiquez le score minimal par défaut (%).',
            'max_attempts.required' => 'Indiquez le nombre maximal de tentatives (0 pour illimité).',
            'cooldown_minutes.required' => 'Indiquez le délai d’attente en minutes (0 pour aucun).',
        ]);

        AppSetting::putMany([
            AppSetting::KEY_QUIZ_DEFAULT_DURATION => (string) $validated['default_duration_minutes'],
            AppSetting::KEY_QUIZ_DEFAULT_PASSING_SCORE => (string) $validated['default_passing_score'],
            AppSetting::KEY_QUIZ_MAX_ATTEMPTS => (string) $validated['max_attempts'],
            AppSetting::KEY_QUIZ_COOLDOWN_MINUTES => (string) $validated['cooldown_minutes'],
        ]);

        AuditLog::record(
            $request,
            'config.quiz_updated',
            AuditLog::CATEGORY_CONFIG,
            "Mise à jour de la configuration des quiz (seuil {$validated['default_passing_score']}%, durée {$validated['default_duration_minutes']} min).",
        );

        return redirect()
            ->route('admin.configuration.index', ['tab' => 'quiz'])
            ->with('success', 'Les paramètres des quiz ont été enregistrés.');
    }

    public function updateCertificate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code_prefix' => ['required', 'string', 'max:16', 'regex:/^[A-Za-z0-9-]+$/'],
            'organization_name' => ['required', 'string', 'max:150'],
            'tagline' => ['required', 'string', 'max:150'],
            'title' => ['required', 'string', 'max:150'],
            'eyebrow' => ['required', 'string', 'max:150'],
            'signatory_name' => ['required', 'string', 'max:150'],
            'signatory_role' => ['nullable', 'string', 'max:150'],
            'city' => ['nullable', 'string', 'max:150'],
            'auto_issue' => ['required', 'boolean'],
            'show_score' => ['required', 'boolean'],
        ], [
            'code_prefix.required' => 'Indiquez le préfixe des codes certificats.',
            'code_prefix.regex' => 'Le préfixe ne doit contenir que des lettres, chiffres ou tirets.',
            'organization_name.required' => 'Le nom de l’organisme est obligatoire.',
            'title.required' => 'Le titre du certificat est obligatoire.',
            'signatory_name.required' => 'Le nom du signataire est obligatoire.',
        ]);

        AppSetting::putMany([
            AppSetting::KEY_CERT_CODE_PREFIX => Str::upper(trim($validated['code_prefix'])),
            AppSetting::KEY_CERT_ORG_NAME => $validated['organization_name'],
            AppSetting::KEY_CERT_TAGLINE => $validated['tagline'],
            AppSetting::KEY_CERT_TITLE => $validated['title'],
            AppSetting::KEY_CERT_EYEBROW => $validated['eyebrow'],
            AppSetting::KEY_CERT_SIGNATORY_NAME => $validated['signatory_name'],
            AppSetting::KEY_CERT_SIGNATORY_ROLE => $validated['signatory_role'] ?? null,
            AppSetting::KEY_CERT_CITY => $validated['city'] ?? null,
            AppSetting::KEY_CERT_AUTO_ISSUE => $validated['auto_issue'] ? '1' : '0',
            AppSetting::KEY_CERT_SHOW_SCORE => $validated['show_score'] ? '1' : '0',
        ]);

        AuditLog::record(
            $request,
            'config.certificate_updated',
            AuditLog::CATEGORY_CONFIG,
            'Mise à jour de la configuration des certificats.',
        );

        return redirect()
            ->route('admin.configuration.index', ['tab' => 'certificat'])
            ->with('success', 'Les paramètres des certificats ont été enregistrés.');
    }
}
