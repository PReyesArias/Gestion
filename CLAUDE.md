# Gestion: reglas del proyecto

Sistema de gestión empresarial multiempresa (Tesorería primero). Laravel 13,
PHP 8.3, MySQL 8.4. Todo el texto visible para el usuario va en español.

## Reglas que no se rompen

1. **Aislamiento por empresa.** Todo modelo de una tabla con `empresa_id` usa
   el trait `App\Tenancy\PerteneceAEmpresa`. Nunca filtrar por empresa a mano
   en controladores, ni aceptar `empresa_id` desde un formulario.
2. **Claves foráneas compuestas.** Toda tabla de negocio tiene
   `unique(['empresa_id', 'id'])` y sus relaciones con otras tablas de negocio
   usan `foreign(['empresa_id', 'x_id'])->references(['empresa_id', 'id'])`.
3. **Pruebas de aislamiento.** Cada módulo nuevo agrega pruebas en
   `tests/Feature/Aislamiento` que demuestren que la empresa A no puede
   listar, ver, editar ni operar datos de la empresa B.
4. **Sin SQL armado con texto.** Solo Eloquent o Query Builder con parámetros.
5. **Transacciones.** Toda operación que toque más de una fila de dinero
   (conciliación, anulación, importación) va dentro de `DB::transaction`.
6. **Montos** en `decimal(18,2)`; nunca `float`/`double`.
7. **No se borra:** los documentos se anulan. Todo cambio queda en la auditoría.
8. **La estructura de la base solo cambia con migraciones.**
9. **Toda ruta** va detrás de `auth`; las de negocio además de `empresa` y `can:`.

## Comandos

- `php artisan test` (requiere base `gestion_test` en MySQL)
- `vendor/bin/pint` para formato
