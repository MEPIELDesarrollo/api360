<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\OptionListController;
use App\Http\Controllers\OptionGroupController;

use App\Http\Controllers\ServerDeviceController;
use App\Http\Controllers\NasDeviceController;
use App\Http\Controllers\NetworkDeviceController;
use App\Http\Controllers\ServerAccessController;
use App\Http\Controllers\ServerUsersController;
use App\Models\ServerMetric;
use App\Events\ServerMetricsUpdated;
use App\Http\Controllers\ServerAccessRequestController;

use App\Http\Controllers\SystemController;
use App\Http\Controllers\SystemFaqController;
use App\Http\Controllers\SystemFileController;
use App\Http\Controllers\IntegrationController;
use App\Http\Controllers\IntegrationFileController;

use App\Http\Controllers\DeviceMaintenanceController;
use App\Http\Controllers\OrganizationalScopeController;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/
Route::post('/login', [AuthController::class, 'login']);
Route::post('/set-password', [AuthController::class, 'setPassword']);

Route::post('/metrics', function (Request $request) {
    $data = $request->all();

    $lastMetric = ServerMetric::where('name', $data['hostname'])
        ->latest()
        ->first();

    $currentHasAlerts = !empty($data['alerts']);
    $lastHadAlerts = $lastMetric && !empty($lastMetric->stats['alerts'] ?? []);

    if ($currentHasAlerts) {
        ServerMetric::create([
            'name' => $data['hostname'],
            'stats' => $data,
        ]);
    } else {
        if (!$lastMetric) {
            ServerMetric::create([
                'name' => $data['hostname'],
                'stats' => $data,
            ]);
        } else if ($lastHadAlerts) {
            ServerMetric::create([
                'name' => $data['hostname'],
                'stats' => $data,
            ]);
        } else {
            $previousMetric = ServerMetric::where('name', $data['hostname'])
                ->latest()
                ->skip(1)
                ->first();

            $previousHadAlerts = $previousMetric && !empty($previousMetric->stats['alerts'] ?? []);

            if ($previousHadAlerts) {
                ServerMetric::create([
                    'name' => $data['hostname'],
                    'stats' => $data,
                ]);
            } else {
                $lastMetric->update([
                    'stats' => $data,
                ]);
            }
        }
    }

    event(new ServerMetricsUpdated($data));

    return response()->json(['success' => true]);
});

Route::prefix('file')->group(function () {
    Route::get('/{id}/download', [SystemFileController::class, 'download']);
    Route::get('/{id}/preview', [SystemFileController::class, 'preview']);
});

Route::prefix('integration-file')->group(function () {
    Route::get('/{id}/download', [IntegrationFileController::class, 'download']);
    Route::get('/{id}/preview', [IntegrationFileController::class, 'preview']);
});

