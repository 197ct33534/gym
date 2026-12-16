<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_conversations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('title');
            $t->string('timezone', 64);
            $t->timestamps();
            $t->index(['user_id', 'updated_at']);
        });
        Schema::create('ai_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ai_conversation_id')->constrained()->cascadeOnDelete();
            $t->string('role', 16);
            $t->text('content')->nullable();
            $t->string('status', 16);
            $t->date('context_date');
            $t->string('timezone', 64);
            $t->string('model')->nullable();
            $t->uuid('request_uuid');
            $t->timestamps();
            $t->unique(['ai_conversation_id', 'request_uuid', 'role'], 'coach_turn');
            $t->index(['ai_conversation_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_messages');
        Schema::dropIfExists('ai_conversations');
    }
};
