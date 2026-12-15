<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $items = $request->user()->notifications()->latest()->limit(100)->get()
            ->map(fn ($n) => ['id' => $n->id, 'read' => $n->read_at !== null, 'created_at' => $n->created_at->toIso8601String()] + $n->data);

        return response()->json(['data' => $items, 'unread' => $request->user()->unreadNotifications()->count()]);
    }

    public function markRead(Request $request): JsonResponse
    {
        $ids = $request->validate(['ids' => ['nullable', 'array'], 'ids.*' => ['uuid']])['ids'] ?? null;
        $q = $request->user()->unreadNotifications();
        if ($ids) {
            $q->whereIn('id', $ids);
        }
        $q->update(['read_at' => now()]);

        return response()->json(['status' => 'ok']);
    }
}
