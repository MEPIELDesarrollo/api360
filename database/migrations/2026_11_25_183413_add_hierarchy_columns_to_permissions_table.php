<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permissions', function (Blueprint $table) {
            $table->string('system')->nullable()->after('guard_name');  // Ej: IT, Usuarios
            $table->string('module')->nullable()->after('system');      // Ej: Infraestructura, Gestión
            $table->string('feature')->nullable()->after('module');     // Ej: Equipos, Cuentas
            $table->string('label')->nullable()->after('feature');      // Ej: Registrar nuevo equipo
        });
    }

    public function down(): void
    {
        Schema::table('permissions', function (Blueprint $table) {
            $table->dropColumn(['system', 'module', 'feature', 'label']);
        });
    }
};