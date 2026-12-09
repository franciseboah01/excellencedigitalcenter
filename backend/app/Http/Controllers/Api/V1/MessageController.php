<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ClientMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $items = ClientMessage::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->reverse()
            ->values()
            ->map(fn (ClientMessage $item): array => [
                'id' => $item->id,
                'body' => $item->body,
                'is_from_admin' => $item->is_from_admin,
                'read_at' => $item->read_at?->toIso8601String(),
                'created_at' => $item->created_at?->toIso8601String(),
            ]);

        return response()->json(['data' => $items]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'min:1', 'max:2000'],
        ], [
            'body.required' => 'Saisissez un message.',
            'body.max' => 'Le message ne peut pas dépasser 2000 caractères.',
        ]);

        $message = ClientMessage::create([
            'user_id' => $request->user()->id,
            'sender_id' => $request->user()->id,
            'is_from_admin' => false,
            'body' => trim($validated['body']),
        ]);

        return response()->json([
            'data' => [
                'id' => $message->id,
                'body' => $message->body,
                'is_from_admin' => $message->is_from_admin,
                'read_at' => null,
                'created_at' => $message->created_at?->toIso8601String(),
            ],
        ], 201);
    }

    public function markRead(Request $request): JsonResponse
    {
        ClientMessage::query()
            ->where('user_id', $request->user()->id)
            ->where('is_from_admin', true)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['status' => 'ok']);
    }
}
