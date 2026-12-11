<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\FormationResource;
use App\Models\Formation;
use App\Models\FormationEnrollment;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class FormationController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $formations = Formation::query()
            ->join('modules', 'formations.module_id', '=', 'modules.id')
            ->select('formations.*')
            ->where('formations.is_active', true)
            ->where('modules.is_active', true)
            ->with([
                'module:id,name,slug',
                'resources' => fn ($query) => $query
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->select([
                        'id',
                        'formation_id',
                        'section',
                        'title',
                        'duration',
                        'video_provider',
                        'video_id',
                        'file_path',
                        'sort_order',
                    ]),
            ])
            ->withCount([
                'resources as courses_count' => fn ($query) => $query->where('is_active', true),
                'quizzes as quizzes_count' => fn ($query) => $query->where('is_active', true),
                'enrollments as learners_count' => fn ($query) => $query->where('status', FormationEnrollment::STATUS_APPROVED),
            ])
            ->orderBy('modules.sort_order')
            ->orderBy('formations.sort_order')
            ->orderBy('formations.title')
            ->get();

        return FormationResource::collection($formations);
    }
}
