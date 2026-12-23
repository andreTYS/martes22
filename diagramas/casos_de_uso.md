# Casos de uso (ajustado)

Ajustes respecto del enunciado: Auditoría también consulta el expediente de su sede (CU01), CU05 verifica permisos,
el técnico usa CU02 para reenviar lo devuelto y CU03/CU04 excluyen las solicitudes propias.

```mermaid
flowchart LR
  T([Técnico])
  P([Planificador])
  A([Auditoría])
  subgraph S[Sistema de gestión / Parada]
    CU01((CU01 Ver expediente))
    CU02((CU02 Enviar o reenviar solicitud))
    CU03((CU03 Programar parada))
    CU04((CU04 Devolver solicitud))
    CU05((CU05 Consultar resumen))
    CU06((CU06 Verificar permisos))
    CU07((CU07 Exportar CSV))
  end
  T --- CU01
  T --- CU02
  P --- CU01
  P --- CU03
  P --- CU04
  A --- CU01
  A --- CU05
  CU01 -. include .-> CU06
  CU02 -. include .-> CU06
  CU03 -. include .-> CU06
  CU04 -. include .-> CU06
  CU05 -. include .-> CU06
  CU07 -. extend .-> CU05
```
