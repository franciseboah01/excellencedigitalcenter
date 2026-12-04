<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Module;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ModuleController extends Controller
{
    public function index(): View
    {
        return view('admin.catalog.index', [
            'title' => 'Modules',
            'routePrefix' => 'admin.modules',
            'columns' => [
                ['label' => 'Module', 'field' => 'name'],
                ['label' => 'Slug', 'field' => 'slug'],
                ['label' => 'Formations liées', 'field' => 'formations_count'],
                ['label' => 'État', 'field' => 'is_active', 'format' => 'status'],
            ],
            'items' => Module::query()
                ->withCount('formations')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->paginate(15)
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Module, 'Créer un module');
    }

    public function store(Request $request): RedirectResponse
    {
        Module::create($request->validate($this->rules()));

        return redirect()
            ->route($request->boolean('stay') ? 'admin.modules.create' : 'admin.modules.index')
            ->with('success', 'Le module a été créé.');
    }

    public function edit(Module $module): View
    {
        return $this->form($module, 'Modifier le module');
    }

    public function update(Request $request, Module $module): RedirectResponse
    {
        $module->update($request->validate($this->rules($module)));

        return redirect()
            ->route('admin.modules.index')
            ->with('success', 'Le module a été mis à jour.');
    }

    public function destroy(Module $module): RedirectResponse
    {
        if ($module->formations()->exists()) {
            return back()->withErrors([
                'record' => 'Déplacez ou supprimez les formations avant de supprimer ce module.',
            ]);
        }

        $module->delete();

        return redirect()
            ->route('admin.modules.index')
            ->with('success', 'Le module a été supprimé.');
    }

    private function form(Module $module, string $title): View
    {
        return view('admin.catalog.form', [
            'title' => $title,
            'routePrefix' => 'admin.modules',
            'item' => $module->exists ? $module : null,
            'fields' => [
                ['name' => 'name', 'label' => 'Nom du module', 'required' => true],
                ['name' => 'slug', 'label' => 'Slug', 'required' => true],
                ['name' => 'description', 'label' => 'Description', 'type' => 'textarea'],
                ['name' => 'sort_order', 'label' => 'Ordre', 'type' => 'number', 'min' => 0, 'default' => 0],
                ['name' => 'is_active', 'label' => 'Module actif', 'type' => 'checkbox', 'default' => true],
            ],
        ]);
    }

    private function rules(?Module $module = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                'alpha_dash',
                Rule::unique('modules', 'slug')->ignore($module?->id),
            ],
            'description' => ['nullable', 'string'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
