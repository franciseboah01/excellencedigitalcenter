<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\CourseResource;
use App\Models\CourseResourceProgress;
use App\Models\Formation;
use App\Models\FormationEnrollment;
use App\Models\QuizAttempt;
use App\Models\VideoSession;
use App\Support\SqlSearch;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InstructorDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $isInstructor = $user->isInstructor();

        $scopedFormationIds = $isInstructor
            ? $user->assignedFormationIds()
            : Formation::query()->pluck('id')->all();

        $selectedFormationId = $request->integer('formation_id') ?: null;
        if ($selectedFormationId !== null && ! in_array($selectedFormationId, $scopedFormationIds, true)) {
            $selectedFormationId = null;
        }
        $search = $request->string('search')->trim()->toString();

        $formations = Formation::query()
            ->whereIn('id', $scopedFormationIds)
            ->with('module:id,name')
            ->withCount([
                'resources' => fn ($q) => $q->where('is_active', true),
                'quizzes' => fn ($q) => $q->where('is_active', true),
                'enrollments',
            ])
            ->orderBy('title')
            ->get();

        $targetFormationIds = $selectedFormationId !== null ? [$selectedFormationId] : $scopedFormationIds;

        // KPIs pédagogiques (aucune donnée financière globale)
        $totalResources = CourseResource::query()
            ->whereIn('formation_id', $scopedFormationIds)
            ->where('is_active', true)
            ->count();

        $activeLearnersCount = FormationEnrollment::query()
            ->whereIn('formation_id', $scopedFormationIds)
            ->distinct('user_id')
            ->count('user_id');

        $attemptsQuery = QuizAttempt::query()
            ->whereHas('quiz', fn ($q) => $q->whereIn('formation_id', $scopedFormationIds));
        $totalAttempts = (clone $attemptsQuery)->count();
        $passedAttempts = (clone $attemptsQuery)->where('passed', true)->count();
        $passRate = $totalAttempts > 0 ? (int) round(($passedAttempts / $totalAttempts) * 100) : 0;

        $certificatesCount = Certificate::query()
            ->whereIn('formation_id', $scopedFormationIds)
            ->count();

        // Prochaines visioconférences
        $upcomingSessions = VideoSession::query()
            ->whereIn('formation_id', $scopedFormationIds)
            ->where('is_active', true)
            ->where('scheduled_at', '>=', now()->subHours(2))
            ->with('formation:id,title')
            ->orderBy('scheduled_at')
            ->limit(5)
            ->get();

        // Inscrits sur les formations assignées (paginés + filtrables)
        $enrollments = FormationEnrollment::query()
            ->whereIn('formation_id', $targetFormationIds)
            ->with(['user:id,name,email,phone', 'formation.module:id,name,is_active', 'payments'])
            ->when($search !== '', function ($query) use ($search): void {
                $pattern = SqlSearch::containsPattern($search);
                $query->whereHas('user', function ($q) use ($pattern): void {
                    $q->where('name', 'like', $pattern)
                        ->orWhere('email', 'like', $pattern)
                        ->orWhere('phone', 'like', $pattern);
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        // Enrichir chaque apprenant avec sa progression cours, exercices, quiz et certificat
        $pageFormationIds = $enrollments->pluck('formation_id')->unique()->all();
        $pageUserIds = $enrollments->pluck('user_id')->unique()->all();

        $resourcesByFormation = CourseResource::query()
            ->whereIn('formation_id', $pageFormationIds)
            ->where('is_active', true)
            ->get(['id', 'formation_id', 'section'])
            ->groupBy('formation_id');

        $allResourceIds = $resourcesByFormation->flatten()->pluck('id')->all();

        $completedLookup = [];
        if ($pageUserIds !== [] && $allResourceIds !== []) {
            $progressRows = CourseResourceProgress::query()
                ->whereIn('user_id', $pageUserIds)
                ->whereIn('course_resource_id', $allResourceIds)
                ->whereNotNull('completed_at')
                ->get(['user_id', 'course_resource_id']);

            foreach ($progressRows as $row) {
                $completedLookup[$row->user_id][$row->course_resource_id] = true;
            }
        }

        $quizStatsLookup = [];
        if ($pageUserIds !== [] && $pageFormationIds !== []) {
            $attempts = QuizAttempt::query()
                ->whereIn('user_id', $pageUserIds)
                ->whereHas('quiz', fn ($q) => $q->whereIn('formation_id', $pageFormationIds))
                ->with('quiz:id,formation_id')
                ->get(['id', 'user_id', 'quiz_id', 'score', 'passed']);

            foreach ($attempts as $attempt) {
                $fId = (int) ($attempt->quiz?->formation_id ?? 0);
                if ($fId === 0) {
                    continue;
                }
                $key = $attempt->user_id.'-'.$fId;
                $current = $quizStatsLookup[$key] ?? ['attempts' => 0, 'best_score' => 0, 'passed' => false];
                $current['attempts']++;
                if ($attempt->score > $current['best_score']) {
                    $current['best_score'] = (int) $attempt->score;
                }
                if ($attempt->passed) {
                    $current['passed'] = true;
                }
                $quizStatsLookup[$key] = $current;
            }
        }

        $certificatesLookup = [];
        if ($pageUserIds !== [] && $pageFormationIds !== []) {
            $certs = Certificate::query()
                ->whereIn('user_id', $pageUserIds)
                ->whereIn('formation_id', $pageFormationIds)
                ->get(['user_id', 'formation_id', 'certificate_code']);

            foreach ($certs as $cert) {
                $certificatesLookup[$cert->user_id.'-'.$cert->formation_id] = $cert->certificate_code;
            }
        }

        $learnerRows = $enrollments->getCollection()->map(function (FormationEnrollment $enrollment) use (
            $resourcesByFormation,
            $completedLookup,
            $quizStatsLookup,
            $certificatesLookup,
        ): array {
            $fResources = $resourcesByFormation->get($enrollment->formation_id, collect());
            $totalRes = $fResources->count();
            $completedRes = $fResources->filter(fn ($r) => isset($completedLookup[$enrollment->user_id][$r->id]))->count();

            $exercises = $fResources->where('section', CourseResource::SECTION_EXERCISE);
            $totalEx = $exercises->count();
            $completedEx = $exercises->filter(fn ($r) => isset($completedLookup[$enrollment->user_id][$r->id]))->count();

            $key = $enrollment->user_id.'-'.$enrollment->formation_id;
            $quizStats = $quizStatsLookup[$key] ?? ['attempts' => 0, 'best_score' => 0, 'passed' => false];
            $access = $enrollment->accessAssessment();

            return [
                'enrollment' => $enrollment,
                'access_granted' => $access['granted'],
                'total_resources' => $totalRes,
                'completed_resources' => $completedRes,
                'progress_percent' => $totalRes > 0 ? (int) round(($completedRes / $totalRes) * 100) : 0,
                'total_exercises' => $totalEx,
                'completed_exercises' => $completedEx,
                'quiz_attempts' => $quizStats['attempts'],
                'quiz_best_score' => $quizStats['best_score'],
                'quiz_passed' => $quizStats['passed'],
                'certificate_code' => $certificatesLookup[$key] ?? null,
            ];
        });

        return view('admin.instructor-dashboard', [
            'isInstructor' => $isInstructor,
            'formations' => $formations,
            'selectedFormationId' => $selectedFormationId,
            'search' => $search,
            'kpis' => [
                'formations' => $formations->count(),
                'learners' => $activeLearnersCount,
                'resources' => $totalResources,
                'quiz_attempts' => $totalAttempts,
                'quiz_pass_rate' => $passRate,
                'certificates' => $certificatesCount,
            ],
            'upcomingSessions' => $upcomingSessions,
            'enrollments' => $enrollments,
            'learnerRows' => $learnerRows,
        ]);
    }
}
