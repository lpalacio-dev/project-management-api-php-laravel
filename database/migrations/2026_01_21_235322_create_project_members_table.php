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
        Schema::create('project_members', function (Blueprint $table) {
            // NO usamos id() auto-incremental
            // La PK será compuesta por project_id + user_id
            
            // Columna: project_id (FK, parte de PK compuesta)
            $table->uuid('project_id');
            $table->foreign('project_id')
                ->references('id')
                ->on('projects')
                ->onDelete('cascade'); // Si se elimina el proyecto, se eliminan sus membresías
            
            // Columna: user_id (FK, parte de PK compuesta)
            $table->foreignId('user_id')
                ->constrained('users')
                ->onDelete('cascade'); // Si se elimina el usuario, se eliminan sus membresías
            
            // Clave primaria compuesta
            $table->primary(['project_id', 'user_id']);
            
            // Columna: role (rol del miembro en el proyecto)
            $table->string('role')->default('Member');
            
            // Columna: joined_date (fecha en que se unió al proyecto)
            $table->timestamp('joined_date')->useCurrent();
            
            // Timestamps: created_at, updated_at
            $table->timestamps();
            
            // Índices adicionales para queries
            $table->index('user_id');
            $table->index('role');
            
            // Índice compuesto para buscar por proyecto y rol
            $table->index(['project_id', 'role']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_members');
    }
};
