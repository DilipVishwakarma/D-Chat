<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MessageController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'conversation_id' => ['required', 'exists:conversations,id'],
            'body' => ['nullable', 'string', 'max:4000'],
            'reply_to_message_id' => ['nullable', 'integer', 'exists:messages,id'],
            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,gif,webp',
                'dimensions:max_width=1920,max_height=1920',
                'max:900',
            ],
        ]);

        if (blank($validated['body'] ?? null) && ! $request->hasFile('image')) {
            return response()->json(['error' => 'Write a message or attach an image.'], 422);
        }

        $conversation = Conversation::findOrFail($validated['conversation_id']);

        if (! $conversation->users->contains(auth()->id())) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $replyTo = null;
        if (! empty($validated['reply_to_message_id'])) {
            $replyTo = $conversation->messages()
                ->with('sender:id,name')
                ->whereKey($validated['reply_to_message_id'])
                ->whereDoesntHave('hiddenByUsers', fn ($query) => $query->whereKey(auth()->id()))
                ->first();

            if (! $replyTo) {
                return response()->json([
                    'error' => 'The message you are replying to is not available in this conversation.',
                ], 422);
            }
        }

        $imagePath = $request->hasFile('image')
            ? $this->storeImage($request)
            : null;

        try {
            $message = $conversation->messages()->create([
                'sender_id' => auth()->id(),
                'reply_to_message_id' => $replyTo?->id,
                'body' => $validated['body'] ?? '',
                'image_path' => $imagePath,
            ]);
        } catch (\Throwable $exception) {
            if ($imagePath && ! File::delete(storage_path('app/'.$imagePath))) {
                Log::warning('Could not remove an image after its message failed to save.', [
                    'image_path' => $imagePath,
                ]);
            }

            throw $exception;
        }

        $message->load('sender', 'replyTo.sender', 'replyTo.hiddenByUsers');

        $pusher = config('broadcasting.connections.pusher');
        $hasPusherCredentials = filled($pusher['key'] ?? null)
            && filled($pusher['secret'] ?? null)
            && filled($pusher['app_id'] ?? null);

        if (config('broadcasting.default') !== 'pusher' || $hasPusherCredentials) {
            broadcast(new MessageSent(auth()->user(), $message))->toOthers();
        }

        return response()->json([
            'status' => 'sent',
            'message' => $this->serializeMessage($message, auth()->id()),
        ]);
    }

    public function image(Message $message): BinaryFileResponse
    {
        $user = auth()->user();
        $isParticipant = $message->conversation()
            ->whereHas('users', fn ($query) => $query->whereKey($user->id))
            ->exists();
        $isHidden = $message->hiddenByUsers()->whereKey($user->id)->exists();

        abort_unless(
            $isParticipant && ! $isHidden && $message->has_image && ! $message->deleted_for_everyone_at,
            404
        );

        $path = storage_path('app/'.$message->image_path);
        abort_unless(File::isFile($path), 404);

        return response()->file($path, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    public function index(Request $request, Conversation $conversation)
    {
        if (! $conversation->users->contains(auth()->id())) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $conversation->messages()
            ->where('sender_id', '!=', auth()->id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $messages = $conversation->messages()
            ->with(['sender:id,name', 'replyTo.sender:id,name', 'replyTo.hiddenByUsers:id'])
            ->whereDoesntHave('hiddenByUsers', fn ($query) => $query->whereKey(auth()->id()))
            ->latest('created_at')
            ->paginate(50);
        $messages->getCollection()->transform(
            fn (Message $message) => $this->serializeMessage($message, auth()->id())
        );

        $typingUsers = $conversation->users()
            ->whereKeyNot(auth()->id())
            ->get(['users.id', 'users.name'])
            ->filter(fn ($user) => Cache::has('chat-typing:'.$conversation->id.':'.$user->id))
            ->values()
            ->all();

        return response()->json(array_merge($messages->toArray(), [
            'typing_users' => $typingUsers,
        ]));
    }

    public function destroy(Request $request, Message $message)
    {
        $validated = $request->validate([
            'scope' => ['required', 'in:me,everyone'],
        ]);
        $user = auth()->user();
        $conversation = $message->conversation;

        if (! $conversation->users()->whereKey($user->id)->exists()) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        if ($validated['scope'] === 'everyone') {
            if ((int) $message->sender_id !== (int) $user->id) {
                return response()->json(['error' => 'Only the sender can delete this message for everyone.'], 403);
            }

            if (! $message->deleted_for_everyone_at) {
                $imagePath = $message->image_path;
                $message->forceFill([
                    'body' => 'This message was deleted',
                    'deleted_for_everyone_at' => now(),
                    'image_path' => null,
                ])->save();

                if ($imagePath && File::exists(storage_path('app/'.$imagePath))
                    && ! File::delete(storage_path('app/'.$imagePath))) {
                    Log::warning('Could not remove an image from a deleted message.', [
                        'message_id' => $message->id,
                        'image_path' => $imagePath,
                    ]);
                }
            }

            return response()->json([
                'status' => 'deleted_for_everyone',
                'message' => $this->serializeMessage(
                    $message->fresh(['sender', 'replyTo.sender', 'replyTo.hiddenByUsers']),
                    $user->id
                ),
            ]);
        }

        $message->hiddenByUsers()->syncWithoutDetaching([$user->id]);

        return response()->json([
            'status' => 'deleted_for_me',
            'message_id' => $message->id,
        ]);
    }

    public function clear(Conversation $conversation)
    {
        $user = auth()->user();

        if (! $conversation->users()->whereKey($user->id)->exists()) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $now = now();

        DB::transaction(function () use ($conversation, $user, $now) {
            $conversation->messages()
                ->select('id')
                ->chunkById(500, function ($messages) use ($user, $now) {
                    $deletions = $messages->map(fn (Message $message) => [
                        'message_id' => $message->id,
                        'user_id' => $user->id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ])->all();

                    DB::table('message_user_deletions')->insertOrIgnore($deletions);
                });
        });

        return response()->json(['status' => 'cleared_for_me']);
    }

    private function serializeMessage(Message $message, int $userId): array
    {
        return [
            'id' => $message->id,
            'conversation_id' => $message->conversation_id,
            'sender_id' => $message->sender_id,
            'sender_name' => $message->sender?->name ?? 'Unknown user',
            'body' => $message->body,
            'has_image' => $message->has_image,
            'reply_to_message_id' => $message->reply_to_message_id,
            'reply_to' => $message->replyPreviewFor($userId),
            'created_at' => $message->created_at?->toISOString(),
            'read_at' => $message->read_at?->toISOString(),
            'deleted_for_everyone_at' => $message->deleted_for_everyone_at?->toISOString(),
        ];
    }

    private function storeImage(Request $request): string
    {
        $file = $request->file('image');
        $extension = $file->guessExtension();
        abort_unless(in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true), 422, 'Unsupported image format.');

        $directory = storage_path('app/chat-images');
        if (! File::isDirectory($directory) && ! File::makeDirectory($directory, 0755, true)) {
            throw new \RuntimeException('Could not create the chat image storage directory.');
        }

        $filename = bin2hex(random_bytes(20)).'.'.$extension;
        $file->move($directory, $filename);

        return 'chat-images/'.$filename;
    }
}