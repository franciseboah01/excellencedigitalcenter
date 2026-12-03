<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\Formation;
use App\Models\FormationPayment;
use App\Models\HomeBanner;
use App\Models\Module;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BannerAndPromoTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_banners_api_filters_by_period_and_applies_promo_only_to_unpaid_clients(): void
    {
        $module = Module::create(['name' => 'Dev', 'slug' => 'dev', 'is_active' => true]);
        $formation = Formation::create([
            'module_id' => $module->id,
            'title' => 'Développement Web',
            'slug' => 'dev-web',
            'description' => 'Formation complète.',
            'duration' => '8 semaines',
            'price' => 40000,
            'is_active' => true,
        ]);

        $cat = Category::create(['name' => 'Design', 'slug' => 'design', 'is_active' => true]);
        $service = Service::create([
            'category_id' => $cat->id,
            'title' => 'Logo Pro',
            'slug' => 'logo-pro',
            'description' => 'Identité visuelle.',
            'price' => 20000,
            'is_active' => true,
        ]);

        // 1. Bannière promo active (-25% sur la formation -> 30 000 FCFA)
        $activeBanner = HomeBanner::create([
            'title' => 'Promo Rentrée -25%',
            'subtitle' => 'Valable cette semaine',
            'cta_label' => 'Profiter',
            'target_type' => HomeBanner::TARGET_FORMATION,
            'formation_id' => $formation->id,
            'discount_percent' => 25,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(5),
            'sort_order' => 0,
            'is_active' => true,
        ]);

        // 2. Bannière expirée (ne doit PAS apparaître ni appliquer de promo)
        HomeBanner::create([
            'title' => 'Ancienne promo expirée',
            'target_type' => HomeBanner::TARGET_SERVICE,
            'service_id' => $service->id,
            'discount_percent' => 50,
            'starts_at' => now()->subDays(10),
            'ends_at' => now()->subDay(),
            'sort_order' => 1,
            'is_active' => true,
        ]);

        // L'API /api/v1/bannieres ne renvoie que la bannière active
        $this->getJson('/api/v1/bannieres')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $activeBanner->id)
            ->assertJsonPath('data.0.discount_percent', 25)
            ->assertJsonPath('data.0.original_price', 40000)
            ->assertJsonPath('data.0.discounted_price', 30000);

        // Le catalogue /api/v1/formations expose le prix promo (30 000) et le prix normal (40 000)
        $this->getJson('/api/v1/formations')
            ->assertOk()
            ->assertJsonPath('data.0.price', 30000)
            ->assertJsonPath('data.0.original_price', 40000)
            ->assertJsonPath('data.0.discount_percent', 25);

        // Client A : n'a encore rien payé -> la promo s'applique (30 000 FCFA)
        $clientUnpaid = User::factory()->create();
        $enrollUnpaid = $clientUnpaid->formationEnrollments()->create([
            'formation_id' => $formation->id,
            'status' => 'validee',
        ]);
        $summaryUnpaid = $enrollUnpaid->paymentSummary();
        $this->assertSame(30000, $summaryUnpaid['total_price']);
        $this->assertSame(25, $summaryUnpaid['discount_percent']);

        // Client B : a déjà payé une tranche (10 000 FCFA) AVANT la promo -> la promo NE s'applique PAS (reste 30 000 sur 40 000)
        $clientPartial = User::factory()->create();
        $enrollPartial = $clientPartial->formationEnrollments()->create([
            'formation_id' => $formation->id,
            'status' => 'validee',
        ]);
        FormationPayment::create([
            'user_id' => $clientPartial->id,
            'formation_enrollment_id' => $enrollPartial->id,
            'type' => FormationPayment::TYPE_PARTIAL,
            'amount' => 10000,
            'fee_amount' => 0,
            'total_amount' => 10000,
            'currency' => 'XOF',
            'provider' => 'Wave',
            'provider_transaction_id' => 'TX-BEFORE-PROMO',
            'status' => FormationPayment::STATUS_PAID,
            'paid_at' => now()->subDays(3),
        ]);

        $summaryPartial = $enrollPartial->paymentSummary();
        $this->assertSame(40000, $summaryPartial['total_price']);
        $this->assertSame(30000, $summaryPartial['remaining_amount']);
        $this->assertNull($summaryPartial['discount_percent']);
    }
}
