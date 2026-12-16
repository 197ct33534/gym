<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('write_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->uuid('request_uuid');
            $table->char('payload_hash', 64);
            $table->string('resource_type', 32);
            $table->unsignedBigInteger('resource_id');
            $table->unique(['user_id', 'request_uuid']);
            $table->timestamps(6);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('write_requests');
    }
};
