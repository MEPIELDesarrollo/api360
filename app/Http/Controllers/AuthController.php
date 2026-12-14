<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Password;

/**
 * @OA\Post(
 * path="/login",
 * tags={"Autenticación"},
 * summary="Iniciar sesión",
 * @OA\RequestBody(
 * @OA\JsonContent(
 * @OA\Property(property="email", type="string", example="admin@api360.com"),
 * @OA\Property(property="password", type="string", example="password"),
 * @OA\Property(property="device_name", type="string", example="api360"),
 * )
 * ),
 * @OA\Response(response=200, description="OK"),
 * @OA\Response(response=401, description="No autorizado")
 * )
 */

/**
 * @group Autenticación
 */
class AuthController extends Controller
{
    /**
     * Login
     * Genera un token persistente.
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
            'device_name' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user){
            return response()->json(['message'=> 'Credenciales invalidas.'], 401);
        }

        if( ! $user->is_active){
            return response()->json(['message'=> 'Tu usuario se encuentra desactivado. Contacta al administrador.'], 403);
        }

        if (empty($user->password)) {
            return response()->json(['message' => 'Aún no has definido tu contraseña. Revisa tu correo de invitación.'], 403);
        }

        if (! Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Credenciales inválidas'], 401);
        }
        

        // El token se guarda en la DB y no expira hasta que se borre
        $token = $user->createToken($request->device_name)->plainTextToken;

        /*return response()->json([
            'token' => $token,
            'user' => $user
        ]);*/

        return response()->json([
            'token' => $token,
            'user' => array_merge($user->toArray(), [
                'role' => $user->getRoleNames()->first(),
                'roles' => $user->getRoleNames(),
                'permissions' => $user->getAllPermissions()->pluck('name'),
            ]),
        ]);
    }

    /**
     * Endpoint público para que el usuario invitado defina su contraseña
     */
    public function setPassword(Request $request)
    {
        $request->validate([
            'token'                 => 'required|string',
            'email'                 => 'required|email|exists:users,email',
            'password'              => 'required|string|min:8|confirmed',
        ]);

        $user = User::where('email', $request->email)->firstOrFail();

        if (! Password::tokenExists($user, $request->token)) {
            return response()->json([
                'message' => 'El enlace de invitación es inválido o ya expiró.'
            ], 422);
        }

        $user->forceFill([
            'password'          => $request->password, // El cast 'hashed' lo encripta
            'email_verified_at' => now(),
            'is_active'         => true,
        ])->save();

        Password::deleteToken($user);

        return response()->json([
            'message' => 'Contraseña configurada correctamente. Ya puedes iniciar sesión.'
        ], 200);
    }

    /**
     * Logout
     * Revoca el token actual.
     * @authenticated
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Sesión cerrada']);
    }
}