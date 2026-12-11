<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Formation;
use App\Models\Module;
use App\Services\ImageSanitizer;
use App\Services\NotificationDispatcher;
use App\Support\SqlSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FormationController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();
        $moduleId = $request->integer('module_id') ?: null;
        $status = $request->string('status')->trim()->toString();

        return view('admin.catalog.index', [
            'title' => 'Formations',
            'routePrefix' => 'admin.formations',
            'filters' => [
                ['name' => 'search', 'label' => 'Rechercher', 'value' => $search, 'placeholder' => 'Nom de la formation...'],
                [
                    'name' => 'module_id',
                    'label' => 'Module',
                    'type' => 'select',
                    'value' => $moduleId,
                    'options' => Module::query()->orderBy('name')->pluck('name', 'id')->all(),
                ],
                [
                    'name' => 'status',
                    'label' => 'État',
                    'type' => 'select',
                    'value' => $status,
                    'options' => ['active' => 'Actif', 'inactive' => 'Inactif'],
                ],
            ],
            'hasActiveFilters' => $search !== '' || $moduleId !== null || $status !== '',
            'columns' => [
                ['label' => 'Aperçu', 'field' => 'image_path', 'format' => 'image'],
                ['label' => 'Formation', 'field' => 'title'],
                ['label' => 'Module', 'field' => 'module.name'],
                ['label' => 'Tarif (FCFA)', 'field' => 'price'],
                ['label' => 'État', 'field' => 'is_active', 'format' => 'status'],
            ],
            'items' => Formation::query()
                ->with('module:id,name')
                ->when($search !== '', fn ($q) => $q->where('title', 'like', SqlSearch::containsPattern($search)))
                ->when($moduleId !== null, fn ($q) => $q->where('module_id', $moduleId))
                ->when($status === 'active', fn ($q) => $q->where('is_active', true))
                ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
                ->orderBy('title')
                ->paginate(15)
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Formation, 'Créer une formation');
    }

    public function store(Request $request, NotificationDispatcher $dispatcher, ImageSanitizer $imageSanitizer): RedirectResponse
    {
        $validated = $request->validate($this->rules());
        $imagePath = $validated['image_path'] ?? null;

        if ($request->hasFile('image')) {
            $imagePath = $imageSanitizer->storeSanitizedImage($request->file('image'), 'catalog-images/formations', 'public');
        }

        unset($validated['image'], $validated['remove_image']);
        $validated['image_path'] = $imagePath;

        $formation = Formation::create($validated);

        if ($formation->is_active) {
            $dispatcher->notifyAll(
                'Nouvelle formation disponible',
                "Découvrez la formation « {$formation->title} » dans le catalogue EDC.",
                'formation',
            );
        }

        return redirect()
            ->route($request->boolean('stay') ? 'admin.formations.create' : 'admin.formations.index')
            ->with('success', 'La formation a été créée.');
    }

    public function edit(Formation $formation): View
    {
        return $this->form($formation, 'Modifier la formation');
    }

    public function update(Request $request, Formation $formation, ImageSanitizer $imageSanitizer): RedirectResponse
    {
        $validated = $request->validate($this->rules($formation));
        $currentImage = $formation->image_path;

        if ($request->boolean('remove_image') && is_string($currentImage) && ! str_starts_with($currentImage, 'http')) {
            Storage::disk('public')->delete($currentImage);
            $currentImage = null;
        }

        if ($request->hasFile('image')) {
            if (is_string($currentImage) && ! str_starts_with($currentImage, 'http')) {
                Storage::disk('public')->delete($currentImage);
            }
            $currentImage = $imageSanitizer->storeSanitizedImage($request->file('image'), 'catalog-images/formations', 'public');
        } elseif (array_key_exists('image_path', $validated) && $validated['image_path'] !== null) {
            $currentImage = $validated['image_path'];
        }

        unset($validated['image'], $validated['remove_image']);
        $validated['image_path'] = $currentImage;

        $formation->update($validated);

        return redirect()
            ->route('admin.formations.index')
            ->with('success', 'La formation a été mise à jour.');
    }

    public function destroy(Formation $formation): RedirectResponse
    {
        if ($formation->enrollments()->exists()) {
            return back()->withErrors([
                'record' => 'Cette formation a déjà des inscriptions et ne peut pas être supprimée.',
            ]);
        }

        if (is_string($formation->image_path) && ! str_starts_with($formation->image_path, 'http')) {
            Storage::disk('public')->delete($formation->image_path);
        }

        $formation->delete();

        return redirect()
            ->route('admin.formations.index')
            ->with('success', 'La formation a été supprimée.');
    }

    private function form(Formation $formation, string $title): View
    {
        $currentImageUrl = null;
        if (is_string($formation->image_path) && trim($formation->image_path) !== '') {
            $raw = trim($formation->image_path);
            $currentImageUrl = (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://'))
                ? $raw
                : Storage::disk('public')->url($raw);
        }

        return view('admin.catalog.form', [
            'title' => $title,
            'routePrefix' => 'admin.formations',
            'item' => $formation->exists ? $formation : null,
            'fields' => [
                [
                    'name' => 'module_id',
                    'label' => 'Module',
                    'type' => 'select',
                    'required' => true,
                    'options' => Module::query()->orderBy('name')->pluck('name', 'id')->all(),
                ],
                ['name' => 'title', 'label' => 'Nom de la formation', 'required' => true],
                ['name' => 'slug', 'label' => 'Slug', 'required' => true],
                ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'required' => true],
                [
                    'name' => 'objectives',
                    'label' => 'Ce que vous allez apprendre (facultatif — 1 point par ligne)',
                    'type' => 'textarea',
                    'placeholder' => "Créer un site web professionnel\nPublier votre projet en ligne\nMaîtriser les bonnes pratiques",
                ],
                [
                    'name' => 'prerequisites',
                    'label' => 'Prérequis / Public cible (facultatif)',
                    'type' => 'textarea',
                    'placeholder' => 'Aucun prérequis technique — accessible aux débutants motivés.',
                ],
                ['name' => 'price', 'label' => 'Tarif indicatif (FCFA)', 'type' => 'number', 'min' => 0, 'required' => true],
                ['name' => 'min_payment_amount', 'label' => 'Montant minimum à payer en cas de paiement partiel (FCFA, facultatif)', 'type' => 'number', 'min' => 0],
                ['name' => 'chariow_product_id', 'label' => 'ID produit Chariow à prix fixe (facultatif, ex. prd_...)', 'placeholder' => 'prd_...'],
                ['name' => 'duration', 'label' => 'Durée', 'required' => true],
                [
                    'name' => 'image',
                    'label' => 'Image de couverture (JPG, PNG, WebP — max 4 Mo)',
                    'type' => 'image',
                    'current_url' => $currentImageUrl,
                ],
                ['name' => 'sort_order', 'label' => 'Ordre', 'type' => 'number', 'min' => 0, 'default' => 0],
                ['name' => 'is_active', 'label' => 'Formation active', 'type' => 'checkbox', 'default' => true],
            ],
        ]);
    }

    private function rules(?Formation $formation = null): array
    {
        return [
            'module_id' => ['required', 'integer', 'exists:modules,id'],
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                'alpha_dash',
                Rule::unique('formations', 'slug')->ignore($formation?->id),
            ],
            'description' => ['required', 'string'],
            'objectives' => ['nullable', 'string', 'max:3000'],
            'prerequisites' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'integer', 'min:0'],
            'min_payment_amount' => ['nullable', 'integer', 'min:0', 'lte:price'],
            'chariow_product_id' => ['nullable', 'string', 'max:64'],
            'duration' => ['required', 'string', 'max:120'],
            'image_path' => ['nullable', 'string', 'max:2048'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:4096'],
            'remove_image' => ['nullable', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
