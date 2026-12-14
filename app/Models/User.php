<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'activo'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, LogsActivity, Notifiable, TwoFactorAuthenticatable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'ultimo_acceso_at' => 'datetime',
            'password' => 'hashed',
            'activo' => 'boolean',
        ];
    }

    public function empresas(): BelongsToMany
    {
        return $this->belongsToMany(Empresa::class)
            ->withPivot('activo')
            ->withTimestamps();
    }

    /**
     * Empresas a las que el usuario puede entrar hoy: acceso activo y
     * empresa activa.
     */
    public function empresasHabilitadas(): BelongsToMany
    {
        return $this->empresas()
            ->wherePivot('activo', true)
            ->where('empresas.activa', true);
    }

    public function puedeEntrarA(Empresa|int $empresa): bool
    {
        $id = $empresa instanceof Empresa ? $empresa->getKey() : $empresa;

        return $this->activo && $this->empresasHabilitadas()->whereKey($id)->exists();
    }

    public function getActivitylogOptions(): LogOptions
    {
        // Nunca se registran contraseñas ni secretos de 2FA en la auditoría.
        return LogOptions::defaults()
            ->logOnly(['name', 'email', 'activo'])
            ->logOnlyDirty()
            ->useLogName('usuarios');
    }
}
