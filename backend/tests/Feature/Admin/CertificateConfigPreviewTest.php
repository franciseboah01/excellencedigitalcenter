<?php

namespace Tests\Feature\Admin;

use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CertificateConfigPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_upload_blank_certificate_and_preview_with_super_admin_info(): void
    {
        Storage::fake('public');

        $superAdmin = User::factory()->create([
            'name' => 'Francis Eboah',
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);

        // Onglet certificat : aperçu intégré avec le nom du Super Admin
        $this->actingAs($superAdmin)
            ->get(route('admin.configuration.index', ['tab' => 'certificat']))
            ->assertOk()
            ->assertSee('Aperçu en direct (A4 Paysage)')
            ->assertSee('Francis Eboah')
            ->assertSee('background_image');

        // Upload d'un modèle vierge personnalisé
        $fakePng = UploadedFile::fake()->image('modele-vierge.png', 1754, 1240);

        $this->actingAs($superAdmin)
            ->put(route('admin.configuration.certificate.update'), [
                'code_prefix' => 'EDC',
                'organization_name' => 'Excellence Digital Center',
                'tagline' => 'Former • Créer • Réussir',
                'title' => 'Certificat de Formation',
                'eyebrow' => 'Attestation officielle de réussite',
                'signatory_name' => 'Direction · EDC',
                'signatory_role' => 'Directeur Général',
                'city' => 'Sirasso',
                'auto_issue' => '1',
                'show_score' => '1',
                'background_image' => $fakePng,
            ])
            ->assertRedirect(route('admin.configuration.index', ['tab' => 'certificat']));

        $settings = AppSetting::certificateSettings();
        $this->assertNotNull($settings['background_path']);
        Storage::disk('public')->assertExists($settings['background_path']);

        // Aperçu plein écran avec les infos du Super Admin et le fond personnalisé
        $this->actingAs($superAdmin)
            ->get(route('admin.configuration.certificate.preview'))
            ->assertOk()
            ->assertSee('Francis Eboah')
            ->assertSee($settings['background_url'], false)
            ->assertSee('Aperçu certificat A4 Paysage (Super Admin)');

        // Suppression du modèle personnalisé => retour au modèle par défaut
        $oldPath = $settings['background_path'];
        $this->actingAs($superAdmin)
            ->put(route('admin.configuration.certificate.update'), [
                'code_prefix' => 'EDC',
                'organization_name' => 'Excellence Digital Center',
                'tagline' => 'Former • Créer • Réussir',
                'title' => 'Certificat de Formation',
                'eyebrow' => 'Attestation officielle de réussite',
                'signatory_name' => 'Direction · EDC',
                'signatory_role' => 'Directeur Général',
                'city' => 'Sirasso',
                'auto_issue' => '1',
                'show_score' => '1',
                'remove_background_image' => '1',
            ])
            ->assertRedirect(route('admin.configuration.index', ['tab' => 'certificat']));

        $afterReset = AppSetting::certificateSettings();
        $this->assertNull($afterReset['background_path']);
        $this->assertStringContainsString('images/certificate-bg.png', $afterReset['background_url']);
        Storage::disk('public')->assertMissing($oldPath);
    }
}
