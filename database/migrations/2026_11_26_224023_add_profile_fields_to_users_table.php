<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('password')->nullable()->change();
            $table->string('position')->nullable()->after('email');       // Puesto
            $table->string('phone', 30)->nullable()->after('position');   // Teléfono
            $table->string('scope_type', 30)->nullable()->after('phone'); // UN | CC | Departamento
            $table->json('scope_items')->nullable()->after('scope_type'); // Elementos seleccionados
            $table->boolean('is_active')->default(true)->after('scope_items');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['position', 'phone', 'scope_type', 'scope_items', 'is_active']);
        });
    }
};