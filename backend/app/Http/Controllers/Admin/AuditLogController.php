<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\SqlSearch;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();
        $category = $request->string('category')->trim()->toString();
        $actorId = $request->integer('user_id') ?: null;

        $logs = AuditLog::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('description', 'like', SqlSearch::containsPattern($search))
                        ->orWhere('actor_name', 'like', SqlSearch::containsPattern($search))
                        ->orWhere('action', 'like', SqlSearch::containsPattern($search));
                });
            })
            ->when(array_key_exists($category, AuditLog::CATEGORY_LABELS), fn ($q) => $q->where('category', $category))
            ->when($actorId !== null, fn ($q) => $q->where('user_id', $actorId))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.audit.index', [
            'logs' => $logs,
            'search' => $search,
            'selectedCategory' => $category,
            'selectedActorId' => $actorId,
            'categories' => AuditLog::CATEGORY_LABELS,
            'admins' => User::query()
                ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN])
                ->orderBy('name')
                ->get(['id', 'name', 'role']),
        ]);
    }
}
