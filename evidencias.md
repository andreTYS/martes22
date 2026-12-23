S21# Evidencias de pruebas

**Estudiante:** Yucra Andre

Generado por `pruebas/ejecutar.php` el 2026-12-23 01:23 UTC · commit del código probado: `c86b1c6` · MySQL 8.0.46-0ubuntu0.24.04.6 · PHP 8.3.6.

Reloj fijado en `2026-12-22 07:30`. Contraseña de las cuentas de prueba: `Taller2026`.

## P01 · Correctiva que cruza producción

- **Cuenta:** plan_centro
- **Datos:** Expediente 10, correctiva 09:10-10:00
- **Pasos:** Iniciar sesión, abrir /parada?id=10 y pulsar "Programar parada".
- **Commit:** `c86b1c6`

| Comprobación | Esperado | Real | OK |
|---|---|---|---|
| HTTP | 303 | 303 | ✅ |
| Reserva y minutos perdidos | 50 50 | 50 50 | ✅ |
| Minutos por orden | A:20; B:30 | A:20; B:30 | ✅ |
| Estado de órdenes | A=por_reprogramar; B=por_reprogramar | A=por_reprogramar; B=por_reprogramar | ✅ |
| Expediente | parada=programada v2 | parada=programada v2 | ✅ |
| No cambia otros equipos | programada | programada | ✅ |
| Total en CSV | TOTAL,,2,2,50 | TOTAL,,2,2,50 | ✅ |
| Total en pantalla | 1 | 1 | ✅ |

```sql
SELECT minutos_reservados, minutos_perdidos FROM movimientos_control WHERE parada_id=10;
SELECT CONCAT(o.codigo, ':', a.minutos) FROM afectaciones a JOIN ordenes_trabajo o ON o.id=a.orden_id ORDER BY o.codigo;
SELECT CONCAT(codigo, '=', estado) FROM ordenes_trabajo WHERE equipo_id=1 ORDER BY codigo;
SELECT CONCAT('parada=', estado, ' v', version) FROM paradas WHERE id=10;
SELECT estado FROM ordenes_trabajo WHERE equipo_id=2;
```

## P02 · Preventiva en agenda libre

- **Cuenta:** plan_centro
- **Datos:** Preventiva 11:00-12:00 (toca B y la parada previa)
- **Pasos:** Programar el expediente 10.
- **Commit:** `c86b1c6`

| Comprobación | Esperado | Real | OK |
|---|---|---|---|
| HTTP | 303 | 303 | ✅ |
| Reserva sin pérdida | 60 0 | 60 0 | ✅ |
| Órdenes intactas | A=programada; B=programada | A=programada; B=programada | ✅ |
| Expediente | parada=programada v2 | parada=programada v2 | ✅ |

```sql
SELECT minutos_reservados, minutos_perdidos FROM movimientos_control WHERE parada_id=10;
SELECT CONCAT(codigo, '=', estado) FROM ordenes_trabajo WHERE equipo_id=1 ORDER BY codigo;
SELECT CONCAT('parada=', estado, ' v', version) FROM paradas WHERE id=10;
```

## P03 · Preventiva que cruza producción

- **Cuenta:** plan_centro
- **Datos:** Preventiva 09:10-10:00
- **Pasos:** Programar el expediente 10.
- **Commit:** `c86b1c6`

| Comprobación | Esperado | Real | OK |
|---|---|---|---|
| HTTP | 409 | 409 | ✅ |
| Expediente sin cambios | parada=en_revision v1 | parada=en_revision v1 | ✅ |
| Órdenes intactas | A=programada; B=programada | A=programada; B=programada | ✅ |
| Sin reserva ni clave | movimientos=1 afectaciones=0 claves=0 | movimientos=1 afectaciones=0 claves=0 | ✅ |

```sql
SELECT CONCAT('parada=', estado, ' v', version) FROM paradas WHERE id=10;
SELECT CONCAT(codigo, '=', estado) FROM ordenes_trabajo WHERE equipo_id=1 ORDER BY codigo;
SELECT CONCAT('movimientos=', (SELECT COUNT(*) FROM movimientos_control), ' afectaciones=', (SELECT COUNT(*) FROM afectaciones), ' claves=', (SELECT COUNT(*) FROM confirmaciones));
```

