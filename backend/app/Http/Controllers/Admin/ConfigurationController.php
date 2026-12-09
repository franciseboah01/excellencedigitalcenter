<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\AuthVerificationCode;
use App\Models\Certificate;
use App\Models\ClientMessage;
use App\Models\ClientNotification;
use App\Models\CourseResourceProgress;
use App\Models\DeviceToken;
use App\Models\Formation;
use App\Models\FormationEnrollment;
use App\Models\FormationPayment;
use App\Models\Module;
use App\Models\QuizAttempt;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\SessionInvalidator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ConfigurationController extends Controller
{
    public function index(Request $request): View
    {
        $activeTab = $request->query('tab', 'contact');
        if (! in_array($activeTab, ['contact', 'paiement', 'quiz', 'certificat', 'securite', 'maintenance'], true)) {
            $activeTab = 'contact';
        }

        $clientAccounts = $activeTab === 'maintenance'
            ? User::query()
                ->where('role', User::ROLE_CLIENT)
                ->withCount(['formationEnrollments', 'serviceRequests', 'payments'])
                ->orderByDesc('created_at')
                ->limit(200)
                ->get(['id', 'name', 'email', 'is_active', 'anonymized_at', 'created_at'])
            : collect();

        $previewUser = User::query()
            ->where('role', User::ROLE_SUPER_ADMIN)
            ->orderBy('id')
            ->first() ?? $request->user();

        return view('admin.configuration.index', [
            'activeTab' => $activeTab,
            'contact' => AppSetting::contactSettings(),
            'payment' => AppSetting::paymentSettings(),
            'quiz' => AppSetting::quizSettings(),
            'certificate' => AppSetting::certificateSettings(),
            'auth' => AppSetting::authSettings(),
            'clientAccounts' => $clientAccounts,
            'previewUser' => $previewUser,
            'chariowEnv' => [
                'has_api_key' => trim((string) config('services.chariow.api_key', '')) !== '',
                'has_webhook_secret' => trim((string) config('services.chariow.webhook_secret', '')) !== '',
                'webhook_url' => route('api.webhooks.chariow'),
            ],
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
            'chariow_enabled' => ['nullable', 'boolean'],
            'chariow_flexible_url' => ['nullable', 'url:https', 'max:2048'],
            'chariow_flexible_product_id' => ['nullable', 'string', 'max:64'],
            'chariow_min_amount' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'unpaid_enrollment_expiry_days' => ['nullable', 'integer', 'min:0', 'max:365'],
        ], [
            'provider_name.required' => 'Indiquez le nom du moyen de paiement (ex. Wave).',
            'base_url.url' => 'Saisissez un lien de paiement valide commençant par https://.',
            'fee_percent.required' => 'Indiquez le taux des frais de transaction (0 pour aucun frais).',
            'chariow_flexible_url.url' => 'Le lien Chariow « Prix libre » doit commencer par https://.',
        ]);

        $currentPayment = AppSetting::paymentSettings();
        $chariowEnabled = array_key_exists('chariow_enabled', $validated) && $validated['chariow_enabled'] !== null
            ? (bool) $validated['chariow_enabled']
            : $currentPayment['chariow_enabled'];
        $chariowFlexibleUrl = array_key_exists('chariow_flexible_url', $validated)
            ? ($validated['chariow_flexible_url'] ?? null)
            : $currentPayment['chariow_flexible_url'];
        $chariowFlexibleProductId = array_key_exists('chariow_flexible_product_id', $validated)
            ? ($validated['chariow_flexible_product_id'] ?? null)
            : $currentPayment['chariow_flexible_product_id'];
        $chariowMinAmount = array_key_exists('chariow_min_amount', $validated) && $validated['chariow_min_amount'] !== null
            ? (int) $validated['chariow_min_amount']
            : $currentPayment['chariow_min_amount'];
        $unpaidExpiryDays = array_key_exists('unpaid_enrollment_expiry_days', $validated) && $validated['unpaid_enrollment_expiry_days'] !== null
            ? (int) $validated['unpaid_enrollment_expiry_days']
            : $currentPayment['unpaid_enrollment_expiry_days'];

        AppSetting::putMany([
            AppSetting::KEY_PAYMENT_PROVIDER_NAME => $validated['provider_name'],
            AppSetting::KEY_PAYMENT_BASE_URL => $validated['base_url'] ?? null,
            AppSetting::KEY_PAYMENT_FEE_PERCENT => (string) $validated['fee_percent'],
            AppSetting::KEY_PAYMENT_INSTRUCTIONS => $validated['instructions'] ?? null,
            AppSetting::KEY_PAYMENT_CHARIOW_ENABLED => $chariowEnabled ? '1' : '0',
            AppSetting::KEY_PAYMENT_CHARIOW_FLEXIBLE_URL => $chariowFlexibleUrl,
            AppSetting::KEY_PAYMENT_CHARIOW_FLEXIBLE_PRODUCT_ID => $chariowFlexibleProductId,
            AppSetting::KEY_PAYMENT_CHARIOW_MIN_AMOUNT => (string) $chariowMinAmount,
            AppSetting::KEY_PAYMENT_UNPAID_ENROLLMENT_EXPIRY_DAYS => (string) $unpaidExpiryDays,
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
            'latest_app_version' => ['nullable', 'string', 'max:20', 'regex:/^\d+\.\d+\.\d+$/'],
            'min_app_version' => ['nullable', 'string', 'max:20', 'regex:/^\d+\.\d+\.\d+$/'],
            'update_url' => ['nullable', 'url:https', 'max:255'],
        ], [
            'latest_app_version.regex' => 'Utilisez le format sémantique X.Y.Z (ex. 1.0.0).',
            'min_app_version.regex' => 'Utilisez le format sémantique X.Y.Z (ex. 1.0.0).',
            'update_url.url' => 'L’URL de mise à jour doit commencer par https://.',
        ]);

        AppSetting::putMany([
            AppSetting::KEY_AUTH_REQUIRE_EMAIL_VERIFICATION => ((bool) $validated['require_email_verification']) ? '1' : '0',
            AppSetting::KEY_MOBILE_LATEST_APP_VERSION => filled($validated['latest_app_version'] ?? null)
                ? trim((string) $validated['latest_app_version'])
                : AppSetting::authSettings()['latest_app_version'],
            AppSetting::KEY_MOBILE_MIN_APP_VERSION => filled($validated['min_app_version'] ?? null)
                ? trim((string) $validated['min_app_version'])
                : '0.8.0',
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

    public function purgeTestAccounts(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['integer', 'exists:users,id'],
            'actions' => ['required', 'array', 'min:1'],
            'actions.*' => [Rule::in([
                'delete_payments',
                'delete_enrollments',
                'delete_service_requests',
                'delete_account',
            ])],
        ], [
            'user_ids.required' => 'Sélectionnez au moins un compte client à nettoyer.',
            'actions.required' => 'Cochez au moins une action de nettoyage à exécuter.',
        ]);

        $actions = array_values(array_unique($validated['actions']));
        $deleteAccount = in_array('delete_account', $actions, true);
        $deletePayments = $deleteAccount || in_array('delete_payments', $actions, true);
        $deleteEnrollments = $deleteAccount || in_array('delete_enrollments', $actions, true);
        $deleteRequests = $deleteAccount || in_array('delete_service_requests', $actions, true);

        $targets = User::query()
            ->whereIn('id', $validated['user_ids'])
            ->where('role', User::ROLE_CLIENT)
            ->get();

        if ($targets->isEmpty()) {
            return redirect()
                ->route('admin.configuration.index', ['tab' => 'maintenance'])
                ->withErrors(['maintenance' => 'Aucun compte client valide sélectionné (les comptes administrateurs/formateurs sont protégés).']);
        }

        $stats = [
            'payments' => 0,
            'enrollments' => 0,
            'service_requests' => 0,
            'accounts' => 0,
        ];
        $targetSummaries = [];

        DB::transaction(function () use (
            $targets,
            $deletePayments,
            $deleteEnrollments,
            $deleteRequests,
            $deleteAccount,
            &$stats,
            &$targetSummaries
        ): void {
            foreach ($targets as $user) {
                $targetSummaries[] = [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ];

                if ($deletePayments) {
                    FormationPayment::query()
                        ->where('user_id', $user->id)
                        ->get()
                        ->each(function (FormationPayment $payment) use (&$stats): void {
                            $payment->delete();
                            $stats['payments']++;
                        });
                }

                if ($deleteEnrollments) {
                    $enrollmentIds = FormationEnrollment::query()
                        ->where('user_id', $user->id)
                        ->pluck('id');

                    if ($enrollmentIds->isNotEmpty()) {
                        FormationPayment::query()
                            ->whereIn('formation_enrollment_id', $enrollmentIds)
                            ->get()
                            ->each(function (FormationPayment $payment) use (&$stats): void {
                                $payment->delete();
                                $stats['payments']++;
                            });
                    }

                    CourseResourceProgress::query()->where('user_id', $user->id)->delete();
                    Certificate::query()->where('user_id', $user->id)->delete();
                    QuizAttempt::query()->where('user_id', $user->id)->delete();
                    $stats['enrollments'] += FormationEnrollment::query()->where('user_id', $user->id)->delete();
                }

                if ($deleteRequests) {
                    $requestIds = ServiceRequest::query()
                        ->where('user_id', $user->id)
                        ->pluck('id');

                    if ($requestIds->isNotEmpty()) {
                        FormationPayment::query()
                            ->whereIn('service_request_id', $requestIds)
                            ->get()
                            ->each(function (FormationPayment $payment) use (&$stats): void {
                                $payment->delete();
                                $stats['payments']++;
                            });
                    }

                    ServiceRequest::query()
                        ->where('user_id', $user->id)
                        ->get()
                        ->each(function (ServiceRequest $sr) use (&$stats): void {
                            $sr->delete();
                            $stats['service_requests']++;
                        });
                }

                if ($deleteAccount) {
                    $user->tokens()->delete();
                    SessionInvalidator::invalidateForUser($user);
                    DeviceToken::query()->where('user_id', $user->id)->delete();
                    AuthVerificationCode::query()->where('user_id', $user->id)->delete();
                    ClientNotification::query()->where('user_id', $user->id)->delete();
                    ClientMessage::query()->where('user_id', $user->id)->delete();
                    $user->delete();
                    $stats['accounts']++;
                }
            }
        });

        AuditLog::record(
            $request,
            'maintenance.accounts_purged',
            AuditLog::CATEGORY_USER,
            sprintf(
                'Nettoyage manuel (%d compte(s) traité(s)) : %d paiement(s), %d inscription(s), %d demande(s), %d compte(s) supprimé(s).',
                count($targetSummaries),
                $stats['payments'],
                $stats['enrollments'],
                $stats['service_requests'],
                $stats['accounts'],
            ),
            null,
            [
                'actions' => $actions,
                'stats' => $stats,
                'targets' => $targetSummaries,
            ],
        );

        return redirect()
            ->route('admin.configuration.index', ['tab' => 'maintenance'])
            ->with(
                'success',
                sprintf(
                    'Nettoyage terminé et journalisé : %d paiement(s), %d inscription(s), %d demande(s), %d compte(s) supprimé(s).',
                    $stats['payments'],
                    $stats['enrollments'],
                    $stats['service_requests'],
                    $stats['accounts'],
                )
            );
    }

    public function updateQuiz(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'default_duration_minutes' => ['required', 'integer', 'min:1', 'max:180'],
            'default_passing_score' => ['required', 'integer', 'min:1', 'max:100'],
            'max_attempts' => ['required', 'integer', 'min:0', 'max:100'],
            'cooldown_minutes' => ['required', 'integer', 'min:0', 'max:10080'],
            'require_course_completion' => ['nullable', 'boolean'],
            'required_course_scope' => ['nullable', Rule::in(['cours', 'all'])],
            'min_course_read_seconds' => ['nullable', 'integer', 'min:0', 'max:600'],
            'sequential_courses' => ['nullable', 'boolean'],
        ], [
            'default_duration_minutes.required' => 'Indiquez la durée par défaut en minutes.',
            'default_passing_score.required' => 'Indiquez le score minimal par défaut (%).',
            'max_attempts.required' => 'Indiquez le nombre maximal de tentatives (0 pour illimité).',
            'cooldown_minutes.required' => 'Indiquez le délai d’attente en minutes (0 pour aucun).',
            'min_course_read_seconds.min' => 'La durée minimale de lecture doit être supérieure ou égale à 0 seconde.',
            'min_course_read_seconds.max' => 'La durée minimale de lecture ne peut pas dépasser 600 secondes (10 minutes).',
        ]);

        $currentQuizSettings = AppSetting::quizSettings();

        $requireCourseCompletion = array_key_exists('require_course_completion', $validated) && $validated['require_course_completion'] !== null
            ? (bool) $validated['require_course_completion']
            : $currentQuizSettings['require_course_completion'];
        $requiredCourseScope = $validated['required_course_scope'] ?? $currentQuizSettings['required_course_scope'];
        $minCourseReadSeconds = array_key_exists('min_course_read_seconds', $validated) && $validated['min_course_read_seconds'] !== null
            ? (int) $validated['min_course_read_seconds']
            : $currentQuizSettings['min_course_read_seconds'];
        $sequentialCourses = array_key_exists('sequential_courses', $validated) && $validated['sequential_courses'] !== null
            ? (bool) $validated['sequential_courses']
            : $currentQuizSettings['sequential_courses'];

        AppSetting::putMany([
            AppSetting::KEY_QUIZ_DEFAULT_DURATION => (string) $validated['default_duration_minutes'],
            AppSetting::KEY_QUIZ_DEFAULT_PASSING_SCORE => (string) $validated['default_passing_score'],
            AppSetting::KEY_QUIZ_MAX_ATTEMPTS => (string) $validated['max_attempts'],
            AppSetting::KEY_QUIZ_COOLDOWN_MINUTES => (string) $validated['cooldown_minutes'],
            AppSetting::KEY_QUIZ_REQUIRE_COURSE_COMPLETION => $requireCourseCompletion ? '1' : '0',
            AppSetting::KEY_QUIZ_REQUIRED_COURSE_SCOPE => $requiredCourseScope,
            AppSetting::KEY_QUIZ_MIN_COURSE_READ_SECONDS => (string) $minCourseReadSeconds,
            AppSetting::KEY_QUIZ_SEQUENTIAL_COURSES => $sequentialCourses ? '1' : '0',
        ]);

        AuditLog::record(
            $request,
            'config.quiz_updated',
            AuditLog::CATEGORY_CONFIG,
            "Mise à jour de la configuration des quiz (seuil {$validated['default_passing_score']}%, durée {$validated['default_duration_minutes']} min, lecture cours {$minCourseReadSeconds}s).",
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
            'background_image' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'remove_background_image' => ['nullable', 'boolean'],
        ], [
            'code_prefix.required' => 'Indiquez le préfixe des codes certificats.',
            'code_prefix.regex' => 'Le préfixe ne doit contenir que des lettres, chiffres ou tirets.',
            'organization_name.required' => 'Le nom de l’organisme est obligatoire.',
            'title.required' => 'Le titre du certificat est obligatoire.',
            'signatory_name.required' => 'Le nom du signataire est obligatoire.',
            'background_image.image' => 'Le modèle vierge doit être une image valide (PNG, JPG ou WebP).',
            'background_image.mimes' => 'Formats acceptés pour le modèle vierge : PNG, JPG, JPEG ou WebP.',
            'background_image.max' => 'L’image du modèle vierge ne doit pas dépasser 5 Mo.',
        ]);

        $currentBackgroundPath = AppSetting::certificateSettings()['background_path'];
        $nextBackgroundPath = $currentBackgroundPath;

        if ($request->boolean('remove_background_image')) {
            if ($currentBackgroundPath !== null) {
                Storage::disk('public')->delete($currentBackgroundPath);
            }
            $nextBackgroundPath = null;
        }

        if ($request->hasFile('background_image')) {
            if ($currentBackgroundPath !== null) {
                Storage::disk('public')->delete($currentBackgroundPath);
            }
            $nextBackgroundPath = $request->file('background_image')->store('certificates', 'public');
        }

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
            AppSetting::KEY_CERT_BACKGROUND_PATH => $nextBackgroundPath,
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

    public function previewCertificate(Request $request): View
    {
        $settings = AppSetting::certificateSettings();
        $superAdmin = User::query()
            ->where('role', User::ROLE_SUPER_ADMIN)
            ->orderBy('id')
            ->first() ?? $request->user();

        $sampleModule = new Module(['name' => 'Bureautique']);
        $sampleFormation = new Formation([
            'title' => 'Bureautique — Niveau Débutant (Word, Excel et PowerPoint)',
        ]);
        $sampleFormation->setRelation('module', $sampleModule);

        $sampleAttempt = new QuizAttempt(['score' => 85]);

        $sampleCertificate = new Certificate([
            'certificate_code' => $settings['code_prefix'].'-'.date('Y').'-APERCU',
            'issued_at' => now(),
        ]);
        $sampleCertificate->setRelation('user', $superAdmin);
        $sampleCertificate->setRelation('formation', $sampleFormation);
        $sampleCertificate->setRelation('quizAttempt', $sampleAttempt);

        return view('certificates.show', [
            'certificate' => $sampleCertificate,
            'settings' => $settings,
            'verifyUrl' => url('/'),
            'displayScore' => 85,
            'isPreview' => true,
        ]);
    }
}
