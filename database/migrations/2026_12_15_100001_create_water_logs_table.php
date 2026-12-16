<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('water_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->date('logged_on');
            $t->string('timezone', 64);
            $t->dateTime('drank_at');
            $t->unsignedInteger('volume_ml');
            $t->index(['user_id', 'logged_on']);
            $t->timestamps(6);
            $t->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('water_logs');
    }
};
