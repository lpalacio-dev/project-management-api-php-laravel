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
        Schema::create('tasks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->string('status')->default('Pending');
            $table->string('priority')->nullable();
            $table->date('due_date')->nullable();
            
            // Columna: id_proyecto (FK, NOT NULL)
            // Relación N:1 con projects
            $table->uuid('project_id');
            $table->foreign('project_id')
                ->references('id')
                ->on('projects')
                ->onDelete('cascade'); // Si se elimina el proyecto, se eliminan sus tareas
            
            // Columna: id_asignado_a (FK, nullable)
            // Relación N:1 con users
            $table->foreignId('assigned_to_id')
                ->nullable()
                ->constrained('users')
                ->onDelete('set null'); // Si se elimina el usuario, la tarea queda sin asignar
            
            // Timestamps: created_at, updated_at
            $table->timestamps();
            
            // Índices para optimizar queries
            $table->index('project_id');
            $table->index('assigned_to_id');
            $table->index('status');
            $table->index('priority');
            $table->index('due_date');
            
            // Índice compuesto para filtrar por proyecto y estado
            $table->index(['project_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
