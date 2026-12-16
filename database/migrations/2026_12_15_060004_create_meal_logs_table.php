<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meal_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->date('logged_on');
            $table->string('timezone', 64);
            $table->string('slot', 12);
            $table->string('photo_path')->nullable();
            $table->unique(['user_id', 'logged_on', 'slot']);
            $table->softDeletes();
            $table->timestamps(6);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meal_logs');
    }
};
