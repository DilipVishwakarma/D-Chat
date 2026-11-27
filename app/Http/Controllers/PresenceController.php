<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PresenceController extends Controller
{
    public function heartbeat()
    {
        $user = auth()->user();
        $lastSeenAt = now();
        DB::table('users')->where('id', $user->id)->update([
            'last_seen_at' => $lastSeenAt,
        ]);
        Cache::put('chat-presence:'.$user->id, true, now()->addSeconds(45));

        return response()->json([
            'users' => $user->conversations()
                ->with('users:id,name,last_seen_at')
                ->get()
                ->flatMap(fn ($conversation) => $conversation->users)
                ->reject(fn ($contact) => (int) $contact->id === (int) $user->id)
                ->unique('id')
                ->map(fn ($contact) => [
                    'id' => $contact->id,
                    'online' => Cache::has('chat-presence:'.$contact->id),
                    'last_seen_at' => $contact->last_seen_at?->toISOString(),
                ])
                ->values(),
        ]);
    }

    public function typing(Conversation $conversation)
    {
        $user = auth()->user();

        if (! $conversation->users()->whereKey($user->id)->exists()) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        Cache::put(
            'chat-typing:'.$conversation->id.':'.$user->id,
            true,
            now()->addSeconds(5)
        );

        return response()->noContent();
    }
}
