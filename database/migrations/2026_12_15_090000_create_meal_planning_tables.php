<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meal_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->date('week_start');
            $table->string('timezone', 64);
            $table->string('title');
            $table->json('purchased')->nullable();
            $table->timestamps(6);
            $table->softDeletes();
            $table->unique(['user_id', 'week_start']);
        });
        Schema::create('meal_plan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meal_plan_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('day_offset');
            $table->string('slot', 12);
            $table->string('recipe');
            $table->foreignId('food_nutrition_id')->constrained('food_nutrition')->restrictOnDelete();
            $table->decimal('amount', 14, 6);
            $table->string('unit', 12);
            $table->decimal('base_qty', 14, 6);
            $table->json('conversion');
            foreach (['kcal', 'protein_g', 'carbs_g', 'fat_g'] as $key) {
                $table->decimal($key, 12, 3);
            }
            $table->timestamps(6);
            $table->softDeletes();
            $table->index(['meal_plan_id', 'day_offset', 'slot']);
        });
        Schema::table('meal_log_items', function (Blueprint $table) {
            $table->foreignId('meal_plan_item_id')->nullable()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('meal_log_items', fn (Blueprint $table) => $table->dropConstrainedForeignId('meal_plan_item_id'));
        Schema::dropIfExists('meal_plan_items');
        Schema::dropIfExists('meal_plans');
    }
};
