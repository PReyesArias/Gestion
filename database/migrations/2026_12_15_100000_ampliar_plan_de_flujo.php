<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * El plan de flujo del sistema anterior distingue cuatro niveles de grupo
 * (ingresos, egresos, extraordinarios, inversión) y cuatro tipos de cuenta
 * (I ingreso, E egreso, T traspaso, R inversión/rescate).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE grupos_flujo MODIFY tipo ENUM('ingreso','egreso','extraordinario','inversion') NOT NULL");

        Schema::table('grupos_flujo', function (Blueprint $table) {
            $table->unsignedInteger('legacy_id')->nullable()->after('activo');
        });

        Schema::table('cuentas_flujo', function (Blueprint $table) {
            $table->enum('tipo', ['ingreso', 'egreso', 'traspaso', 'inversion'])->default('egreso')->after('nombre');
            $table->string('descripcion', 150)->nullable()->after('tipo');
            $table->unsignedTinyInteger('ambito')->default(0)->after('descripcion')
                ->comment('Campo idfc del sistema anterior: 0 = todas las cuentas bancarias');
            $table->unsignedInteger('legacy_id')->nullable()->after('activo');
        });
    }

    public function down(): void
    {
        Schema::table('cuentas_flujo', fn (Blueprint $t) => $t->dropColumn(['tipo', 'descripcion', 'ambito', 'legacy_id']));
        Schema::table('grupos_flujo', fn (Blueprint $t) => $t->dropColumn('legacy_id'));
        DB::statement("ALTER TABLE grupos_flujo MODIFY tipo ENUM('ingreso','egreso') NOT NULL");
    }
};
