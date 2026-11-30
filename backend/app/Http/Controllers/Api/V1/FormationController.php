<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\FormationResource;
use App\Models\Formation;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class FormationController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $formations = Formation::query()
            ->where('formations.is_active', true)
            ->whereHas('module', fn ($query) => $query->where('is_active', true))
            ->with('module:id,name,slug')
            ->join('modules', 'formations.module_id', '=', 'modules.id')
            ->select('formations.*')
            ->orderBy('modules.sort_order')
            ->orderBy('formations.sort_order')
            ->orderBy('formations.title')
            ->get();

        return FormationResource::collection($formations);
    }
}
