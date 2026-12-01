<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FormationEnrollment;
use App\Services\NotificationDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FormationEnrollmentController extends Controller
{
    /**
     * @var array<string, string>
     */
    private const STATUS_LABELS = [
        FormationEnrollment::STATUS_PENDING => 'En attente',
        FormationEnrollment::STATUS_APPROVED => 'Validée',
        FormationEnrollment::STATUS_REJECTED => 'Refusée',
    ];

    /**
     * @var array<string, list<string>>
     */
    private const ALLOWED_TRANSITIONS = [
        FormationEnrollment::STATUS_PENDING => [
            FormationEnrollment::STATUS_APPROVED,
            FormationEnrollment::STATUS_REJECTED,
        ],
        FormationEnrollment::STATUS_APPROVED => [],
        FormationEnrollment::STATUS_REJECTED => [],
    ];

    public function index(): View
    {
        return view('admin.operations.index', [
            'title' => 'Inscriptions aux formations',
            'items' => FormationEnrollment::query()
                ->with(['user:id,name,email', 'formation:id,title'])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(20)
                ->withQueryString(),
            'statusOptions' => self::STATUS_LABELS,
            'allowedTransitions' => self::ALLOWED_TRANSITIONS,
            'statusRoute' => 'admin.formation-enrollments.status',
            'type' => 'formation-enrollment',
        ]);
    }

    public function updateStatus(
        Request $request,
        FormationEnrollment $formationEnrollment,
        NotificationDispatcher $dispatcher,
    ): RedirectResponse {
        $allowed = self::ALLOWED_TRANSITIONS[$formationEnrollment->status] ?? [];

        if ($allowed === []) {
            return back()->withErrors([
                'status' => 'Cette inscription a déjà un statut final et ne peut plus être modifiée.',
            ]);
        }

        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in($allowed),
            ],
        ], [
            'status.required' => 'Sélectionnez un nouveau statut.',
            'status.in' => 'Cette transition de statut n’est pas autorisée.',
        ]);

        $formationEnrollment->update($validated);
        $formationEnrollment->loadMissing(['user', 'formation']);

        $statusLabel = self::STATUS_LABELS[$formationEnrollment->status] ?? $formationEnrollment->status;
        $formationTitle = $formationEnrollment->formation?->title ?? 'votre formation';
        if ($formationEnrollment->user !== null) {
            $dispatcher->notifyUser(
                $formationEnrollment->user,
                'Inscription mise à jour',
                "Votre inscription à « {$formationTitle} » est désormais : {$statusLabel}.",
                'inscription',
            );
        }

        return back()->with('success', 'Le statut de l’inscription a été mis à jour.');
    }
}
