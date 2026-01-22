<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->string('status')->default('OnHold');
            $table->timestamp('creation_date')->useCurrent();
            // Foreign key to users ( Owner)
            $table->foreignId('owner_id')->constrained('users')->onDelete('cascade');
            $table->timestamps(); // created_at, updated_at

            // Índices para optimizar queries
            $table->index('owner_id');
            $table->index('status');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
