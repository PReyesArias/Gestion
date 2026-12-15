<?php

use App\Models\Empresa;
use App\Models\User;
use App\Support\Rut;
use App\Tenancy\EmpresaActual;
use Database\Seeders\RolesYPermisosSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\multiselect;
use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

/*
| Comandos de administración. Usuarios y empresas se crean por consola para
| no dejar contraseñas por defecto en el código ni en los seeders.
*/

Artisan::command('gestion:crear-empresa', function () {
    $rut = text('RUT de la empresa', required: true, validate: fn ($v) => Rut::esValido($v) ? null : 'RUT inválido.');

    $empresa = Empresa::create([
        'rut' => $rut,
        'razon_social' => text('Razón social', required: true),
        'nombre_fantasia' => text('Nombre de fantasía (opcional)') ?: null,
        'codigo_anterior' => text('Código en el sistema anterior, ej. 080 (opcional)') ?: null,
    ]);

    $this->info("Empresa {$empresa->razon_social} creada con id {$empresa->id}.");
})->purpose('Crea una empresa');

Artisan::command('gestion:crear-usuario', function () {
    if (Empresa::count() === 0) {
        $this->error('Primero crea una empresa con: php artisan gestion:crear-empresa');

        return 1;
    }

    $nombre = text('Nombre', required: true);
    $email = strtolower(trim(text('Correo', required: true, validate: fn ($v) => Validator::make(
        ['email' => $v], ['email' => ['email', 'unique:users,email']]
    )->errors()->first('email') ?: null)));
    $clave = password('Contraseña', required: true, validate: fn ($v) => Validator::make(
        ['clave' => $v], ['clave' => [Password::defaults()]]
    )->errors()->first('clave') ?: null);

    $empresas = multiselect('Empresas a las que tendrá acceso',
        Empresa::orderBy('razon_social')->pluck('razon_social', 'id')->all(), required: true);
    $rol = select('Rol en esas empresas', array_keys(RolesYPermisosSeeder::ROLES));

    $usuario = User::create(['name' => $nombre, 'email' => $email, 'password' => $clave]);

    foreach ($empresas as $empresaId) {
        $usuario->empresas()->attach($empresaId, ['activo' => true]);
        app(EmpresaActual::class)->con((int) $empresaId, fn () => $usuario->assignRole($rol));
    }

    $this->info("Usuario {$email} creado como {$rol} en ".count($empresas).' empresa(s).');
})->purpose('Crea un usuario y le da acceso a empresas con un rol');

Artisan::command('gestion:cambiar-clave {correo?}', function (?string $correo = null) {
    $correo = strtolower(trim($correo ?: text('Correo del usuario', required: true)));
    $usuario = User::where('email', $correo)->first();

    if (! $usuario) {
        $this->error("No existe un usuario con el correo {$correo}.");

        return 1;
    }

    $clave = password('Nueva contraseña', required: true, validate: fn ($v) => Validator::make(
        ['clave' => $v], ['clave' => [Password::defaults()]]
    )->errors()->first('clave') ?: null);

    if (password('Repite la nueva contraseña', required: true) !== $clave) {
        $this->error('Las contraseñas no coinciden. No se cambió nada.');

        return 1;
    }

    $usuario->forceFill(['password' => $clave])->save();
    $this->info("Contraseña de {$correo} cambiada (".mb_strlen($clave).' caracteres).');
})->purpose('Cambia la contraseña de un usuario, pidiéndola dos veces');
