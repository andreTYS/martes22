# Secuencia CU03: programar parada (ajustado)

```mermaid
sequenceDiagram
  participant N as Navegador
  participant C as Controlador
  participant S as ServicioParada
  participant R as RepositorioPDO
  participant M as MySQL
  N->>C: POST /parada/confirmar (csrf, clave, versión)
  C->>S: confirmar(cuenta, parada, versión, clave)
  S->>R: parada(id)
  R->>M: SELECT sede y autor
  break rol, sede o autor sin permiso
    S-->>N: 403, sin cambios
  end
  S->>R: transaccion()
  R->>M: BEGIN (READ COMMITTED)
  R->>M: SELECT equipo FOR UPDATE (aquí espera la segunda petición)
  R->>M: SELECT parada FOR UPDATE
  S->>R: cuenta(id) y buscarClave(clave)
  break misma clave, cuenta y huella
    R->>M: COMMIT sin escrituras
    C-->>N: 303 al comprobante original
  end
  break clave con otro contenido, versión antigua o estado distinto de en_revision
    R->>M: ROLLBACK
    C-->>N: 409
  end
  S->>R: hayCruceConParada() y bloquearOrdenesCruzadas()
  R->>M: SELECT ... FOR UPDATE
  break cruza otra parada, o preventiva que cruza producción
    R->>M: ROLLBACK
    C-->>N: 409
  end
  alt agenda libre
    S->>R: guardar(sin afectaciones)
    R->>M: INSERT movimiento, UPDATE parada
  else reprogramar órdenes
    S->>R: guardar(afectaciones)
    R->>M: INSERT movimiento y afectaciones, UPDATE órdenes y parada
  end
  R->>M: INSERT historial y confirmación (clave)
  alt falla de escritura
    R->>M: ROLLBACK
    C-->>N: 500, sin cambios
  else éxito
    R->>M: COMMIT
    C-->>N: 303 /resultado?clave=...
  end
```