## P04 · Cruce con otra parada vigente

- **Cuenta:** plan_centro
- **Datos:** Correctiva 11:30-12:01
- **Pasos:** Programar el expediente 10.
- **Commit:** `c86b1c6`

| Comprobación | Esperado | Real | OK |
|---|---|---|---|
| HTTP | 409 | 409 | ✅ |
| Expediente sin cambios | parada=en_revision v1 | parada=en_revision v1 | ✅ |
| Órdenes intactas | A=programada; B=programada | A=programada; B=programada | ✅ |
| Sin reserva ni clave | movimientos=1 afectaciones=0 claves=0 | movimientos=1 afectaciones=0 claves=0 | ✅ |

```sql
SELECT CONCAT('parada=', estado, ' v', version) FROM paradas WHERE id=10;
SELECT CONCAT(codigo, '=', estado) FROM ordenes_trabajo WHERE equipo_id=1 ORDER BY codigo;
SELECT CONCAT('movimientos=', (SELECT COUNT(*) FROM movimientos_control), ' afectaciones=', (SELECT COUNT(*) FROM afectaciones), ' claves=', (SELECT COUNT(*) FROM confirmaciones));
```

## P05 · Acceso desde la otra sede

- **Cuenta:** plan_sur y aud_sur
- **Datos:** Expediente 10 de Centro
- **Pasos:** Abrir el detalle, hacer POST directo con su propio token CSRF y pedir el CSV.
- **Commit:** `c86b1c6`

| Comprobación | Esperado | Real | OK |
|---|---|---|---|
| GET /parada?id=10 | 403 | 403 | ✅ |
| POST directo de confirmar | 403 | 403 | ✅ |
| POST directo de devolver | 403 | 403 | ✅ |
| Comprobante de Centro | 403 | 403 | ✅ |
| CSV pidiendo sede=1 | 403 | 403 | ✅ |
| CSV propio sin registros de Centro | 0 | 0 | ✅ |
| Resumen propio sin registros de Centro | 0 | 0 | ✅ |
| Sin cambios | movimientos=2 afectaciones=2 claves=1 | movimientos=2 afectaciones=2 claves=1 | ✅ |

```sql
SELECT CONCAT('movimientos=', (SELECT COUNT(*) FROM movimientos_control), ' afectaciones=', (SELECT COUNT(*) FROM afectaciones), ' claves=', (SELECT COUNT(*) FROM confirmaciones));
```

## P06 · Falla parcial y rollback

- **Cuenta:** plan_centro
- **Datos:** Disparador que falla al insertar la primera afectación (después del movimiento de control)
- **Pasos:** Crear el disparador, programar, revisar la base, borrar el disparador y reenviar la misma clave.
- **Commit:** `c86b1c6`

| Comprobación | Esperado | Real | OK |
|---|---|---|---|
| HTTP con fallo | 500 | 500 | ✅ |
| Sin movimiento, afectación ni clave | movimientos=1 afectaciones=0 claves=0 | movimientos=1 afectaciones=0 claves=0 | ✅ |
| Expediente sin cambios | parada=en_revision v1 | parada=en_revision v1 | ✅ |
| Órdenes intactas | A=programada; B=programada | A=programada; B=programada | ✅ |
| Reenvío sin fallo: HTTP | 303 | 303 | ✅ |
| Ahora sí se guarda | movimientos=2 afectaciones=2 claves=1 | movimientos=2 afectaciones=2 claves=1 | ✅ |

```sql
SELECT CONCAT('movimientos=', (SELECT COUNT(*) FROM movimientos_control), ' afectaciones=', (SELECT COUNT(*) FROM afectaciones), ' claves=', (SELECT COUNT(*) FROM confirmaciones));
SELECT CONCAT('parada=', estado, ' v', version) FROM paradas WHERE id=10;
SELECT CONCAT(codigo, '=', estado) FROM ordenes_trabajo WHERE equipo_id=1 ORDER BY codigo;
```

## P07 · Reintento con la misma clave

- **Cuenta:** plan_centro
- **Datos:** Continuación de P01
- **Pasos:** Repetir el mismo POST; luego repetirlo cambiando la observación con la misma clave.
- **Commit:** `c86b1c6`

