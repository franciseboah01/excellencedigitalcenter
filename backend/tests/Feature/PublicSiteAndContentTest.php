<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Formation;
use App\Models\Module;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteAndContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_public_showcase_and_legal_pages_render_successfully(): void
    {
        $routes = [
            '/',
            '/services',
            '/formations',
            '/blog',
            '/faq',
            '/a-propos',
            '/contact',
            '/telecharger',
            '/mentions-legales',
            '/cgu',
            '/confidentialite',
        ];

        foreach ($routes as $uri) {
            $this->get($uri)->assertOk();
        }
    }

    public function test_admin_can_publish_blog_post_and_faq_visible_on_public_site(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->role = User::ROLE_SUPER_ADMIN;
        $admin->save();

        $this->actingAs($admin)
            ->post(route('admin.blog.store'), [
                'title' => 'Réussir sa formation digitale',
                'slug' => '',
                'excerpt' => 'Nos 5 conseils clés.',
                'body' => 'Contenu détaillé de l’article EDC.',
                'is_published' => '1',
            ])
            ->assertRedirect(route('admin.blog.index'));

        $this->actingAs($admin)
            ->post(route('admin.faq.store'), [
                'category' => 'Paiements',
                'question' => 'Puis-je payer en plusieurs tranches ?',
                'answer' => 'Oui, via Wave directement dans l’application.',
                'sort_order' => 1,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.faq.index'));

        $this->get('/blog')
            ->assertOk()
            ->assertSee('Réussir sa formation digitale');

        $this->get('/blog/reussir-sa-formation-digitale')
            ->assertOk()
            ->assertSee('Contenu détaillé de l’article EDC.');

        $this->get('/faq')
            ->assertOk()
            ->assertSee('Puis-je payer en plusieurs tranches ?');
    }

    public function test_public_site_displays_formation_and_service_images(): void
    {
        $module = Module::create([
            'name' => 'Bureautique',
            'slug' => 'bureautique-site-img',
            'is_active' => true,
        ]);
        Formation::create([
            'module_id' => $module->id,
            'title' => 'Pack Excel Pro',
            'slug' => 'pack-excel-pro',
            'description' => 'Maîtrisez Excel.',
            'price' => 25000,
            'duration' => '4 semaines',
            'image_path' => 'formations/excel-cover.jpg',
            'is_active' => true,
        ]);

        $category = Category::create([
            'name' => 'Design',
            'slug' => 'design-site-img',
            'is_active' => true,
        ]);
        Service::create([
            'category_id' => $category->id,
            'title' => 'Création de Logo',
            'slug' => 'creation-de-logo',
            'description' => 'Identité visuelle sur mesure.',
            'price' => 15000,
            'icon' => 'services/logo-cover.jpg',
            'is_active' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('/storage/formations/excel-cover.jpg', false)
            ->assertSee('/storage/services/logo-cover.jpg', false);

        $this->get('/formations')
            ->assertOk()
            ->assertSee('/storage/formations/excel-cover.jpg', false);

        $this->get('/services')
            ->assertOk()
            ->assertSee('/storage/services/logo-cover.jpg', false);
    }
}
