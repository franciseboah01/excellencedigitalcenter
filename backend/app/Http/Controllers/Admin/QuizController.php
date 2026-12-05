<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Certificate;
use App\Models\Formation;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Support\SqlSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QuizController extends Controller
{
    public function index(Request $request): View
    {
        $activeTab = $request->query('tab', 'quizzes');
        if (! in_array($activeTab, ['quizzes', 'certificates'], true)) {
            $activeTab = 'quizzes';
        }

        $formationId = $request->integer('formation_id') ?: null;
        $status = $request->string('status')->trim()->toString();
        $search = $request->string('search')->trim()->toString();
        $assignedIds = $request->user()->isInstructor() ? $request->user()->assignedFormationIds() : null;

        return view('admin.quizzes.index', [
            'activeTab' => $activeTab,
            'selectedFormationId' => $formationId,
            'selectedStatus' => $status,
            'search' => $search,
            'formations' => Formation::query()
                ->when($assignedIds !== null, fn ($q) => $q->whereIn('id', $assignedIds))
                ->orderBy('title')
                ->get(['id', 'title']),
            'quizzes' => Quiz::query()
                ->with('formation:id,title')
                ->withCount(['questions', 'attempts'])
                ->when($assignedIds !== null, fn ($query) => $query->whereIn('formation_id', $assignedIds))
                ->when($formationId !== null, fn ($query) => $query->where('formation_id', $formationId))
                ->when($status === 'active', fn ($query) => $query->where('is_active', true))
                ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
                ->when($search !== '', fn ($query) => $query->where('title', 'like', SqlSearch::containsPattern($search)))
                ->orderByDesc('id')
                ->paginate(20, ['*'], 'quizzes_page')
                ->withQueryString(),
            'certificates' => Certificate::query()
                ->with(['user:id,name,email', 'formation:id,title', 'quizAttempt:id,score'])
                ->when($assignedIds !== null, fn ($query) => $query->whereIn('formation_id', $assignedIds))
                ->when($formationId !== null, fn ($query) => $query->where('formation_id', $formationId))
                ->when($search !== '', function ($query) use ($search): void {
                    $query->where(function ($sub) use ($search): void {
                        $sub->where('certificate_code', 'like', SqlSearch::containsPattern($search))
                            ->orWhereHas('user', fn ($u) => $u->where('name', 'like', SqlSearch::containsPattern($search))->orWhere('email', 'like', SqlSearch::containsPattern($search)));
                    });
                })
                ->orderByDesc('issued_at')
                ->orderByDesc('id')
                ->paginate(20, ['*'], 'certificates_page')
                ->withQueryString(),
        ]);
    }

    public function create(Request $request): View
    {
        $assignedIds = $request->user()->isInstructor() ? $request->user()->assignedFormationIds() : null;

        return view('admin.quizzes.form', [
            'quiz' => null,
            'formations' => Formation::query()
                ->when($assignedIds !== null, fn ($q) => $q->whereIn('id', $assignedIds))
                ->orderBy('title')
                ->get(['id', 'title']),
            'defaultFormationId' => $request->integer('formation_id') ?: null,
            'quizDefaults' => AppSetting::quizSettings(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateQuiz($request);
        $this->authorizeFormation($request, (int) $validated['formation_id']);

        $quiz = Quiz::create([
            'formation_id' => $validated['formation_id'],
            'title' => trim($validated['title']),
            'description' => filled($validated['description'] ?? null) ? trim((string) $validated['description']) : null,
            'duration_minutes' => (int) $validated['duration_minutes'],
            'passing_score' => (int) $validated['passing_score'],
            'is_active' => (bool) $validated['is_active'],
        ]);

        if ($request->boolean('stay')) {
            return redirect()
                ->route('admin.quizzes.create', ['formation_id' => $validated['formation_id']])
                ->with('success', 'Le quiz a été créé.');
        }

        return redirect()
            ->route('admin.quizzes.edit', $quiz)
            ->with('success', 'Le quiz a été créé. Ajoutez maintenant ses questions ci-dessous.');
    }

    public function edit(Request $request, Quiz $quiz): View
    {
        $this->authorizeFormation($request, (int) $quiz->formation_id);
        $assignedIds = $request->user()->isInstructor() ? $request->user()->assignedFormationIds() : null;
        $quiz->load('questions');

        return view('admin.quizzes.form', [
            'quiz' => $quiz,
            'formations' => Formation::query()
                ->when($assignedIds !== null, fn ($q) => $q->whereIn('id', $assignedIds))
                ->orderBy('title')
                ->get(['id', 'title']),
            'defaultFormationId' => $quiz->formation_id,
            'quizDefaults' => AppSetting::quizSettings(),
        ]);
    }

    public function update(Request $request, Quiz $quiz): RedirectResponse
    {
        $this->authorizeFormation($request, (int) $quiz->formation_id);
        $validated = $this->validateQuiz($request);
        $this->authorizeFormation($request, (int) $validated['formation_id']);

        $quiz->update([
            'formation_id' => $validated['formation_id'],
            'title' => trim($validated['title']),
            'description' => filled($validated['description'] ?? null) ? trim((string) $validated['description']) : null,
            'duration_minutes' => (int) $validated['duration_minutes'],
            'passing_score' => (int) $validated['passing_score'],
            'is_active' => (bool) $validated['is_active'],
        ]);

        return redirect()
            ->route('admin.quizzes.edit', $quiz)
            ->with('success', 'Le quiz a été mis à jour.');
    }

    public function destroy(Request $request, Quiz $quiz): RedirectResponse
    {
        $this->authorizeFormation($request, (int) $quiz->formation_id);
        $quiz->delete();

        return redirect()
            ->route('admin.quizzes.index')
            ->with('success', 'Le quiz a été supprimé.');
    }

    public function preview(Request $request, Quiz $quiz): View
    {
        $this->authorizeFormation($request, (int) $quiz->formation_id);
        $quiz->load(['formation:id,title', 'questions']);

        return view('admin.quizzes.preview', [
            'quiz' => $quiz,
        ]);
    }

    public function togglePublish(Request $request, Quiz $quiz): RedirectResponse
    {
        $this->authorizeFormation($request, (int) $quiz->formation_id);

        $publish = $request->has('publish')
            ? $request->boolean('publish')
            : ! $quiz->is_active;

        if ($publish && $quiz->questions()->count() === 0) {
            return back()->with('error', 'Ajoutez au moins une question avant de publier ce quiz.');
        }

        $quiz->update(['is_active' => $publish]);

        return back()->with(
            'success',
            $publish
                ? "Le quiz « {$quiz->title} » est maintenant publié et visible par les apprenants."
                : "Le quiz « {$quiz->title} » a été repassé en brouillon.",
        );
    }

    public function storeQuestion(Request $request, Quiz $quiz): RedirectResponse
    {
        $this->authorizeFormation($request, (int) $quiz->formation_id);
        $parsed = $this->validateQuestionPayload($request);
        if ($parsed instanceof RedirectResponse) {
            return $parsed;
        }

        $quiz->questions()->create([
            'question' => $parsed['question'],
            'options' => $parsed['options'],
            'correct_option_index' => $parsed['correct_option_index'],
            'sort_order' => $parsed['sort_order'] ?? ($quiz->questions()->count() + 1),
        ]);

        return redirect()
            ->route('admin.quizzes.edit', $quiz)
            ->with('success', 'La question a été ajoutée au quiz.');
    }

    public function updateQuestion(Request $request, Quiz $quiz, QuizQuestion $question): RedirectResponse
    {
        $this->authorizeFormation($request, (int) $quiz->formation_id);
        if ($question->quiz_id !== $quiz->id) {
            abort(404);
        }

        $parsed = $this->validateQuestionPayload($request);
        if ($parsed instanceof RedirectResponse) {
            return $parsed;
        }

        $question->update([
            'question' => $parsed['question'],
            'options' => $parsed['options'],
            'correct_option_index' => $parsed['correct_option_index'],
            'sort_order' => $parsed['sort_order'] ?? $question->sort_order,
        ]);

        return redirect()
            ->route('admin.quizzes.edit', $quiz)
            ->with('success', 'La question a été mise à jour.');
    }

    public function destroyQuestion(Request $request, Quiz $quiz, QuizQuestion $question): RedirectResponse
    {
        $this->authorizeFormation($request, (int) $quiz->formation_id);
        if ($question->quiz_id !== $quiz->id) {
            abort(404);
        }

        $question->delete();

        return redirect()
            ->route('admin.quizzes.edit', $quiz)
            ->with('success', 'La question a été supprimée.');
    }

    /**
     * @return array{question: string, options: array<int, string>, correct_option_index: int, sort_order: ?int}|RedirectResponse
     */
    private function validateQuestionPayload(Request $request): array|RedirectResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'max:2000'],
            'options' => ['required', 'array', 'min:2', 'max:6'],
            'options.*' => ['nullable', 'string', 'max:500'],
            'correct_option_index' => ['required', 'integer', 'min:0', 'max:5'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ], [
            'question.required' => 'Saisissez l’énoncé de la question.',
            'correct_option_index.required' => 'Sélectionnez la bonne réponse.',
        ]);

        $options = [];
        $indexMap = [];
        foreach ($validated['options'] as $rawIndex => $optionText) {
            $trimmed = is_string($optionText) ? trim($optionText) : '';
            if ($trimmed !== '') {
                $indexMap[$rawIndex] = count($options);
                $options[] = $trimmed;
            }
        }

        if (count($options) < 2) {
            return back()
                ->withInput()
                ->withErrors(['options' => 'Renseignez au moins 2 choix de réponse.']);
        }

        $requestedCorrect = (int) $validated['correct_option_index'];
        if (! array_key_exists($requestedCorrect, $indexMap)) {
            return back()
                ->withInput()
                ->withErrors(['correct_option_index' => 'La bonne réponse sélectionnée ne peut pas être vide.']);
        }

        return [
            'question' => trim($validated['question']),
            'options' => $options,
            'correct_option_index' => $indexMap[$requestedCorrect],
            'sort_order' => isset($validated['sort_order']) ? (int) $validated['sort_order'] : null,
        ];
    }

    private function authorizeFormation(Request $request, int $formationId): void
    {
        if ($request->user()->isInstructor() && ! in_array($formationId, $request->user()->assignedFormationIds(), true)) {
            abort(403, 'Cette formation ne vous est pas assignée.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function validateQuiz(Request $request): array
    {
        return $request->validate([
            'formation_id' => ['required', 'integer', 'exists:formations,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:180'],
            'passing_score' => ['required', 'integer', 'min:1', 'max:100'],
            'is_active' => ['required', 'boolean'],
        ], [
            'formation_id.required' => 'Sélectionnez une formation.',
            'title.required' => 'Le titre du quiz est obligatoire.',
            'duration_minutes.required' => 'Indiquez la durée en minutes.',
            'passing_score.required' => 'Indiquez le score minimal de réussite (%).',
        ]);
    }
}
