<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('foods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('search_name');
            $table->string('preparation');
            $table->string('base_unit', 2);
            $table->decimal('serving_size', 14, 6);
            $table->string('serving_label');
            $table->decimal('density_g_ml', 14, 6)->nullable();
            $table->string('source');
            $table->unsignedBigInteger('fdc_id')->nullable()->unique();
            $table->index(['user_id', 'name']);
            $table->softDeletes();
            $table->timestamps(6);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('foods');
    }
};
