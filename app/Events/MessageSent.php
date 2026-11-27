<?php

namespace App\Events;

use App\Models\Message;
use App\Models\User;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public User $user;
    public Message $message;

    public function __construct(User $user, Message $message)
    {
        $this->user = $user;
        $this->message = $message;
    }

    public function broadcastOn(): Channel
    {
        return new PrivateChannel('chat.'.$this->message->conversation_id);
    }

    public function broadcastAs(): string
    {
        return 'MessageSent';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->message->id,
            'conversation_id' => $this->message->conversation_id,
            'sender_id' => $this->message->sender_id,
            'sender_name' => $this->user->name,
            'body' => $this->message->body,
            'has_image' => $this->message->has_image,
            'reply_to_message_id' => $this->message->reply_to_message_id,
            'reply_to' => $this->message->replyPreviewFor($this->user->id),
            'created_at' => $this->message->created_at->toISOString(),
            'read_at' => $this->message->read_at?->toISOString(),
        ];
    }
}