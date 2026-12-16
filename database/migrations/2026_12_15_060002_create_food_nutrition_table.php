<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('food_nutrition', function (Blueprint $table) {
            $table->id();

            $table->foreignId('food_id')->constrained('foods')->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->decimal('basis_qty', 14, 6);
            foreach (['kcal', 'protein_g', 'carbs_g', 'fat_g'] as $metric) {
                $table->decimal($metric, 12, 3);
            }
            $table->string('source_ref');
            $table->timestamp('verified_at')->nullable();
            $table->unique(['food_id', 'version']);
            $table->timestamps(6);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('food_nutrition');
    }
};
