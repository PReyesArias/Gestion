# Migrar la Tesorería del sistema anterior

El comando `gestion:migrar-legado` copia la Tesorería de una base de empresa
del sistema anterior (`u599611838_dbgestion_NNN`) a una empresa del sistema
nuevo. Lee el origen en **solo lectura** y escribe todo en **una transacción**:
si algo falla, no queda nada a medias.

## 1. Usuario MySQL de solo lectura para el sistema anterior

En phpMyAdmin (pestaña SQL), cambiando la contraseña:

```sql
CREATE USER 'gestion_legado'@'localhost' IDENTIFIED BY 'otra-clave-larga';
GRANT SELECT ON `u599611838\_dbgestion%`.* TO 'gestion_legado'@'localhost';
```

Y en `.env`:

```
LEGADO_DB_USERNAME=gestion_legado
LEGADO_DB_PASSWORD=otra-clave-larga
```

## 2. Crear las tablas nuevas

```bat
cd C:\wamp64\www\gestion
php artisan migrate
php artisan db:seed --class=RolesYPermisosSeeder
php artisan db:seed --class=BancosSeeder
```

## 3. Probar sin guardar (simulación)

```bat
php artisan gestion:migrar-legado u599611838_dbgestion_080 --empresa=1 --simular
```

Muestra la tabla de verificación (conteos y totales por año, sistema anterior
contra sistema nuevo) y deja un informe en
`storage\app\private\migracion\<fecha>_<base>\`:

- `informe.md`: resumen, verificación y excepciones.
- `excepciones.csv`: las mismas excepciones para revisar en Excel.

## 4. Migrar de verdad

```bat
php artisan gestion:migrar-legado u599611838_dbgestion_080 --empresa=1
```

Para la 001, primero crea la empresa (`php artisan gestion:crear-empresa`,
código anterior `001`) y luego:

```bat
php artisan gestion:migrar-legado u599611838_dbgestion_001
```

Para repetir una migración (por ejemplo, después de corregir datos en el
sistema anterior), agrega `--rehacer`: borra la Tesorería de esa empresa en el
sistema nuevo y la vuelve a migrar. Pide confirmación.

## Qué hace con los datos dudosos

Nada se corrige en silencio. Cada caso queda en el informe. Los principales:

| Caso | Qué hace la migración |
|---|---|
| Tablas por año | Se unen. Cada registro guarda su tabla y su ID de origen (`legacy_anio`, `legacy_id`). |
| Fila guardada en la tabla de otro año | Se migra con su fecha real y se informa. |
| Vínculo línea↔comprobante recíproco | Se concilia. |
| Vínculo no recíproco o hacia una línea inexistente | No se concilia; ambos quedan pendientes. |
| Línea marcada conciliada sin comprobante | Queda pendiente. (El sistema anterior dejaba esa marca al desconciliar desde la cartola.) |
| Comprobante con otra cuenta bancaria que su cartola | Se usa la cuenta de la cartola. |
| Tabla 2020 (formato antiguo) | El vínculo estaba solo en el comprobante: se usa ese. |
| Comprobante anulado | Se migra anulado; si estaba conciliado, no se concilia. |
| Cartolas o comprobantes que no cuadran | Se migran tal cual y se informan. |
| Presupuesto | Se migra completo, aunque tenga fechas de otro año. |
