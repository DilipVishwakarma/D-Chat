<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voice_calls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('caller_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('callee_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 20)->default('ringing');
            $table->longText('offer_sdp');
            $table->longText('answer_sdp')->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->index(['callee_id', 'status', 'expires_at']);
            $table->index(['caller_id', 'status']);
        });

        Schema::create('voice_call_ice_candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voice_call_id')->constrained('voice_calls')->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->text('candidate');
            $table->timestamp('created_at');
            $table->index(['voice_call_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voice_call_ice_candidates');
        Schema::dropIfExists('voice_calls');
    }
};
