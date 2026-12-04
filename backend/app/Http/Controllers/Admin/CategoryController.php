<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.catalog.index', [
            'title' => 'Catégories',
            'routePrefix' => 'admin.categories',
            'columns' => [
                ['label' => 'Nom', 'field' => 'name'],
                ['label' => 'Slug', 'field' => 'slug'],
                ['label' => 'Services liés', 'field' => 'services_count'],
                ['label' => 'État', 'field' => 'is_active', 'format' => 'status'],
            ],
            'items' => Category::query()
                ->withCount('services')
                ->orderBy('name')
                ->paginate(15)
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Category, 'Créer une catégorie');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());
        Category::create($validated);

        return redirect()
            ->route($request->boolean('stay') ? 'admin.categories.create' : 'admin.categories.index')
            ->with('success', 'La catégorie a été créée.');
    }

    public function edit(Category $category): View
    {
        return $this->form($category, 'Modifier la catégorie');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $category->update($request->validate($this->rules($category)));

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'La catégorie a été mise à jour.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->services()->exists()) {
            return back()->withErrors([
                'record' => 'Désactivez ou déplacez les services avant de supprimer cette catégorie.',
            ]);
        }

        $category->delete();

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'La catégorie a été supprimée.');
    }

    private function form(Category $category, string $title): View
    {
        return view('admin.catalog.form', [
            'title' => $title,
            'routePrefix' => 'admin.categories',
            'item' => $category->exists ? $category : null,
            'fields' => [
                ['name' => 'name', 'label' => 'Nom', 'required' => true],
                ['name' => 'slug', 'label' => 'Slug', 'required' => true],
                ['name' => 'description', 'label' => 'Description', 'type' => 'textarea'],
                ['name' => 'icon', 'label' => 'Icône (nom symbolique)'],
                ['name' => 'sort_order', 'label' => 'Ordre', 'type' => 'number', 'min' => 0, 'default' => 0],
                ['name' => 'is_active', 'label' => 'Catégorie active', 'type' => 'checkbox', 'default' => true],
            ],
        ]);
    }

    private function rules(?Category $category = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                'alpha_dash',
                Rule::unique('categories', 'slug')->ignore($category?->id),
            ],
            'description' => ['nullable', 'string'],
            'icon' => ['nullable', 'string', 'max:80'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
