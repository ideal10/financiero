# Radiografía de proyectos (Reportes)

Planeación > Reportes > Radiografía de proyectos: compara lo que cada proyecto tiene en Planeación
con su presupuesto y su ejecución, explica lo que no cuadra y lleva a la pantalla donde se arregla.
Solo consulta: no cambia ningún dato.

| Acción | Ruta | Permiso |
|---|---|---|
| Listado | `/planeacion/reportes/radiografia-proyecto/buscar` | `r` |
| Un proyecto | `/planeacion/reportes/radiografia-proyecto/ver/{bpin}?vigencia=AAAA` | `r` |
| Datos | `POST …/busqueda`, `…/datos`, `…/documentos` | `r` |
| Excel | `…/excel` (listado, con sus filtros) y `…/excel/{bpin}?vigencia=AAAA` | `r` |
| PDF | `…/pdf` (listado, con sus filtros) y `…/pdf/{bpin}?vigencia=AAAA` | `r` |

Es una opción nueva: hay que darle el permiso a cada rol.

## Listado

Un proyecto por fila, con el total de la vigencia: banco, presupuesto definitivo, diferencia,
certificado, CDP, pagado y disponible. Se filtra por vigencia, texto (BPIN, nombre, programa,
indicador o fuente), programa, fuente y estado. De programa y de fuente se pueden marcar varios, con
un buscador en la lista: sale el proyecto que tenga alguno de los marcados en cada una. No usa las fechas del Buscar estándar porque un
proyecto se mira por vigencia completa.

| Estado | Cuándo |
|---|---|
| Con problemas | Se certificó, se expidió CDP o se ejecutó de más, o el proyecto no está en el banco, está anulado o sin inscribir |
| Con diferencias | El banco y Presupuesto no tienen lo mismo, o hay CDP sin certificado |
| Cuadrado | Nada de lo anterior. Puede tener solicitudes por certificar |

## Un proyecto

- **Diagnóstico**: las cifras de lo proyectado a lo pagado, qué hay que revisar y cómo debería
  funcionar el proceso.
- **Recursos**: cada indicador, fuente y medio de pago, en el banco y en Presupuesto.
- **Modificaciones**: las de Planeación y las de Presupuesto, sin los actos anulados.
- **Solicitudes y certificados**: con su estado, y los certificados anulados que tuvieron.
- **Ejecución**: los CDP, RP, obligaciones, nóminas y egresos, con lo que es de este proyecto.
- **Planeación**: el banco, las inscripciones, las metas y las actividades.

Los enlaces solo salen si el usuario puede abrir esa pantalla.

El PDF de un proyecto trae todas esas secciones seguidas, menos cómo debería funcionar el proceso.
Es un reporte de consulta, no un documento de Firmas pdf: no lleva firmas.

## Reglas

- Se compara por BPIN, dependencia, indicador, fuente y medio de pago, **sin la meta**: Presupuesto
  casi nunca la tiene (la escribe en `0` o vacía).
- La ejecución es la del reporte de Presupuesto y solo la vigencia actual del gasto (1). Las reservas
  y las cuentas por pagar no se certifican y no salen.
- El disponible es el de la [solicitud](solicitud-proyecto.md#reglas).
- Entran los BPIN que solo están en Presupuesto. No entran los proyectos sin recursos ni solicitudes
  en la vigencia.
- Si un BPIN está dos veces en el banco valen los registros activos; si todos están anulados, el último.
- La diferencia total puede ser cero y haber recursos descuadrados que se compensan: la pantalla
  dice cuánto suma recurso por recurso.

## Qué detecta

| Qué pasa | Dónde se arregla |
|---|---|
| Tiene presupuesto y no está en el banco | Banco de proyectos o traslado en Presupuesto |
| Anulado o sin inscribir | Banco o Inscripción |
| La fuente del banco no es la de Presupuesto (mismo indicador y valor) | Banco o traslado en Presupuesto |
| El banco tiene más o menos que Presupuesto; si una modificación lo explica, dice cuál | Banco, o el acto de Presupuesto |
| Presupuesto no ha registrado una modificación de Planeación, o tiene otro valor | Modificación en Presupuesto o en Planeación |
| Se certificó más que el presupuesto | Modificación en Presupuesto, o los certificados |
| Los CDP superan el presupuesto | Modificación en Presupuesto |
| CDP sin certificado | Solo se explica: el disponible ya los descuenta |
| Más RP que CDP, obligaciones que RP o pagos que obligaciones | El documento, en Ejecución |
| Solicitud por certificar o vencida | Certificar o abrir la solicitud |

La causa más común es una modificación hecha solo en Presupuesto: el banco se actualiza con las de
Planeación, y las demás se escriben allí a mano.

## Código

- `modules/Planeacion/RadiografiaProyecto/`: `RadiografiaQuery` (reúne los datos), `Diagnostico`
  (qué no cuadra y por qué), `Enlace` (las pantallas y su permiso), `FichaQuery`,
  `DocumentosEjecucionQuery`, los dos Excel (`…Spreadsheet`) y los dos PDF (`RadiografiaPdf` y
  `RadiografiasPdf`).
- `app/Http/Controllers/Planeacion/Reportes/RadiografiaProyectoController.php`,
  `Vistas/Planeacion/Reportes/RadiografiaProyecto/` y
  `assets/js/Planeacion/Reportes/radiografia_proyecto_*.js`.

## Cómo se verificó

Con la base local de 2026 (37 proyectos): el disponible de cada uno es el de la solicitud, y sus
documentos suman lo mismo que los CDP, RP, obligaciones y pagos de la ejecución.
