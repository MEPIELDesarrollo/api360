<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use App\Models\User;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Eliminar el permiso temporal anterior si existe
        Permission::where('name', 'it.view_menu')->delete();

        // Limpiar permisos anteriores que ahora viven bajo "administracion.*"
        Permission::where('name', 'it.view_menu')
            ->orWhere('name', 'like', 'usuarios.%')
            ->orWhere('name', 'like', 'organizacion.%')
            ->orWhere('name', 'like', 'it.administracion.%')
            ->delete();

        $permissions = [
            // ==========================================
            // SISTEMA: ADMINISTRACIÓN (MENÚ AGRUPADO)
            // ==========================================
            [
                'name'    => 'administracion.acceder',
                'system'  => 'Administración',
                'module'  => 'General',
                'feature' => 'Acceso',
                'label'   => 'Acceder al menú de Administración',
            ],
            // Submódulo: Usuarios
            [
                'name'    => 'administracion.usuarios.cuentas.ver',
                'system'  => 'Administración',
                'module'  => 'Usuarios',
                'feature' => 'Cuentas',
                'label'   => 'Ver listado de usuarios',
            ],
            [
                'name'    => 'administracion.usuarios.cuentas.crear',
                'system'  => 'Administración',
                'module'  => 'Usuarios',
                'feature' => 'Cuentas',
                'label'   => 'Crear nuevos usuarios',
            ],
            [
                'name'    => 'administracion.usuarios.cuentas.editar',
                'system'  => 'Administración',
                'module'  => 'Usuarios',
                'feature' => 'Cuentas',
                'label'   => 'Editar usuarios existentes y estado',
            ],
            [
                'name'    => 'administracion.usuarios.cuentas.eliminar',
                'system'  => 'Administración',
                'module'  => 'Usuarios',
                'feature' => 'Cuentas',
                'label'   => 'Eliminar usuarios',
            ],
            // Submódulo: UN / CC / Departamentos
            [
                'name'    => 'administracion.organizacion.alcances.ver',
                'system'  => 'Administración',
                'module'  => 'UN / CC / Deptos',
                'feature' => 'Alcances',
                'label'   => 'Ver listado de UN, CC y Departamentos',
            ],
            [
                'name'    => 'administracion.organizacion.alcances.crear',
                'system'  => 'Administración',
                'module'  => 'UN / CC / Deptos',
                'feature' => 'Alcances',
                'label'   => 'Crear UN, CC o Departamento',
            ],
            [
                'name'    => 'administracion.organizacion.alcances.editar',
                'system'  => 'Administración',
                'module'  => 'UN / CC / Deptos',
                'feature' => 'Alcances',
                'label'   => 'Editar UN, CC o Departamento',
            ],
            [
                'name'    => 'administracion.organizacion.alcances.eliminar',
                'system'  => 'Administración',
                'module'  => 'UN / CC / Deptos',
                'feature' => 'Alcances',
                'label'   => 'Eliminar UN, CC o Departamento',
            ],
            // Submódulo: Roles y Permisos
            [
                'name'    => 'administracion.roles.permisos.ver',
                'system'  => 'Administración',
                'module'  => 'Roles y Permisos',
                'feature' => 'Roles',
                'label'   => 'Ver catálogo de roles y permisos',
            ],
            [
                'name'    => 'administracion.roles.permisos.crear',
                'system'  => 'Administración',
                'module'  => 'Roles y Permisos',
                'feature' => 'Roles',
                'label'   => 'Crear nuevos roles',
            ],
            [
                'name'    => 'administracion.roles.permisos.editar',
                'system'  => 'Administración',
                'module'  => 'Roles y Permisos',
                'feature' => 'Roles',
                'label'   => 'Asignar permisos y editar roles',
            ],
            [
                'name'    => 'administracion.roles.permisos.eliminar',
                'system'  => 'Administración',
                'module'  => 'Roles y Permisos',
                'feature' => 'Roles',
                'label'   => 'Eliminar roles',
            ],

            // ==========================================
            // SISTEMA: IT (MENÚ AGRUPADO)
            // ==========================================
            [
                'name'    => 'it.acceder',
                'system'  => 'IT',
                'module'  => 'General',
                'feature' => 'Acceso',
                'label'   => 'Acceder al menú de IT',
            ],
            // Dashboard IT
            [
                'name'    => 'it.dashboard.resumen.ver',
                'system'  => 'IT',
                'module'  => 'Dashboard',
                'feature' => 'Resumen',
                'label'   => 'Ver dashboard de IT',
            ],
            // Sistemas
            // Permiso padre (habilita el menú y la entrada al submódulo)
            [
                'name'        => 'it.sistemas.catalogo.ver',
                'parent_name' => null,
                'system'      => 'IT',
                'module'      => 'Sistemas',
                'feature'     => 'Catálogo',
                'label'       => 'Ver sistemas',
            ],

                // Ramas desplegables debajo de "Ver sistemas"
                [
                    'name'        => 'it.sistemas.catalogo.ver.desarrollo',
                    'parent_name' => 'it.sistemas.catalogo.ver',
                    'system'      => 'IT',
                    'module'      => 'Sistemas',
                    'feature'     => 'Catálogo',
                    'label'       => 'Sistemas de Desarrollo',
                ],
                [
                    'name'        => 'it.sistemas.catalogo.ver.infraestructura',
                    'parent_name' => 'it.sistemas.catalogo.ver',
                    'system'      => 'IT',
                    'module'      => 'Sistemas',
                    'feature'     => 'Catálogo',
                    'label'       => 'Sistemas de Infraestructura',
                ],
                [
                    'name'        => 'it.sistemas.catalogo.ver.administrativo',
                    'parent_name' => 'it.sistemas.catalogo.ver',
                    'system'      => 'IT',
                    'module'      => 'Sistemas',
                    'feature'     => 'Catálogo',
                    'label'       => 'Sistemas Administrativos / ERP',
                ],
            [
                'name'    => 'it.sistemas.catalogo.crear',
                'system'  => 'IT',
                'module'  => 'Sistemas',
                'feature' => 'Catálogo',
                'label'   => 'Registrar nuevo sistema',
            ],
            [
                'name'    => 'it.sistemas.catalogo.editar',
                'system'  => 'IT',
                'module'  => 'Sistemas',
                'feature' => 'Catálogo',
                'label'   => 'Editar sistemas',
            ],
            [
                'name'    => 'it.sistemas.catalogo.eliminar',
                'system'  => 'IT',
                'module'  => 'Sistemas',
                'feature' => 'Catálogo',
                'label'   => 'Eliminar sistemas',
            ],
            // Integraciones
            [
                'name'    => 'it.integraciones.conexiones.ver',
                'system'  => 'IT',
                'module'  => 'Integraciones',
                'feature' => 'Conexiones',
                'label'   => 'Ver integraciones',
            ],
            [
                'name'    => 'it.integraciones.conexiones.crear',
                'system'  => 'IT',
                'module'  => 'Integraciones',
                'feature' => 'Conexiones',
                'label'   => 'Crear integraciones',
            ],
            [
                'name'    => 'it.integraciones.conexiones.editar',
                'system'  => 'IT',
                'module'  => 'Integraciones',
                'feature' => 'Conexiones',
                'label'   => 'Editar integraciones',
            ],
            [
                'name'    => 'it.integraciones.conexiones.eliminar',
                'system'  => 'IT',
                'module'  => 'Integraciones',
                'feature' => 'Conexiones',
                'label'   => 'Eliminar integraciones',
            ],
            // Infraestructura
            [
                'name'    => 'it.infraestructura.equipos.ver',
                'system'  => 'IT',
                'module'  => 'Infraestructura',
                'feature' => 'Equipos',
                'label'   => 'Ver infraestructura',
            ],
            [
                'name'    => 'it.infraestructura.equipos.crear',
                'system'  => 'IT',
                'module'  => 'Infraestructura',
                'feature' => 'Equipos',
                'label'   => 'Registrar equipo de infraestructura',
            ],
            [
                'name'    => 'it.infraestructura.equipos.editar',
                'system'  => 'IT',
                'module'  => 'Infraestructura',
                'feature' => 'Equipos',
                'label'   => 'Editar equipo de infraestructura',
            ],
            [
                'name'    => 'it.infraestructura.equipos.eliminar',
                'system'  => 'IT',
                'module'  => 'Infraestructura',
                'feature' => 'Equipos',
                'label'   => 'Eliminar equipo de infraestructura',
            ],
           
        ];

        foreach ($permissions as $perm) {
            Permission::updateOrCreate(
                ['name' => $perm['name'], 'guard_name' => 'web'],
                [
                    'parent_name' => $perm['parent_name'] ?? null,
                    'system'  => $perm['system'],
                    'module'  => $perm['module'],
                    'feature' => $perm['feature'],
                    'label'   => $perm['label'],
                ]
            );
        }

       $allPermissions = Permission::all();

       // $itRole = Role::firstOrCreate(['name' => 'IT', 'guard_name' => 'web']);
       // $itRole->syncPermissions($allPermissions);

        $adminRole = Role::firstOrCreate(['name' => 'Administrador', 'guard_name' => 'web']);
        $adminRole->syncPermissions($allPermissions);

        // 2. Roles operativos (solo se crean si no existen, sin borrar permisos editados en UI)
        Role::firstOrCreate(['name' => 'Capturista', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Consulta', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Finanzas', 'guard_name' => 'web']);

        // 3. Asegurar que tu usuario tenga el rol Administrador
        $user = User::where('email', 'octavio.corral@mepiel.com.mx')->first();
        if ($user) {
            $user->syncRoles([$adminRole]);
        }
    }
}