| Comprobación | Esperado | Real | OK |
|---|---|---|---|
| Reintento: HTTP | 303 | 303 | ✅ |
| Reintento: mismo comprobante | /resultado?clave=aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa | /resultado?clave=aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa | ✅ |
| Clave con otro contenido: HTTP | 409 | 409 | ✅ |
| Sin otro movimiento | movimientos=2 afectaciones=2 claves=1 | movimientos=2 afectaciones=2 claves=1 | ✅ |

```sql
SELECT CONCAT('movimientos=', (SELECT COUNT(*) FROM movimientos_control), ' afectaciones=', (SELECT COUNT(*) FROM afectaciones), ' claves=', (SELECT COUNT(*) FROM confirmaciones));
```

## P08 · Concurrencia sobre la versión 1

- **Cuenta:** plan_centro y plan_centro2
- **Datos:** Claves distintas, peticiones simultáneas
- **Pasos:** Una conexión aparte bloquea la fila del equipo, se lanzan ambos POST, se comprueba que esperan y se libera.
- **Commit:** `c86b1c6`

| Comprobación | Esperado | Real | OK |
|---|---|---|---|
| Peticiones esperando el bloqueo | 2 | 2 | ✅ |
| Códigos de ambas sesiones | 303 409 | 303 409 | ✅ |
| Solo avanza a versión 2 | parada=programada v2 | parada=programada v2 | ✅ |
| Un solo movimiento nuevo | movimientos=2 afectaciones=2 claves=1 | movimientos=2 afectaciones=2 claves=1 | ✅ |
| CSV igual que en P01 | (contenido idéntico, 87 bytes) | (contenido idéntico, 87 bytes) | ✅ |
| Resumen igual que en P01 | (contenido idéntico, 275 bytes) | (contenido idéntico, 275 bytes) | ✅ |

```sql
SELECT CONCAT('parada=', estado, ' v', version) FROM paradas WHERE id=10;
SELECT CONCAT('movimientos=', (SELECT COUNT(*) FROM movimientos_control), ' afectaciones=', (SELECT COUNT(*) FROM afectaciones), ' claves=', (SELECT COUNT(*) FROM confirmaciones));
```

## VAR · Variación individual: correctiva 09:30-09:45

- **Cuenta:** plan_centro
- **Datos:** Predicción: A conserva "programada" (min(09:30,09:45) - max(08:00,09:30) = 0 min); B pierde 15
- **Pasos:** Programar el expediente 10.
- **Commit:** `c86b1c6`

| Comprobación | Esperado | Real | OK |
|---|---|---|---|
| HTTP | 303 | 303 | ✅ |
| Solo B afectada | B:15 | B:15 | ✅ |
| A conserva su estado | A=programada; B=por_reprogramar | A=programada; B=por_reprogramar | ✅ |
| Cálculo directo en MySQL | A 0; B 15 | A 0; B 15 | ✅ |

```sql
SELECT CONCAT(o.codigo, ':', a.minutos) FROM afectaciones a JOIN ordenes_trabajo o ON o.id=a.orden_id ORDER BY o.codigo;
SELECT CONCAT(codigo, '=', estado) FROM ordenes_trabajo WHERE equipo_id=1 ORDER BY codigo;
SELECT codigo, GREATEST(0, TIMESTAMPDIFF(MINUTE, GREATEST(inicio,'2026-12-22 09:30'), LEAST(fin,'2026-12-22 09:45'))) FROM ordenes_trabajo WHERE equipo_id=1 ORDER BY codigo;
```

## X01 · El planificador no decide sobre solicitudes propias

- **Cuenta:** plan_centro
- **Datos:** Expediente 10 reasignado a plan_centro como autor
- **Pasos:** Intentar programarlo.
- **Commit:** `c86b1c6`

| Comprobación | Esperado | Real | OK |
|---|---|---|---|
| HTTP | 403 | 403 | ✅ |
| Sin cambios | movimientos=1 afectaciones=0 claves=0 | movimientos=1 afectaciones=0 claves=0 | ✅ |

```sql
SELECT CONCAT('movimientos=', (SELECT COUNT(*) FROM movimientos_control), ' afectaciones=', (SELECT COUNT(*) FROM afectaciones), ' claves=', (SELECT COUNT(*) FROM confirmaciones));
```

