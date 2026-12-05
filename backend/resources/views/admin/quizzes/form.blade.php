@extends('admin.layout')

@php($editing = $quiz !== null)

@section('title', ($editing ? 'Modifier le quiz' : 'Créer un quiz').' · Administration EDC')

@section('content')
    <div class="toolbar">
        <div>
            <h1>{{ $editing ? 'Quiz : '.$quiz->title : 'Créer un quiz' }}</h1>
            <p class="muted">
                Rattachez plusieurs quiz à une même formation (ex. Word, Excel, PowerPoint pour Bureautique), testez le rendu puis publiez.
            </p>
        </div>
        <div class="actions">
            @if ($editing)
                <a class="button secondary" href="{{ route('admin.quizzes.preview', $quiz) }}">Tester le quiz (Aperçu)</a>
                <form method="post" action="{{ route('admin.quizzes.toggle-publish', $quiz) }}" class="inline">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="publish" value="{{ $quiz->is_active ? '0' : '1' }}">
                    <button type="submit" class="{{ $quiz->is_active ? 'secondary' : 'accent' }}">
                        {{ $quiz->is_active ? 'Repasser en brouillon' : 'Publier le quiz' }}
                    </button>
                </form>
            @endif
            <a class="button secondary" href="{{ route('admin.quizzes.index') }}">Retour</a>
        </div>
    </div>

    <form
        class="card"
        style="margin-bottom: 22px;"
        method="post"
        action="{{ $editing ? route('admin.quizzes.update', $quiz) : route('admin.quizzes.store') }}"
    >
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <div class="field">
            <label for="formation_id">Formation</label>
            @php($selectedFormation = (string) old('formation_id', $quiz?->formation_id ?? $defaultFormationId ?? ''))
            <select id="formation_id" name="formation_id" required>
                <option value="">---------------</option>
                @foreach ($formations as $formation)
                    <option value="{{ $formation->id }}" @selected($selectedFormation === (string) $formation->id)>
                        {{ $formation->title }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="field">
            <label for="title">Titre du quiz</label>
            <input id="title" name="title" value="{{ old('title', $quiz?->title) }}" placeholder="Ex. Word, Excel, PowerPoint…" required>
        </div>

        <div class="field">
            <label for="description">Consignes (facultatif)</label>
            <textarea id="description" name="description">{{ old('description', $quiz?->description) }}</textarea>
        </div>

        <div class="grid" style="margin-bottom: 16px;">
            <div>
                <label for="duration_minutes">Durée (minutes)</label>
                <input id="duration_minutes" name="duration_minutes" type="number" min="1" max="180" value="{{ old('duration_minutes', $quiz?->duration_minutes ?? $quizDefaults['default_duration_minutes']) }}" required>
            </div>
            <div>
                <label for="passing_score">Score minimal de réussite (%)</label>
                <input id="passing_score" name="passing_score" type="number" min="1" max="100" value="{{ old('passing_score', $quiz?->passing_score ?? $quizDefaults['default_passing_score']) }}" required>
            </div>
        </div>

        <div class="field">
            <input type="hidden" name="is_active" value="0">
            <label>
                <input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $quiz?->is_active ?? false))>
                Publier immédiatement (laissez décoché pour rester en brouillon et tester en aperçu avant publication)
            </label>
        </div>

        <div class="actions">
            <button type="submit">Enregistrer</button>
            @if (! $editing)
                <button type="submit" name="stay" value="1" class="accent">Enregistrer et ajouter un autre</button>
            @endif
            <a class="button secondary" href="{{ route('admin.quizzes.index') }}">Annuler</a>
        </div>
    </form>

    @if ($editing)
        <section class="card" style="margin-bottom: 22px;">
            <h2 style="margin-top: 0;">Ajouter une question</h2>
            <form method="post" action="{{ route('admin.quizzes.questions.store', $quiz) }}">
                @csrf
                <div class="field">
                    <label for="question">Énoncé de la question</label>
                    <textarea id="question" name="question" required placeholder="Ex. Quel est le logiciel utilisé pour créer des présentations ?">{{ old('question') }}</textarea>
                </div>

                <div class="grid" style="margin-bottom: 16px;">
                    <div>
                        <label for="option-0">Choix A</label>
                        <input id="option-0" name="options[0]" value="{{ old('options.0') }}" required>
                    </div>
                    <div>
                        <label for="option-1">Choix B</label>
                        <input id="option-1" name="options[1]" value="{{ old('options.1') }}" required>
                    </div>
                    <div>
                        <label for="option-2">Choix C (facultatif)</label>
                        <input id="option-2" name="options[2]" value="{{ old('options.2') }}">
                    </div>
                    <div>
                        <label for="option-3">Choix D (facultatif)</label>
                        <input id="option-3" name="options[3]" value="{{ old('options.3') }}">
                    </div>
                </div>

                <div class="field">
                    <label for="correct_option_index">Bonne réponse</label>
                    <select id="correct_option_index" name="correct_option_index" required>
                        <option value="">---------------</option>
                        <option value="0" @selected((string) old('correct_option_index') === '0')>Choix A</option>
                        <option value="1" @selected((string) old('correct_option_index') === '1')>Choix B</option>
                        <option value="2" @selected((string) old('correct_option_index') === '2')>Choix C</option>
                        <option value="3" @selected((string) old('correct_option_index') === '3')>Choix D</option>
                    </select>
                </div>

                <button type="submit">Ajouter la question</button>
            </form>
        </section>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Question</th>
                        <th>Choix</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($quiz->questions as $index => $q)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>
                                <strong>{{ $q->question }}</strong>
                                <details style="margin-top: 10px;">
                                    <summary style="cursor: pointer; color: #93c5fd; font-weight: 700; font-size: .88rem;">
                                        Modifier cette question
                                    </summary>
                                    <form
                                        method="post"
                                        action="{{ route('admin.quizzes.questions.update', [$quiz, $q]) }}"
                                        style="margin-top: 10px; padding: 12px; background: #141428; border: 1px solid #2d2d4a; border-radius: 10px;"
                                    >
                                        @csrf
                                        @method('PUT')
                                        <div class="field">
                                            <label for="edit-question-{{ $q->id }}">Énoncé</label>
                                            <textarea id="edit-question-{{ $q->id }}" name="question" required>{{ $q->question }}</textarea>
                                        </div>
                                        <div class="grid" style="margin-bottom: 12px;">
                                            @for ($optIdx = 0; $optIdx < 4; $optIdx++)
                                                <div>
                                                    <label for="edit-option-{{ $q->id }}-{{ $optIdx }}">
                                                        Choix {{ chr(65 + $optIdx) }}{{ $optIdx >= 2 ? ' (facultatif)' : '' }}
                                                    </label>
                                                    <input
                                                        id="edit-option-{{ $q->id }}-{{ $optIdx }}"
                                                        name="options[{{ $optIdx }}]"
                                                        value="{{ $q->options[$optIdx] ?? '' }}"
                                                        @required($optIdx < 2)
                                                    >
                                                </div>
                                            @endfor
                                        </div>
                                        <div class="grid" style="margin-bottom: 12px;">
                                            <div>
                                                <label for="edit-correct-{{ $q->id }}">Bonne réponse</label>
                                                <select id="edit-correct-{{ $q->id }}" name="correct_option_index" required>
                                                    @for ($optIdx = 0; $optIdx < 4; $optIdx++)
                                                        <option value="{{ $optIdx }}" @selected((int) $q->correct_option_index === $optIdx)>
                                                            Choix {{ chr(65 + $optIdx) }}
                                                        </option>
                                                    @endfor
                                                </select>
                                            </div>
                                            <div>
                                                <label for="edit-order-{{ $q->id }}">Ordre</label>
                                                <input id="edit-order-{{ $q->id }}" name="sort_order" type="number" min="0" value="{{ $q->sort_order }}">
                                            </div>
                                        </div>
                                        <button type="submit">Enregistrer la question</button>
                                    </form>
                                </details>
                            </td>
                            <td>
                                <ul style="margin: 0; padding-left: 18px;">
                                    @foreach ($q->options as $optIndex => $optText)
                                        <li style="{{ $optIndex === $q->correct_option_index ? 'color: #8be6bf; font-weight: 700;' : '' }}">
                                            {{ $optText }}@if ($optIndex === $q->correct_option_index) ✓@endif
                                        </li>
                                    @endforeach
                                </ul>
                            </td>
                            <td>
                                <form
                                    method="post"
                                    action="{{ route('admin.quizzes.questions.destroy', [$quiz, $q]) }}"
                                    class="inline"
                                    data-confirm="Voulez-vous vraiment supprimer cette question ?"
                                    data-confirm-title="Supprimer la question ?"
                                    data-confirm-button="Supprimer"
                                    data-confirm-variant="danger"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button class="danger" type="submit">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4">Aucune question ajoutée pour le moment.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
@endsection
