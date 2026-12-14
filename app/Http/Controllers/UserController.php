<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\UserInvitationNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;

/**
 * @group Gestión de Usuarios
 * * APIs para manejar el ciclo de vida de los usuarios en API360.
 */
class UserController extends Controller
{
    /**
     * Listar usuarios
     * * Retorna todos los usuarios que no han sido borrados lógicamente.
     * @authenticated
     */
    public function get()
    {

        $users = User::with('roles:id,name')
            ->orderBy('id', 'desc')
            ->get();

        return response()->json($users, 200);
    }

    /**
     * Crear usuario
     * * Registra un nuevo usuario con un nivel específico.
     * @bodyParam name string required El nombre del usuario. Example: Marcos Beltran
     * @bodyParam email string required Email único. Example: marcos@example.com
     * @bodyParam password string required Mínimo 8 caracteres.
     * @bodyParam level int Nivel de acceso (0:Admin, 1:Dev, 2:User). Example: 2
     * @authenticated
     */
    public function create(Request $request)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'email'       => 'required|string|email|max:255|unique:users,email',
            'role'        => 'required|string|exists:roles,name',
            'scope_type'  => ['required', Rule::in(['UN', 'CC', 'Departamento'])],
            'scope_items' => 'required|array|min:1',
            'scope_items.*' => 'string|max:255',
            'position'    => 'required|string|max:150',
            'phone'       => 'nullable|string|max:30',
            'is_active'   => 'boolean',
        ]);

        $user = User::create([
            'name'        => $validated['name'],
            'email'       => $validated['email'],
            'password'    => null, // Queda pendiente hasta que acepte la invitación
            'level'       => 2,
            'position'    => $validated['position'],
            'phone'       => $validated['phone'] ?? null,
            'scope_type'  => $validated['scope_type'],
            'scope_items' => $validated['scope_items'],
            'is_active'   => $validated['is_active'] ?? true,
        ]);

        $user->syncRoles([$validated['role']]);

       // Generar token y enviar correo de invitación
        $token = Password::createToken($user);
        $user->notify(new UserInvitationNotification($token));

        return response()->json([
            'message' => 'Usuario creado e invitación enviada por correo',
            'user'    => $user->load('roles:id,name')
        ], 201);
    }

    /**
     * Listar responsables
     * * Retorna todos los usuarios que no han sido borrados lógicamente.
     * @authenticated
     */
    public function getResponsibles()
    {
        /*$users = User::whereIn('level', [0, 1, 2, 3])
                     ->whereNull('deleted_at')
                     ->select('id', 'name', 'email')
                 ->get();*/

        $users = User::where('is_active', true)
            ->select('id', 'name', 'email')
            ->orderBy('name')
            ->get();

        return response()->json($users, 200);
    }

    /**
     * Ver detalle de usuario
     * * @urlParam id int required ID del usuario. Example: 1
     * @authenticated
     */
    public function show($id)
    {
        $user = User::with('roles:id,name')->findOrFail($id);
        return response()->json($user, 200);
    }

    /**
     * Actualizar usuario
     * * Actualiza datos específicos. Si se envía password, se encripta de nuevo.
     * @authenticated
     */
    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name'        => 'sometimes|string|max:255',
            'email'       => [
                'sometimes', 'string', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($user->id)
            ],
            'role'        => 'sometimes|string|exists:roles,name',
            'scope_type'  => ['sometimes', Rule::in(['UN', 'CC', 'Departamento'])],
            'scope_items' => 'sometimes|array|min:1',
            'scope_items.*' => 'string|max:255',
            'position'    => 'sometimes|string|max:150',
            'phone'       => 'sometimes|nullable|string|max:30',
            'is_active'   => 'sometimes|boolean',
        ]);

        /*if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        }*/

        $roleName = $validated['role'] ?? null;
        unset($validated['role']);

        $user->update($validated);

        if ($roleName) {
            $user->syncRoles([$roleName]);
        }

        // Si el administrador lo desactiva, revoca sus tokens activos sin borrar su historial
        if (array_key_exists('is_active', $validated) && $validated['is_active'] === false) {
            $user->tokens()->delete();
        }

        return response()->json([
            'message' => 'Usuario actualizado con éxito',
            'user'    => $user->load('roles:id,name')
        ], 200);
    }


    /**
     * Activar / Desactivar usuario sin eliminar su historial
     */
    public function toggleStatus($id)
    {
        $user = User::findOrFail($id);
        $user->is_active = ! $user->is_active;
        $user->save();

        if (! $user->is_active) {
            $user->tokens()->delete();
        }

        return response()->json([
            'message' => $user->is_active ? 'Usuario activado' : 'Usuario desactivado',
            'user'    => $user->load('roles:id,name')
        ], 200);
    }


    /**
     * Reenviar invitación por correo si aún no configura su contraseña
     */
    public function resendInvitation($id)
    {
        $user = User::findOrFail($id);
        $token = Password::createToken($user);
        $user->notify(new UserInvitationNotification($token));

        return response()->json([
            'message' => 'Invitación reenviada a ' . $user->email
        ], 200);
    }

    /**
     * Eliminar usuario (Soft Delete)
     * * Marca al usuario como eliminado y revoca todos sus tokens de acceso inmediatamente.
     * @urlParam id int required ID del usuario a eliminar.
     * @authenticated
     */
    public function delete($id)
    {
        $user = User::findOrFail($id);

        //Revocamos todos sus tokens para que su sesión muera en todos lados
        $user->tokens()->delete();

        //Soft Delete (requiere el trait SoftDeletes en el Modelo User)
        $user->delete();

        return response()->json([
            'message' => 'Usuario eliminado y sesiones cerradas con éxito'
        ], 200);
    }
}