<?php

namespace Tests\Feature\Admin;

use App\Models\Announcement;
use App\Models\Category;
use App\Models\ClientNotification;
use App\Models\Formation;
use App\Models\FormationEnrollment;
use App\Models\FormationPayment;
use App\Models\Module;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_pages_require_an_admin_session(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/admin/categories')->assertRedirect(route('admin.login'));
        $this->post(route('admin.users.admins.store'), [])->assertRedirect(route('admin.login'));

        $client = User::factory()->create();

        $this->actingAs($client)
            ->get('/admin')
            ->assertForbidden();

        $this->actingAs($client)
            ->post(route('admin.users.admins.store'), [])
            ->assertForbidden();
    }

    public function test_only_active_admin_credentials_can_open_the_admin_area(): void
    {
        $client = User::factory()->create([
            'email' => 'client@example.com',
            'password' => 'client-password',
        ]);
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'admin-password',
            'admin_permissions' => array_keys(User::ADMIN_SECTIONS),
        ]);
        $admin->role = 'admin';
        $admin->save();
        $inactiveAdmin = User::factory()->create([
            'email' => 'inactive@example.com',
            'password' => 'admin-password',
            'is_active' => false,
        ]);
        $inactiveAdmin->role = 'admin';
        $inactiveAdmin->save();

        $this->get('/admin/login')->assertOk();
        $this->post('/admin/login', [
            'email' => $client->email,
            'password' => 'client-password',
        ])->assertSessionHasErrors('email');

        auth()->logout();
        $this->post('/admin/login', [
            'email' => $inactiveAdmin->email,
            'password' => 'admin-password',
        ])->assertSessionHasErrors('email');

        auth()->logout();
        $this->post('/admin/login', [
            'email' => strtoupper($admin->email),
            'password' => 'admin-password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get('/admin')->assertOk()->assertSee('Tableau de bord');
    }

    public function test_admin_can_create_catalog_records_with_validated_data(): void
    {
        $this->actingAs($this->createAdmin());

        foreach ([
            'admin.categories.index',
            'admin.services.index',
            'admin.modules.index',
            'admin.formations.index',
            'admin.users.index',
            'admin.service-requests.index',
            'admin.formation-enrollments.index',
        ] as $routeName) {
            $this->get(route($routeName))->assertOk();
        }

        foreach ([
            'admin.categories.create',
            'admin.services.create',
            'admin.modules.create',
            'admin.formations.create',
        ] as $routeName) {
            $this->get(route($routeName))->assertOk();
        }

        $this->post(route('admin.categories.store'), [
            'name' => 'Design',
            'slug' => 'design',
            'description' => 'Design graphique.',
            'icon' => 'palette',
            'sort_order' => 1,
            'is_active' => '1',
        ])->assertRedirect(route('admin.categories.index'));

        $category = Category::query()->where('slug', 'design')->firstOrFail();
        $this->post(route('admin.services.store'), [
            'category_id' => $category->id,
            'title' => 'Création de visuels',
            'slug' => 'creation-de-visuels',
            'description' => 'Création de visuels professionnels.',
            'price' => '15000',
            'icon' => 'palette',
            'sort_order' => '1',
            'is_active' => '1',
        ])->assertRedirect(route('admin.services.index'));

        $this->assertDatabaseHas('services', [
            'category_id' => $category->id,
            'slug' => 'creation-de-visuels',
            'price' => 15000,
        ]);
    }

    public function test_catalog_validation_rejects_duplicate_slugs_and_missing_relations(): void
    {
        $this->actingAs($this->createAdmin());
        $category = Category::create([
            'name' => 'Web',
            'slug' => 'web',
            'is_active' => true,
        ]);
        Service::create([
            'category_id' => $category->id,
            'title' => 'Service existant',
            'slug' => 'service-existant',
            'description' => 'Description.',
            'is_active' => true,
        ]);

        $this->post(route('admin.services.store'), [
            'category_id' => 999,
            'title' => 'Nouveau service',
            'slug' => 'service-existant',
            'description' => 'Description.',
            'price' => '',
            'sort_order' => 0,
            'is_active' => 1,
        ])->assertSessionHasErrors(['category_id', 'slug']);
    }

    public function test_admin_cannot_delete_catalog_records_with_dependents(): void
    {
        $this->actingAs($this->createAdmin());
        $category = Category::create([
            'name' => 'Web',
            'slug' => 'web',
            'is_active' => true,
        ]);
        $service = Service::create([
            'category_id' => $category->id,
            'title' => 'Service existant',
            'slug' => 'service-existant',
            'description' => 'Description.',
            'is_active' => true,
        ]);

        $this->delete(route('admin.categories.destroy', $category))
            ->assertSessionHasErrors('record');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
        $this->assertDatabaseHas('services', ['id' => $service->id]);
    }

    public function test_admin_can_create_modules_and_formations(): void
    {
        $this->actingAs($this->createAdmin());

        $this->post(route('admin.modules.store'), [
            'name' => 'Débutant',
            'slug' => 'debutant',
            'description' => 'Niveau débutant.',
            'sort_order' => 1,
            'is_active' => '1',
        ])->assertRedirect(route('admin.modules.index'));

        $module = Module::query()->where('slug', 'debutant')->firstOrFail();
        $this->post(route('admin.formations.store'), [
            'module_id' => $module->id,
            'title' => 'Initiation au web',
            'slug' => 'initiation-au-web',
            'description' => 'Découverte du développement web.',
            'price' => '25000',
            'duration' => '4 semaines',
            'sort_order' => '1',
            'is_active' => '1',
        ])->assertRedirect(route('admin.formations.index'));

        $this->assertDatabaseHas('formations', [
            'module_id' => $module->id,
            'slug' => 'initiation-au-web',
            'price' => 25000,
        ]);
    }

    public function test_admin_can_update_service_request_and_enrollment_statuses(): void
    {
        $this->actingAs($this->createAdmin());
        $category = Category::create([
            'name' => 'Web',
            'slug' => 'web',
            'is_active' => true,
        ]);
        $service = Service::create([
            'category_id' => $category->id,
            'title' => 'Site vitrine',
            'slug' => 'site-vitrine',
            'description' => 'Création de site.',
            'is_active' => true,
        ]);
        $module = Module::create([
            'name' => 'Débutant',
            'slug' => 'debutant',
            'is_active' => true,
        ]);
        $formation = Formation::create([
            'module_id' => $module->id,
            'title' => 'Initiation web',
            'slug' => 'initiation-web',
            'description' => 'Découverte du web.',
            'price' => 25000,
            'duration' => '4 semaines',
            'is_active' => true,
        ]);
        $client = User::factory()->create();
        $serviceRequest = $client->serviceRequests()->create([
            'service_id' => $service->id,
            'description' => 'Je souhaite un site vitrine.',
            'status' => ServiceRequest::STATUS_PENDING,
        ]);
        $enrollment = $client->formationEnrollments()->create([
            'formation_id' => $formation->id,
            'status' => FormationEnrollment::STATUS_PENDING,
        ]);

        $this->get(route('admin.service-requests.index'))
            ->assertOk()
            ->assertSee('Je souhaite un site vitrine.');
        $this->patch(route('admin.service-requests.status', $serviceRequest), [
            'status' => ServiceRequest::STATUS_IN_PROGRESS,
        ])->assertRedirect();
        $this->assertDatabaseHas('demandes_service', [
            'id' => $serviceRequest->id,
            'status' => ServiceRequest::STATUS_IN_PROGRESS,
        ]);

        // Impossible de revenir de "en_cours" vers "en_attente"
        $this->patch(route('admin.service-requests.status', $serviceRequest), [
            'status' => ServiceRequest::STATUS_PENDING,
        ])->assertSessionHasErrors('status');
        $this->assertDatabaseHas('demandes_service', [
            'id' => $serviceRequest->id,
            'status' => ServiceRequest::STATUS_IN_PROGRESS,
        ]);

        $this->get(route('admin.formation-enrollments.index'))
            ->assertOk()
            ->assertSee('Initiation web');
        $this->patch(route('admin.formation-enrollments.status', $enrollment), [
            'status' => FormationEnrollment::STATUS_APPROVED,
        ])->assertRedirect();
        $this->assertDatabaseHas('inscriptions_formation', [
            'id' => $enrollment->id,
            'status' => FormationEnrollment::STATUS_APPROVED,
        ]);

        // Une inscription validée ne peut plus revenir en attente
        $this->patch(route('admin.formation-enrollments.status', $enrollment), [
            'status' => FormationEnrollment::STATUS_PENDING,
        ])->assertSessionHasErrors('status');

        // Des notifications automatiques ont été créées pour le client
        $this->assertDatabaseHas('client_notifications', [
            'user_id' => $client->id,
            'category' => 'demande',
        ]);
        $this->assertDatabaseHas('client_notifications', [
            'user_id' => $client->id,
            'category' => 'inscription',
        ]);
    }

    public function test_suspending_another_user_revokes_their_api_tokens(): void
    {
        $admin = $this->createAdmin();
        $client = User::factory()->create();
        $client->createToken('mobile');

        $this->actingAs($admin)
            ->patch(route('admin.users.status', $client), [
                'is_active' => '0',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $client->id,
            'is_active' => false,
        ]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_admin_cannot_suspend_their_own_account(): void
    {
        $admin = $this->createAdmin();
        $admin->role = User::ROLE_SUPER_ADMIN;
        $admin->save();

        $this->actingAs($admin)
            ->patch(route('admin.users.status', $admin), [
                'is_active' => '0',
            ])
            ->assertSessionHasErrors('user');

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_create_a_separate_admin_account_from_users_page(): void
    {
        $superAdmin = $this->createAdmin();
        $superAdmin->role = User::ROLE_SUPER_ADMIN;
        $superAdmin->save();

        $this->actingAs($superAdmin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Ajouter')
            ->assertSee(route('admin.users.create'), false);

        $this->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('Ajouter un utilisateur');

        $this->post(route('admin.users.admins.store'), [
            'name' => 'Administratrice EDC',
            'email' => 'NEW.ADMIN@EXAMPLE.COM',
            'password' => 'AdminStrong#2026!',
            'password_confirmation' => 'AdminStrong#2026!',
        ])->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success', 'Le compte administrateur a été créé.');

        $admin = User::query()->where('email', 'new.admin@example.com')->firstOrFail();

        $this->assertSame('admin', $admin->role);
        $this->assertTrue($admin->is_active);
        $this->assertTrue(Hash::check(
            'AdminStrong#2026!',
            $admin->password,
        ));
    }

    public function test_admin_can_create_update_and_delete_user_accounts(): void
    {
        $admin = $this->createAdmin();
        $admin->role = User::ROLE_SUPER_ADMIN;
        $admin->save();
        $this->actingAs($admin);

        $this->post(route('admin.users.store'), [
            'name' => 'Client Test',
            'email' => 'CLIENT.TEST@EXAMPLE.COM',
            'role' => 'client',
            'password' => 'ClientPass123',
            'password_confirmation' => 'ClientPass123',
            'is_active' => '1',
        ])->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success', 'Le compte utilisateur a été créé.');

        $user = User::query()->where('email', 'client.test@example.com')->firstOrFail();
        $this->assertSame('client', $user->role);
        $this->assertTrue($user->is_active);

        $this->get(route('admin.users.edit', $user))
            ->assertOk()
            ->assertSee('Modifier un utilisateur');

        $this->put(route('admin.users.update', $user), [
            'name' => 'Client Modifié',
            'email' => 'client.modifie@example.com',
            'role' => 'admin',
            'password' => '',
            'password_confirmation' => '',
            'is_active' => '1',
        ])->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success', 'Le compte utilisateur a été mis à jour.');

        $user->refresh();
        $this->assertSame('Client Modifié', $user->name);
        $this->assertSame('client.modifie@example.com', $user->email);
        $this->assertSame('admin', $user->role);

        $this->put(route('admin.users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'client',
            'password' => '',
            'password_confirmation' => '',
            'is_active' => '1',
        ])->assertSessionHasErrors('user');

        $this->delete(route('admin.users.destroy', $admin))
            ->assertSessionHasErrors('user');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        $this->delete(route('admin.users.destroy', $user))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success', 'Le compte utilisateur a été supprimé.');
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_admin_cannot_delete_user_with_existing_requests_or_enrollments(): void
    {
        $admin = $this->createAdmin();
        $category = Category::create([
            'name' => 'Web',
            'slug' => 'web',
            'is_active' => true,
        ]);
        $service = Service::create([
            'category_id' => $category->id,
            'title' => 'Site vitrine',
            'slug' => 'site-vitrine',
            'description' => 'Création de site.',
            'is_active' => true,
        ]);
        $client = User::factory()->create();
        $client->serviceRequests()->create([
            'service_id' => $service->id,
            'description' => 'Besoin d’un site.',
            'status' => ServiceRequest::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $client))
            ->assertRedirect(route('admin.users.index'));

        $client->refresh();
        $this->assertSame('Utilisateur supprimé', $client->name);
        $this->assertNotNull($client->anonymized_at);
        $this->assertFalse($client->is_active);
    }

    public function test_admin_creation_rejects_duplicate_emails_short_passwords_and_mismatches(): void
    {
        $admin = $this->createAdmin();
        $admin->role = User::ROLE_SUPER_ADMIN;
        $admin->save();
        $existing = User::factory()->create(['email' => 'existing@example.com']);
        $this->actingAs($admin);

        $this->post(route('admin.users.admins.store'), [
            'name' => 'Second Admin',
            'email' => $existing->email,
            'password' => 'a-strong-admin-password',
            'password_confirmation' => 'a-strong-admin-password',
        ])->assertSessionHasErrors('email');

        $this->post(route('admin.users.admins.store'), [
            'name' => 'Second Admin',
            'email' => 'second.admin@example.com',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->post(route('admin.users.admins.store'), [
            'name' => 'Second Admin',
            'email' => 'second.admin@example.com',
            'password' => 'a-strong-admin-password',
            'password_confirmation' => 'a-different-admin-password',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'second.admin@example.com']);
    }

    public function test_admin_role_can_be_bootstrapped_for_an_existing_account_by_command(): void
    {
        $user = User::factory()->create(['email' => 'new-admin@example.com']);

        $this->artisan('edc:grant-admin', ['email' => 'missing@example.com'])
            ->assertFailed();
        $this->assertSame('client', $user->fresh()->role);

        $this->artisan('edc:grant-admin', ['email' => strtoupper($user->email)])
            ->assertSuccessful();

        $this->assertSame('admin', $user->fresh()->role);
        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_admin_can_manage_contact_configuration_and_api_exposes_it(): void
    {
        $this->get('/admin/configuration')->assertRedirect(route('admin.login'));

        $this->getJson('/api/v1/config')
            ->assertOk()
            ->assertJsonPath('data.contact', [
                'whatsapp' => null,
                'phone' => null,
                'email' => null,
                'address' => null,
            ])
            ->assertJsonPath('data.payment.provider_name', 'Wave');

        $this->actingAs($this->createAdmin())
            ->get(route('admin.configuration.index'))
            ->assertOk()
            ->assertSee('Configuration')
            ->assertSee('Contact');

        $this->put(route('admin.configuration.contact.update'), [
            'whatsapp' => '+225 07 48 74 61 40',
            'phone' => '+225 07 48 74 61 40',
            'email' => 'contact@excellencedc.com',
            'address' => 'Sirasso, Korhogo, Côte d’Ivoire',
        ])->assertRedirect(route('admin.configuration.index', ['tab' => 'contact']))
            ->assertSessionHas('success', 'Les informations de contact ont été enregistrées.');

        $this->getJson('/api/v1/config')
            ->assertOk()
            ->assertJsonPath('data.contact', [
                'whatsapp' => '+225 07 48 74 61 40',
                'phone' => '+225 07 48 74 61 40',
                'email' => 'contact@excellencedc.com',
                'address' => 'Sirasso, Korhogo, Côte d’Ivoire',
            ]);
    }

    public function test_admin_can_publish_announcements_and_send_notifications_to_clients(): void
    {
        $admin = $this->createAdmin();
        $client = User::factory()->create();

        $this->actingAs($admin)
            ->get(route('admin.announcements.index'))
            ->assertOk()
            ->assertSee('Actualités & Notifications');

        $this->post(route('admin.announcements.store'), [
            'title' => 'Nouvelle session Bureautique',
            'type' => 'actualite',
            'body' => 'Les inscriptions sont ouvertes pour la nouvelle session.',
            'notify_clients' => '1',
        ])->assertRedirect(route('admin.announcements.index', ['tab' => 'actualites']));

        $this->post(route('admin.announcements.notifications.send'), [
            'target_type' => 'client',
            'client_id' => $client->id,
            'title' => 'Bienvenue chez EDC',
            'body' => 'Votre espace est prêt.',
        ])->assertRedirect(route('admin.announcements.index', ['tab' => 'notifications']));

        // Test filtre par formation spécifique
        $module = Module::create(['name' => 'Débutant', 'slug' => 'debutant-notif', 'is_active' => true]);
        $formation = Formation::create([
            'module_id' => $module->id,
            'title' => 'Bureautique Pro',
            'slug' => 'bureautique-pro',
            'description' => 'Formation bureautique.',
            'price' => 15000,
            'duration' => '3 semaines',
            'is_active' => true,
        ]);
        $client->formationEnrollments()->create([
            'formation_id' => $formation->id,
            'status' => FormationEnrollment::STATUS_APPROVED,
        ]);

        $this->post(route('admin.announcements.notifications.send'), [
            'target_type' => 'formation',
            'formation_id' => $formation->id,
            'enrollment_status' => FormationEnrollment::STATUS_APPROVED,
            'title' => 'Lien webinaire Bureautique',
            'body' => 'Rejoignez la séance ce soir.',
            'action_url' => 'https://meet.example.com/edc',
        ])->assertRedirect(route('admin.announcements.index', ['tab' => 'notifications']));

        $this->getJson('/api/v1/actualites')
            ->assertOk()
            ->assertJsonFragment(['title' => 'Nouvelle session Bureautique']);

        auth()->logout();

        $token = $client->createToken('mobile')->plainTextToken;
        $this->withToken($token)
            ->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonFragment(['title' => 'Nouvelle session Bureautique'])
            ->assertJsonFragment(['title' => 'Bienvenue chez EDC'])
            ->assertJsonFragment([
                'title' => 'Lien webinaire Bureautique',
                'action_url' => 'https://meet.example.com/edc',
            ]);
    }

    public function test_client_can_update_phone_and_password_and_exchange_messages_with_admin(): void
    {
        $admin = $this->createAdmin();
        $client = User::factory()->create([
            'name' => 'Awa Traoré',
            'email' => 'awa.client@example.com',
            'password' => 'old-password-123',
        ]);
        $token = $client->createToken('mobile')->plainTextToken;

        $this->withToken($token)
            ->patchJson('/api/v1/user/profile', [
                'name' => 'Nom Interdit',
                'email' => 'hack@example.com',
                'phone' => '+225 07 00 11 22 33',
                'current_password' => 'old-password-123',
                'password' => 'NewPassword456',
                'password_confirmation' => 'NewPassword456',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Awa Traoré')
            ->assertJsonPath('data.email', 'awa.client@example.com')
            ->assertJsonPath('data.phone', '+225 07 00 11 22 33');

        $this->assertTrue(Hash::check('NewPassword456', $client->fresh()->password));

        $this->withToken($token)
            ->postJson('/api/v1/messages', [
                'body' => 'Bonjour EDC, j’ai une question sur la formation.',
            ])
            ->assertCreated();

        $this->actingAs($admin)
            ->post(route('admin.announcements.messages.send'), [
                'client_id' => $client->id,
                'body' => 'Bonjour Awa, comment pouvons-nous vous aider ?',
            ])
            ->assertRedirect(route('admin.announcements.index', ['tab' => 'messages', 'client_id' => $client->id]));

        auth('web')->logout();
        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/messages')
            ->assertOk()
            ->assertJsonFragment(['body' => 'Bonjour EDC, j’ai une question sur la formation.'])
            ->assertJsonFragment(['body' => 'Bonjour Awa, comment pouvons-nous vous aider ?']);

        $this->withToken($token)
            ->postJson('/api/v1/messages/read')
            ->assertOk();
    }

    public function test_expired_announcements_and_notifications_are_hidden_from_mobile_api_but_kept_in_database(): void
    {
        $client = User::factory()->create();
        $token = $client->createToken('mobile')->plainTextToken;

        $activeAnnouncement = Announcement::create([
            'title' => 'Annonce active',
            'body' => 'Contenu toujours valable.',
            'type' => 'actualite',
            'is_published' => true,
            'published_at' => now()->subHour(),
            'expires_at' => now()->addDays(2),
        ]);
        $expiredAnnouncement = Announcement::create([
            'title' => 'Annonce expirée',
            'body' => 'Ne doit plus apparaître dans l’app.',
            'type' => 'actualite',
            'is_published' => true,
            'published_at' => now()->subDays(2),
            'expires_at' => now()->subMinute(),
        ]);

        $activeNotification = ClientNotification::create([
            'user_id' => $client->id,
            'title' => 'Notif active',
            'body' => 'Visible.',
            'category' => 'general',
            'expires_at' => now()->addDay(),
        ]);
        $expiredNotification = ClientNotification::create([
            'user_id' => $client->id,
            'title' => 'Notif expirée',
            'body' => 'Masquée.',
            'category' => 'general',
            'expires_at' => now()->subMinute(),
        ]);

        $this->withToken($token)
            ->getJson('/api/v1/actualites')
            ->assertOk()
            ->assertJsonFragment(['title' => $activeAnnouncement->title])
            ->assertJsonMissing(['title' => $expiredAnnouncement->title]);

        $this->withToken($token)
            ->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonFragment(['title' => $activeNotification->title])
            ->assertJsonMissing(['title' => $expiredNotification->title]);

        $this->assertDatabaseHas('announcements', ['id' => $expiredAnnouncement->id]);
        $this->assertDatabaseHas('client_notifications', ['id' => $expiredNotification->id]);
    }

    public function test_admin_can_bulk_validate_enrollments_and_payments(): void
    {
        $admin = $this->createAdmin();
        $module = Module::create([
            'name' => 'Bureautique',
            'slug' => 'bureautique',
            'is_active' => true,
        ]);
        $formation = Formation::create([
            'module_id' => $module->id,
            'title' => 'Pack Office',
            'slug' => 'pack-office',
            'description' => 'Formation complète.',
            'price' => 20000,
            'duration' => '4 semaines',
            'is_active' => true,
        ]);
        $client1 = User::factory()->create();
        $client2 = User::factory()->create();

        $e1 = $client1->formationEnrollments()->create([
            'formation_id' => $formation->id,
            'status' => FormationEnrollment::STATUS_PENDING,
        ]);
        $e2 = $client2->formationEnrollments()->create([
            'formation_id' => $formation->id,
            'status' => FormationEnrollment::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.formation-enrollments.bulk-status'), [
                'entity_id' => $formation->id,
                'target_status' => FormationEnrollment::STATUS_APPROVED,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('inscriptions_formation', [
            'id' => $e1->id,
            'status' => FormationEnrollment::STATUS_APPROVED,
        ]);
        $this->assertDatabaseHas('inscriptions_formation', [
            'id' => $e2->id,
            'status' => FormationEnrollment::STATUS_APPROVED,
        ]);

        $p1 = FormationPayment::create([
            'user_id' => $client1->id,
            'formation_enrollment_id' => $e1->id,
            'type' => FormationPayment::TYPE_PARTIAL,
            'amount' => 10000,
            'fee_amount' => 100,
            'total_amount' => 10100,
            'currency' => 'XOF',
            'status' => FormationPayment::STATUS_PENDING,
            'provider' => 'wave_link',
            'provider_transaction_id' => 'EDC-BULK-001',
            'proof_path' => 'payment-proofs/bulk-001.webp',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.payments.bulk-approve'), [
                'kind' => 'formation',
                'formation_id' => $formation->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('paiements', [
            'id' => $p1->id,
            'status' => FormationPayment::STATUS_PAID,
        ]);
    }

    public function test_service_requests_api_exposes_service_price_in_payment_summary(): void
    {
        $category = Category::create([
            'name' => 'Design',
            'slug' => 'design',
            'is_active' => true,
        ]);
        $service = Service::create([
            'category_id' => $category->id,
            'title' => 'Logo Pro',
            'slug' => 'logo-pro',
            'description' => 'Création de logo.',
            'price' => 15000,
            'is_active' => true,
        ]);
        $client = User::factory()->create();
        $client->serviceRequests()->create([
            'service_id' => $service->id,
            'description' => 'Besoin d’un logo moderne.',
            'status' => ServiceRequest::STATUS_IN_PROGRESS,
        ]);
        $token = $client->createToken('mobile')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/demandes')
            ->assertOk()
            ->assertJsonPath('data.0.service.price', 15000)
            ->assertJsonPath('data.0.payment_summary.total_price', 15000)
            ->assertJsonPath('data.0.payment_summary.remaining_amount', 15000);
    }

    public function test_super_admin_can_access_audit_logs_and_admin_cannot_modify_super_admin(): void
    {
        $admin = $this->createAdmin();
        $superAdmin = User::factory()->create(['is_active' => true]);
        $superAdmin->role = User::ROLE_SUPER_ADMIN;
        $superAdmin->save();

        // Standard admin cannot access /admin/audit
        $this->actingAs($admin)
            ->get(route('admin.audit.index'))
            ->assertForbidden();

        // Standard admin cannot suspend a super admin
        $this->actingAs($admin)
            ->patch(route('admin.users.status', $superAdmin), ['is_active' => '0'])
            ->assertForbidden();

        // Super admin updates config -> recorded in audit_logs and visible on /admin/audit
        $this->actingAs($superAdmin)
            ->put(route('admin.configuration.security.update'), ['require_email_verification' => '1'])
            ->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $superAdmin->id,
            'action' => 'config.security_updated',
            'category' => 'configuration',
        ]);

        $this->actingAs($superAdmin)
            ->get(route('admin.audit.index'))
            ->assertOk()
            ->assertSee('config.security_updated');
    }

    public function test_admin_permissions_formateur_formation_scoping_and_exports(): void
    {
        $superAdmin = User::factory()->create(['is_active' => true]);
        $superAdmin->role = User::ROLE_SUPER_ADMIN;
        $superAdmin->save();

        $moduleA = Module::create(['name' => 'Tech', 'slug' => 'tech', 'is_active' => true]);
        $moduleB = Module::create(['name' => 'Design', 'slug' => 'design', 'is_active' => true]);
        $formationA = Formation::create([
            'module_id' => $moduleA->id,
            'title' => 'Formation A',
            'slug' => 'formation-a',
            'description' => 'Desc A',
            'price' => 20000,
            'duration' => '4 semaines',
            'is_active' => true,
        ]);
        $formationB = Formation::create([
            'module_id' => $moduleB->id,
            'title' => 'Formation B',
            'slug' => 'formation-b',
            'description' => 'Desc B',
            'price' => 25000,
            'duration' => '6 semaines',
            'is_active' => true,
        ]);

        // 1. Create a limited admin with ONLY payments & exports checked
        $this->actingAs($superAdmin)
            ->post(route('admin.admins.store'), [
                'name' => 'Admin Finance',
                'email' => 'finance@edc.ci',
                'role' => User::ROLE_ADMIN,
                'password' => 'SuperSecretAdmin123!',
                'password_confirmation' => 'SuperSecretAdmin123!',
                'is_active' => '1',
                'permissions' => ['payments', 'exports'],
            ])
            ->assertRedirect(route('admin.admins.index', ['view' => 'admins']));

        $financeAdmin = User::where('email', 'finance@edc.ci')->firstOrFail();

        $this->actingAs($financeAdmin)
            ->get(route('admin.payments.index'))
            ->assertOk();
        $this->actingAs($financeAdmin)
            ->get(route('admin.exports.index'))
            ->assertOk();
        $this->actingAs($financeAdmin)
            ->post(route('admin.exports.download'), ['dataset' => 'payments'])
            ->assertOk();
        $this->actingAs($financeAdmin)
            ->get(route('admin.configuration.index'))
            ->assertForbidden();

        // 2. Create a formateur assigned ONLY to Module A (gives access to Formation A, not Formation B)
        $this->actingAs($superAdmin)
            ->post(route('admin.admins.store'), [
                'name' => 'Formateur Alpha',
                'email' => 'formateur@edc.ci',
                'role' => User::ROLE_INSTRUCTOR,
                'password' => 'SuperSecretFormateur123!',
                'password_confirmation' => 'SuperSecretFormateur123!',
                'is_active' => '1',
                'permissions' => ['dashboard', 'courses', 'quizzes', 'video_sessions'],
                'module_ids' => [$moduleA->id],
            ])
            ->assertRedirect(route('admin.admins.index', ['view' => 'formateurs']));

        $formateur = User::where('email', 'formateur@edc.ci')->firstOrFail();

        // Formateur can create a quiz for Formation A
        $this->actingAs($formateur)
            ->post(route('admin.quizzes.store'), [
                'formation_id' => $formationA->id,
                'title' => 'Quiz A',
                'duration_minutes' => 15,
                'passing_score' => 70,
                'is_active' => '1',
            ])
            ->assertRedirect();

        // Formateur is forbidden from creating a quiz for unassigned Formation B
        $this->actingAs($formateur)
            ->post(route('admin.quizzes.store'), [
                'formation_id' => $formationB->id,
                'title' => 'Quiz B interdit',
                'duration_minutes' => 15,
                'passing_score' => 70,
                'is_active' => '1',
            ])
            ->assertForbidden();

        // Formateur is forbidden from accessing payments
        $this->actingAs($formateur)
            ->get(route('admin.payments.index'))
            ->assertForbidden();

        // Super Admin and Formateur can both log in via /admin/login directly (2FA disabled by default)
        auth('web')->logout();
        $superAdmin->password = 'SuperAdminLogin123!';
        $superAdmin->save();
        $this->post(route('admin.login.store'), [
            'email' => $superAdmin->email,
            'password' => 'SuperAdminLogin123!',
        ])->assertRedirect(route('admin.dashboard'));

        auth('web')->logout();
        $this->post(route('admin.login.store'), [
            'email' => $formateur->email,
            'password' => 'SuperSecretFormateur123!',
        ])->assertRedirect(route('admin.instructor-dashboard'));

        $learner = User::factory()->create(['role' => User::ROLE_CLIENT]);
        $learner->formationEnrollments()->create([
            'formation_id' => $formateur->assignedFormationIds()[0],
            'status' => FormationEnrollment::STATUS_APPROVED,
        ]);

        $this->get(route('admin.instructor-dashboard'))
            ->assertOk()
            ->assertSee('Tableau de bord Formateur')
            ->assertSee($learner->name);
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create([
            'is_active' => true,
            'admin_permissions' => array_keys(User::ADMIN_SECTIONS),
        ]);
        $admin->role = 'admin';
        $admin->save();

        return $admin;
    }
}
