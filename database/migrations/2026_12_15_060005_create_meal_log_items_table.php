<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meal_log_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('meal_log_id')->constrained()->restrictOnDelete();
            $table->foreignId('food_nutrition_id')->nullable()->constrained('food_nutrition')->restrictOnDelete();
            $table->string('name');
            $table->decimal('amount', 14, 6);
            $table->string('unit', 12);
            $table->decimal('base_qty', 14, 6);
            $table->json('conversion');
            foreach (['kcal', 'protein_g', 'carbs_g', 'fat_g'] as $metric) {
                $table->decimal($metric, 12, 3);
            }
            $table->string('origin', 24);
            $table->json('ranges')->nullable();
            $table->timestamp('confirmed_at');
            $table->index(['meal_log_id', 'origin']);
            $table->softDeletes();
            $table->timestamps(6);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meal_log_items');
    }
};
