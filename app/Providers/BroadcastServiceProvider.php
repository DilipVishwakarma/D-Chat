<?php

namespace App\Providers;

use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\ServiceProvider;
use Illuminate\Auth\Middleware\Authenticate;

class BroadcastServiceProvider extends ServiceProvider
{
    public function boot()
    {
        Broadcast::routes(['middleware' => ['auth:web']]);

        Broadcast::channel('chat.{conversationId}', function ($user, $conversationId) {
            $conversation = \App\Models\Conversation::find($conversationId);

            if (! $conversation) {
                return false;
            }

            return $conversation->users->contains($user->id);
        });

        Broadcast::channel('user.{userId}', function ($user, $userId) {
            return (int) $user->id === (int) $userId;
        });

        Broadcast::channel('online', function ($user) {
            return ['id' => $user->id, 'name' => $user->name];
        });
    }
}