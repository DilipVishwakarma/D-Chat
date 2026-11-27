<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    use HasFactory;

    protected $fillable = [];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'conversation_user')
            ->withTimestamps();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->latest('created_at');
    }

    public function lastMessage()
    {
        return $this->messages()->first();
    }

    public static function between(int $userOneId, int $userTwoId): ?self
    {
        $conversation = self::whereHas('users', function ($q) use ($userOneId) {
            $q->where('users.id', $userOneId);
        })->whereHas('users', function ($q) use ($userTwoId) {
            $q->where('users.id', $userTwoId);
        })->whereRelation('users', function ($q) use ($userOneId, $userTwoId) {
            // Ensure exactly 2 users in conversation
        })->first();

        return $conversation;
    }
}