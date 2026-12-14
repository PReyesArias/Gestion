<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Roles y permisos base. Los roles son globales (iguales para todas las
 * empresas), pero se ASIGNAN por empresa: un usuario puede ser tesorero en
 * una empresa y solo consulta en otra.
 *
 * Se puede ejecutar varias veces sin duplicar.
 */
class RolesYPermisosSeeder extends Seeder
{
    public const PERMISOS = [
        'maestros.ver',
        'maestros.editar',
        'tesoreria.ver',
        'tesoreria.editar',
        'tesoreria.conciliar',
        'auditoria.ver',
        'usuarios.administrar',
    ];

    public const ROLES = [
        // "administrador" recibe todos los permisos (ver Gate::before en AppServiceProvider).
        'administrador' => self::PERMISOS,
        'tesorero' => ['maestros.ver', 'tesoreria.ver', 'tesoreria.editar', 'tesoreria.conciliar'],
        'contador' => ['maestros.ver', 'maestros.editar', 'tesoreria.ver', 'auditoria.ver'],
        'consulta' => ['maestros.ver', 'tesoreria.ver'],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        setPermissionsTeamId(null);

        foreach (self::PERMISOS as $permiso) {
            Permission::findOrCreate($permiso, 'web');
        }

        foreach (self::ROLES as $rol => $permisos) {
            Role::findOrCreate($rol, 'web')->syncPermissions($permisos);
        }
    }
}
