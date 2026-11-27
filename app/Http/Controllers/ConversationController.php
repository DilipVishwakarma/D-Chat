<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $conversations = $user->conversations()
            ->with([
                'users:id,name,last_seen_at',
                'messages.sender:id,name',
                'messages.hiddenByUsers:id',
                'messages.replyTo.sender:id,name',
                'messages.replyTo.hiddenByUsers:id',
            ])
            ->orderBy('updated_at', 'desc')
            ->get();

        return view('chat', [
            'conversations' => $this->formatConversations($conversations, $user),
            'users' => User::where('id', '!=', $user->id)->get(['id', 'name']),
        ]);
    }

    public function users()
    {
        $users = User::where('id', '!=', auth()->id())->get();

        return view('users', ['users' => $users]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'user_id' => ['required', 'exists:users,id', 'different:'.auth()->id()],
        ]);

        $userOneId = auth()->id();
        $userTwoId = $request->user_id;

        $conversation = Conversation::between($userOneId, $userTwoId);

        if (! $conversation) {
            $conversation = Conversation::create([]);
            $conversation->users()->sync([$userOneId, $userTwoId]);
        }

        return redirect()->route('chat.show', $conversation->id);
    }

    public function show(Conversation $conversation)
    {
        if (! $conversation->users->contains(auth()->id())) {
            abort(403);
        }

        $conversation->load([
            'messages.sender',
            'messages.replyTo.sender',
            'messages.replyTo.hiddenByUsers',
            'users',
        ]);

        // Mark messages as read
        $conversation->messages()->where('sender_id', '!=', auth()->id())->whereNull('read_at')->update([
            'read_at' => now(),
        ]);

        $user = auth()->user();
        $conversations = $user->conversations()
            ->with([
                'users:id,name,last_seen_at',
                'messages.sender:id,name',
                'messages.hiddenByUsers:id',
                'messages.replyTo.sender:id,name',
                'messages.replyTo.hiddenByUsers:id',
            ])
            ->orderBy('updated_at', 'desc')
            ->get();

        $users = User::where('id', '!=', $user->id)->get(['id', 'name']);

        return view('chat', [
            'activeConversation' => $conversation,
            'conversations' => $this->formatConversations($conversations, $user),
            'users' => $users,
        ]);
    }

    private function formatConversations($conversations, User $currentUser): array
    {
        return $conversations->map(function (Conversation $conversation) use ($currentUser) {
            $otherUser = $conversation->users->first(
                fn (User $user) => (int) $user->id !== (int) $currentUser->id
            );
            $visibleMessages = $conversation->messages
                ->reject(fn (Message $message) => $message->hiddenByUsers->contains('id', $currentUser->id))
                ->values();
            $lastMessage = $visibleMessages->first();

            return [
                'id' => $conversation->id,
                'other_user_id' => $otherUser?->id,
                'other_user_name' => $otherUser?->name ?? 'Unknown user',
                'last_seen_at' => $otherUser?->last_seen_at?->toISOString(),
                'last_message_id' => $lastMessage?->id,
                'last_message_body' => $lastMessage?->has_image && blank($lastMessage->body)
                    ? 'Image'
                    : $lastMessage?->body,
                'last_message_time' => $lastMessage?->created_at?->format('H:i'),
                'unread_count' => $visibleMessages
                    ->where('sender_id', '!=', $currentUser->id)
                    ->whereNull('read_at')
                    ->count(),
                'online' => false,
                'messages' => $visibleMessages->map(fn (Message $message) => [
                    'id' => $message->id,
                    'conversation_id' => $message->conversation_id,
                    'sender_id' => $message->sender_id,
                    'sender_name' => $message->sender?->name ?? 'Unknown user',
                    'body' => $message->body,
                    'has_image' => $message->has_image,
                    'reply_to_message_id' => $message->reply_to_message_id,
                    'reply_to' => $message->replyPreviewFor($currentUser->id),
                    'created_at' => $message->created_at?->toISOString(),
                    'read_at' => $message->read_at?->toISOString(),
                    'deleted_for_everyone_at' => $message->deleted_for_everyone_at?->toISOString(),
                ])->values()->all(),
            ];
        })->values()->all();
    }

    public function apiIndex()
    {
        $user = auth()->user();
        $conversations = $user->conversations()
            ->with([
                'users:id,name,last_seen_at',
                'messages.sender:id,name',
                'messages.hiddenByUsers:id',
                'messages.replyTo.sender:id,name',
                'messages.replyTo.hiddenByUsers:id',
            ])
            ->orderBy('updated_at', 'desc')
            ->get();

        $conversations->each(function (Conversation $conversation) use ($user) {
            $conversation->setRelation(
                'messages',
                $conversation->messages
                    ->reject(fn (Message $message) => $message->hiddenByUsers->contains('id', $user->id))
                    ->values()
                    ->each(function (Message $message) use ($user) {
                        $message->setAttribute('reply_to', $message->replyPreviewFor($user->id));
                        $message->unsetRelation('replyTo');
                    })
            );
        });

        return response()->json($conversations);
    }
}