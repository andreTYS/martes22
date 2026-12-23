# Caso 12: Mantenimiento de una línea de envasado

**Estudiante:** Yucra Andre · Actividad 06 · Taller de Programación Web

PHP 8.1+ y MySQL 8, sin framework.

## Instalación

1. `composer install`
2. Crear bases y usuarios (como administrador): `mysql -u root -p < sql/00_usuarios.sql`
3. Cargar esquema, procedimiento y datos: `MYSQL="mysql -uroot -p" sql/restaurar.sh correctiva_0910`
4. `cp config/ejemplo.php config/config.php` (ajustar si cambiaste las contraseñas)
5. `php -S localhost:8000 -t public public/index.php` y abrir <http://localhost:8000>

`restaurar.sh` pide la contraseña de MySQL por terminal. Si prefieres no usar bash, ejecuta en este orden:
`01_esquema.sql`, `02_procedimiento.sql`, `03_datos.sql` y un archivo de `sql/escenarios/`.
En XAMPP (Windows) usa Git Bash y revisa que sea MySQL 8 o MariaDB; solo se probó con MySQL 8.0.

## Cuentas (contraseña `Taller2026`)

| Sede | Técnico | Planificador | Auditoría |
|---|---|---|---|
| Centro | tec_centro | plan_centro, plan_centro2 | aud_centro |
| Sur | tec_sur | plan_sur | aud_sur |

## Pruebas

`MYSQL="mysql -uroot -pCLAVE" php pruebas/ejecutar.php` corre P01–P08, la variación y tres controles extra sobre
`mantenimiento_pruebas`, y guarda el resultado en `pruebas/resultados.md`, sin tocar `evidencias.md`. Requiere la extensión `curl` y bash. P08 usa varios procesos
del servidor de PHP, que no están disponibles en Windows: ejecútalo en Linux, macOS o WSL.

Capturas de pantalla: `node pruebas/capturas.js` (requiere Node y Playwright; recarga la base `mantenimiento`).

Verificación de solo lectura: `php pruebas/verificar.php 10`

## Estructura

| Carpeta | Contenido |
|---|---|
| `public/` | Punto de entrada y estilos |
| `src/` | Controlador, servicio, repositorio PDO, dominio y reportes |
| `vistas/` | HTML |
| `sql/` | Usuarios, esquema, procedimiento, datos y escenarios |
| `pruebas/` | Ejecutor, verificación MySQLi y capturas |
| `diagramas/` | Casos de uso, secuencia y clases |

## Decisiones para explicar

**Sede.** Se compara `cuentas.sede_id` de la sesión (releído de MySQL) con `paradas.sede_id`, que una clave foránea
compuesta obliga a ser la sede real del equipo. Nunca se toma la sede del formulario.

**Dónde se bloquea.** `RepositorioPDO::bloquearEquipo()` hace `SELECT ... FOR UPDATE` sobre la fila del equipo.
Toda operación sobre esa máquina espera ahí; así dos expedientes distintos tampoco pueden reservar horas cruzadas.
Luego `bloquear()` toma la parada y `bloquearOrdenesCruzadas()` las órdenes, siempre en ese orden.

**Confirmación duplicada.** `UNIQUE (clave)` impide procesar dos veces un envío. Con claves distintas,
`UNIQUE (parada_id, accion, version)` y `UNIQUE (parada_id)` en `movimientos_control` impiden programar dos veces,
incluso desde dos conexiones. El bloqueo y la comprobación de versión dan el 409 antes de llegar a la restricción.

**Reintento o versión antigua.** La huella SHA-256 cubre acción, expediente, versión y contenido. Misma clave,
cuenta y huella: se devuelve el comprobante original. Misma clave con otra huella, o clave nueva con versión vieja: 409.

**Intervalos.** Hay cruce si `inicio < otro_fin` y `fin > otro_inicio`. Minutos = menor fin − mayor inicio.

**Variación 09:30–09:45.** A termina a las 09:30: menor fin (09:30) − mayor inicio (09:30) = 0, conserva
`programada`. B pierde 15 minutos.

## Supuestos

- La versión sube al reenviar una solicitud devuelta y al programar. Devolver no la sube.
- Una orden ya marcada `por_reprogramar` sigue contando como producción hasta que alguien la mueva.
- Los «documentos» son referencias de texto; no se suben archivos.
- Reprogramar las órdenes (ponerles nueva hora) queda fuera del alcance.

## Evidencias

Resultados de las pruebas, capturas, explicación del caso y uso de IA: [evidencias.md](evidencias.md).
