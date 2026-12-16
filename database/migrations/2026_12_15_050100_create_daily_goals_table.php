<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->date('effective_on');
            $table->unsignedInteger('revision');
            $table->string('timezone', 64);
            foreach (['kcal', 'protein'] as $metric) {
                foreach (['min', 'target', 'max'] as $bound) {
                    $table->decimal($metric.'_'.$bound, 12, 3);
                }
            }
            $table->decimal('carbs_target', 12, 3)->nullable();
            $table->decimal('fat_target', 12, 3)->nullable();
            foreach (['water_ml', 'sleep_minutes', 'active_minutes'] as $field) {
                $table->unsignedInteger($field)->nullable();
            }
            $table->unique(['user_id', 'effective_on', 'revision']);
            $table->timestamps(6);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_goals');
    }
};
