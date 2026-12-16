<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->unique('user_id');
            $table->unsignedTinyInteger('age');
            $table->date('age_as_of');
            $table->string('sex', 16);
            foreach (['height_cm', 'initial_kg', 'target_kg'] as $column) {
                $table->decimal($column, 7, 2);
            }
            $table->string('activity_level', 32);
            $table->string('occupation', 100);
            $table->unsignedTinyInteger('sessions_per_week');
            $table->unsignedTinyInteger('meals_per_day');
            $table->decimal('budget', 14, 2)->nullable();
            $table->string('timezone', 64);
            $table->timestamps(6);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_profiles');
    }
};
