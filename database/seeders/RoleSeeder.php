<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // ============================================================================
        // CREAR ROLES GLOBALES
        // ============================================================================
        
        $adminRole = Role::firstOrCreate(['name' => 'Admin']);
        $userRole = Role::firstOrCreate(['name' => 'User']);
        
        $this->command->info('✓ Roles creados: Admin, User');
        
        // ============================================================================
        // CREAR USUARIO ADMINISTRADOR POR DEFECTO
        // ============================================================================
        
        $adminUser = User::firstOrCreate(
            ['email' => 'admin@gestion.com'],
            [
                'name' => 'admin',
                'password' => Hash::make('Admin123!'),
                'email_verified_at' => now(),
                'registration_date' => now(),
            ]
        );
        
        // Asignar roles al admin
        if (!$adminUser->hasRole('Admin')) {
            $adminUser->assignRole('Admin');
            $this->command->info('✓ Rol Admin asignado al usuario administrador');
        }
        
        if (!$adminUser->hasRole('User')) {
            $adminUser->assignRole('User');
            $this->command->info('✓ Rol User asignado al usuario administrador');
        }
        
        $this->command->info('');
        $this->command->info('==========================================');
        $this->command->info('Usuario Administrador Creado:');
        $this->command->info('Username: admin');
        $this->command->info('Email: admin@gestion.com');
        $this->command->info('Password: Admin123!');
        $this->command->info('Roles: Admin, User');
        $this->command->info('==========================================');
    }
}
