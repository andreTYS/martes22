# Clases (ajustado)

`Confirmacion`, `Afectacion` y `OrdenTrabajo` se guardan como tablas (ver `sql/01_esquema.sql`); el repositorio
las maneja sin clases PHP propias. Se añaden `Intervalo` y `Reloj`.

```mermaid
classDiagram
  class Controlador {
    +atender(metodo, ruta)
    -enviar()
    -confirmar()
    -devolver()
    -verResultado()
  }
  class ServicioParada {
    +validarAlcance(cuenta, parada, roles)
    +enviar()
    +confirmar()
    +devolver()
    -resolverRama(parada)
  }
  class Repositorio {
    <<interface>>
    +transaccion(operacion)
    +bloquearEquipo(id)
    +bloquear(id)
    +buscarClave(clave)
    +guardar(resultado)
  }
  class RepositorioPDO {
    -conexion PDO
    +expediente(id)
    +resumen(sede, desde, hasta)
  }
  class Cuenta {
    +int id
    +Rol rol
    +int sedeId
  }
  class Parada {
    +int id
    +int equipoId
    +int sedeId
    +int autorId
    +int version
    +Estado estado
    +string tipo
    +Intervalo intervalo
    +string motivo
  }
  class Intervalo {
    +minutos() int
    +minutosDeCruce(otro) int
    +errorDeDuracion() string
  }
  class Confirmacion {
    +string clave UNIQUE
    +string huella
    +int cuentaId
    +string accion
    +int paradaId
    +int version
    +int resultadoId
  }
  class Afectacion {
    +int paradaId
    +int ordenId
    +int minutos
  }
  class OrdenTrabajo {
    +int id
    +int equipoId
    +fechaHora inicio
    +fechaHora fin
    +Estado estado
  }
  class Reporte {
    <<abstract>>
    +filtrar(sede, desde, hasta)
    +totales(filas)
    +renderizar(filas)*
  }
  Controlador ..> ServicioParada
  Controlador ..> Reporte
  ServicioParada ..> Repositorio
  ServicioParada ..> Parada
  Repositorio <|.. RepositorioPDO
  Parada *-- Intervalo
  Cuenta "1" --> "0..*" Parada : autor
  Cuenta "1" --> "0..*" Confirmacion
  Parada "1" --> "0..*" Confirmacion : una por acción y versión
  Parada "1" --> "0..*" Afectacion
  OrdenTrabajo "1" --> "0..*" Afectacion
  Reporte <|-- ReporteHTML
  Reporte <|-- ReporteCSV
```
