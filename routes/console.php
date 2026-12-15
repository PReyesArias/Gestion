<?php

use App\Migracion\Informe;
use App\Migracion\MigradorLegado;
use App\Models\Empresa;
use App\Models\User;
use App\Support\Rut;
use App\Tenancy\EmpresaActual;
use Database\Seeders\RolesYPermisosSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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

Artisan::command('gestion:dar-acceso {correo? : Correo del usuario}
    {--empresa=* : ID de la empresa (se puede repetir)}
    {--rol= : administrador, tesorero, contador o consulta}', function (?string $correo = null) {
    $correo = strtolower(trim($correo ?: text('Correo del usuario', required: true)));
    $usuario = User::where('email', $correo)->first();

    if (! $usuario) {
        $this->error("No existe un usuario con el correo {$correo}.");

        return 1;
    }

    $empresas = $this->option('empresa') ?: multiselect('Empresas a las que tendrá acceso',
        Empresa::orderBy('razon_social')->get()
            ->mapWithKeys(fn ($e) => [$e->id => "{$e->id} · {$e->razon_social}".($e->codigo_anterior ? " ({$e->codigo_anterior})" : '')])
            ->all(),
        default: $usuario->empresas()->pluck('empresas.id')->all(), required: true);
    $empresas = Empresa::whereKey($empresas)->get();

    if ($empresas->isEmpty()) {
        $this->error('No encontré esas empresas. Revisa los ID.');

        return 1;
    }

    $roles = array_keys(RolesYPermisosSeeder::ROLES);
    $rol = $this->option('rol') ?: select('Rol en esas empresas', $roles);

    if (! in_array($rol, $roles, true)) {
        $this->error('Rol inválido. Usa: '.implode(', ', $roles).'.');

        return 1;
    }

    DB::transaction(function () use ($usuario, $empresas, $rol) {
        foreach ($empresas as $empresa) {
            // Agrega o reactiva el acceso; no quita accesos a otras empresas.
            $usuario->empresas()->syncWithoutDetaching([$empresa->id => ['activo' => true]]);

            app(EmpresaActual::class)->con($empresa->id, function () use ($usuario, $rol) {
                $usuario->unsetRelation('roles');
                $usuario->syncRoles([$rol]);
                activity('usuarios')->performedOn($usuario)
                    ->withProperties(['rol' => $rol])
                    ->log('Acceso otorgado por consola');
            });
        }
    });

    $this->info("{$correo} ahora es {$rol} en: ".$empresas->pluck('razon_social')->join(', ').'.');
})->purpose('Da (o reactiva) el acceso de un usuario existente a empresas, con un rol');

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

Artisan::command('gestion:migrar-legado {base : Base del sistema anterior, ej. u599611838_dbgestion_080}
    {--empresa= : ID de la empresa destino (por defecto la que tenga ese código anterior)}
    {--simular : Ejecuta todo y muestra el informe, pero deshace los cambios}
    {--rehacer : Borra la Tesorería ya migrada de esa empresa y la vuelve a migrar}', function (string $base) {
    $codigo = preg_match('/_(\d{3})$/', $base, $m) ? $m[1] : null;
    $empresa = $this->option('empresa')
        ? Empresa::find($this->option('empresa'))
        : Empresa::where('codigo_anterior', $codigo)->first();

    if (! $empresa) {
        $this->error('No encontré la empresa destino. Indica --empresa=ID o registra el código anterior ('.($codigo ?? '?').') en la empresa.');

        return 1;
    }

    $tieneDatos = collect(MigradorLegado::TABLAS_EMPRESA)
        ->contains(fn ($t) => DB::table($t)->where('empresa_id', $empresa->id)->exists());

    if ($tieneDatos && ! $this->option('rehacer') && ! $this->option('simular')) {
        $this->error("{$empresa->razon_social} ya tiene datos de Tesorería o plan de flujo. Usa --rehacer para borrarlos y migrar de nuevo, o --simular para probar.");

        return 1;
    }

    if ($this->option('rehacer') && ! $this->option('simular')
        && ! $this->confirm("Se BORRARÁ toda la Tesorería y el plan de flujo de {$empresa->razon_social} en el sistema nuevo y se migrará de nuevo desde {$base}. ¿Continuar?")) {
        return 1;
    }

    $this->info("Migrando {$base} → {$empresa->razon_social} (id {$empresa->id})".($this->option('simular') ? ' [SIMULACIÓN]' : ''));
    $informe = new Informe($base, $empresa->razon_social);

    activity()->disableLogging();
    DB::beginTransaction();

    try {
        if ($tieneDatos) {
            foreach (MigradorLegado::TABLAS_EMPRESA as $tabla) {
                DB::table($tabla)->where('empresa_id', $empresa->id)->delete();
            }
        }

        (new MigradorLegado($base, $empresa, $informe))->ejecutar();

        if ($this->option('simular')) {
            DB::rollBack();
        } else {
            DB::commit();
        }
    } catch (Throwable $e) {
        DB::rollBack();
        $this->error('La migración falló y no se guardó nada: '.$e->getMessage());

        return 1;
    } finally {
        activity()->enableLogging();
    }

    $carpeta = 'migracion/'.now()->format('Ymd_His').'_'.$base;
    Storage::disk('local')->put("{$carpeta}/informe.md", $informe->markdown());
    Storage::disk('local')->put("{$carpeta}/excepciones.csv", $informe->csv());

    if (! $this->option('simular')) {
        app(EmpresaActual::class)->con($empresa, fn () => activity('migracion')
            ->withProperties(['base' => $base, 'excepciones' => count($informe->excepciones), 'cuadra' => $informe->todoCuadra()])
            ->log("Migración desde {$base}"));
    }

    $this->table(['Control', 'Anterior', 'Nuevo', 'Cuadra'], collect($informe->verificaciones)
        ->map(fn ($v) => [$v['nombre'], $v['origen'], $v['destino'], $v['ok'] ? 'Sí' : 'NO'])->all());
    $this->line(count($informe->excepciones).' excepciones para revisar.');
    $this->info('Informe: '.Storage::disk('local')->path("{$carpeta}/informe.md"));

    return $informe->todoCuadra() ? 0 : 2;
})->purpose('Migra la Tesorería de una base del sistema anterior a una empresa del sistema nuevo');
