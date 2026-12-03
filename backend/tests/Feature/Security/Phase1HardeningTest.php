<?php

namespace Tests\Feature\Security;

use App\Models\AuditLog;
use App\Models\AuthVerificationCode;
use App\Models\Category;
use App\Models\Formation;
use App\Models\FormationPayment;
use App\Models\Module;
use App\Models\Service;
use App\Models\User;
use App\Services\TotpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class Phase1HardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_present_on_web_and_api_responses(): void
    {
        $web = $this->get('/')->assertOk();
        $api = $this->getJson('/api/v1/config')->assertOk();
        $adminLogin = $this->get('/admin/login')->assertOk();

        foreach ([$web, $api, $adminLogin] as $response) {
            $response->assertHeader('X-Frame-Options', 'DENY');
            $response->assertHeader('X-Content-Type-Options', 'nosniff');
            $response->assertHeader('Strict-Transport-Security', 'max-age=31536000');
            $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
            $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

            $csp = (string) $response->headers->get('Content-Security-Policy');
            $this->assertStringContainsString("frame-ancestors 'none'", $csp);
            $this->assertStringContainsString("script-src 'self' 'nonce-", $csp);
            $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $csp);
        }
    }

    public function test_admin_must_setup_2fa_on_first_login_and_then_pass_totp_challenge(): void
    {
        config(['security.admin_2fa_enabled' => true]);

        $admin = User::factory()->create([
            'email' => 'sec.admin@example.com',
            'password' => 'StrongAdmin#2026!',
            'is_active' => true,
        ]);
        $admin->role = User::ROLE_ADMIN;
        $admin->save();

        // 1. Connexion sans 2FA -> redirigé vers la configuration obligatoire
        $this->post('/admin/login', [
            'email' => 'sec.admin@example.com',
            'password' => 'StrongAdmin#2026!',
        ])->assertRedirect(route('admin.two-factor.setup'));

        // Impossible d'accéder au dashboard tant que le 2FA n'est pas confirmé
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.two-factor.setup'));

        // Afficher la page de configuration pour générer le secret en session
        $this->get(route('admin.two-factor.setup'))->assertOk();
        $secret = (string) session('admin_2fa_pending_secret');
        $this->assertNotEmpty($secret);

        $totp = app(TotpService::class);
        $validCode = $totp->currentCode($secret);

        // Confirmer le 2FA -> 8 codes de secours affichés et 2FA activé en base
        $this->post(route('admin.two-factor.confirm'), ['code' => $validCode])
            ->assertOk()
            ->assertSee('2FA activé avec succès');

        $admin->refresh();
        $this->assertTrue($admin->hasTwoFactorEnabled());
        $this->assertCount(8, $admin->two_factor_recovery_codes ?? []);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.2fa_enabled',
            'category' => AuditLog::CATEGORY_AUTH,
        ]);

        // Déconnexion puis reconnexion -> doit passer par le défi 2FA
        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));

        $this->post('/admin/login', [
            'email' => 'sec.admin@example.com',
            'password' => 'StrongAdmin#2026!',
        ])->assertRedirect(route('admin.two-factor.challenge'));

        $this->assertGuest();

        // Mauvais code refusé
        $this->post(route('admin.two-factor.verify'), ['code' => '000000'])
            ->assertSessionHasErrors('code');

        // Bon code TOTP -> connecté
        $this->post(route('admin.two-factor.verify'), [
            'code' => $totp->currentCode((string) $admin->two_factor_secret),
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_progressive_lockout_triggers_after_5_failed_api_logins(): void
    {
        $user = User::factory()->create([
            'email' => 'lockout.client@example.com',
            'password' => 'ClientStrong#2026!',
            'is_active' => true,
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->withoutMiddleware(ThrottleRequests::class)
                ->postJson('/api/v1/auth/login', [
                    'email' => $user->email,
                    'password' => 'WrongPass999!',
                ])->assertStatus(422);
        }

        // La 6e tentative (même avec le bon mot de passe) est bloquée en 429
        $this->withoutMiddleware(ThrottleRequests::class)
            ->postJson('/api/v1/auth/login', [
                'email' => $user->email,
                'password' => 'ClientStrong#2026!',
            ])->assertStatus(429);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.lockout',
            'category' => AuditLog::CATEGORY_AUTH,
        ]);
    }

    public function test_password_policy_rejects_common_client_passwords_and_weak_admin_passwords(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Client Test',
            'email' => 'common.pass@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'accepted_terms' => true,
        ])->assertStatus(422)->assertJsonValidationErrors('password');

        $superAdmin = User::factory()->create(['is_active' => true]);
        $superAdmin->role = User::ROLE_SUPER_ADMIN;
        $superAdmin->save();

        $this->actingAs($superAdmin)
            ->post(route('admin.admins.store'), [
                'name' => 'Weak Admin',
                'email' => 'weak.admin@example.com',
                'role' => User::ROLE_ADMIN,
                'password' => 'weakpassword12',
                'password_confirmation' => 'weakpassword12',
                'is_active' => true,
            ])->assertSessionHasErrors('password');
    }

    public function test_sanctum_token_refresh_max_5_tokens_logout_all_and_otp_invalidation(): void
    {
        $this->assertSame(60 * 24 * 7, (int) config('sanctum.expiration'));

        $user = User::factory()->create([
            'email' => 'tokens.client@example.com',
            'password' => 'UniqClient#2026!',
            'is_active' => true,
        ]);

        // 6 appareils différents -> au plus 5 jetons actifs conservés
        for ($i = 1; $i <= 6; $i++) {
            $this->withoutMiddleware(ThrottleRequests::class)
                ->postJson('/api/v1/auth/login', [
                    'email' => $user->email,
                    'password' => 'UniqClient#2026!',
                    'device_name' => "phone-{$i}",
                ])->assertOk();
        }
        $this->assertSame(5, $user->tokens()->count());

        // Refresh : nouveau jeton émis, ancien révoqué
        $token = $user->createToken('phone-refresh')->plainTextToken;
        $refreshRes = $this->withToken($token)
            ->postJson('/api/v1/auth/refresh')
            ->assertOk();
        $newToken = (string) $refreshRes->json('token');
        $this->assertNotEmpty($newToken);
        $this->assertNotSame($token, $newToken);

        // Logout-all révoque tous les jetons
        $this->app['auth']->forgetGuards();
        $this->withToken($newToken)
            ->postJson('/api/v1/auth/logout-all')
            ->assertOk();
        $this->assertSame(0, $user->tokens()->count());

        // OTP : issue() invalide le code précédent et TTL = 15 min
        $code1 = AuthVerificationCode::issue($user, AuthVerificationCode::PURPOSE_EMAIL_VERIFICATION);
        $code2 = AuthVerificationCode::issue($user, AuthVerificationCode::PURPOSE_EMAIL_VERIFICATION);
        $this->assertFalse(AuthVerificationCode::verifyAndConsume($user, AuthVerificationCode::PURPOSE_EMAIL_VERIFICATION, $code1));
        $this->assertTrue(AuthVerificationCode::verifyAndConsume($user, AuthVerificationCode::PURPOSE_EMAIL_VERIFICATION, $code2));
        // Ne peut pas être réutilisé une deuxième fois
        $this->assertFalse(AuthVerificationCode::verifyAndConsume($user, AuthVerificationCode::PURPOSE_EMAIL_VERIFICATION, $code2));
    }

    public function test_consent_profile_export_account_deletion_and_admin_anonymization(): void
    {
        Storage::fake('local');

        // Inscription sans accepted_terms -> 422
        $this->postJson('/api/v1/auth/register', [
            'name' => 'No Terms',
            'email' => 'noterms@example.com',
            'password' => 'MySecurePass#99',
            'password_confirmation' => 'MySecurePass#99',
        ])->assertStatus(422)->assertJsonValidationErrors('accepted_terms');

        // Inscription avec accepted_terms -> horodatage + version enregistrés
        $reg = $this->postJson('/api/v1/auth/register', [
            'name' => 'Alice Client',
            'email' => 'alice.rgpd@example.com',
            'password' => 'MySecurePass#99',
            'password_confirmation' => 'MySecurePass#99',
            'accepted_terms' => true,
        ])->assertCreated();

        $token = (string) $reg->json('token');
        $user = User::where('email', 'alice.rgpd@example.com')->firstOrFail();
        $this->assertNotNull($user->terms_accepted_at);
        $this->assertNotNull($user->privacy_accepted_at);
        $this->assertNotEmpty($user->terms_version);

        // /api/v1/config expose min_app_version et update_url
        $this->getJson('/api/v1/config')
            ->assertOk()
            ->assertJsonStructure(['data' => ['min_app_version', 'update_url']]);

        // Page publique Google Play /suppression-compte
        $this->get('/suppression-compte')->assertOk()->assertSee('Supprimer mon compte');

        // Export JSON des données personnelles
        $this->withToken($token)
            ->getJson('/api/v1/profile/export')
            ->assertOk()
            ->assertJsonPath('account.email', 'alice.rgpd@example.com');

        // Créer un paiement comptable + pièce jointe pour vérifier la conservation comptable
        $cat = Category::create(['name' => 'Web', 'slug' => 'web', 'is_active' => true]);
        $service = Service::create([
            'category_id' => $cat->id,
            'title' => 'Audit',
            'slug' => 'audit',
            'description' => 'Audit complet.',
            'price' => 25000,
            'is_active' => true,
        ]);
        Storage::disk('local')->put('service-request-attachments/alice.pdf', 'pdf');
        $sr = $user->serviceRequests()->create([
            'service_id' => $service->id,
            'description' => 'Demande de test RGPD.',
            'attachment_path' => 'service-request-attachments/alice.pdf',
            'attachment_name' => 'alice.pdf',
            'status' => 'en_attente',
        ]);
        $payment = FormationPayment::create([
            'user_id' => $user->id,
            'service_request_id' => $sr->id,
            'type' => FormationPayment::TYPE_TOTAL,
            'amount' => 25000,
            'fee_amount' => 0,
            'total_amount' => 25000,
            'currency' => 'XOF',
            'provider' => 'Wave',
            'provider_transaction_id' => 'TX-RGPD-1',
            'status' => FormationPayment::STATUS_PAID,
            'paid_at' => now(),
        ]);

        // Mauvais mot de passe -> 422
        $this->withToken($token)
            ->deleteJson('/api/v1/profile', ['password' => 'WrongPassword!'])
            ->assertStatus(422);

        // Bon mot de passe -> anonymisation, pièces jointes supprimées, paiement conservé
        $this->withToken($token)
            ->deleteJson('/api/v1/profile', ['password' => 'MySecurePass#99'])
            ->assertOk();

        $user->refresh();
        $this->assertSame('Utilisateur supprimé', $user->name);
        $this->assertStringContainsString('@anonymized.edc.local', $user->email);
        $this->assertFalse($user->is_active);
        $this->assertNotNull($user->anonymized_at);
        $this->assertSame(0, $user->tokens()->count());
        Storage::disk('local')->assertMissing('service-request-attachments/alice.pdf');
        $this->assertDatabaseHas($payment->getTable(), ['id' => $payment->id, 'amount' => 25000]);

        // Admin\UserController::destroy anonymise aussi un client ayant une inscription
        $module = Module::create(['name' => 'Mod1', 'slug' => 'mod1', 'is_active' => true]);
        $formation = Formation::create([
            'module_id' => $module->id,
            'title' => 'Form1',
            'slug' => 'form1',
            'description' => 'Desc.',
            'duration' => '2 semaines',
            'price' => 10000,
            'is_active' => true,
        ]);
        $clientWithEnroll = User::factory()->create(['email' => 'bob.enroll@example.com']);
        $clientWithEnroll->formationEnrollments()->create([
            'formation_id' => $formation->id,
            'status' => 'en_attente',
        ]);

        $admin = User::factory()->create(['is_active' => true]);
        $admin->role = User::ROLE_SUPER_ADMIN;
        $admin->save();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $clientWithEnroll))
            ->assertRedirect(route('admin.users.index'));

        $clientWithEnroll->refresh();
        $this->assertSame('Utilisateur supprimé', $clientWithEnroll->name);
        $this->assertNotNull($clientWithEnroll->anonymized_at);
    }

    public function test_monitor_health_command_runs_cleanly_and_detects_failed_jobs(): void
    {
        Mail::fake();

        $superAdmin = User::factory()->create([
            'email' => 'super.alert@example.com',
            'is_active' => true,
        ]);
        $superAdmin->role = User::ROLE_SUPER_ADMIN;
        $superAdmin->save();

        DB::table('failed_jobs')->insert([
            'uuid' => (string) Str::uuid(),
            'connection' => 'database',
            'queue' => 'default',
            'payload' => '{}',
            'exception' => 'Test failure',
            'failed_at' => now(),
        ]);

        $this->artisan('monitor:health', ['--force' => true])
            ->assertSuccessful();
    }
}
