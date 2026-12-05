<?php

namespace Tests\Feature\Api\V1;

use App\Models\CourseResource;
use App\Models\Formation;
use App\Models\FormationEnrollment;
use App\Models\FormationPayment;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CourseContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_course_resources(): void
    {
        $admin = User::factory()->create([
            'is_active' => true,
            'admin_permissions' => array_keys(User::ADMIN_SECTIONS),
        ]);
        $admin->role = 'admin';
        $admin->save();

        $formation = $this->createFormation();

        $this->actingAs($admin)
            ->get(route('admin.courses.index'))
            ->assertOk()
            ->assertSee('Cours &amp; Ressources', false);

        $this->post(route('admin.courses.store'), [
            'formation_id' => $formation->id,
            'section' => CourseResource::SECTION_LESSON,
            'title' => 'Leçon 1 : Découvrir Word',
            'description' => 'Introduction au traitement de texte.',
            'duration' => '15 min',
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'sort_order' => 1,
            'is_active' => '1',
        ])->assertRedirect(route('admin.courses.index', ['formation_id' => $formation->id]));

        $resource = CourseResource::query()->firstOrFail();
        $this->assertSame('Leçon 1 : Découvrir Word', $resource->title);
        $this->assertSame('youtube', $resource->video_provider);
        $this->assertSame('dQw4w9WgXcQ', $resource->video_id);
        $this->assertNull($resource->resource_url);

        // Aperçu web : iframe youtube-nocookie.com + CSP stricte sur ce domaine uniquement
        $preview = $this->get(route('admin.courses.preview', $resource))
            ->assertOk()
            ->assertSee('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0&amp;modestbranding=1', false);

        $csp = (string) $preview->headers->get('Content-Security-Policy');
        $this->assertStringContainsString('frame-src https://www.youtube-nocookie.com', $csp);
        $this->assertMatchesRegularExpression('/(?:^|;\s*)frame-src https:\/\/www\.youtube-nocookie\.com(?:;|$)/', $csp);

        $this->delete(route('admin.courses.destroy', $resource))
            ->assertRedirect(route('admin.courses.index'));
        $this->assertDatabaseMissing('course_resources', ['id' => $resource->id]);
    }

    public function test_video_url_validation_accepts_youtube_and_vimeo_and_rejects_invalid_links(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create([
            'is_active' => true,
            'admin_permissions' => array_keys(User::ADMIN_SECTIONS),
        ]);
        $admin->role = 'admin';
        $admin->save();

        $formation = $this->createFormation();

        // Lien invalide -> erreur en français
        $this->actingAs($admin)
            ->post(route('admin.courses.store'), [
                'formation_id' => $formation->id,
                'section' => CourseResource::SECTION_LESSON,
                'title' => 'Vidéo invalide',
                'video_url' => 'https://video.example.com/word-1',
                'sort_order' => 1,
                'is_active' => '1',
            ])
            ->assertSessionHasErrors([
                'video_url' => 'Le lien vidéo doit être une URL YouTube ou Vimeo valide (ex. https://www.youtube.com/watch?v=... ou https://vimeo.com/...).',
            ]);

        // Lien Vimeo valide -> seul l'identifiant est stocké
        $this->actingAs($admin)
            ->post(route('admin.courses.store'), [
                'formation_id' => $formation->id,
                'section' => CourseResource::SECTION_LESSON,
                'title' => 'Vidéo Vimeo',
                'video_url' => 'https://vimeo.com/123456789',
                'sort_order' => 2,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.courses.index', ['formation_id' => $formation->id]));

        $vimeo = CourseResource::query()->where('title', 'Vidéo Vimeo')->firstOrFail();
        $this->assertSame('vimeo', $vimeo->video_provider);
        $this->assertSame('123456789', $vimeo->video_id);
        $this->assertNull($vimeo->resource_url);

        // Lien youtu.be valide -> seul l'identifiant est stocké
        $this->actingAs($admin)
            ->post(route('admin.courses.store'), [
                'formation_id' => $formation->id,
                'section' => CourseResource::SECTION_LESSON,
                'title' => 'Vidéo YouTube court',
                'video_url' => 'https://youtu.be/abcDEF123_-',
                'sort_order' => 3,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.courses.index', ['formation_id' => $formation->id]));

        $ytShort = CourseResource::query()->where('title', 'Vidéo YouTube court')->firstOrFail();
        $this->assertSame('youtube', $ytShort->video_provider);
        $this->assertSame('abcDEF123_-', $ytShort->video_id);
        $this->assertNull($ytShort->resource_url);

        // Chargement de fichier sans lien vidéo reste possible en option
        $this->actingAs($admin)
            ->post(route('admin.courses.store'), [
                'formation_id' => $formation->id,
                'section' => CourseResource::SECTION_LESSON,
                'title' => 'Vidéo avec fichier PDF joint',
                'file' => UploadedFile::fake()->create('support-video.pdf', 100, 'application/pdf'),
                'sort_order' => 4,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.courses.index', ['formation_id' => $formation->id]));

        $withFile = CourseResource::query()->where('title', 'Vidéo avec fichier PDF joint')->firstOrFail();
        $this->assertNull($withFile->video_provider);
        $this->assertNull($withFile->video_id);
        $this->assertNotNull($withFile->file_path);
    }

    public function test_adding_video_link_to_existing_course_does_not_erase_course_content(): void
    {
        $admin = User::factory()->create([
            'is_active' => true,
            'admin_permissions' => array_keys(User::ADMIN_SECTIONS),
        ]);
        $admin->role = 'admin';
        $admin->save();

        $formation = $this->createFormation();

        // 1. Créer un cours avec contenu rédigé
        $this->actingAs($admin)
            ->post(route('admin.courses.store'), [
                'formation_id' => $formation->id,
                'section' => CourseResource::SECTION_COURSE,
                'title' => 'Chapitre 1 : HTML',
                'content_html' => '<h1>Introduction</h1><p>Contenu complet du cours.</p>',
                'sort_order' => 1,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.courses.index', ['formation_id' => $formation->id]));

        $course = CourseResource::query()->where('title', 'Chapitre 1 : HTML')->firstOrFail();
        $this->assertStringContainsString('Contenu complet du cours.', (string) $course->content_html);

        // 2. Revenir ajouter un lien vidéo en basculant sur Vidéo -> le contenu du cours reste préservé
        $this->actingAs($admin)
            ->put(route('admin.courses.update', $course), [
                'formation_id' => $formation->id,
                'section' => CourseResource::SECTION_LESSON,
                'title' => 'Chapitre 1 : HTML',
                'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'sort_order' => 1,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.courses.index', ['formation_id' => $formation->id]));

        $course->refresh();
        $this->assertSame('youtube', $course->video_provider);
        $this->assertSame('dQw4w9WgXcQ', $course->video_id);
        $this->assertStringContainsString('Contenu complet du cours.', (string) $course->content_html);

        // 3. Revenir sur Cours avec le lien vidéo directement dans Cours -> les deux sont conservés
        $this->actingAs($admin)
            ->put(route('admin.courses.update', $course), [
                'formation_id' => $formation->id,
                'section' => CourseResource::SECTION_COURSE,
                'title' => 'Chapitre 1 : HTML',
                'content_html' => '<h1>Introduction</h1><p>Contenu complet du cours.</p>',
                'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
                'sort_order' => 1,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.courses.index', ['formation_id' => $formation->id]));

        $course->refresh();
        $this->assertSame('youtube', $course->video_provider);
        $this->assertSame('dQw4w9WgXcQ', $course->video_id);
        $this->assertStringContainsString('Contenu complet du cours.', (string) $course->content_html);
    }

    public function test_course_content_is_blocked_until_enrollment_is_approved_and_paid(): void
    {
        $client = User::factory()->create();
        $formation = $this->createFormation();
        $resource = CourseResource::create([
            'formation_id' => $formation->id,
            'section' => CourseResource::SECTION_LESSON,
            'title' => 'Leçon 1 : Découvrir Word',
            'duration' => '15 min',
            'video_provider' => 'youtube',
            'video_id' => 'dQw4w9WgXcQ',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        CourseResource::create([
            'formation_id' => $formation->id,
            'section' => CourseResource::SECTION_RESOURCE,
            'title' => 'Support brouillon inactif',
            'sort_order' => 2,
            'is_active' => false,
        ]);

        $token = $client->createToken('mobile')->plainTextToken;

        // 1. Non inscrit -> 403 (video_id non exposé)
        $this->withToken($token)
            ->getJson("/api/v1/formations/{$formation->id}/cours")
            ->assertForbidden()
            ->assertJsonPath('access_reason', 'non_inscrit')
            ->assertDontSee('dQw4w9WgXcQ');

        // 2. Inscrit en attente -> 403 (video_id non exposé)
        $enrollment = $client->formationEnrollments()->create([
            'formation_id' => $formation->id,
            'status' => FormationEnrollment::STATUS_PENDING,
        ]);
        $this->withToken($token)
            ->getJson("/api/v1/formations/{$formation->id}/cours")
            ->assertForbidden()
            ->assertJsonPath('access_reason', FormationEnrollment::ACCESS_REASON_ENROLLMENT_PENDING)
            ->assertDontSee('dQw4w9WgXcQ');

        // 3. Validé sans paiement -> 403 (video_id non exposé)
        $enrollment->update(['status' => FormationEnrollment::STATUS_APPROVED]);
        $this->withToken($token)
            ->getJson("/api/v1/formations/{$formation->id}/cours")
            ->assertForbidden()
            ->assertJsonPath('access_reason', FormationEnrollment::ACCESS_REASON_PAYMENT_REQUIRED)
            ->assertDontSee('dQw4w9WgXcQ');

        // 4. Validé + paiement intégral confirmé -> 200 + progression + video_id exposé
        $enrollment->payments()->create([
            'amount' => $formation->price,
            'currency' => 'XOF',
            'type' => FormationPayment::TYPE_TOTAL,
            'status' => FormationPayment::STATUS_PAID,
            'provider' => 'cinetpay',
            'provider_transaction_id' => 'PAY-COURS-001',
            'paid_at' => now(),
        ]);

        $this->withToken($token)
            ->getJson("/api/v1/formations/{$formation->id}/cours")
            ->assertOk()
            ->assertJsonPath('data.progress.total_count', 1)
            ->assertJsonPath('data.progress.completed_count', 0)
            ->assertJsonPath('data.progress.percent', 0)
            ->assertJsonPath('data.resources.0.video_provider', 'youtube')
            ->assertJsonPath('data.resources.0.video_id', 'dQw4w9WgXcQ')
            ->assertJsonFragment(['title' => 'Leçon 1 : Découvrir Word'])
            ->assertJsonMissing(['title' => 'Support brouillon inactif']);

        $this->withToken($token)
            ->postJson("/api/v1/cours/{$resource->id}/complete")
            ->assertOk()
            ->assertJsonPath('data.completed', true);

        $this->withToken($token)
            ->getJson("/api/v1/formations/{$formation->id}/cours")
            ->assertOk()
            ->assertJsonPath('data.progress.completed_count', 1)
            ->assertJsonPath('data.progress.percent', 100);
    }

    private function createFormation(): Formation
    {
        $module = Module::create([
            'name' => 'Débutant',
            'slug' => 'debutant-cours',
            'is_active' => true,
        ]);

        return Formation::create([
            'module_id' => $module->id,
            'title' => 'Bureautique',
            'slug' => 'bureautique-cours',
            'description' => 'Formation bureautique complète.',
            'price' => 15000,
            'duration' => '3 semaines',
            'is_active' => true,
        ]);
    }
}
