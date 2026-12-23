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

**En qué se usó:** se usó IA (Claude) para la generación del código (PHP y SQL), las pruebas y la documentación.

**Cómo se usó:** a partir del enunciado del Caso 12 se pidió la solución, las capturas de las pruebas con base de datos y la explicación del funcionamiento.

**Sugerencia y verificación:** la IA propuso bloquear la fila del equipo para que dos operaciones sobre la misma máquina no se crucen. Se verificó con la prueba P08: una sesión confirma y la otra recibe 409.
