<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exercises', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained();
            $t->string('code')->nullable()->unique();
            $t->string('name');
            $t->string('muscle_group');
            $t->text('instructions')->nullable();
            $t->index(['user_id', 'name']);
            $t->softDeletes();
            $t->timestamps(6);
        });
        Schema::create('workout_plans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->unsignedTinyInteger('weekday');
            $t->string('title');
            $t->date('valid_from');
            $t->date('valid_until')->nullable();
            $t->string('timezone', 64);
            $t->index(['user_id', 'weekday', 'valid_from']);
            $t->softDeletes();
            $t->timestamps(6);
        });
        Schema::create('workout_plan_exercises', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workout_plan_id')->constrained();
            $t->foreignId('exercise_id')->constrained();
            $t->unsignedTinyInteger('position');
            $t->unsignedTinyInteger('sets');
            $t->unsignedTinyInteger('reps');
            $t->decimal('load_kg', 7, 2)->nullable();
            $t->unsignedInteger('rest_seconds');
            $t->unique(['workout_plan_id', 'position']);
            $t->timestamps(6);
        });
        Schema::create('workout_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->foreignId('workout_plan_id')->nullable()->constrained();
            $t->date('logged_on');
            $t->string('timezone', 64);
            $t->dateTime('started_at');
            $t->dateTime('finished_at')->nullable();
            $t->json('plan_snapshot');
            $t->index(['user_id', 'logged_on']);
            $t->index(['user_id', 'finished_at']);
            $t->softDeletes();
            $t->timestamps(6);
        });
        Schema::create('workout_sets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workout_log_id')->constrained();
            $t->foreignId('exercise_id')->constrained();
            $t->string('exercise_name');
            $t->unsignedTinyInteger('position');
            $t->unsignedTinyInteger('set_no');
            $t->unsignedInteger('reps');
            $t->decimal('load_kg', 7, 2);
            $t->unsignedInteger('rest_seconds');
            $t->unique(['workout_log_id', 'position', 'set_no']);
            $t->timestamps(6);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workout_sets');
        Schema::dropIfExists('workout_logs');
        Schema::dropIfExists('workout_plan_exercises');
        Schema::dropIfExists('workout_plans');
        Schema::dropIfExists('exercises');
    }
};
