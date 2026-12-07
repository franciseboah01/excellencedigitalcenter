<?php

namespace Tests\Feature\Security;

use App\Mail\VerificationCodeMail;
use App\Models\AuditLog;
use App\Models\AuthVerificationCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminLoginOtpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'security.admin_login_otp_enabled' => true,
            'security.admin_2fa_enabled' => false,
        ]);
    }

    public function test_admin_login_sends_otp_and_requires_verification_before_authenticating(): void
    {
        Mail::fake();

        $admin = User::factory()->create([
            'email' => 'boss@excellencedc.com',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->post(route('admin.login.store'), [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('admin.otp.show'));
        $this->assertGuest();

        $sentCode = null;
        Mail::assertSent(VerificationCodeMail::class, function (VerificationCodeMail $mail) use ($admin, &$sentCode): bool {
            $sentCode = $mail->code;

            return $mail->hasTo($admin->email)
                && $mail->purpose === AuthVerificationCode::PURPOSE_ADMIN_LOGIN
                && strlen($mail->code) === 6;
        });

        $this->assertNotNull($sentCode);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.admin_otp_sent',
            'subject_id' => $admin->id,
        ]);

        $this->get(route('admin.otp.show'))
            ->assertOk()
            ->assertSee('bo***@excellencedc.com');

        // Un mauvais code est refusé et journalisé
        $this->post(route('admin.otp.verify'), [
            'code' => $sentCode === '000000' ? '111111' : '000000',
        ])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.admin_otp_failed',
            'subject_id' => $admin->id,
        ]);

        // Le bon code authentifie et redirige vers le dashboard admin
        $verifyResponse = $this->post(route('admin.otp.verify'), [
            'code' => $sentCode,
        ]);

        $verifyResponse->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.login_success',
            'user_id' => $admin->id,
        ]);
    }

    public function test_instructor_login_with_otp_redirects_to_instructor_dashboard(): void
    {
        Mail::fake();

        $instructor = User::factory()->create([
            'email' => 'formateur@excellencedc.com',
            'role' => User::ROLE_INSTRUCTOR,
            'is_active' => true,
        ]);

        $this->post(route('admin.login.store'), [
            'email' => $instructor->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.otp.show'));

        $this->assertGuest();

        $sentCode = null;
        Mail::assertSent(VerificationCodeMail::class, function (VerificationCodeMail $mail) use (&$sentCode): bool {
            $sentCode = $mail->code;

            return true;
        });

        $this->post(route('admin.otp.verify'), [
            'code' => $sentCode,
        ])->assertRedirect(route('admin.instructor-dashboard'));

        $this->assertAuthenticatedAs($instructor);
    }

    public function test_resend_otp_invalidates_previous_code(): void
    {
        Mail::fake();

        $admin = User::factory()->create([
            'email' => 'resend@excellencedc.com',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->post(route('admin.login.store'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.otp.show'));

        $codes = [];
        Mail::assertSent(VerificationCodeMail::class, function (VerificationCodeMail $mail) use (&$codes): bool {
            $codes[] = $mail->code;

            return true;
        });
        $firstCode = $codes[0];

        $this->post(route('admin.otp.resend'))
            ->assertRedirect()
            ->assertSessionHas('status');

        $allMails = Mail::sent(VerificationCodeMail::class);
        $this->assertCount(2, $allMails);
        $secondCode = $allMails->last()->code;

        // L'ancien code est désormais invalide (si différent du nouveau)
        if ($firstCode !== $secondCode) {
            $this->post(route('admin.otp.verify'), ['code' => $firstCode])
                ->assertSessionHasErrors('code');
            $this->assertGuest();
        }

        // Le nouveau code fonctionne
        $this->post(route('admin.otp.verify'), ['code' => $secondCode])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->assertGreaterThanOrEqual(2, AuditLog::query()->where('action', 'auth.admin_otp_sent')->count());
    }

    public function test_otp_screen_redirects_to_login_without_pending_session(): void
    {
        $this->get(route('admin.otp.show'))
            ->assertRedirect(route('admin.login'));
    }
}
