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
