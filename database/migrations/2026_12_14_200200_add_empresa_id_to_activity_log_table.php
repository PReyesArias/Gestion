<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cada evento de auditoría queda asociado a la empresa en la que ocurrió,
 * para que cada empresa vea solo su propia auditoría.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table(config('activitylog.table_name', 'activity_log'), function (Blueprint $table) {
            $table->foreignId('empresa_id')->nullable()->after('log_name')->constrained('empresas')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table(config('activitylog.table_name', 'activity_log'), function (Blueprint $table) {
            $table->dropConstrainedForeignId('empresa_id');
        });
    }
};
