<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use App\Models\User;

return new class extends Migration
{
    public function up(): void
    {
        // Limpiar caché de Spatie antes de registrar roles y permisos
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Detectar automáticamente el guard del modelo User ('web' por defecto, compatible con Sanctum)
        $userModel = new User();
        $guardName = $userModel->guard_name ?? config('auth.defaults.guard', 'web');

        // 1. Crear el permiso y el rol IT
        $permission = Permission::firstOrCreate([
            'name' => 'it.view_menu',
            'guard_name' => $guardName,
        ]);

        $role = Role::firstOrCreate([
            'name' => 'IT',
            'guard_name' => $guardName,
        ]);

        // 2. Asignar el permiso al rol IT
        $role->givePermissionTo($permission);

        // 3. Asignar el rol IT a tu usuario (ID 24) para pruebas inmediatas
        $user = User::find(24);
        if ($user && !$user->hasRole('IT')) {
            $user->assignRole($role);
        }
    }

    public function down(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $userModel = new User();
        $guardName = $userModel->guard_name ?? config('auth.defaults.guard', 'web');

        Role::where('name', 'IT')->where('guard_name', $guardName)->delete();
        Permission::where('name', 'it.view_menu')->where('guard_name', $guardName)->delete();
    }
};