## X02 · Devolver, reenviar y pestaña antigua

- **Cuenta:** plan_centro y tec_centro
- **Datos:** Expediente 10 versión 1
- **Pasos:** Devolver sin motivo, devolver con motivo, reenviar dos veces con la misma clave y confirmar desde la pestaña antigua.
- **Commit:** `c86b1c6`

| Comprobación | Esperado | Real | OK |
|---|---|---|---|
| Devolver sin motivo | 422 | 422 | ✅ |
| Devolver con motivo | 303 | 303 | ✅ |
| Reenvío | 303 | 303 | ✅ |
| Reintento del reenvío | 303 | 303 | ✅ |
| Envío nuevo sobre versión antigua | 409 | 409 | ✅ |
| Confirmar desde pestaña antigua | 409 | 409 | ✅ |
| Se conservan las dos versiones | 1; 2 | 1; 2 | ✅ |
| Expediente | parada=en_revision v2 | parada=en_revision v2 | ✅ |

```sql
SELECT version FROM parada_versiones WHERE parada_id=10 ORDER BY version;
SELECT CONCAT('parada=', estado, ' v', version) FROM paradas WHERE id=10;
```

## X03 · Validación de campos y seguridad básica

- **Cuenta:** tec_centro
- **Datos:** Duraciones límite, CSRF y método
- **Pasos:** Enviar solicitudes nuevas variando las horas.
- **Commit:** `c86b1c6`

| Comprobación | Esperado | Real | OK |
|---|---|---|---|
| 14 min | 422 | 422 | ✅ |
| 15 min | 303 | 303 | ✅ |
| 180 min | 303 | 303 | ✅ |
| 181 min | 422 | 422 | ✅ |
| Equipo de otra sede | 403 | 403 | ✅ |
| POST sin token CSRF | 403 | 403 | ✅ |
| GET sobre una ruta de modificación | 405 | 405 | ✅ |

## Capturas desde el navegador

Generadas con `node pruebas/capturas.js` (Chromium, servidor de PHP y MySQL reales; reloj fijado en 2026-12-22 07:30). Las imágenes de fondo oscuro muestran la salida del cliente `mysql`.

### Entorno y base de datos

PHP, Composer, MySQL, tablas y procedimiento.

![00_entorno](pruebas/capturas/00_entorno.png)


### Inicio de sesión



![01_login](pruebas/capturas/01_login.png)


### Lista de expedientes de Centro



![02_lista](pruebas/capturas/02_lista.png)


### P01: correctiva que cruza producción

`plan_centro` programa el expediente 10. A pierde 20 min y B 30; el resumen y el CSV muestran 50.

![P01_a_expediente](pruebas/capturas/P01_a_expediente.png)

![P01_b_comprobante](pruebas/capturas/P01_b_comprobante.png)

![P01_c_mysql](pruebas/capturas/P01_c_mysql.png)

![P01_d_resumen](pruebas/capturas/P01_d_resumen.png)

![P01_e_csv](pruebas/capturas/P01_e_csv.png)


### P02: preventiva en agenda libre

Se reserva de 11:00 a 12:00 sin afectar órdenes.

![P02_a_pantalla](pruebas/capturas/P02_a_pantalla.png)

![P02_b_mysql](pruebas/capturas/P02_b_mysql.png)


### P03: preventiva que cruza producción

409 y ningún cambio.

![P03_a_pantalla](pruebas/capturas/P03_a_pantalla.png)

![P03_b_mysql](pruebas/capturas/P03_b_mysql.png)


### P04: cruce con otra parada

11:30–12:01 cruza la parada de las 12:00: 409.

![P04_a_pantalla](pruebas/capturas/P04_a_pantalla.png)

![P04_b_mysql](pruebas/capturas/P04_b_mysql.png)


### P05: acceso desde Sur

Detalle y POST directo dan 403; el resumen de Sur sale vacío y pedir sede=1 da 403.

![P05_a_detalle_403](pruebas/capturas/P05_a_detalle_403.png)

![P05_b_post_403](pruebas/capturas/P05_b_post_403.png)

![P05_c_resumen_sur](pruebas/capturas/P05_c_resumen_sur.png)

