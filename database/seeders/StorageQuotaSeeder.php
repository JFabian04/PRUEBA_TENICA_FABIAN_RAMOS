<?php

namespace Database\Seeders;

use App\Models\StorageQuota;
use App\Models\User;
use App\Models\Group;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class StorageQuotaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Cuota global por defecto: 100 MB
        StorageQuota::updateOrCreate(
            [
                'quota_type' => 'global',
                'group_id' => null,
                'user_id' => null,
            ],
            [
                'quota_bytes' => 100 * 1024 * 1024, // 100 MB en bytes
                'is_active' => true,
            ]
        );
        $this->command->info('Cuota global sincronizada');

        // 2. Crear cuota para cada grupo existente
        $groups = Group::all();
        foreach ($groups as $group) {
            StorageQuota::updateOrCreate(
                [
                    'quota_type' => 'group',
                    'group_id' => $group->id,
                    'user_id' => null,
                ],
                [
                    'quota_bytes' => 50 * 1024 * 1024, // 50 MB por defecto
                    'is_active' => false, // Desactivada por defecto, se usa la global
                ]
            );
        }
        $this->command->info("{$groups->count()} cuotas de grupos sincronizadas");

        // 3. Crear cuota para cada usuario existente
        $users = User::all();
        foreach ($users as $user) {
            StorageQuota::updateOrCreate(
                [
                    'quota_type' => 'user',
                    'group_id' => null,
                    'user_id' => $user->id,
                ],
                [
                    'quota_bytes' => 25 * 1024 * 1024, // 25 MB por defecto
                    'is_active' => false, // Desactivada por defecto
                ]
            );
        }
        $this->command->info("{$users->count()} cuotas de usuarios sincronizadas");
    }
}
