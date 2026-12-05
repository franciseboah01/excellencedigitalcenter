@extends('admin.layout')

@section('title', 'T B Formateur · Administration EDC')

@section('content')
    <div class="toolbar">
        <div>
            <h1>Tableau de bord Formateur</h1>
            <p class="muted">
                {{ $isInstructor ? 'Suivi pédagogique de vos formations assignées, apprenants, exercices, quiz et visioconférences.' : 'Vue pédagogique globale des formations, apprenants, exercices et quiz.' }}
            </p>
        </div>
        <div class="actions">
            @if (auth()->user()?->canAccessAdminSection('courses'))
                <a class="button" href="{{ route('admin.courses.create') }}">+ Ajouter un cours</a>
            @endif
            @if (auth()->user()?->canAccessAdminSection('video_sessions'))
                <a class="button secondary" href="{{ route('admin.video-sessions.create') }}">+ Planifier une visio</a>
            @endif
        </div>
    </div>

    <section class="grid" style="margin-bottom: 22px;">
        <div class="card">
            <div class="muted" style="font-size: .85rem;">Formations suivies</div>
            <div style="font-size: 1.9rem; font-weight: 800; margin-top: 6px;">{{ $kpis['formations'] }}</div>
        </div>
        <div class="card">
            <div class="muted" style="font-size: .85rem;">Apprenants inscrits</div>
            <div style="font-size: 1.9rem; font-weight: 800; margin-top: 6px; color: #8be6bf;">{{ $kpis['learners'] }}</div>
        </div>
        <div class="card">
            <div class="muted" style="font-size: .85rem;">Cours &amp; ressources publiés</div>
            <div style="font-size: 1.9rem; font-weight: 800; margin-top: 6px;">{{ $kpis['resources'] }}</div>
        </div>
        <div class="card">
            <div class="muted" style="font-size: .85rem;">Quiz réussis · Certificats</div>
            <div style="font-size: 1.9rem; font-weight: 800; margin-top: 6px; color: #ffd60a;">
                {{ $kpis['quiz_pass_rate'] }}% <span class="muted" style="font-size: .9rem; font-weight: 600;">({{ $kpis['certificates'] }} cert.)</span>
            </div>
        </div>
    </section>

    <div class="grid" style="margin-bottom: 22px; align-items: start;">
        <section class="card">
            <div class="toolbar" style="margin-bottom: 12px;">
                <h2 style="margin: 0; font-size: 1.1rem;">Prochaines visioconférences</h2>
                @if (auth()->user()?->canAccessAdminSection('video_sessions'))
                    <a href="{{ route('admin.video-sessions.index') }}" style="font-size: .88rem;">Tout voir →</a>
                @endif
            </div>
            @if ($upcomingSessions->isEmpty())
                <p class="muted" style="margin: 0;">Aucune séance de visioconférence programmée prochainement.</p>
            @else
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    @foreach ($upcomingSessions as $session)
                        <div style="padding: 12px; border-radius: 10px; background: #10101d; border: 1px solid #34344d; display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;">
                            <div>
                                <strong>{{ $session->title }}</strong>
                                <div class="muted" style="font-size: .84rem;">
                                    {{ $session->formation?->title ?? 'Formation' }} · {{ $session->scheduled_at?->format('d/m/Y à H:i') }} ({{ $session->duration_minutes }} min)
                                </div>
                            </div>
                            <a href="{{ $session->meeting_url }}" target="_blank" rel="noopener noreferrer" class="button accent" style="padding: 6px 11px; font-size: .84rem;">
                                Rejoindre ↗
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="card">
            <div class="toolbar" style="margin-bottom: 12px;">
                <h2 style="margin: 0; font-size: 1.1rem;">Mes formations</h2>
                <span class="badge">{{ $formations->count() }}</span>
            </div>
            @if ($formations->isEmpty())
                <p class="muted" style="margin: 0;">Aucun module de formation ne vous est encore assigné.</p>
            @else
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    @foreach ($formations as $formation)
                        <div style="padding: 12px; border-radius: 10px; background: #10101d; border: 1px solid #34344d; display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap;">
                            <div>
                                <strong>{{ $formation->title }}</strong>
                                <div class="muted" style="font-size: .83rem;">
                                    {{ $formation->module?->name ?? '' }} · {{ $formation->enrollments_count }} inscrit(s) · {{ $formation->resources_count }} cours/ressources · {{ $formation->quizzes_count }} quiz
                                </div>
                            </div>
                            <div class="actions">
                                @if (auth()->user()?->canAccessAdminSection('courses'))
                                    <a class="button secondary" style="padding: 5px 9px; font-size: .8rem;" href="{{ route('admin.courses.create', ['formation_id' => $formation->id]) }}">+ Cours</a>
                                @endif
                                @if (auth()->user()?->canAccessAdminSection('quizzes'))
                                    <a class="button secondary" style="padding: 5px 9px; font-size: .8rem;" href="{{ route('admin.quizzes.index', ['formation_id' => $formation->id]) }}">Quiz</a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    <section class="card">
        <div class="toolbar" style="margin-bottom: 14px;">
            <div>
                <h2 style="margin: 0; font-size: 1.15rem;">Suivi des apprenants inscrits</h2>
                <p class="muted" style="margin: 4px 0 0; font-size: .88rem;">Progression sur les cours, exercices terminés, résultats aux quiz et certificats obtenus.</p>
            </div>
        </div>

        <form method="get" style="margin-bottom: 16px;">
            <div class="grid" style="align-items: end;">
                <div>
                    <label for="filter-formation">Formation</label>
                    <select id="filter-formation" name="formation_id">
                        <option value="">---------------</option>
                        @foreach ($formations as $formation)
                            <option value="{{ $formation->id }}" @selected($selectedFormationId === $formation->id)>
                                {{ $formation->title }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter-search">Rechercher un apprenant</label>
                    <input id="filter-search" name="search" value="{{ $search }}" placeholder="Nom, e-mail ou téléphone...">
                </div>
                <div class="actions">
                    <button type="submit">Filtrer</button>
                    @if ($selectedFormationId !== null || $search !== '')
                        <a class="button secondary" href="{{ route('admin.instructor-dashboard') }}">Réinitialiser</a>
                    @endif
                </div>
            </div>
        </form>

        @if ($learnerRows->isEmpty())
            <p class="muted" style="margin: 0;">Aucun apprenant inscrit ne correspond à ce filtre pour le moment.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Apprenant</th>
                            <th>Formation</th>
                            <th>Accès</th>
                            <th>Progression cours</th>
                            <th>Exercices</th>
                            <th>Quiz</th>
                            <th>Certificat</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($learnerRows as $row)
                            @php($enrollment = $row['enrollment'])
                            <tr>
                                <td>
                                    <strong>{{ $enrollment->user?->name ?? '—' }}</strong><br>
                                    <span class="muted" style="font-size: .84rem;">{{ $enrollment->user?->email ?? '' }}</span>
                                    @if ($enrollment->user?->phone)
                                        <div class="muted" style="font-size: .82rem;">{{ $enrollment->user->phone }}</div>
                                    @endif
                                </td>
                                <td><strong>{{ $enrollment->formation?->title ?? '—' }}</strong></td>
                                <td>
                                    @if ($row['access_granted'])
                                        <span class="badge active">Actif</span>
                                    @else
                                        <span class="badge">Paiement requis</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($row['total_resources'] === 0)
                                        <span class="muted">Aucun cours</span>
                                    @else
                                        <div style="font-size: .86rem; font-weight: 700;">
                                            {{ $row['completed_resources'] }} / {{ $row['total_resources'] }} ({{ $row['progress_percent'] }}%)
                                        </div>
                                        <div style="height: 6px; border-radius: 999px; background: #262642; margin-top: 5px; overflow: hidden; min-width: 110px;">
                                            <div style="height: 100%; width: {{ $row['progress_percent'] }}%; background: {{ $row['progress_percent'] >= 100 ? '#10b981' : '#6c63ff' }};"></div>
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    @if ($row['total_exercises'] === 0)
                                        <span class="muted">—</span>
                                    @else
                                        <span class="badge {{ $row['completed_exercises'] >= $row['total_exercises'] ? 'active' : '' }}">
                                            {{ $row['completed_exercises'] }} / {{ $row['total_exercises'] }} fait{{ $row['completed_exercises'] > 1 ? 's' : '' }}
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    @if ($row['quiz_attempts'] === 0)
                                        <span class="muted">Non passé</span>
                                    @elseif ($row['quiz_passed'])
                                        <span class="badge active">Réussi · {{ $row['quiz_best_score'] }}%</span>
                                    @else
                                        <span class="badge inactive">Échoué · {{ $row['quiz_best_score'] }}%</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($row['certificate_code'])
                                        <a href="{{ route('certificates.show', $row['certificate_code']) }}" target="_blank" rel="noopener noreferrer" class="badge active">
                                            ✓ Obtenu
                                        </a>
                                    @else
                                        <span class="muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination">{{ $enrollments->links() }}</div>
        @endif
    </section>
@endsection

