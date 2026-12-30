# Comprobantes sin cuenta contable y anulados

Esta guía describe las pantallas **Comprobantes sin cuenta contable**
(`/contabilidad/herramientas/estado-comprobantes/comprobantes-sin-cuenta`) y
**Comprobantes anulados**
(`/contabilidad/herramientas/estado-comprobantes/comprobantes-anulados`), que
reemplazan a `cont-compsincuenta.php` y `cont-companulados.php`. Siguen el
mismo camino que las demás pantallas de Estado comprobantes (ver
`comprobantes-incompletos-completos.md`).

La regla de esta migración fue **no cambiar el resultado**. El cálculo nuevo
usa las mismas consultas que las páginas legacy, errores incluidos. Los
errores quedan listados abajo para decidir con contabilidad cuáles corregir, y
cada uno tiene su propio test. Las únicas correcciones son de columnas que la
página legacy llenaba con otro dato (ver "Qué cambió").

## Qué hacen

Las dos unen las líneas (`comprobante_det`) con su comprobante y muestran
**una fila por comprobante**, con **una** de sus líneas:

- **Sin cuenta contable**: comprobantes activos con alguna línea de cuenta
  vacía, `N/A` o `Sin Cuenta`. Muestra tipo, número, fecha, tercero, nombre
  del tercero, concepto del comprobante, débito y crédito de esa línea. No
  tiene totales.
- **Anulados**: comprobantes anulados, y comprobantes activos con alguna línea
  anulada. Muestra tipo, número, fecha, cuenta, nombre del tercero, detalle
  de la línea, débito y crédito de esa línea, y el total de las líneas
  mostradas.

**Filtros:** fecha inicial y final (por defecto el 1 de enero del año actual y
hoy) y tipo de comprobante (los activos, por nombre) o todos. Se pueden
ocultar con la pestaña de la línea que los separa de la tabla.

**Doble clic** sobre una fila: abre el comprobante en otra pestaña.
**Reflejar:** abre la página legacy que vuelve a reflejar el documento según
su tipo, con `?consecutivo={número}`. La URL queda con los filtros y, abierta
así, busca de una vez.

**Exportar Excel:** descarga un `.xlsx` en la paleta de la interfaz con la
entidad, el título, los filtros y **todas** las filas de la búsqueda (no solo
las que la tabla ya pintó), con las columnas de la tabla y los totales
(Anulados) o el conteo de comprobantes (Sin cuenta). Se recalcula en el
servidor con los filtros del último **Generar**; sin buscar, avisa.

## Las páginas legacy

| Página | Ahora |
|---|---|
| `cont-compsincuenta.php` | Redirige a la pantalla nueva. Solo se recibía a sí misma por POST. |
| `cont-companulados.php` | Redirige a la pantalla nueva. Solo se recibía a sí misma por POST. |
| Menú Estructura | Sus opciones "Comprobantes sin cuenta contable" y "Comprobantes anulados" apuntan a las pantallas nuevas, y el botón Atrás vuelve a él. |

El permiso es el de la opción de menú **Estado comprobantes** (`w` en
`cont-estadocomprobantes`). Las páginas legacy no revisaban permisos.

## Cómo calcula

Lo calcula `Modules\Contabilidad\InconsistenciasDetalle\InconsistenciasDetalleCalculator`
(`withoutAccount()` y `annulled()`), con las consultas legacy:

- `SELECT *` de las líneas unidas con su comprobante por tipo y número, con
  fecha del comprobante entre las dos del filtro;
- con tipo escogido, se compara con el tipo de la **línea**;
- agrupado por número y tipo, **sin funciones de agregado**: MariaDB devuelve,
  de cada comprobante, la primera línea que cumple la condición en el orden en
  que la lee, y deja las filas ordenadas por número y luego por tipo.

La consulta nueva sigue pidiendo todas las columnas, como la legacy, para que
MariaDB lea las filas igual y devuelva la misma línea. El nombre del tipo, y
la categoría y el código con que se abre el comprobante, salen de la primera
fila **activa** de `tipo_comprobante` con el mismo código. El nombre del
tercero se arma como lo hacía `buscatercero()`.

## Errores de la lógica legacy que se conservaron

1. **Una sola línea por comprobante, y no se sabe cuál.** Si el comprobante
   tiene varias líneas que cumplen, la fila muestra los datos (tercero,
   cuenta, montos) de la primera que lee MariaDB. Los totales de Anulados
   suman solo esas líneas.
