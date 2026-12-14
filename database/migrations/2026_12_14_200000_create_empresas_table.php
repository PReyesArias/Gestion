<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Empresas y acceso de usuarios a empresas.
 *
 * Reemplaza a sp_empresas y sp_usuario_empresa del sistema anterior.
 * A diferencia del sistema anterior, aquí NO se guardan credenciales de
 * bases de datos: todas las empresas viven en la misma base y se separan
 * por la columna empresa_id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empresas', function (Blueprint $table) {
            $table->id();
            $table->string('rut', 12)->unique()->comment('RUT normalizado, sin puntos y con guion: 76123456-7');
            $table->string('razon_social', 150);
            $table->string('nombre_fantasia', 150)->nullable();
            $table->string('giro', 150)->nullable();
            $table->string('direccion', 200)->nullable();
            $table->string('comuna', 80)->nullable();
            $table->string('codigo_anterior', 10)->nullable()->unique()
                ->comment('Código de la base en el sistema anterior (001, 080...) para la migración');
            $table->boolean('activa')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('empresa_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique(['empresa_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empresa_user');
        Schema::dropIfExists('empresas');
    }
};
