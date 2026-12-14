<?php

namespace App\Providers;

use App\Tenancy\EmpresaActual;
use Illuminate\Auth\Events\Login;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Spatie\Activitylog\Models\Activity;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Una empresa activa por petición; se reinicia en cada petición.
        $this->app->scoped(EmpresaActual::class);
    }

    public function boot(): void
    {
        // Detecta errores comunes durante el desarrollo (atributos
        // inexistentes, consultas N+1, asignación masiva ignorada).
        Model::shouldBeStrict(! $this->app->isProduction());

        // Impide comandos destructivos (migrate:fresh, db:wipe...) en producción.
        DB::prohibitDestructiveCommands($this->app->isProduction());

        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(12)->mixedCase()->numbers()->uncompromised()
            : Password::min(8));

        // El rol "administrador" de una empresa tiene todos los permisos en ella.
        Gate::before(fn ($usuario) => $usuario->hasRole('administrador') ? true : null);

        // Cada evento de auditoría se marca con la empresa activa.
        Activity::creating(function (Activity $actividad): void {
            $actividad->empresa_id ??= app(EmpresaActual::class)->id();
        });

        Event::listen(Login::class, function (Login $evento): void {
            $evento->user->forceFill(['ultimo_acceso_at' => now()])->saveQuietly();
            session()->forget('empresa_id');
        });
    }
}
