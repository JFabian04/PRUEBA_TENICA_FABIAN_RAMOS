<?php

namespace Database\Seeders;

use App\Models\BlockedExtension;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class BlockedExtensionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $blockedExtensions = [
            ['extension' => 'exe', 'reason' => 'Archivo ejecutable de Windows - Riesgo de malware'],
            ['extension' => 'bat', 'reason' => 'Script batch de Windows - Puede ejecutar comandos del sistema'],
            ['extension' => 'cmd', 'reason' => 'Script de comandos de Windows'],
            ['extension' => 'com', 'reason' => 'Archivo ejecutable antiguo de DOS'],
            ['extension' => 'pif', 'reason' => 'Program Information File - Puede ejecutar programas'],
            ['extension' => 'scr', 'reason' => 'Screen saver - Puede contener código ejecutable'],
            ['extension' => 'vbs', 'reason' => 'Visual Basic Script - Puede ejecutar código'],
            ['extension' => 'js', 'reason' => 'JavaScript - Puede ejecutar código malicioso'],
            ['extension' => 'jse', 'reason' => 'JavaScript Encoded - Script codificado'],
            ['extension' => 'wsf', 'reason' => 'Windows Script File'],
            ['extension' => 'wsh', 'reason' => 'Windows Script Host'],
            ['extension' => 'msi', 'reason' => 'Windows Installer Package'],
            ['extension' => 'msp', 'reason' => 'Windows Installer Patch'],
            ['extension' => 'reg', 'reason' => 'Registry File - Puede modificar el registro de Windows'],
            ['extension' => 'hta', 'reason' => 'HTML Application - Puede ejecutar código'],
            ['extension' => 'cpl', 'reason' => 'Control Panel Item'],
            ['extension' => 'jar', 'reason' => 'Java Archive - Puede contener código ejecutable'],
            ['extension' => 'ps1', 'reason' => 'PowerShell Script'],
            ['extension' => 'ps2', 'reason' => 'PowerShell Script v2'],
            ['extension' => 'php', 'reason' => 'PHP Script - Puede ejecutar código en servidor'],
            ['extension' => 'sh', 'reason' => 'Shell Script - Unix/Linux'],
            ['extension' => 'app', 'reason' => 'Aplicación ejecutable de macOS'],
            ['extension' => 'deb', 'reason' => 'Paquete Debian'],
            ['extension' => 'rpm', 'reason' => 'Red Hat Package Manager'],
        ];

        foreach ($blockedExtensions as $extension) {
            BlockedExtension::updateOrCreate(
                ['extension' => $extension['extension']],
                array_merge($extension, ['is_active' => true])
            );
        }
    }
}
