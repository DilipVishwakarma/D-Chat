<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Message extends Model
{
    use HasFactory;

    protected $fillable = [
        'conversation_id',
        'sender_id',
        'reply_to_message_id',
        'body',
        'image_path',
        'read_at',
    ];

    protected $hidden = [
        'image_path',
    ];

    protected $appends = [
        'has_image',
    ];

    protected $casts = [
        'read_at' => 'datetime',
        'deleted_for_everyone_at' => 'datetime',
    ];

    public function getHasImageAttribute(): bool
    {
        return filled($this->image_path);
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reply_to_message_id');
    }

    public function replyPreviewFor(int $userId): ?array
    {
        $this->loadMissing('replyTo.sender', 'replyTo.hiddenByUsers');
        $replyTo = $this->replyTo;

        if (! $replyTo || $replyTo->hiddenByUsers->contains('id', $userId)) {
            return null;
        }

        $deleted = (bool) $replyTo->deleted_for_everyone_at;

        return [
            'id' => $replyTo->id,
            'sender_name' => $replyTo->sender?->name ?? 'Unknown user',
            'body' => $deleted ? 'This message was deleted' : $replyTo->body,
            'has_image' => ! $deleted && $replyTo->has_image,
            'deleted_for_everyone_at' => $replyTo->deleted_for_everyone_at?->toISOString(),
        ];
    }

    public function hiddenByUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'message_user_deletions')
            ->withTimestamps();
    }

    public function markAsRead()
    {
        if (is_null($this->read_at)) {
            $this->update(['read_at' => now()]);
        }
    }
}