2. **Con `ONLY_FULL_GROUP_BY` las consultas fallarían.** Hoy el servidor no lo
   usa (`sql_mode = NO_ENGINE_SUBSTITUTION`).
3. **Las filas salen por número y luego por tipo,** no por tipo.
4. **Sin cuenta no mira el estado de la línea:** una línea anulada sin cuenta
   cuenta.
5. **Anulados mezcla dos casos:** comprobantes anulados y comprobantes activos
   con alguna línea anulada.
6. **Un comprobante anulado sin líneas no sale** en Anulados, porque la
   consulta une con las líneas.
7. **Un tipo inactivo** sale con el nombre vacío y su doble clic no abre nada
   (en la página legacy daba un error de JavaScript).

## Qué cambió

Las filas, su orden, los montos y los totales son los mismos. Cambió lo
siguiente:

- **Fecha y concepto de Sin cuenta:** la página legacy, que leía las columnas
  por posición, mostraba en **Fecha** el número del comprobante y en
  **Concepto** un identificador interno (`id_comp`). Ahora muestran la fecha y
  el concepto del comprobante.
- **Fecha de Anulados:** la página legacy mostraba la cédula catastral de la
  línea (casi siempre vacía). Ahora muestra la fecha del comprobante.
- **Sin cuenta ya no busca al abrir:** espera a Buscar, como las demás
  pantallas (o busca de una vez si la URL trae los filtros).
- **Consultas preparadas**, fechas validadas, permiso exigido, textos
  escapados y en minúscula con mayúscula inicial, Reflejar solo en los tipos
  que tienen página y botones como en las demás pantallas nuevas.

## Cómo se comprobó

Los tests (`tests/Unit/Modules/Contabilidad/InconsistenciasDetalle/`) cubren cada regla y
cada error sobre una base desechable.

Además, se ejecutó la lógica de las páginas legacy, con sus consultas tal
cual, y se comparó fila por fila con la clase nueva en las seis bases
locales: cada año con comprobantes, sus trimestres segundo y cuarto y todo el
historial sin tipo, y cada año con cada tipo usado. Las columnas de fecha y
concepto se compararon con el dato corregido. Los resultados están en
"Resultado de la comparación".

## Resultado de la comparación

2.084 casos por pantalla en las seis bases, con cero diferencias:

| Pantalla | Filas legacy comparadas | Diferencias |
|---|---:|---:|
| Sin cuenta contable | 14 | 0 |
| Anulados (con la fila de total) | 19.724 | 0 |

Sin cuenta tiene pocas filas porque en las bases locales casi no hay líneas
sin cuenta; sus reglas están cubiertas además por los tests.

## Librería Ideal 10 (29 de diciembre de 2026)

La pantalla usa solo las piezas del [stylebook](../stylebook.md). No cambian
las filas, los valores, los permisos ni el Excel. Lo que se ve distinto, por
encima de lo que digan las secciones anteriores sobre textos, colores y botones:

- el botón **Exportar Excel** sale cuando ya hay un informe generado;
- las dos fechas van juntas en **Periodo**, y cada una limita a la otra;
- el botón de los filtros es **Generar**;
- los valores llevan el signo `$`, y los nombres y conceptos se muestran como
  están guardados, en mayúscula;
- lo que falta para generar se señala en cada campo;
- el tipo de comprobante se puede buscar en la lista;
- Reflejar es el botón de la última columna y abre en otra pestaña;
- un tipo que no está en el catálogo avisa al hacer doble clic que no se puede
  abrir, en vez de no hacer nada.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Cálculo | `modules/Contabilidad/InconsistenciasDetalle/`: `InconsistenciasDetalleCalculator`, `InconsistenciasDetalleEntry`, `InconsistenciasDetalleResult` |
| Excel | `modules/Contabilidad/EstadoComprobantes/`: `ComprobanteStatusReport`, `ComprobanteStatusSpreadsheet` |
| Controladores | `app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/ComprobantesSinCuentaController.php`, `ComprobantesAnuladosController.php` |
| Rutas | `routes/contabilidad.php`: `.../comprobantes-sin-cuenta` y `.../comprobantes-anulados` |
| Pantalla (stylebook) | `comprobantes_sin_cuenta.js`, `comprobantes_anulados.js`, en `assets/js/Contabilidad/Herramientas/EstadoComprobantes/` |
| Partes comunes | `assets/js/Contabilidad/Herramientas/EstadoComprobantes/comun/informe.js` y `EstadoComprobantesScreen` (la página de cada controlador) |
| Tests | `tests/Unit/Modules/Contabilidad/InconsistenciasDetalle/` |
