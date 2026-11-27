<?php

use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\PresenceController;
use App\Http\Controllers\VoiceCallController;
use Illuminate\Support\Facades\Route;

// Home route - redirect to chat
Route::get('/', fn () => redirect()->route('chat.index'))->name('home');

// Auth routes
Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
Route::post('/register', [RegisteredUserController::class, 'store']);

Route::get('/login', [SessionController::class, 'create'])->name('login');
Route::post('/login', [SessionController::class, 'store']);
Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');

// Chat routes (require auth)
Route::middleware('auth')->group(function () {
    Route::get('/chat', [ConversationController::class, 'index'])->name('chat.index');
    Route::get('/users', [ConversationController::class, 'users'])->name('users');
    Route::get('/conversations', fn () => redirect()->route('users'));
    Route::post('/conversations', [ConversationController::class, 'store'])->name('conversations.store');
    Route::get('/chat/{conversation}', [ConversationController::class, 'show'])->name('chat.show');

    // API routes for chat data
    Route::prefix('/api')->group(function () {
        Route::get('/calls/ice-servers', [VoiceCallController::class, 'iceServers']);
        Route::get('/conversations', [ConversationController::class, 'apiIndex']);
        Route::post('/messages', [MessageController::class, 'store']);
        Route::get('/messages/{message}/image', [MessageController::class, 'image']);
        Route::get('/conversations/{conversation}/messages', [MessageController::class, 'index']);
        Route::post('/conversations/{conversation}/typing', [PresenceController::class, 'typing']);
        Route::delete('/conversations/{conversation}/messages', [MessageController::class, 'clear']);
        Route::post('/presence', [PresenceController::class, 'heartbeat']);
        Route::delete('/messages/{message}', [MessageController::class, 'destroy']);
        Route::get('/calls/incoming', [VoiceCallController::class, 'incoming']);
        Route::post('/conversations/{conversation}/calls', [VoiceCallController::class, 'store']);
        Route::post('/calls/{call}/offer', [VoiceCallController::class, 'offer']);
        Route::get('/calls/{call}', [VoiceCallController::class, 'show']);
        Route::post('/calls/{call}/accept', [VoiceCallController::class, 'accept']);
        Route::post('/calls/{call}/connection-state', [VoiceCallController::class, 'connectionState']);
        Route::post('/calls/{call}/decline', [VoiceCallController::class, 'decline']);
        Route::post('/calls/{call}/end', [VoiceCallController::class, 'end']);
        Route::post('/calls/{call}/candidates', [VoiceCallController::class, 'addCandidate']);
    });
});