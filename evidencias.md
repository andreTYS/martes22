# Evidencias de pruebas

Generado por `pruebas/ejecutar.php` el 2026-12-23 00:46 UTC · commit del código probado: `8c9d81b` · MySQL 8.0.46-0ubuntu0.24.04.6 · PHP 8.3.6.

Reloj fijado en `2026-12-22 07:30`. Contraseña de las cuentas de prueba: `Taller2026`.

## P01 · Correctiva que cruza producción

- **Cuenta:** plan_centro
- **Datos:** Expediente 10, correctiva 09:10-10:00
- **Pasos:** Iniciar sesión, abrir /parada?id=10 y pulsar "Programar parada".
- **Commit:** `8c9d81b`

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
- **Commit:** `8c9d81b`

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
- **Commit:** `8c9d81b`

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
- **Commit:** `8c9d81b`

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
- **Commit:** `8c9d81b`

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
- **Commit:** `8c9d81b`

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
- **Commit:** `8c9d81b`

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
- **Commit:** `8c9d81b`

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
- **Commit:** `8c9d81b`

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
- **Commit:** `8c9d81b`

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
- **Commit:** `8c9d81b`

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
- **Commit:** `8c9d81b`

| Comprobación | Esperado | Real | OK |
|---|---|---|---|
| 14 min | 422 | 422 | ✅ |
| 15 min | 303 | 303 | ✅ |
| 180 min | 303 | 303 | ✅ |
| 181 min | 422 | 422 | ✅ |
| Equipo de otra sede | 403 | 403 | ✅ |
| POST sin token CSRF | 403 | 403 | ✅ |
| GET sobre una ruta de modificación | 405 | 405 | ✅ |

## Reproducción desde el navegador (P01)

Con la base restaurada (`sql/restaurar.sh correctiva_0910`):

1. `plan_centro` abre el expediente 10 (versión 1, en revisión).
2. Pulsa «Programar parada» y recibe el comprobante.
3. `aud_centro` consulta el resumen del 22/12/2026: 2 órdenes, 50 minutos.
4. `plan_sur` abre `/parada?id=10`: 403.

![Expediente](pruebas/capturas/1_expediente_en_revision.png)
![Comprobante](pruebas/capturas/2_comprobante_P01.png)
![Resumen](pruebas/capturas/3_resumen_auditoria.png)
![Acceso ajeno](pruebas/capturas/4_acceso_sur_403.png)

El recurso se bloquea en `RepositorioPDO::bloquearEquipo()` (`SELECT ... FOR UPDATE`). P08 lo comprueba: con esa
fila bloqueada por otra conexión, las dos peticiones quedan en espera.

## Uso de IA

El código, el SQL, las pruebas y la documentación se generaron con ayuda de un asistente de IA (Claude).

- **Sugerencia:** bloquear la fila del equipo antes que la de la parada, para serializar también expedientes
  distintos de la misma máquina.
- **Verificación:** P08 retiene ese bloqueo desde otra conexión, comprueba que ambas peticiones esperan y que,
  al liberarlo, una responde 303 y la otra 409.
- **Qué ajusté:** _(completar por el estudiante después de revisar y reproducir las pruebas)_
