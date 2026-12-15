<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tesorería: terceros, cuentas bancarias, cartolas, comprobantes de cobro y
 * pago, conciliaciones, plantillas y presupuesto.
 *
 * Reemplaza las 28+ tablas por año del sistema anterior (te_mcartolaAAAA,
 * te_mcartoladAAAA, te_mcbpgAAAA, te_mcbpgdAAAA, te_mpptoAAAA...): aquí el
 * año sale de la fecha.
 *
 * Reglas (ver CLAUDE.md): empresa_id en todo, unique(empresa_id, id),
 * claves foráneas compuestas entre tablas de negocio, montos decimal(18,2),
 * nada se borra (se anula).
 */
return new class extends Migration
{
    private function base(Blueprint $table): void
    {
        $table->id();
        $table->foreignId('empresa_id')->constrained('empresas')->restrictOnDelete();
    }

    private function autoria(Blueprint $table): void
    {
        $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
        $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
        $table->timestamps();
        $table->unique(['empresa_id', 'id']);
    }

    /** Clave foránea compuesta: solo puede apuntar a un registro de la misma empresa. */
    private function misma(Blueprint $table, string $columna, string $tablaDestino, string $nombre): void
    {
        $table->foreign(['empresa_id', $columna], $nombre)
            ->references(['empresa_id', 'id'])->on($tablaDestino)->restrictOnDelete();
    }

    private function legacy(Blueprint $table): void
    {
        $table->unsignedInteger('legacy_id')->nullable()->comment('ID en el sistema anterior');
        $table->unsignedSmallInteger('legacy_anio')->nullable()->comment('Tabla por año de origen');
    }

    public function up(): void
    {
        Schema::create('terceros', function (Blueprint $table) {
            $this->base($table);
            $table->string('rut', 20)->nullable()->index();
            $table->string('tipo_documento', 10)->default('RUT');
            $table->string('nombre', 150);
            $table->string('abreviatura', 30)->nullable();
            $table->string('direccion', 150)->nullable();
            $table->string('telefono', 30)->nullable();
            $table->string('email', 100)->nullable();
            $table->boolean('es_cliente')->default(false);
            $table->boolean('es_proveedor')->default(false);
            $table->boolean('es_empleado')->default(false);
            $table->boolean('es_institucion')->default(false)->comment('AFP, salud, estatal');
            $table->boolean('activo')->default(true);
            $this->legacy($table);
            $this->autoria($table);
        });

        Schema::create('cuentas_bancarias', function (Blueprint $table) {
            $this->base($table);
            $table->foreignId('banco_id')->constrained('bancos')->restrictOnDelete();
            $table->string('numero', 50);
            $table->string('nombre', 100)->nullable();
            $table->enum('tipo', ['corriente', 'vista', 'ahorro', 'tarjeta', 'otra'])->default('corriente');
            $table->string('moneda', 3)->default('CLP');
            $table->enum('formato_importacion', ['ninguno', 'bci_cartola', 'bci_movimientos', 'santander', 'edenred'])->default('ninguno');
            $table->unsignedBigInteger('cuenta_flujo_id')->nullable()->comment('Cuenta de traspaso asociada');
            $table->boolean('activa')->default(true);
            $this->legacy($table);
            $this->autoria($table);

            $table->unique(['empresa_id', 'banco_id', 'numero']);
            $this->misma($table, 'cuenta_flujo_id', 'cuentas_flujo', 'cb_cuenta_flujo_misma_empresa');
        });

        Schema::create('cartolas', function (Blueprint $table) {
            $this->base($table);
            $table->unsignedBigInteger('cuenta_bancaria_id');
            $table->unsignedInteger('numero');
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->decimal('saldo_inicial', 18, 2)->default(0);
            $table->decimal('total_abonos', 18, 2)->default(0);
            $table->decimal('total_cargos', 18, 2)->default(0);
            $table->decimal('saldo_final', 18, 2)->default(0);
            $table->boolean('es_apertura')->default(false);
            $table->boolean('cerrada')->default(false);
            $table->boolean('anulada')->default(false);
            $table->string('archivo_origen', 200)->nullable();
            $this->legacy($table);
            $this->autoria($table);

            $table->index(['empresa_id', 'cuenta_bancaria_id', 'fecha_inicio']);
            $this->misma($table, 'cuenta_bancaria_id', 'cuentas_bancarias', 'cartolas_cuenta_misma_empresa');
        });

        Schema::create('cartola_lineas', function (Blueprint $table) {
            $this->base($table);
            $table->unsignedBigInteger('cartola_id');
            $table->unsignedInteger('linea')->nullable();
            $table->date('fecha')->index();
            $table->string('oficina', 50)->nullable();
            $table->string('glosa', 150)->nullable();
            $table->string('referencia', 50)->nullable();
            $table->decimal('cargo', 18, 2)->default(0);
            $table->decimal('abono', 18, 2)->default(0);
            $table->decimal('saldo', 18, 2)->nullable();
            $table->boolean('anulada')->default(false);
            $this->legacy($table);
            $this->autoria($table);

            $this->misma($table, 'cartola_id', 'cartolas', 'lineas_cartola_misma_empresa');
        });

        Schema::create('comprobantes', function (Blueprint $table) {
            $this->base($table);
            $table->enum('tipo', ['cobro', 'pago']);
            $table->string('numero', 20)->nullable();
            $table->date('fecha')->index();
            $table->unsignedBigInteger('tercero_id')->nullable();
            $table->unsignedBigInteger('cuenta_bancaria_id');
            $table->decimal('monto', 18, 2);
            $table->string('glosa', 200)->nullable();
            $table->boolean('anulado')->default(false);
            $table->timestamp('anulado_at')->nullable();
            $table->foreignId('anulado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->string('motivo_anulacion', 200)->nullable();
            $table->unsignedInteger('legacy_usuario_id')->nullable();
            $this->legacy($table);
            $this->autoria($table);

            $this->misma($table, 'tercero_id', 'terceros', 'comprobantes_tercero_misma_empresa');
            $this->misma($table, 'cuenta_bancaria_id', 'cuentas_bancarias', 'comprobantes_cuenta_misma_empresa');
        });

        Schema::create('comprobante_detalles', function (Blueprint $table) {
            $this->base($table);
            $table->unsignedBigInteger('comprobante_id');
            $table->unsignedBigInteger('cuenta_flujo_id');
            $table->decimal('monto', 18, 2)->comment('Siempre positivo; el signo lo da el tipo del comprobante');
            $table->string('descripcion', 200)->nullable();
            $table->boolean('anulado')->default(false);
            $this->legacy($table);
            $this->autoria($table);

            $this->misma($table, 'comprobante_id', 'comprobantes', 'detalles_comprobante_misma_empresa');
            $this->misma($table, 'cuenta_flujo_id', 'cuentas_flujo', 'detalles_cuenta_misma_empresa');
        });

        Schema::create('conciliaciones', function (Blueprint $table) {
            $this->base($table);
            $table->unsignedBigInteger('cartola_linea_id');
            $table->unsignedBigInteger('comprobante_id');
            $table->boolean('migrada')->default(false)->comment('Vínculo traído del sistema anterior');
            $this->autoria($table);

            // Por ahora una línea con un comprobante (1 a 1), como en el sistema anterior.
            $table->unique('cartola_linea_id');
            $table->unique('comprobante_id');
            $this->misma($table, 'cartola_linea_id', 'cartola_lineas', 'conciliaciones_linea_misma_empresa');
            $this->misma($table, 'comprobante_id', 'comprobantes', 'conciliaciones_comprobante_misma_empresa');
        });

        Schema::create('plantillas', function (Blueprint $table) {
            $this->base($table);
            $table->enum('tipo', ['cobro', 'pago']);
            $table->string('nombre', 150);
            $table->unsignedBigInteger('tercero_id')->nullable();
            $table->decimal('monto', 18, 2)->default(0);
            $table->boolean('activa')->default(true);
            $this->legacy($table);
            $this->autoria($table);

            $this->misma($table, 'tercero_id', 'terceros', 'plantillas_tercero_misma_empresa');
        });

        Schema::create('plantilla_detalles', function (Blueprint $table) {
            $this->base($table);
            $table->unsignedBigInteger('plantilla_id');
            $table->unsignedBigInteger('cuenta_flujo_id');
            $table->decimal('monto', 18, 2)->default(0);
            $table->string('descripcion', 200)->nullable();
            $this->legacy($table);
            $this->autoria($table);

            $this->misma($table, 'plantilla_id', 'plantillas', 'plantilla_det_plantilla_misma_empresa');
            $this->misma($table, 'cuenta_flujo_id', 'cuentas_flujo', 'plantilla_det_cuenta_misma_empresa');
        });

        Schema::create('presupuestos', function (Blueprint $table) {
            $this->base($table);
            $table->unsignedSmallInteger('anio');
            $table->unsignedBigInteger('cuenta_flujo_id');
            $table->decimal('monto', 18, 2)->default(0);
            $table->boolean('anulado')->default(false);
            $this->legacy($table);
            $this->autoria($table);

            $table->index(['empresa_id', 'anio']);
            $this->misma($table, 'cuenta_flujo_id', 'cuentas_flujo', 'presupuestos_cuenta_misma_empresa');
        });

        Schema::create('presupuesto_lineas', function (Blueprint $table) {
            $this->base($table);
            $table->unsignedBigInteger('presupuesto_id');
            $table->date('fecha');
            $table->unsignedBigInteger('cuenta_bancaria_id')->nullable();
            $table->decimal('monto', 18, 2)->default(0);
            $table->string('descripcion', 200)->nullable();
            $table->boolean('anulado')->default(false);
            $this->legacy($table);
            $this->autoria($table);

            $this->misma($table, 'presupuesto_id', 'presupuestos', 'ppto_lineas_ppto_misma_empresa');
            $this->misma($table, 'cuenta_bancaria_id', 'cuentas_bancarias', 'ppto_lineas_cuenta_misma_empresa');
        });
    }

    public function down(): void
    {
        foreach (['presupuesto_lineas', 'presupuestos', 'plantilla_detalles', 'plantillas', 'conciliaciones',
            'comprobante_detalles', 'comprobantes', 'cartola_lineas', 'cartolas', 'cuentas_bancarias', 'terceros'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
