<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('voice_calls', function (Blueprint $table) {
            $table->string('caller_connection_state', 20)->default('connecting');
            $table->string('callee_connection_state', 20)->default('connecting');
            $table->boolean('caller_muted')->default(false);
            $table->boolean('callee_muted')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('voice_calls', function (Blueprint $table) {
            $table->dropColumn([
                'caller_connection_state',
                'callee_connection_state',
                'caller_muted',
                'callee_muted',
            ]);
        });
    }
};