/*
|--------------------------------------------------------------------------
| General Authenticated Routes (Cualquier rol autenticado)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', function (Request $request) {
        $user = $request->user();
        return response()->json(array_merge($user->toArray(), [
            'role'        => $user->getRoleNames()->first(),
            'roles'       => $user->getRoleNames(),
            'permissions' => $user->getAllPermissions()->pluck('name'),
        ]));
    });
    Route::get('/users/responsibles', [UserController::class, 'getResponsibles']);
    Route::get('/roles', [RoleController::class, 'index']);
    Route::get('/options', [OptionListController::class, 'get']);
    Route::get('/option-groups', [OptionGroupController::class, 'get']);
    Route::get('/organizational-scopes/active', [OrganizationalScopeController::class, 'activeGrouped']);
});

/*
|--------------------------------------------------------------------------
| Sistema Global: Usuarios (Desagrupado de IT)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'permission:administracion.acceder'])
    ->prefix('users')
    ->group(function () {
        Route::get('/', [UserController::class, 'get'])
            ->middleware('permission:administracion.usuarios.cuentas.ver');
        Route::post('/', [UserController::class, 'create'])
            ->middleware('permission:administracion.usuarios.cuentas.crear');
        Route::get('/{id}', [UserController::class, 'show'])
            ->middleware('permission:administracion.usuarios.cuentas.ver');
        Route::put('/{id}', [UserController::class, 'update'])
            ->middleware('permission:administracion.usuarios.cuentas.editar');
        Route::patch('/{id}/toggle-status', [UserController::class, 'toggleStatus'])
            ->middleware('permission:administracion.usuarios.cuentas.editar');
        Route::post('/{id}/resend-invitation', [UserController::class, 'resendInvitation'])
            ->middleware('permission:administracion.usuarios.cuentas.editar');
        Route::delete('/{id}', [UserController::class, 'delete'])
            ->middleware('permission:administracion.usuarios.cuentas.eliminar');
    });

/*
|--------------------------------------------------------------------------
| Sistema Global: Organización (UN, CC y Departamentos)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'permission:administracion.acceder'])
    ->prefix('organizational-scopes')
    ->group(function () {
        Route::get('/', [OrganizationalScopeController::class, 'index'])
            ->middleware('permission:administracion.organizacion.alcances.ver');
        Route::post('/', [OrganizationalScopeController::class, 'store'])
            ->middleware('permission:administracion.organizacion.alcances.crear');
        Route::put('/{id}', [OrganizationalScopeController::class, 'update'])
            ->middleware('permission:administracion.organizacion.alcances.editar');
        Route::patch('/{id}/toggle-status', [OrganizationalScopeController::class, 'toggleStatus'])
            ->middleware('permission:administracion.organizacion.alcances.editar');
        Route::delete('/{id}', [OrganizationalScopeController::class, 'destroy'])
            ->middleware('permission:administracion.organizacion.alcances.eliminar');
    });

/*
|--------------------------------------------------------------------------
| Administración: Roles y Permisos (CRUD)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'permission:administracion.acceder'])->group(function () {
    Route::get('/permissions-grouped', [RoleController::class, 'groupedPermissions'])
        ->middleware('permission:administracion.roles.permisos.ver');

    Route::prefix('roles')->group(function () {
        Route::get('/permissions', [RoleController::class, 'groupedPermissions'])
            ->middleware('permission:administracion.roles.permisos.ver');
        Route::post('/', [RoleController::class, 'store'])
            ->middleware('permission:administracion.roles.permisos.crear');
        Route::put('/{id}', [RoleController::class, 'update'])
            ->middleware('permission:administracion.roles.permisos.editar');
        Route::delete('/{id}', [RoleController::class, 'destroy'])
            ->middleware('permission:administracion.roles.permisos.eliminar');
    });
});


/*
|--------------------------------------------------------------------------
| Sistema: IT (Protegido desde la entrada por it.acceder)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'permission:it.acceder'])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Options & Catalogs
    |--------------------------------------------------------------------------
    */
    Route::prefix('options')->group(function () {
        Route::get('/', [OptionListController::class, 'get']);
        Route::post('/', [OptionListController::class, 'create'])
            ->middleware('permission:administracion.roles.permisos.crear');
        Route::put('/{id}', [OptionListController::class, 'update'])
            ->middleware('permission:administracion.roles.permisos.editar');
        Route::delete('/{id}', [OptionListController::class, 'delete'])
            ->middleware('permission:administracion.roles.permisos.eliminar');
    });

    Route::prefix('option-groups')->group(function () {
        Route::get('/', [OptionGroupController::class, 'get']);
        Route::post('/', [OptionGroupController::class, 'create'])
            ->middleware('permission:administracion.roles.permisos.crear');
        Route::put('/{id}', [OptionGroupController::class, 'update'])
            ->middleware('permission:administracion.roles.permisos.editar');
        Route::delete('/{id}', [OptionGroupController::class, 'delete'])
            ->middleware('permission:administracion.roles.permisos.eliminar');
    });
    /*
    |--------------------------------------------------------------------------
    | Infraestructura (Devices, Servers, NAS, Network, Access & Maintenance)
    |--------------------------------------------------------------------------
    */
    Route::get('/devices', function () {
        return \App\Models\ServerMetric::select('name', 'stats', 'created_at')
            ->whereIn('id', function ($query) {
                $query->selectRaw('MAX(id)')
                    ->from('device_metrics')
                    ->groupBy('name');
            })
            ->get();
    })->middleware('permission:it.dashboard.resumen.ver');

    Route::prefix('server-devices')->group(function () {
        Route::get('/', [ServerDeviceController::class, 'get'])
            ->middleware('permission:it.infraestructura.equipos.ver');
        Route::get('/{id}', [ServerDeviceController::class, 'getById'])
            ->middleware('permission:it.infraestructura.equipos.ver');
        Route::post('/', [ServerDeviceController::class, 'create'])
            ->middleware('permission:it.infraestructura.equipos.crear');
        Route::put('/{id}', [ServerDeviceController::class, 'update'])
            ->middleware('permission:it.infraestructura.equipos.editar');
        Route::delete('/{id}', [ServerDeviceController::class, 'delete'])
            ->middleware('permission:it.infraestructura.equipos.eliminar');
    });

    Route::post('/servers/{server}/access-request', [ServerAccessRequestController::class, 'store'])
        ->middleware('permission:it.infraestructura.equipos.ver');

    Route::prefix('nas-devices')->group(function () {
        Route::get('/', [NasDeviceController::class, 'get'])
            ->middleware('permission:it.infraestructura.equipos.ver');
        Route::get('/{id}', [NasDeviceController::class, 'getById'])
            ->middleware('permission:it.infraestructura.equipos.ver');
        Route::post('/', [NasDeviceController::class, 'create'])
            ->middleware('permission:it.infraestructura.equipos.crear');
        Route::put('/{id}', [NasDeviceController::class, 'update'])
            ->middleware('permission:it.infraestructura.equipos.editar');
        Route::delete('/{id}', [NasDeviceController::class, 'delete'])
            ->middleware('permission:it.infraestructura.equipos.eliminar');
    });

    Route::prefix('network-devices')->group(function () {
        Route::get('/', [NetworkDeviceController::class, 'get'])
            ->middleware('permission:it.infraestructura.equipos.ver');
        Route::post('/', [NetworkDeviceController::class, 'create'])
            ->middleware('permission:it.infraestructura.equipos.crear');
        Route::put('/{id}', [NetworkDeviceController::class, 'update'])
            ->middleware('permission:it.infraestructura.equipos.editar');
        Route::delete('/{id}', [NetworkDeviceController::class, 'delete'])
            ->middleware('permission:it.infraestructura.equipos.eliminar');
    });

    Route::prefix('server-access')->group(function () {
        Route::get('/', [ServerAccessController::class, 'get'])
            ->middleware('permission:it.infraestructura.equipos.ver');
        Route::post('/', [ServerAccessController::class, 'create'])
            ->middleware('permission:it.infraestructura.equipos.crear');
        Route::put('/{id}', [ServerAccessController::class, 'update'])
            ->middleware('permission:it.infraestructura.equipos.editar');
        Route::delete('/{id}', [ServerAccessController::class, 'delete'])
            ->middleware('permission:it.infraestructura.equipos.eliminar');
    });

    Route::prefix('server-users')->group(function () {
        Route::get('/', [ServerUsersController::class, 'get'])
            ->middleware('permission:it.infraestructura.equipos.ver');
        Route::post('/', [ServerUsersController::class, 'create'])
            ->middleware('permission:it.infraestructura.equipos.crear');
        Route::put('/{id}', [ServerUsersController::class, 'update'])
            ->middleware('permission:it.infraestructura.equipos.editar');
        Route::delete('/{id}', [ServerUsersController::class, 'delete'])
            ->middleware('permission:it.infraestructura.equipos.eliminar');
    });

    Route::prefix('device-maintenances')->group(function () {
        Route::get('/', [DeviceMaintenanceController::class, 'get'])
            ->middleware('permission:it.infraestructura.equipos.ver');
        Route::post('/', [DeviceMaintenanceController::class, 'create'])
            ->middleware('permission:it.infraestructura.equipos.crear');
        Route::put('/{id}', [DeviceMaintenanceController::class, 'update'])
            ->middleware('permission:it.infraestructura.equipos.editar');
        Route::delete('/{id}', [DeviceMaintenanceController::class, 'delete'])
            ->middleware('permission:it.infraestructura.equipos.eliminar');
    });

    /*
    |--------------------------------------------------------------------------
    | Systems & Knowledge Base (FAQs)
    |--------------------------------------------------------------------------
    */
    Route::prefix('systems')->group(function () {
        Route::get('/', [SystemController::class, 'get'])
            ->middleware('permission:it.sistemas.catalogo.ver');
        Route::get('/{id}', [SystemController::class, 'getById'])
            ->middleware('permission:it.sistemas.catalogo.ver');
        Route::post('/', [SystemController::class, 'create'])
            ->middleware('permission:it.sistemas.catalogo.crear');
        Route::put('/{id}', [SystemController::class, 'update'])
            ->middleware('permission:it.sistemas.catalogo.editar');
        Route::delete('/{id}', [SystemController::class, 'delete'])
            ->middleware('permission:it.sistemas.catalogo.eliminar');
    });

    Route::prefix('files')->group(function () {
        Route::get('/', [SystemFileController::class, 'get'])
            ->middleware('permission:it.sistemas.catalogo.ver');
        Route::post('/', [SystemFileController::class, 'upload'])
            ->middleware('permission:it.sistemas.catalogo.crear');
        Route::get('/{id}/download', [SystemFileController::class, 'download'])
            ->middleware('permission:it.sistemas.catalogo.ver');
        Route::get('/{id}/preview', [SystemFileController::class, 'preview'])
            ->middleware('permission:it.sistemas.catalogo.ver');
        Route::put('/{id}', [SystemFileController::class, 'update'])
            ->middleware('permission:it.sistemas.catalogo.editar');
        Route::delete('/{id}', [SystemFileController::class, 'delete'])
            ->middleware('permission:it.sistemas.catalogo.eliminar');
    });

    Route::prefix('faqs')->group(function () {
        Route::get('/', [SystemFaqController::class, 'get'])
            ->middleware('permission:it.sistemas.catalogo.ver');
        Route::get('/grouped', [SystemFaqController::class, 'grouped'])
            ->middleware('permission:it.sistemas.catalogo.ver');
        Route::get('/{id}', [SystemFaqController::class, 'getById'])
            ->middleware('permission:it.sistemas.catalogo.ver');
        Route::post('/', [SystemFaqController::class, 'create'])
            ->middleware('permission:it.sistemas.catalogo.crear');
        Route::put('/{id}', [SystemFaqController::class, 'update'])
            ->middleware('permission:it.sistemas.catalogo.editar');
        Route::delete('/{id}', [SystemFaqController::class, 'delete'])
            ->middleware('permission:it.sistemas.catalogo.eliminar');
    });

    /*
    |--------------------------------------------------------------------------
    | Integrations
    |--------------------------------------------------------------------------
    */
    Route::prefix('integrations')->group(function () {
        Route::get('/', [IntegrationController::class, 'get'])
            ->middleware('permission:it.integraciones.conexiones.ver');
        Route::get('/{id}', [IntegrationController::class, 'getById'])
            ->middleware('permission:it.integraciones.conexiones.ver');
        Route::post('/', [IntegrationController::class, 'create'])
            ->middleware('permission:it.integraciones.conexiones.crear');
        Route::put('/{id}', [IntegrationController::class, 'update'])
            ->middleware('permission:it.integraciones.conexiones.editar');
        Route::patch('/{id}/deactivate', [IntegrationController::class, 'deactivate'])
            ->middleware('permission:it.integraciones.conexiones.eliminar');
    });

    Route::prefix('integration-files')->group(function () {
        Route::get('/', [IntegrationFileController::class, 'get'])
            ->middleware('permission:it.integraciones.conexiones.ver');
        Route::post('/', [IntegrationFileController::class, 'upload'])
            ->middleware('permission:it.integraciones.conexiones.crear');
        Route::get('/{id}/download', [IntegrationFileController::class, 'download'])
            ->middleware('permission:it.integraciones.conexiones.ver');
        Route::get('/{id}/preview', [IntegrationFileController::class, 'preview'])
            ->middleware('permission:it.integraciones.conexiones.ver');
        Route::put('/{id}', [IntegrationFileController::class, 'update'])
            ->middleware('permission:it.integraciones.conexiones.editar');
        Route::delete('/{id}', [IntegrationFileController::class, 'delete'])
            ->middleware('permission:it.integraciones.conexiones.eliminar');
    });
});