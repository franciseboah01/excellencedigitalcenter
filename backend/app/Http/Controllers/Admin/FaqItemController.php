<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\FaqItem;
use App\Support\SqlSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FaqItemController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();
        $category = $request->string('category')->trim()->toString();
        $status = $request->string('status')->trim()->toString();

        $items = FaqItem::query()
            ->when($search !== '', fn ($q) => $q->where('question', 'like', SqlSearch::containsPattern($search))->orWhere('answer', 'like', SqlSearch::containsPattern($search)))
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        $categories = FaqItem::query()
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return view('admin.faq.index', [
            'items' => $items,
            'categories' => $categories,
            'search' => $search,
            'selectedCategory' => $category,
            'selectedStatus' => $status,
        ]);
    }

    public function create(): View
    {
        return view('admin.faq.form', ['item' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateFaq($request);

        $item = FaqItem::create([
            'category' => trim($validated['category']),
            'question' => trim($validated['question']),
            'answer' => trim($validated['answer']),
            'sort_order' => (int) $validated['sort_order'],
            'is_active' => (bool) $validated['is_active'],
        ]);

        AuditLog::record($request, 'faq.created', AuditLog::CATEGORY_OPERATION, "Ajout d’une question FAQ : « {$item->question} ».", $item);

        return redirect()
            ->route($request->boolean('stay') ? 'admin.faq.create' : 'admin.faq.index')
            ->with('success', 'La question FAQ a été ajoutée.');
    }

    public function edit(FaqItem $faq): View
    {
        return view('admin.faq.form', ['item' => $faq]);
    }

    public function update(Request $request, FaqItem $faq): RedirectResponse
    {
        $validated = $this->validateFaq($request);

        $faq->update([
            'category' => trim($validated['category']),
            'question' => trim($validated['question']),
            'answer' => trim($validated['answer']),
            'sort_order' => (int) $validated['sort_order'],
            'is_active' => (bool) $validated['is_active'],
        ]);

        AuditLog::record($request, 'faq.updated', AuditLog::CATEGORY_OPERATION, "Mise à jour de la question FAQ : « {$faq->question} ».", $faq);

        return redirect()
            ->route('admin.faq.index')
            ->with('success', 'La question FAQ a été mise à jour.');
    }

    public function destroy(Request $request, FaqItem $faq): RedirectResponse
    {
        $question = $faq->question;
        $faq->delete();

        AuditLog::record($request, 'faq.deleted', AuditLog::CATEGORY_OPERATION, "Suppression de la question FAQ : « {$question} ».");

        return redirect()
            ->route('admin.faq.index')
            ->with('success', 'La question FAQ a été supprimée.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateFaq(Request $request): array
    {
        return $request->validate([
            'category' => ['required', 'string', 'max:80'],
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:5000'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['required', 'boolean'],
        ], [
            'category.required' => 'Indiquez une catégorie (ex. Formations, Paiements, Compte).',
            'question.required' => 'La question est obligatoire.',
            'answer.required' => 'La réponse est obligatoire.',
        ]);
    }
}
