@extends('admin.layout')

@section('title', 'Quiz & Certificats · Administration EDC')

@section('content')
    <div class="toolbar">
        <div>
            <h1>Quiz &amp; Certificats</h1>
            <p class="muted">Créez les QCM d’évaluation de vos formations et consultez les certificats délivrés.</p>
        </div>
        @if ($activeTab === 'quizzes')
            <a class="button" href="{{ route('admin.quizzes.create', $selectedFormationId ? ['formation_id' => $selectedFormationId] : []) }}">
                Ajouter
            </a>
        @endif
    </div>

    <nav class="tabs" aria-label="Onglets quiz et certificats">
        <a
            class="tab-link {{ $activeTab === 'quizzes' ? 'active' : '' }}"
            href="{{ route('admin.quizzes.index', ['tab' => 'quizzes']) }}"
        >
            Quiz
        </a>
        <a
            class="tab-link {{ $activeTab === 'certificates' ? 'active' : '' }}"
            href="{{ route('admin.quizzes.index', ['tab' => 'certificates']) }}"
        >
            Certificats délivrés
        </a>
    </nav>

    @if ($activeTab === 'quizzes')
        <form method="get" class="card" style="margin-bottom: 18px;">
            <input type="hidden" name="tab" value="quizzes">
            <div class="grid" style="align-items: end;">
                <div>
                    <label for="filter-quiz-search">Rechercher</label>
                    <input id="filter-quiz-search" name="search" value="{{ $search ?? '' }}" placeholder="Titre du quiz...">
                </div>
                <div>
                    <label for="filter-quiz-formation">Formation</label>
                    <select id="filter-quiz-formation" name="formation_id">
                        <option value="">---------------</option>
                        @foreach ($formations as $formation)
                            <option value="{{ $formation->id }}" @selected($selectedFormationId === $formation->id)>
                                {{ $formation->title }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter-quiz-status">État</label>
                    <select id="filter-quiz-status" name="status">
                        <option value="">---------------</option>
                        <option value="active" @selected(($selectedStatus ?? '') === 'active')>Actif</option>
                        <option value="inactive" @selected(($selectedStatus ?? '') === 'inactive')>Inactif</option>
                    </select>
                </div>
                <div class="actions">
                    <button type="submit">Filtrer</button>
                    @if ($selectedFormationId !== null || ($selectedStatus ?? '') !== '' || ($search ?? '') !== '')
                        <a class="button secondary" href="{{ route('admin.quizzes.index', ['tab' => 'quizzes']) }}">Réinitialiser</a>
                    @endif
                </div>
            </div>
        </form>

        @if ($quizzes->isEmpty())
            <div class="card">Aucun quiz enregistré pour le moment.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Formation</th>
                            <th>Quiz</th>
                            <th>Durée</th>
                            <th>Seuil</th>
                            <th>Questions</th>
                            <th>Tentatives</th>
                            <th>État</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($quizzes as $quiz)
                            <tr>
                                <td>{{ $quiz->formation?->title ?? '—' }}</td>
                                <td><strong>{{ $quiz->title }}</strong></td>
                                <td>{{ $quiz->duration_minutes }} min</td>
                                <td>{{ $quiz->passing_score }}%</td>
                                <td>{{ $quiz->questions_count }}</td>
                                <td>{{ $quiz->attempts_count }}</td>
                                <td>
                                    <span class="badge {{ $quiz->is_active ? 'active' : 'inactive' }}">
                                        {{ $quiz->is_active ? 'Publié' : 'Brouillon' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="actions">
                                        <a class="button secondary" href="{{ route('admin.quizzes.edit', $quiz) }}">Questions / Modifier</a>
                                        <a class="button secondary" href="{{ route('admin.quizzes.preview', $quiz) }}">Aperçu</a>
                                        <form method="post" action="{{ route('admin.quizzes.toggle-publish', $quiz) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="publish" value="{{ $quiz->is_active ? '0' : '1' }}">
                                            <button class="{{ $quiz->is_active ? 'secondary' : 'accent' }}" type="submit">
                                                {{ $quiz->is_active ? 'Dépublier' : 'Publier' }}
                                            </button>
                                        </form>
                                        <form
                                            method="post"
                                            action="{{ route('admin.quizzes.destroy', $quiz) }}"
                                            class="inline"
                                            data-confirm="Voulez-vous vraiment supprimer ce quiz et toutes ses questions ?"
                                            data-confirm-title="Supprimer le quiz ?"
                                            data-confirm-button="Supprimer"
                                            data-confirm-variant="danger"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button class="danger" type="submit">Supprimer</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination">{{ $quizzes->links() }}</div>
        @endif
    @else
        <form method="get" class="card" style="margin-bottom: 18px;">
            <input type="hidden" name="tab" value="certificates">
            <div class="grid" style="align-items: end;">
                <div>
                    <label for="filter-cert-search">Apprenant ou code certificat</label>
                    <input id="filter-cert-search" name="search" value="{{ $search ?? '' }}" placeholder="Nom, e-mail ou code EDC-...">
                </div>
                <div>
                    <label for="filter-cert-formation">Formation</label>
                    <select id="filter-cert-formation" name="formation_id">
                        <option value="">---------------</option>
                        @foreach ($formations as $formation)
                            <option value="{{ $formation->id }}" @selected($selectedFormationId === $formation->id)>
                                {{ $formation->title }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="actions">
                    <button type="submit">Filtrer</button>
                    @if ($selectedFormationId !== null || ($search ?? '') !== '')
                        <a class="button secondary" href="{{ route('admin.quizzes.index', ['tab' => 'certificates']) }}">Réinitialiser</a>
                    @endif
                </div>
            </div>
        </form>

        @if ($certificates->isEmpty())
            <div class="card">Aucun certificat n’a encore été délivré.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Apprenant</th>
                            <th>Formation</th>
                            <th>Score</th>
                            <th>Délivré le</th>
                            <th>Certificat</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($certificates as $cert)
                            <tr>
                                <td><code>{{ $cert->certificate_code }}</code></td>
                                <td>
                                    {{ $cert->user?->name ?? '—' }}<br>
                                    <span class="muted">{{ $cert->user?->email ?? '' }}</span>
                                </td>
                                <td>{{ $cert->formation?->title ?? '—' }}</td>
                                <td>{{ $cert->quizAttempt?->score !== null ? $cert->quizAttempt->score.'%' : '—' }}</td>
                                <td>{{ $cert->issued_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                <td>
                                    <a
                                        class="button secondary"
                                        href="{{ route('certificates.show', ['code' => $cert->certificate_code]) }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        Ouvrir
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination">{{ $certificates->links() }}</div>
        @endif
    @endif
@endsection
