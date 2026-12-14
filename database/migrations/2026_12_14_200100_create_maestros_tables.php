<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Maestros de la Fase 1.
 *
 * - bancos: catálogo común a todas las empresas (reemplaza te_banco).
 * - grupos_flujo y cuentas_flujo: plan de cuentas de flujo de caja por
 *   empresa (reemplazan te_cpccgpo y te_cpccoco).
 *
 * Regla de aislamiento: toda tabla de negocio tiene empresa_id y un índice
 * único (empresa_id, id). Las relaciones entre tablas de negocio usan una
 * clave foránea COMPUESTA (empresa_id, x_id) contra ese índice, así MySQL
 * rechaza que un registro apunte a un registro de otra empresa aunque el
 * código fallara.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bancos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 10)->unique()->comment('Código interno corto: BCI, SANTANDER...');
            $table->string('nombre', 100);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('grupos_flujo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->restrictOnDelete();
            $table->string('codigo', 20);
            $table->string('nombre', 120);
            $table->enum('tipo', ['ingreso', 'egreso']);
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('activo')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['empresa_id', 'id']);
            $table->unique(['empresa_id', 'codigo']);
        });

        Schema::create('cuentas_flujo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->restrictOnDelete();
            $table->unsignedBigInteger('grupo_flujo_id');
            $table->string('codigo', 20);
            $table->string('nombre', 120);
            $table->boolean('activo')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['empresa_id', 'id']);
            $table->unique(['empresa_id', 'codigo']);
            $table->foreign(['empresa_id', 'grupo_flujo_id'], 'cuentas_flujo_grupo_misma_empresa')
                ->references(['empresa_id', 'id'])->on('grupos_flujo')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cuentas_flujo');
        Schema::dropIfExists('grupos_flujo');
        Schema::dropIfExists('bancos');
    }
};
