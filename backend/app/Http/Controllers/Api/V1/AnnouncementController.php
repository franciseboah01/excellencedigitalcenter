<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\JsonResponse;

class AnnouncementController extends Controller
{
    public function index(): JsonResponse
    {
        $items = Announcement::query()
            ->where('is_published', true)
            ->where(function ($query): void {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(30)
            ->get()
            ->map(fn (Announcement $item): array => [
                'id' => $item->id,
                'title' => $item->title,
                'body' => $item->body,
                'action_url' => $item->action_url,
                'type' => $item->type,
                'published_at' => ($item->published_at ?? $item->created_at)?->toIso8601String(),
            ]);

        return response()->json(['data' => $items]);
    }
}
