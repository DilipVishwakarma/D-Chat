<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\VoiceCall;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VoiceCallController extends Controller
{
    public function iceServers()
    {
        $stunUrls = config('services.stun.urls', []);
        $urls = config('services.turn.urls', []);
        $sharedSecret = config('services.turn.shared_secret');
        $iceServers = $stunUrls ? [['urls' => $stunUrls]] : [];

        if ($urls && is_string($sharedSecret) && $sharedSecret !== '') {
            $expiresAt = now()->timestamp + max(300, min(
                (int) config('services.turn.credential_lifetime', 3600),
                86400
            ));
            $username = $expiresAt.':'.auth()->id();
            $credential = base64_encode(hash_hmac('sha1', $username, $sharedSecret, true));

            $iceServers[] = [
                'urls' => $urls,
                'username' => $username,
                'credential' => $credential,
            ];
        }

        if (! $iceServers) {
            return response()->json([
                'ice_servers' => [],
                'relay_available' => false,
            ])->header('Cache-Control', 'no-store, private, max-age=0')
                ->header('Pragma', 'no-cache');
        }

        return response()->json([
            'ice_servers' => $iceServers,
            'relay_available' => $urls && is_string($sharedSecret) && $sharedSecret !== '',
        ])->header('Cache-Control', 'no-store, private, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    public function incoming()
    {
        $user = auth()->user();
        $this->expireRingingCalls($user->id);

        $call = VoiceCall::with('caller:id,name')
            ->where('callee_id', $user->id)
            ->whereIn('status', ['preparing', 'ringing'])
            ->where('expires_at', '>', now())
            ->oldest('created_at')
            ->first();

        return response()->json([
            'call' => $call ? [
                'id' => $call->id,
                'conversation_id' => $call->conversation_id,
                'caller_name' => $call->caller->name,
                'status' => $call->status,
                'offer_sdp' => $call->status === 'ringing' ? $call->offer_sdp : null,
                'expires_at' => $call->expires_at->toISOString(),
            ] : null,
        ])->header('Cache-Control', 'no-store, private, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    public function store(Request $request, Conversation $conversation)
    {
        $user = auth()->user();

        abort_unless($conversation->users()->whereKey($user->id)->exists(), 403);

        $callee = $conversation->users()
            ->where('users.id', '!=', $user->id)
            ->first(['users.id', 'users.name']);

        abort_unless($callee, 422, 'This conversation has no other participant.');

        $call = DB::transaction(function () use ($user, $callee, $conversation) {
            DB::table('users')
                ->whereIn('id', [$user->id, $callee->id])
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id']);

            $this->expireRingingCalls($user->id);
            $this->expireRingingCalls($callee->id);

            $hasActiveCall = VoiceCall::whereIn('status', [
                'preparing',
                'ringing',
                'accepted',
                'reconnecting_caller',
                'reconnecting_callee',
                'reconnecting_both',
            ])
                ->where(function ($query) use ($user, $callee) {
                    $query->whereIn('caller_id', [$user->id, $callee->id])
                        ->orWhereIn('callee_id', [$user->id, $callee->id]);
                })
                ->exists();

            if ($hasActiveCall) {
                return null;
            }

            VoiceCall::where('created_at', '<', now()->subDay())
                ->whereIn('status', ['preparing', 'ringing', 'declined', 'ended', 'missed'])
                ->delete();

            return VoiceCall::create([
                'conversation_id' => $conversation->id,
                'caller_id' => $user->id,
                'callee_id' => $callee->id,
                'status' => 'preparing',
                'offer_sdp' => '{}',
                'expires_at' => now()->addSeconds(60),
            ]);
        });

        if (! $call) {
            return response()->json(['error' => 'You or the other person is already on a call.'], 409);
        }

        return response()->json([
            'call' => [
                'id' => $call->id,
                'status' => $call->status,
                'callee_name' => $callee->name,
            ],
        ], 201);
    }

    public function offer(Request $request, VoiceCall $call)
    {
        $validated = $request->validate([
            'offer_sdp' => ['required', 'string', 'max:60000'],
        ]);
        $user = auth()->user();

        abort_unless((int) $call->caller_id === (int) $user->id, 403);

        $updated = VoiceCall::whereKey($call->id)
            ->where('status', 'preparing')
            ->where('expires_at', '>', now())
            ->update([
                'status' => 'ringing',
                'offer_sdp' => $validated['offer_sdp'],
                'updated_at' => now(),
            ]);

        if (! $updated) {
            $call->refresh();
            if ($call->status === 'ringing' && $call->offer_sdp === $validated['offer_sdp']) {
                return response()->json(['status' => 'ringing']);
            }

            $this->expireCall($call);

            return response()->json(['error' => 'This call is no longer available.'], 409);
        }

        return response()->json(['status' => 'ringing']);
    }

    public function show(Request $request, VoiceCall $call)
    {
        $user = auth()->user();
        $this->authorizeParticipant($call, $user->id);
        $this->expireCall($call);

        $validated = $request->validate([
            'after_id' => ['sometimes', 'integer', 'min:0'],
        ]);

        $candidates = $call->iceCandidates()
            ->where('sender_id', '!=', $user->id)
            ->where('id', '>', $validated['after_id'] ?? 0)
            ->orderBy('id')
            ->limit(128)
            ->get(['id', 'candidate']);

        $call->refresh();
        $peerPrefix = (int) $call->caller_id === (int) $user->id ? 'callee' : 'caller';

        return response()->json([
            'status' => $call->status,
            'answer_sdp' => $call->answer_sdp,
            'candidates' => $candidates,
            'peer_connection_state' => $call->getAttribute($peerPrefix.'_connection_state'),
            'peer_muted' => (bool) $call->getAttribute($peerPrefix.'_muted'),
        ]);
    }

    public function accept(Request $request, VoiceCall $call)
    {
        $validated = $request->validate([
            'answer_sdp' => ['required', 'string', 'max:60000'],
        ]);
        $user = auth()->user();

        abort_unless((int) $call->callee_id === (int) $user->id, 403);

        $updated = VoiceCall::whereKey($call->id)
            ->where('status', 'ringing')
            ->where('expires_at', '>', now())
            ->update([
                'status' => 'accepted',
                'answer_sdp' => $validated['answer_sdp'],
                'updated_at' => now(),
            ]);

        if (! $updated) {
            $this->expireCall($call);

            return response()->json(['error' => 'This call is no longer available.'], 409);
        }

        return response()->json(['status' => 'accepted']);
    }

    public function connectionState(Request $request, VoiceCall $call)
    {
        $validated = $request->validate([
            'state' => ['required', 'in:connected,reconnecting'],
            'muted' => ['required', 'boolean'],
        ]);
        $user = auth()->user();
        $this->authorizeParticipant($call, $user->id);

        $status = DB::transaction(function () use ($call, $user, $validated) {
            $lockedCall = VoiceCall::whereKey($call->id)->lockForUpdate()->firstOrFail();
            $activeStatuses = [
                'accepted',
                'reconnecting_caller',
                'reconnecting_callee',
                'reconnecting_both',
            ];
            if (! in_array($lockedCall->status, $activeStatuses, true)) {
                return null;
            }

            $isCaller = (int) $lockedCall->caller_id === (int) $user->id;
            $participant = $isCaller ? 'caller' : 'callee';
            $peer = $isCaller ? 'callee' : 'caller';
            $participantState = $validated['state'];
            $peerState = $lockedCall->getAttribute($peer.'_connection_state');
            $updates = [
                $participant.'_connection_state' => $participantState,
                $participant.'_muted' => $validated['muted'],
            ];
            $callerReconnecting = $isCaller
                ? $participantState === 'reconnecting'
                : $peerState === 'reconnecting';
            $calleeReconnecting = $isCaller
                ? $peerState === 'reconnecting'
                : $participantState === 'reconnecting';

            $nextStatus = match (true) {
                $callerReconnecting && $calleeReconnecting => 'reconnecting_both',
                $callerReconnecting => 'reconnecting_caller',
                $calleeReconnecting => 'reconnecting_callee',
                default => 'accepted',
            };

            $updates['status'] = $nextStatus;
            $updates['updated_at'] = now();
            DB::table('voice_calls')->where('id', $lockedCall->id)->update($updates);

            return $nextStatus;
        });

        if ($status === null) {
            return response()->json(['error' => 'This call is no longer active.'], 409);
        }

        return response()->json(['status' => $status]);
    }

    public function decline(VoiceCall $call)
    {
        abort_unless((int) $call->callee_id === (int) auth()->id(), 403);

        $updated = VoiceCall::whereKey($call->id)
            ->whereIn('status', ['preparing', 'ringing'])
            ->update(['status' => 'declined', 'updated_at' => now()]);

        if (! $updated) {
            return response()->json(['error' => 'This call is no longer available.'], 409);
        }

        return response()->json(['status' => 'declined']);
    }

    public function end(VoiceCall $call)
    {
        $this->authorizeParticipant($call, auth()->id());

        VoiceCall::whereKey($call->id)
            ->whereIn('status', [
                'preparing',
                'ringing',
                'accepted',
                'reconnecting_caller',
                'reconnecting_callee',
                'reconnecting_both',
            ])
            ->update(['status' => 'ended', 'updated_at' => now()]);

        return response()->json(['status' => 'ended']);
    }

    public function addCandidate(Request $request, VoiceCall $call)
    {
        $user = auth()->user();
        $this->authorizeParticipant($call, $user->id);

        abort_unless(in_array($call->status, [
            'ringing',
            'accepted',
            'reconnecting_caller',
            'reconnecting_callee',
            'reconnecting_both',
        ], true), 409);

        $validated = $request->validate([
            'candidate' => ['required', 'array'],
            'candidate.candidate' => ['required', 'string', 'max:2048'],
            'candidate.sdpMid' => ['nullable', 'string', 'max:255'],
            'candidate.sdpMLineIndex' => ['nullable', 'integer', 'min:0'],
            'candidate.usernameFragment' => ['nullable', 'string', 'max:255'],
        ]);

        if ($call->iceCandidates()->where('sender_id', $user->id)->count() >= 128) {
            return response()->json(['error' => 'Too many connection updates for this call.'], 429);
        }

        $call->iceCandidates()->create([
            'sender_id' => $user->id,
            'candidate' => $validated['candidate'],
            'created_at' => now(),
        ]);

        return response()->json(['status' => 'queued'], 201);
    }

    private function authorizeParticipant(VoiceCall $call, int $userId): void
    {
        abort_unless(
            (int) $call->caller_id === $userId || (int) $call->callee_id === $userId,
            403
        );
    }

    private function expireRingingCalls(int $userId): void
    {
        VoiceCall::whereIn('status', ['preparing', 'ringing'])
            ->where('expires_at', '<=', now())
            ->where(function ($query) use ($userId) {
                $query->where('caller_id', $userId)
                    ->orWhere('callee_id', $userId);
            })
            ->update(['status' => 'missed', 'updated_at' => now()]);
    }

    private function expireCall(VoiceCall $call): void
    {
        if (in_array($call->status, ['preparing', 'ringing'], true) && $call->expires_at->isPast()) {
            $call->update(['status' => 'missed']);
        }
    }
}
