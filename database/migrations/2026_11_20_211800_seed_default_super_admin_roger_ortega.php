<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    /**
     * Garantiza que cada vez que se ejecuten las migraciones exista
     * el Super Administrador principal Roger Fabian Ortega y los roles base.
     */
    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Asegurar roles base del sistema
        foreach (['super_admin', 'admin', 'manager', 'teacher', 'student'] as $roleName) {
            Role::firstOrCreate([
                'name'       => $roleName,
                'guard_name' => 'web',
            ]);
        }

        // Crear o actualizar el Super Administrador Roger Fabian Ortega
        $superAdmin = User::updateOrCreate(
            ['email' => 'rogercortega@gmail.com'],
            [
                'institution_id'    => null,
                'name'              => 'Roger Fabian Ortega',
                'username'          => 'roger.ortega',
                'password'          => Hash::make('12345678'),
                'email_verified_at' => now(),
            ]
        );

        $superAdmin->syncRoles(['super_admin', 'admin']);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        // No eliminar el super administrador al revertir
    }
};
