<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Formation;
use App\Models\FormationEnrollment;
use App\Models\FormationPayment;
use App\Models\User;
use App\Services\NotificationDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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

    public function index(Request $request): View
    {
        $selectedEntityId = $request->integer('entity_id') ?: null;
        $selectedStatus = $request->string('status')->trim()->toString();

        return view('admin.operations.index', [
            'title' => 'Inscriptions aux formations',
            'items' => FormationEnrollment::query()
                ->with(['user:id,name,email', 'formation:id,title', 'payments'])
                ->when($selectedEntityId !== null, fn ($q) => $q->where('formation_id', $selectedEntityId))
                ->when($selectedStatus !== '', fn ($q) => $q->where('status', $selectedStatus))
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(20)
                ->withQueryString(),
            'statusOptions' => self::STATUS_LABELS,
            'allowedTransitions' => self::ALLOWED_TRANSITIONS,
            'statusRoute' => 'admin.formation-enrollments.status',
            'destroyRoute' => 'admin.formation-enrollments.destroy',
            'bulkRoute' => 'admin.formation-enrollments.bulk-status',
            'createEnrollmentRoute' => 'admin.formation-enrollments.store',
            'indexRoute' => 'admin.formation-enrollments.index',
            'entityLabel' => 'Formation',
            'entities' => Formation::query()->orderBy('title')->get(['id', 'title']),
            'clients' => User::query()
                ->where('role', User::ROLE_CLIENT)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'phone']),
            'activeFormations' => Formation::query()
                ->where('is_active', true)
                ->orderBy('title')
                ->get(['id', 'title', 'price']),
            'selectedEntityId' => $selectedEntityId,
            'selectedStatus' => $selectedStatus,
            'bulkTargetStatuses' => [
                FormationEnrollment::STATUS_APPROVED => 'Valider en masse (inscriptions en attente)',
                FormationEnrollment::STATUS_REJECTED => 'Refuser en masse (inscriptions en attente)',
            ],
            'type' => 'formation-enrollment',
        ]);
    }

    public function store(Request $request, NotificationDispatcher $dispatcher): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'formation_id' => ['required', 'integer', 'exists:formations,id'],
            'paid_amount' => ['nullable', 'integer', 'min:0'],
            'mark_fully_paid' => ['nullable', 'boolean'],
            'provider' => ['nullable', 'string', 'max:40'],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ], [
            'user_id.required' => 'Sélectionnez un client.',
            'user_id.exists' => 'Le client sélectionné est introuvable.',
            'formation_id.required' => 'Sélectionnez une formation.',
            'formation_id.exists' => 'La formation sélectionnée est introuvable.',
            'paid_amount.integer' => 'Le montant encaissé doit être un nombre entier.',
            'paid_amount.min' => 'Le montant encaissé ne peut pas être négatif.',
        ]);

        $client = User::query()->findOrFail((int) $validated['user_id']);
        if ($client->role !== User::ROLE_CLIENT) {
            return back()->withErrors([
                'user_id' => 'Seul un compte client peut être inscrit à une formation.',
            ])->withInput();
        }

        $formation = Formation::query()->findOrFail((int) $validated['formation_id']);

        $existing = FormationEnrollment::query()
            ->where('user_id', $client->id)
            ->where('formation_id', $formation->id)
            ->first();

        if ($existing !== null && $existing->status !== FormationEnrollment::STATUS_REJECTED) {
            return back()->withErrors([
                'user_id' => "Le client {$client->name} est déjà inscrit à « {$formation->title} ».",
            ])->withInput();
        }

        $markFullyPaid = $request->boolean('mark_fully_paid');
        $rawPaidAmount = (int) ($validated['paid_amount'] ?? 0);
        $formationPrice = max(0, (int) $formation->price);
        $effectivePaidAmount = $markFullyPaid
            ? $formationPrice
            : min($rawPaidAmount, $formationPrice);

        $provider = filled($validated['provider'] ?? null)
            ? trim((string) $validated['provider'])
            : 'Administration';
        $adminNote = filled($validated['admin_note'] ?? null)
            ? trim((string) $validated['admin_note'])
            : 'Inscription manuelle enregistrée par l’administration';

        $enrollment = DB::transaction(function () use (
            $existing,
            $client,
            $formation,
            $effectivePaidAmount,
            $formationPrice,
            $provider,
            $adminNote,
            $request,
        ): FormationEnrollment {
            if ($existing !== null) {
                $existing->forceFill([
                    'status' => FormationEnrollment::STATUS_APPROVED,
                    'created_at' => now(),
                    'updated_at' => now(),
                ])->save();
                $enrollment = $existing;
            } else {
                $enrollment = $client->formationEnrollments()->create([
                    'formation_id' => $formation->id,
                    'status' => FormationEnrollment::STATUS_APPROVED,
                ]);
            }

            if ($effectivePaidAmount > 0) {
                FormationPayment::create([
                    'user_id' => $client->id,
                    'formation_enrollment_id' => $enrollment->id,
                    'type' => $effectivePaidAmount >= $formationPrice
                        ? FormationPayment::TYPE_TOTAL
                        : FormationPayment::TYPE_PARTIAL,
                    'amount' => $effectivePaidAmount,
                    'fee_amount' => 0,
                    'total_amount' => $effectivePaidAmount,
                    'currency' => 'XOF',
                    'provider' => $provider,
                    'provider_transaction_id' => 'ADMIN-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6)),
                    'payer_phone' => $client->phone,
                    'status' => FormationPayment::STATUS_PAID,
                    'admin_note' => $adminNote,
                    'validated_by' => $request->user()->id,
                    'validated_at' => now(),
                    'paid_at' => now(),
                ]);
            }

            return $enrollment;
        });

        $hasImmediateAccess = $effectivePaidAmount > 0 || $formationPrice === 0;
        $dispatcher->notifyUser(
            $client,
            'Inscription confirmée',
            $hasImmediateAccess
                ? "Vous avez été inscrit(e) à la formation « {$formation->title} » par l’administration. Vos cours sont dès maintenant accessibles dans l’application !"
                : "Vous avez été inscrit(e) à la formation « {$formation->title} » par l’administration. Rendez-vous dans « Mes formations » pour effectuer votre premier paiement et débloquer les cours.",
            'formation',
        );

        AuditLog::record(
            $request,
            'enrollment.created_by_admin',
            AuditLog::CATEGORY_OPERATION,
            "Inscription manuelle de {$client->name} ({$client->email}) à « {$formation->title} »".($effectivePaidAmount > 0 ? ' avec encaissement de '.number_format($effectivePaidAmount, 0, ',', ' ').' FCFA.' : ' (en attente de paiement).'),
            $enrollment,
            [
                'client_id' => $client->id,
                'formation_id' => $formation->id,
                'paid_amount' => $effectivePaidAmount,
                'provider' => $provider,
            ],
        );

        return redirect()
            ->route('admin.formation-enrollments.index')
            ->with(
                'success',
                $hasImmediateAccess
                    ? "{$client->name} a été inscrit(e) à « {$formation->title} » avec accès immédiat aux cours."
                    : "{$client->name} a été inscrit(e) à « {$formation->title} » (en attente de paiement).",
            );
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

        $this->applyStatus($formationEnrollment, $validated['status'], $dispatcher);

        AuditLog::record(
            $request,
            'enrollment.status_changed',
            AuditLog::CATEGORY_OPERATION,
            "Inscription #{$formationEnrollment->id} passée au statut « ".(self::STATUS_LABELS[$validated['status']] ?? $validated['status']).' ».',
            $formationEnrollment,
        );

        return back()->with('success', 'Le statut de l’inscription a été mis à jour.');
    }

    public function bulkUpdateStatus(Request $request, NotificationDispatcher $dispatcher): RedirectResponse
    {
        $validated = $request->validate([
            'target_status' => [
                'required',
                Rule::in([
                    FormationEnrollment::STATUS_APPROVED,
                    FormationEnrollment::STATUS_REJECTED,
                ]),
            ],
            'entity_id' => ['nullable', 'integer', 'exists:formations,id'],
        ], [
            'target_status.required' => 'Choisissez une action de validation en masse.',
        ]);

        $enrollments = FormationEnrollment::query()
            ->where('status', FormationEnrollment::STATUS_PENDING)
            ->when(filled($validated['entity_id'] ?? null), fn ($q) => $q->where('formation_id', (int) $validated['entity_id']))
            ->with(['user', 'formation'])
            ->get();

        if ($enrollments->isEmpty()) {
            return back()->withErrors([
                'bulk' => 'Aucune inscription en attente ne correspond à ce filtre.',
            ]);
        }

        foreach ($enrollments as $enrollment) {
            $this->applyStatus($enrollment, $validated['target_status'], $dispatcher);
        }

        $count = $enrollments->count();

        AuditLog::record(
            $request,
            'enrollment.bulk_status',
            AuditLog::CATEGORY_OPERATION,
            "Mise à jour en masse de {$count} inscription(s) vers « ".(self::STATUS_LABELS[$validated['target_status']] ?? $validated['target_status']).' ».',
            null,
            ['count' => $count, 'target_status' => $validated['target_status']],
        );

        return back()->with('success', "{$count} inscription(s) mise(s) à jour en masse.");
    }

    public function destroy(
        Request $request,
        FormationEnrollment $formationEnrollment,
        NotificationDispatcher $dispatcher,
    ): RedirectResponse {
        $isForced = $request->boolean('force');
        if (! $formationEnrollment->canBeCancelled() && ! $isForced) {
            return back()->withErrors([
                'status' => 'Impossible d’annuler cette inscription : un paiement est déjà validé ou une preuve est en cours de vérification.',
            ]);
        }

        $formationEnrollment->loadMissing(['user', 'formation', 'payments']);
        $user = $formationEnrollment->user;
        $formationTitle = $formationEnrollment->formation?->title ?? 'votre formation';
        $enrollmentId = $formationEnrollment->id;
        $paidAmount = (int) ($formationEnrollment->paymentSummary()['paid_amount'] ?? 0);

        $formationEnrollment->cancelAndDelete();

        if ($user !== null) {
            $dispatcher->notifyUser(
                $user,
                'Inscription annulée',
                "Votre inscription à « {$formationTitle} » a été annulée par l’administration. Contactez EDC si vous avez besoin d’assistance.",
                'inscription',
            );
        }

        AuditLog::record(
            $request,
            $isForced ? 'enrollment.force_deleted_by_admin' : 'enrollment.deleted_by_admin',
            AuditLog::CATEGORY_OPERATION,
            ($isForced ? 'Annulation forcée de l’inscription #' : 'Inscription non payée #')."{$enrollmentId} (« {$formationTitle} ») retirée par l’administration"
                .($paidAmount > 0 ? ' ('.number_format($paidAmount, 0, ',', ' ').' FCFA de paiements associés supprimés).' : '.'),
            null,
            ['enrollment_id' => $enrollmentId, 'paid_amount' => $paidAmount, 'forced' => $isForced],
        );

        return back()->with(
            'success',
            $isForced
                ? 'L’inscription et ses paiements associés ont été annulés et retirés de l’application client.'
                : 'L’inscription non payée a été annulée et retirée de l’application client.',
        );
    }

    private function applyStatus(
        FormationEnrollment $enrollment,
        string $status,
        NotificationDispatcher $dispatcher,
    ): void {
        $enrollment->update(['status' => $status]);
        $enrollment->loadMissing(['user', 'formation']);

        $statusLabel = self::STATUS_LABELS[$status] ?? $status;
        $formationTitle = $enrollment->formation?->title ?? 'votre formation';
        if ($enrollment->user !== null) {
            $dispatcher->notifyUser(
                $enrollment->user,
                'Inscription mise à jour',
                "Votre inscription à « {$formationTitle} » est désormais : {$statusLabel}.",
                'inscription',
            );
        }
    }
}
