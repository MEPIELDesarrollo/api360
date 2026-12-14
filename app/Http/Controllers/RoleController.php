<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    /**
     * Listar todos los roles con sus permisos asignados.
     */
    public function index()
    {
        $roles = Role::with('permissions:id,name,system,module,feature,label')
            ->orderBy('id')
            ->get();

        return response()->json($roles);
    }

    /**
     * Devuelve los permisos agrupados en 3 niveles (system -> module -> feature)
     * para dibujar las pestañas (Tabs) en la interfaz de configuración de roles.
     */
    public function groupedPermissions()
    {
        $permissions = Permission::orderBy('id')
            ->get()
            ->groupBy(['system', 'module', 'feature']);

        return response()->json($permissions);
    }

    /**
     * Mostrar un rol específico con sus permisos.
     */
    public function show($id)
    {
        $role = Role::with('permissions:id,name,system,module,feature,label')
            ->findOrFail($id);

        return response()->json($role);
    }

    /**
     * Crear un nuevo rol y asignarle permisos.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:100', Rule::unique('roles', 'name')],
            'permissions'   => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $role = Role::create([
            'name'       => trim($validated['name']),
            'guard_name' => 'web',
        ]);

        if (!empty($validated['permissions'])) {
            $role->syncPermissions($validated['permissions']);
        }

        return response()->json(
            $role->load('permissions:id,name,system,module,feature,label'),
            201
        );
    }

    /**
     * Actualizar nombre del rol y sincronizar sus permisos.
     */
    public function update(Request $request, $id)
    {
        $role = Role::findOrFail($id);

        $validated = $request->validate([
            'name'          => [
                'required',
                'string',
                'max:100',
                Rule::unique('roles', 'name')->ignore($role->id),
            ],
            'permissions'   => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $role->update([
            'name' => trim($validated['name']),
        ]);

        $role->syncPermissions($validated['permissions'] ?? []);

        return response()->json(
            $role->load('permissions:id,name,system,module,feature,label')
        );
    }

    /**
     * Eliminar un rol (protegiendo los roles principales).
     */
    public function destroy($id)
    {
        $role = Role::findOrFail($id);

        if (in_array($role->name, ['IT', 'Administrador'], true)) {
            return response()->json([
                'message' => "No se puede eliminar el rol principal {$role->name}."
            ], 422);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        $role->delete();

        return response()->json(['message' => 'Rol eliminado correctamente']);
    }
}