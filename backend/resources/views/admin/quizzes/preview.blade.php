@extends('admin.layout')

@section('title', 'Aperçu du quiz · '.$quiz->title.' · Administration EDC')

@section('content')
    <style nonce="{{ $cspNonce ?? '' }}">
        .quiz-preview-banner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            padding: 14px 18px;
            border-radius: 14px;
            background: rgba(245, 196, 0, .14);
            border: 1px solid rgba(245, 196, 0, .45);
            margin-bottom: 20px;
        }
        .quiz-preview-shell {
            max-width: 760px;
            margin: 0 auto;
        }
        .quiz-progress-track {
            width: 100%;
            height: 8px;
            background: #23233d;
            border-radius: 999px;
            overflow: hidden;
            margin: 10px 0 18px;
        }
        .quiz-progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #0052cc, #3b82f6);
            border-radius: 999px;
            transition: width .2s ease;
        }
        .quiz-option-btn {
            width: 100%;
            text-align: left;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 16px;
            margin-bottom: 10px;
            background: #1b1b32;
            color: #f3f4f6;
            border: 1px solid #343456;
            border-radius: 12px;
            cursor: pointer;
            font-size: .96rem;
            font-weight: 500;
        }
        .quiz-option-btn:hover {
            border-color: #6c63ff;
            background: #242442;
        }
        .quiz-option-btn.selected {
            border-color: #3b82f6;
            background: rgba(59, 130, 246, .22);
            color: #ffffff;
            font-weight: 700;
        }
        .quiz-option-letter {
            width: 28px;
            height: 28px;
            border-radius: 999px;
            background: #2c2c4d;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: .84rem;
            flex-shrink: 0;
        }
        .quiz-option-btn.selected .quiz-option-letter {
            background: #0052cc;
            color: #fff;
        }
        .quiz-review-item {
            padding: 12px 14px;
            border-radius: 10px;
            background: #141428;
            border: 1px solid #2d2d4a;
            margin-bottom: 10px;
        }
        .quiz-review-ok { color: #6ee7b7; font-weight: 700; }
        .quiz-review-ko { color: #fca5a5; font-weight: 700; }
    </style>

    <div class="toolbar">
        <div>
            <h1>Aperçu : {{ $quiz->title }}</h1>
            <p class="muted">
                Formation : <strong>{{ $quiz->formation?->title ?? '—' }}</strong>
                · {{ $quiz->questions->count() }} question{{ $quiz->questions->count() > 1 ? 's' : '' }}
                · {{ $quiz->duration_minutes }} min
                · Seuil : {{ $quiz->passing_score }}%
            </p>
        </div>
        <div class="actions">
            <form method="post" action="{{ route('admin.quizzes.toggle-publish', $quiz) }}" class="inline">
                @csrf
                @method('PATCH')
                <input type="hidden" name="publish" value="{{ $quiz->is_active ? '0' : '1' }}">
                <button type="submit" class="{{ $quiz->is_active ? 'secondary' : 'accent' }}">
                    {{ $quiz->is_active ? 'Repasser en brouillon' : 'Publier le quiz' }}
                </button>
            </form>
            <a class="button secondary" href="{{ route('admin.quizzes.edit', $quiz) }}">Modifier les questions</a>
            <a class="button secondary" href="{{ route('admin.quizzes.index') }}">Retour</a>
        </div>
    </div>

    <div class="quiz-preview-banner">
        <div>
            <strong>Mode aperçu administrateur</strong> — Testez le rendu et le déroulé du quiz comme un apprenant.
            <span class="muted">Aucune réponse, tentative ou certificat n’est enregistré en base de données.</span>
        </div>
        <span class="badge {{ $quiz->is_active ? 'active' : 'inactive' }}">
            {{ $quiz->is_active ? 'Publié' : 'Brouillon' }}
        </span>
    </div>

    @if ($quiz->questions->isEmpty())
        <div class="card quiz-preview-shell">
            <p style="margin-top: 0;">Ce quiz ne contient encore aucune question.</p>
            <a class="button" href="{{ route('admin.quizzes.edit', $quiz) }}">Ajouter des questions</a>
        </div>
    @else
        <div class="card quiz-preview-shell" id="quiz-preview-app">
            <div id="quiz-stage-play">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px;">
                    <strong id="qp-counter">Question 1 / {{ $quiz->questions->count() }}</strong>
                    <span class="badge" id="qp-timer">{{ str_pad((string) $quiz->duration_minutes, 2, '0', STR_PAD_LEFT) }}:00</span>
                </div>
                <div class="quiz-progress-track">
                    <div class="quiz-progress-fill" id="qp-progress" style="width: 0%;"></div>
                </div>

                @if ($quiz->description)
                    <p class="muted" style="margin-top: 0; font-size: .9rem;">{{ $quiz->description }}</p>
                @endif

                <h2 id="qp-question-text" style="margin: 8px 0 18px; font-size: 1.2rem; line-height: 1.4;"></h2>
                <div id="qp-options"></div>

                <div class="actions" style="margin-top: 20px; justify-content: space-between;">
                    <button type="button" class="secondary" id="qp-prev" style="visibility: hidden;">← Précédent</button>
                    <button type="button" id="qp-next">Suivant →</button>
                </div>
            </div>

            <div id="quiz-stage-result" style="display: none;">
                <div style="text-align: center; padding: 12px 0 20px;">
                    <h2 id="qp-result-title" style="margin: 0 0 8px;"></h2>
                    <div id="qp-result-score" style="font-size: 2.5rem; font-weight: 900; margin-bottom: 6px;"></div>
                    <p id="qp-result-summary" class="muted" style="margin: 0;"></p>
                </div>

                <div id="qp-review-list" style="margin-bottom: 20px;"></div>

                <div class="actions" style="justify-content: center;">
                    <button type="button" class="secondary" id="qp-restart">Recommencer l’aperçu</button>
                    @if (! $quiz->is_active)
                        <form method="post" action="{{ route('admin.quizzes.toggle-publish', $quiz) }}" class="inline">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="publish" value="1">
                            <button type="submit" class="accent">Publier le quiz maintenant</button>
                        </form>
                    @endif
                    <a class="button secondary" href="{{ route('admin.quizzes.edit', $quiz) }}">Modifier les questions</a>
                </div>
            </div>
        </div>

        @php
            $previewQuestions = $quiz->questions->map(fn ($q) => [
                'id' => $q->id,
                'question' => $q->question,
                'options' => array_values($q->options),
                'correct' => (int) $q->correct_option_index,
            ])->values();
        @endphp

        <script nonce="{{ $cspNonce ?? '' }}">
            (function () {
                const questions = @json($previewQuestions);
                const passingScore = @json((int) $quiz->passing_score);
                const letters = ['A', 'B', 'C', 'D', 'E', 'F'];

                let currentIdx = 0;
                const answers = {};

                const playStage = document.getElementById('quiz-stage-play');
                const resultStage = document.getElementById('quiz-stage-result');
                const counterEl = document.getElementById('qp-counter');
                const progressEl = document.getElementById('qp-progress');
                const questionEl = document.getElementById('qp-question-text');
                const optionsEl = document.getElementById('qp-options');
                const prevBtn = document.getElementById('qp-prev');
                const nextBtn = document.getElementById('qp-next');

                function renderQuestion() {
                    const q = questions[currentIdx];
                    const total = questions.length;
                    counterEl.textContent = `Question ${currentIdx + 1} / ${total}`;
                    progressEl.style.width = `${Math.round(((currentIdx + 1) / total) * 100)}%`;
                    questionEl.textContent = q.question;

                    optionsEl.innerHTML = '';
                    q.options.forEach((optText, idx) => {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'quiz-option-btn' + (answers[q.id] === idx ? ' selected' : '');

                        const badge = document.createElement('span');
                        badge.className = 'quiz-option-letter';
                        badge.textContent = letters[idx] || String(idx + 1);

                        const text = document.createElement('span');
                        text.textContent = optText;

                        btn.appendChild(badge);
                        btn.appendChild(text);
                        btn.addEventListener('click', () => {
                            answers[q.id] = idx;
                            renderQuestion();
                        });
                        optionsEl.appendChild(btn);
                    });

                    prevBtn.style.visibility = currentIdx > 0 ? 'visible' : 'hidden';
                    nextBtn.textContent = currentIdx === total - 1 ? 'Voir le résultat (aperçu)' : 'Suivant →';
                }

                function showResult() {
                    let correctCount = 0;
                    const reviewList = document.getElementById('qp-review-list');
                    reviewList.innerHTML = '';

                    questions.forEach((q, idx) => {
                        const chosen = answers[q.id];
                        const isRight = chosen === q.correct;
                        if (isRight) correctCount++;

                        const card = document.createElement('div');
                        card.className = 'quiz-review-item';

                        const title = document.createElement('div');
                        title.style.fontWeight = '700';
                        title.style.marginBottom = '6px';
                        title.textContent = `${idx + 1}. ${q.question}`;

                        const status = document.createElement('div');
                        status.className = isRight ? 'quiz-review-ok' : 'quiz-review-ko';
                        const chosenLabel = chosen !== undefined ? q.options[chosen] : 'Aucune réponse';
                        const rightLabel = q.options[q.correct] ?? '';
                        status.textContent = isRight
                            ? `✓ Bonne réponse : ${rightLabel}`
                            : `✗ Votre choix : ${chosenLabel} — Bonne réponse : ${rightLabel}`;

                        card.appendChild(title);
                        card.appendChild(status);
                        reviewList.appendChild(card);
                    });

                    const score = Math.round((correctCount / questions.length) * 100);
                    const passed = score >= passingScore;

                    document.getElementById('qp-result-title').textContent = passed
                        ? 'Aperçu réussi !'
                        : 'Aperçu non validé';
                    const scoreEl = document.getElementById('qp-result-score');
                    scoreEl.textContent = `${score}%`;
                    scoreEl.style.color = passed ? '#6ee7b7' : '#fca5a5';
                    document.getElementById('qp-result-summary').textContent =
                        `${correctCount} bonne(s) réponse(s) sur ${questions.length} · Seuil configuré : ${passingScore}% (non sauvegardé)`;

                    playStage.style.display = 'none';
                    resultStage.style.display = 'block';
                }

                prevBtn.addEventListener('click', () => {
                    if (currentIdx > 0) {
                        currentIdx--;
                        renderQuestion();
                    }
                });

                nextBtn.addEventListener('click', () => {
                    if (currentIdx < questions.length - 1) {
                        currentIdx++;
                        renderQuestion();
                    } else {
                        showResult();
                    }
                });

                document.getElementById('qp-restart').addEventListener('click', () => {
                    currentIdx = 0;
                    Object.keys(answers).forEach((k) => delete answers[k]);
                    resultStage.style.display = 'none';
                    playStage.style.display = 'block';
                    renderQuestion();
                });

                renderQuestion();
            })();
        </script>
    @endif
@endsection

