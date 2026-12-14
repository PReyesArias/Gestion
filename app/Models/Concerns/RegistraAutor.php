<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Auth;

/**
 * Completa created_by y updated_by con el usuario conectado.
 */
trait RegistraAutor
{
    public static function bootRegistraAutor(): void
    {
        static::creating(function ($model): void {
            if (Auth::id()) {
                $model->created_by ??= Auth::id();
                $model->updated_by ??= Auth::id();
            }
        });

        static::updating(function ($model): void {
            if (Auth::id()) {
                $model->updated_by = Auth::id();
            }
        });
    }
}
