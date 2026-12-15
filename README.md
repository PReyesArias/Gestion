# Gestion

Sistema de gestión empresarial multiempresa: Tesorería (cartolas, cobros,
pagos, conciliación y flujo de caja) y, en fases siguientes, Compras, Ventas,
Contabilidad y F29. Reconstrucción del sistema anterior (PHP sin framework
sobre WampServer) con Laravel 13.

- Propuesta de arquitectura y fases: ver el documento del proyecto.
- Reglas para quien programe: [CLAUDE.md](CLAUDE.md).
- Respaldo del sistema anterior: [docs/respaldo-sistema-actual.md](docs/respaldo-sistema-actual.md).

## Estado

**Fase 2, Tesorería:** cuentas bancarias, clientes y proveedores, cartolas
(importación BCI, Santander y Edenred), comprobantes de cobro y pago,
conciliación con transacciones, anulación, plantillas, presupuesto e informe
de flujo de caja. Migración desde el sistema anterior con verificación:
[docs/migracion-tesoreria.md](docs/migracion-tesoreria.md).

**Fase 1, base común:** ingreso con límite de intentos y 2FA opcional,
empresas, usuarios con acceso por empresa, roles y permisos por empresa,
auditoría, bancos y plan de cuentas de flujo. Aislamiento entre empresas
cubierto por pruebas automáticas.

## Instalación en Laragon (Windows)

### 1. Requisitos

- [Laragon](https://laragon.org) con PHP 8.3 o superior, MySQL 8.4, Apache, Composer y Node.js.
- [Git para Windows](https://git-scm.com/download/win).

Comprueba en la terminal de Laragon (botón **Terminal**):

```bash
php -v          # 8.3.x o superior
composer -V
node -v
git --version
```

### 2. Descargar el proyecto

```bash
cd C:\laragon\www
git clone https://github.com/PReyesArias/gestion.git
cd gestion
composer install
npm install
npm run build
copy .env.example .env
php artisan key:generate
```

### 3. Crear las bases y un usuario de MySQL propio

Abre **Database** en Laragon (HeidiSQL), conéctate como `root` y ejecuta,
cambiando la contraseña:

```sql
CREATE DATABASE gestion      CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE gestion_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'gestion'@'localhost' IDENTIFIED BY 'una-clave-larga';
GRANT ALL PRIVILEGES ON gestion.*      TO 'gestion'@'localhost';
GRANT ALL PRIVILEGES ON gestion_test.* TO 'gestion'@'localhost';
```

La aplicación nunca usa `root`. Pon esa contraseña en `.env`:

```
DB_PASSWORD=una-clave-larga
```

### 4. Crear las tablas, la primera empresa y tu usuario

```bash
php artisan migrate --seed
php artisan gestion:crear-empresa
php artisan gestion:crear-usuario
```

El último comando pide la contraseña de forma oculta: no existen usuarios ni
contraseñas por defecto.

### 5. Abrir el sistema

En Laragon: **Menú > Apache > Reload**. Laragon crea el sitio
<http://gestion.test> apuntando a la carpeta `public`.

### 6. Verificar

```bash
php artisan test
```

Deben pasar todas las pruebas. Las de `tests/Feature/Aislamiento` comprueban
que una empresa no puede ver ni modificar datos de otra.

## Trabajo diario

- Cada cambio en una rama propia: `git switch -c nombre-del-cambio`.
- La estructura de la base cambia solo con migraciones (`php artisan make:migration`).
- Antes de subir: `vendor/bin/pint` y `php artisan test`.
- GitHub ejecuta las pruebas en cada pull request (`.github/workflows/pruebas.yml`).
