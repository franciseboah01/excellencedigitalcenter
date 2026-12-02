<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Formation;
use App\Models\Module;
use App\Services\NotificationDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FormationController extends Controller
{
    public function index(): View
    {
        return view('admin.catalog.index', [
            'title' => 'Formations',
            'routePrefix' => 'admin.formations',
            'columns' => [
                ['label' => 'Formation', 'field' => 'title'],
                ['label' => 'Module', 'field' => 'module.name'],
                ['label' => 'Tarif (FCFA)', 'field' => 'price'],
                ['label' => 'État', 'field' => 'is_active', 'format' => 'status'],
            ],
            'items' => Formation::query()
                ->with('module:id,name')
                ->orderBy('title')
                ->paginate(15)
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Formation, 'Créer une formation');
    }

    public function store(Request $request, NotificationDispatcher $dispatcher): RedirectResponse
    {
        $formation = Formation::create($request->validate($this->rules()));

        if ($formation->is_active) {
            $dispatcher->notifyAll(
                'Nouvelle formation disponible',
                "Découvrez la formation « {$formation->title} » dans le catalogue EDC.",
                'formation',
            );
        }

        return redirect()
            ->route('admin.formations.index')
            ->with('success', 'La formation a été créée.');
    }

    public function edit(Formation $formation): View
    {
        return $this->form($formation, 'Modifier la formation');
    }

    public function update(Request $request, Formation $formation): RedirectResponse
    {
        $formation->update($request->validate($this->rules($formation)));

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

        $formation->delete();

        return redirect()
            ->route('admin.formations.index')
            ->with('success', 'La formation a été supprimée.');
    }

    private function form(Formation $formation, string $title): View
    {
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
                    'options' => Module::query()->orderBy('sort_order')->orderBy('name')->pluck('name', 'id')->all(),
                ],
                ['name' => 'title', 'label' => 'Nom de la formation', 'required' => true],
                ['name' => 'slug', 'label' => 'Slug', 'required' => true],
                ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'required' => true],
                ['name' => 'price', 'label' => 'Tarif indicatif (FCFA)', 'type' => 'number', 'min' => 0, 'required' => true],
                ['name' => 'min_payment_amount', 'label' => 'Montant minimum à payer en cas de paiement partiel (FCFA, facultatif)', 'type' => 'number', 'min' => 0],
                ['name' => 'duration', 'label' => 'Durée', 'required' => true],
                ['name' => 'image_path', 'label' => 'Chemin de l’image (facultatif)'],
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
            'price' => ['required', 'integer', 'min:0'],
            'min_payment_amount' => ['nullable', 'integer', 'min:0', 'lte:price'],
            'duration' => ['required', 'string', 'max:120'],
            'image_path' => ['nullable', 'string', 'max:2048'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
