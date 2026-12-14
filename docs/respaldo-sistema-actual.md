# Respaldo del sistema actual (WampServer)

Antes de empezar cualquier trabajo se respalda el sistema anterior completo.
Este respaldo **no se modifica nunca**: es el punto de retorno y la fuente
de la migración de datos.

> El respaldo contiene información financiera y, en la tabla `sp_empresas`,
> contraseñas de bases de datos en texto plano. Guárdalo cifrado.

## 1. Código

Copia la carpeta `C:\wamp64\www\Gestion` completa, por ejemplo a
`D:\respaldos\2026-12-14\Gestion`.

## 2. Bases de datos

Hay datos reales en la base maestra y en las bases de las empresas 001 y 080.
Desde una consola (`cmd`) en el equipo con Wamp, ajustando la versión de la
carpeta de MySQL a la que tengas instalada:

```bat
cd C:\wamp64\bin\mysql\mysql8.4.7\bin

mysqldump -u root -p --single-transaction --routines --triggers ^
  --default-character-set=utf8mb4 --hex-blob ^
  --databases u599611838_dbgestion u599611838_dbgestion_001 u599611838_dbgestion_080 ^
  > D:\respaldos\2026-12-14\gestion_bases.sql
```

(Si `root` no tiene contraseña en Wamp, presiona Enter cuando la pida.)

Para respaldar también las otras ocho bases registradas en `sp_empresas`
(003, 007, 008, 015, 018, 021, 025, 031), agrega sus nombres a la lista.

## 3. Cifrar y guardar fuera del equipo

Con [7-Zip](https://www.7-zip.org): clic derecho en la carpeta del respaldo >
7-Zip > Añadir al archivo > formato `7z`, cifrado **AES-256**, marcar
"Cifrar nombres de archivo" y una contraseña fuerte que guardes aparte.

Deja una copia en un disco externo o pendrive y otra en una nube (Google
Drive, OneDrive). Regla 3-2-1: tres copias, dos medios, una fuera de la oficina.

## 4. Comprobar que el respaldo sirve

Un respaldo que no se ha restaurado no está probado. En el equipo nuevo con
Laragon, abre la terminal y ejecuta:

```bat
mysql -u root -p < D:\respaldos\2026-12-14\gestion_bases.sql
```

Luego abre HeidiSQL y comprueba que existen las tres bases y que, por
ejemplo, `u599611838_dbgestion_080.te_mcartolad2025` tiene 1.061 filas.

Estas bases restauradas son las que leerá el comando de migración de la
Fase 3, en solo lectura.
