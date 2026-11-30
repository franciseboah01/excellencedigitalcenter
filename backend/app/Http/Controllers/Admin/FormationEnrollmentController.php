<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FormationEnrollment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FormationEnrollmentController extends Controller
{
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
            'statusOptions' => [
                FormationEnrollment::STATUS_PENDING => 'En attente',
                FormationEnrollment::STATUS_APPROVED => 'Validée',
                FormationEnrollment::STATUS_REJECTED => 'Refusée',
            ],
            'statusRoute' => 'admin.formation-enrollments.status',
            'type' => 'formation-enrollment',
        ]);
    }

    public function updateStatus(Request $request, FormationEnrollment $formationEnrollment): RedirectResponse
    {
        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in([
                    FormationEnrollment::STATUS_PENDING,
                    FormationEnrollment::STATUS_APPROVED,
                    FormationEnrollment::STATUS_REJECTED,
                ]),
            ],
        ]);

        $formationEnrollment->update($validated);

        return back()->with('success', 'Le statut de l’inscription a été mis à jour.');
    }
}
