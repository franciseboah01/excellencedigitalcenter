<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Formation;
use App\Models\Module;
use App\Models\Service;
use Illuminate\Database\Seeder;

class CatalogDemoSeeder extends Seeder
{
    public function run(): void
    {
        $categories = collect([
            ['name' => 'Bureautique', 'slug' => 'bureautique', 'icon' => 'computer'],
            ['name' => 'Design graphique', 'slug' => 'design-graphique', 'icon' => 'palette'],
            ['name' => 'Développement web', 'slug' => 'developpement-web', 'icon' => 'code'],
        ])->mapWithKeys(fn (array $category) => [
            $category['slug'] => Category::updateOrCreate(
                ['slug' => $category['slug']],
                [...$category, 'is_active' => true],
            ),
        ]);

        $modules = collect([
            ['name' => 'Débutant', 'slug' => 'debutant', 'sort_order' => 1],
            ['name' => 'Intermédiaire', 'slug' => 'intermediaire', 'sort_order' => 2],
            ['name' => 'Avancé', 'slug' => 'avance', 'sort_order' => 3],
            ['name' => 'Expert', 'slug' => 'expert', 'sort_order' => 4],
        ])->mapWithKeys(fn (array $module) => [
            $module['slug'] => Module::updateOrCreate(
                ['slug' => $module['slug']],
                [...$module, 'is_active' => true],
            ),
        ]);

        foreach ([
            [
                'category_id' => $categories['bureautique']->id,
                'title' => 'Accompagnement bureautique',
                'slug' => 'accompagnement-bureautique',
                'description' => 'Exemple de prestation. À remplacer par les informations validées par EDC.',
                'price' => 10000,
                'icon' => 'computer',
                'sort_order' => 1,
            ],
            [
                'category_id' => $categories['design-graphique']->id,
                'title' => 'Création de visuels',
                'slug' => 'creation-de-visuels',
                'description' => 'Exemple de prestation. À remplacer par les informations validées par EDC.',
                'price' => null,
                'icon' => 'palette',
                'sort_order' => 1,
            ],
            [
                'category_id' => $categories['developpement-web']->id,
                'title' => 'Création de site vitrine',
                'slug' => 'creation-de-site-vitrine',
                'description' => 'Exemple de prestation. À remplacer par les informations validées par EDC.',
                'price' => null,
                'icon' => 'code',
                'sort_order' => 1,
            ],
        ] as $service) {
            Service::updateOrCreate(
                ['slug' => $service['slug']],
                [...$service, 'is_active' => true],
            );
        }

        foreach ([
            [
                'module_id' => $modules['debutant']->id,
                'title' => 'Initiation à la bureautique',
                'slug' => 'initiation-a-la-bureautique',
                'description' => 'Exemple de formation. À remplacer par les informations validées par EDC.',
                'price' => 25000,
                'duration' => '4 semaines',
                'sort_order' => 1,
            ],
            [
                'module_id' => $modules['intermediaire']->id,
                'title' => 'Design graphique avec Canva',
                'slug' => 'design-graphique-avec-canva',
                'description' => 'Exemple de formation. À remplacer par les informations validées par EDC.',
                'price' => 30000,
                'duration' => '5 semaines',
                'sort_order' => 1,
            ],
            [
                'module_id' => $modules['avance']->id,
                'title' => 'Développement web',
                'slug' => 'developpement-web',
                'description' => 'Exemple de formation. À remplacer par les informations validées par EDC.',
                'price' => 75000,
                'duration' => '8 semaines',
                'sort_order' => 1,
            ],
        ] as $formation) {
            Formation::updateOrCreate(
                ['slug' => $formation['slug']],
                [...$formation, 'is_active' => true],
            );
        }
    }
}