![P05_d_csv_ajeno_403](pruebas/capturas/P05_d_csv_ajeno_403.png)


### P06: falla parcial

Un disparador provoca el fallo: 500 y rollback. Sin el disparador, la misma clave funciona.

![P06_a_error_500](pruebas/capturas/P06_a_error_500.png)

![P06_b_mysql_sin_cambios](pruebas/capturas/P06_b_mysql_sin_cambios.png)

![P06_c_reenvio_ok](pruebas/capturas/P06_c_reenvio_ok.png)

![P06_d_mysql_guardado](pruebas/capturas/P06_d_mysql_guardado.png)


### P07: reintento

Misma clave y datos: comprobante original. Datos cambiados: 409.

![P07_a_reintento](pruebas/capturas/P07_a_reintento.png)

![P07_b_clave_cambiada_409](pruebas/capturas/P07_b_clave_cambiada_409.png)

![P07_c_mysql](pruebas/capturas/P07_c_mysql.png)


### P08: concurrencia

Las dos sesiones esperan el bloqueo de la fila del equipo (`RepositorioPDO::bloquearEquipo()`); al liberarlo una confirma y la otra recibe 409.

![P08_a_bloqueo](pruebas/capturas/P08_a_bloqueo.png)

![P08_b_sesion_1](pruebas/capturas/P08_b_sesion_1.png)

![P08_c_sesion_2](pruebas/capturas/P08_c_sesion_2.png)

![P08_d_mysql](pruebas/capturas/P08_d_mysql.png)


### Variación individual 09:30–09:45

A conserva `programada` (0 min de cruce) y B pierde 15 min.

![VAR_a_pantalla](pruebas/capturas/VAR_a_pantalla.png)

![VAR_b_mysql](pruebas/capturas/VAR_b_mysql.png)


### RF02: nueva solicitud



![RF02_nueva_solicitud](pruebas/capturas/RF02_nueva_solicitud.png)


### RF04: devolver, corregir y reenviar

Se conservan las versiones 1 y 2.

![RF04_a_devuelta](pruebas/capturas/RF04_a_devuelta.png)

![RF04_b_correccion](pruebas/capturas/RF04_b_correccion.png)

![RF04_c_versiones](pruebas/capturas/RF04_c_versiones.png)

## Comprensión del problema

En una línea de envasado, la selladora necesita mantenimiento en un turno que ya tiene órdenes de producción. El sistema decide si se puede detener la máquina sin afectar la producción y, si es una avería, qué órdenes hay que reprogramar y cuántos minutos pierde cada una.

El **técnico** prepara la solicitud, el **planificador** la programa o la devuelve (no decide sobre las propias) y **auditoría** consulta el resumen. Cada cuenta trabaja solo con su sede.

## Cómo funciona

1. El técnico envía la solicitud: queda en revisión, versión 1.
2. El planificador la devuelve con un motivo o la programa.
3. Al programar se comprueba que dure de 15 a 180 minutos en un solo día y que no cruce otra parada de la máquina.
4. Si no cruza producción, se reserva la máquina. Si cruza y es preventiva, se rechaza. Si cruza y es correctiva con motivo, se reserva y las órdenes quedan por reprogramar.
5. El expediente queda programado, versión 2, con su historial.

**Ejemplo:** orden A de 08:00 a 09:30, orden B de 09:30 a 11:00 y parada de 09:10 a 10:00. A pierde 20 minutos y B pierde 30 (menor hora de fin − mayor hora de inicio).

**Estructura:** vista → controlador → servicio → repositorio PDO → MySQL. Cada operación es una transacción, la máquina se bloquea ante peticiones simultáneas y cada formulario lleva una clave para reconocer reenvíos.

## Uso de IA

**En qué se usó:** se usó IA (Claude) para la generación del código (PHP y SQL) y las pruebas.

**Cómo se usó:** a partir del análisis de funcionamiento (diagramas) del Caso 12 se pidió la solución, las capturas de las pruebas con base de datos. 

**Sugerencia y verificación:** la IA propuso bloquear la fila del equipo para que dos operaciones sobre la misma máquina no se crucen. Se verificó con la prueba P08: una sesión confirma y la otra recibe 409.

Así como test automatizado para la Identificación de problemas y corrección 


