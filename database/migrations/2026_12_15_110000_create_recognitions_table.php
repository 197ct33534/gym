<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recognitions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->date('logged_on');
            $t->string('timezone', 64);
            $t->string('slot', 12);
            $t->string('image_path')->nullable();
            $t->string('status', 24)->default('pending');
            $t->json('proposal')->nullable();
            $t->json('answers')->nullable();
            $t->unsignedInteger('revision')->default(0);
            $t->dateTime('expires_at');
            $t->dateTime('confirmed_at')->nullable();
            $t->timestamps(6);
            $t->index(['user_id', 'status']);
            $t->index('expires_at');
        });
        Schema::table('meal_log_items', fn (Blueprint $t) => $t->foreignId('recognition_id')->nullable()->constrained()->restrictOnDelete());
    }

    public function down(): void
    {
        Schema::table('meal_log_items', fn (Blueprint $t) => $t->dropConstrainedForeignId('recognition_id'));
        Schema::dropIfExists('recognitions');
    }
};
