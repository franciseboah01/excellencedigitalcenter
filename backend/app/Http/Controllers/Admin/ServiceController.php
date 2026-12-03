<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Service;
use App\Services\NotificationDispatcher;
use App\Support\SqlSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();
        $categoryId = $request->integer('category_id') ?: null;
        $status = $request->string('status')->trim()->toString();

        return view('admin.catalog.index', [
            'title' => 'Services',
            'routePrefix' => 'admin.services',
            'filters' => [
                ['name' => 'search', 'label' => 'Rechercher', 'value' => $search, 'placeholder' => 'Nom du service...'],
                [
                    'name' => 'category_id',
                    'label' => 'Catégorie',
                    'type' => 'select',
                    'value' => $categoryId,
                    'options' => Category::query()->orderBy('name')->pluck('name', 'id')->all(),
                ],
                [
                    'name' => 'status',
                    'label' => 'État',
                    'type' => 'select',
                    'value' => $status,
                    'options' => ['active' => 'Actif', 'inactive' => 'Inactif'],
                ],
            ],
            'hasActiveFilters' => $search !== '' || $categoryId !== null || $status !== '',
            'columns' => [
                ['label' => 'Service', 'field' => 'title'],
                ['label' => 'Catégorie', 'field' => 'category.name'],
                ['label' => 'Tarif (FCFA)', 'field' => 'price'],
                ['label' => 'État', 'field' => 'is_active', 'format' => 'status'],
            ],
            'items' => Service::query()
                ->with('category:id,name')
                ->when($search !== '', fn ($q) => $q->where('title', 'like', SqlSearch::containsPattern($search)))
                ->when($categoryId !== null, fn ($q) => $q->where('category_id', $categoryId))
                ->when($status === 'active', fn ($q) => $q->where('is_active', true))
                ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
                ->orderBy('title')
                ->paginate(15)
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Service, 'Créer un service');
    }

    public function store(Request $request, NotificationDispatcher $dispatcher): RedirectResponse
    {
        $service = Service::create($request->validate($this->rules()));

        if ($service->is_active) {
            $dispatcher->notifyAll(
                'Nouveau service disponible',
                "Découvrez le service « {$service->title} » dans l’application EDC.",
                'service',
            );
        }

        return redirect()
            ->route('admin.services.index')
            ->with('success', 'Le service a été créé.');
    }

    public function edit(Service $service): View
    {
        return $this->form($service, 'Modifier le service');
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        $service->update($request->validate($this->rules($service)));

        return redirect()
            ->route('admin.services.index')
            ->with('success', 'Le service a été mis à jour.');
    }

    public function destroy(Service $service): RedirectResponse
    {
        if ($service->serviceRequests()->exists()) {
            return back()->withErrors([
                'record' => 'Ce service est lié à des demandes et ne peut pas être supprimé.',
            ]);
        }

        $service->delete();

        return redirect()
            ->route('admin.services.index')
            ->with('success', 'Le service a été supprimé.');
    }

    private function form(Service $service, string $title): View
    {
        return view('admin.catalog.form', [
            'title' => $title,
            'routePrefix' => 'admin.services',
            'item' => $service->exists ? $service : null,
            'fields' => [
                [
                    'name' => 'category_id',
                    'label' => 'Catégorie',
                    'type' => 'select',
                    'required' => true,
                    'options' => Category::query()->orderBy('name')->pluck('name', 'id')->all(),
                ],
                ['name' => 'title', 'label' => 'Nom du service', 'required' => true],
                ['name' => 'slug', 'label' => 'Slug', 'required' => true],
                ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'required' => true],
                ['name' => 'price', 'label' => 'Tarif en FCFA (vide si sur devis)', 'type' => 'number', 'min' => 0],
                ['name' => 'icon', 'label' => 'Icône (nom symbolique)'],
                ['name' => 'sort_order', 'label' => 'Ordre', 'type' => 'number', 'min' => 0, 'default' => 0],
                ['name' => 'is_active', 'label' => 'Service actif', 'type' => 'checkbox', 'default' => true],
            ],
        ]);
    }

    private function rules(?Service $service = null): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                'alpha_dash',
                Rule::unique('services', 'slug')->ignore($service?->id),
            ],
            'description' => ['required', 'string'],
            'price' => ['nullable', 'integer', 'min:0'],
            'icon' => ['nullable', 'string', 'max:80'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
