<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizational_scopes', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30)->index(); // 'UN' | 'CC' | 'Departamento'
            $table->string('code', 50)->nullable(); // Ej: UN-GDL, CC-100, DEP-IT
            $table->string('name', 150);            // Ej: Operaciones, Sistemas / IT
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['type', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organizational_scopes');
    }
};