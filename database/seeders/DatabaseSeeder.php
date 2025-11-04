<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Crear roles
        $this->call(RoleSeeder::class);
        
        // 2. Crear extensiones bloqueadas
        $this->call(BlockedExtensionSeeder::class);
        
        // 3. Crear cuota global por defecto
        $this->call(StorageQuotaSeeder::class);
        
        // 4. Crear usuarios por defecto
        $adminRole = Role::where('name', 'admin')->first();
        $userRole = Role::where('name', 'user')->first();
        
        // Usuario administrador
        User::updateOrCreate(
            ['email' => 'admin@colsubsidio.com'],
            [
                'name' => 'Administrador',
                'password' => Hash::make('admin123'),
                'role_id' => $adminRole->id,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        
        // Usuario regular de prueba
        User::updateOrCreate(
            ['email' => 'usuario@colsubsidio.com'],
            [
                'name' => 'Usuario Prueba',
                'password' => Hash::make('user123'),
                'role_id' => $userRole->id,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        
        $this->command->info('Base de datos poblada exitosamente!');
    }
}
