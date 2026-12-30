# Trazabilidad de almacén (documentos radicados stock de almacén y entradas almacén)

Esta guía describe las dos pantallas del menú **Trazabilidad** de Estado
comprobantes, que comparten filtros, vista y controlador, bajo
`/contabilidad/herramientas/estado-comprobantes/`:

| Pantalla | Ruta | Reemplaza a |
|---|---|---|
| **Trazabilidad documentos radicados stock de almacén** | `trazabilidad-radicados` | `cont-trazabilidadRadicados.php` |
| **Trazabilidad entradas almacén** | `trazabilidad-entradas-almacen` | `cont-trazabilidadEntradasAlmacen.php` |

Las dos páginas legacy usaban el mismo endpoint
(`vue/cont-trazabilidadRadicados.php`, acciones `informeTrazabilidad` y
`buscarEntradas`) y el mismo script (`vue/cont-trazabilidadRadicados.js`).

La regla de esta migración fue **no cambiar el resultado**. El cálculo nuevo
usa las mismas consultas que el endpoint legacy, errores incluidos. Los
errores quedan listados abajo para decidir con contabilidad cuáles corregir, y
cada uno tiene su propio test, así que corregirlo es un cambio deliberado.

## Qué hace

### Trazabilidad documentos radicados stock de almacén

Lista los radicados de destino de compra (`ccpetdc`) activos con fecha en el
periodo que tienen rubros de **stock de almacén** (destino de compra `01`), y
para cada uno sigue su RP hasta tesorería y almacén:

| Bloque | Columnas |
|---|---|
| Destino compra | Radicado, Fecha, RP, Valor RP (suma de los rubros de stock) |
| Orden de pago | Código, Fecha, Valor de cada orden de pago del RP, y su total |
| Almacén | Entrada, Fecha, Valor de cada entrada de almacén del RP, y su total |

Las órdenes y las entradas van lado a lado debajo del radicado, una por fila,
y cierran con una fila **Total** con los dos totales (la página legacy las
apilaba dentro de cada celda y ponía el total como un renglón más de la
lista).

### Trazabilidad entradas almacén

Lista las entradas de almacén (`almginventario`, movimiento 1) con fecha en
el periodo y, para cada una, los rubros de los radicados de su RP:

| Bloque | Columnas |
|---|---|
| Almacén | Entrada, Tipo entrada (`tiporeg`), Fecha, RP, Valor entrada (suma de sus líneas) |
| Destino compra | Radicado, Cuenta, Destino compra (nombre) de cada rubro |

Los rubros van debajo de la entrada, uno por fila.

### Común a las dos

**Filtros:** fecha inicial y final, por defecto el 1 de enero del año actual y
hoy, como las páginas legacy. Se pueden ocultar con la pestaña de la línea que
los separa de la tabla.

**Doble clic** sobre el número de un radicado: lo abre en su pantalla
(`/contabilidad/procesos/radicar-destino/ver/{id}`) en otra pestaña.

**Exportar Excel:** descarga el reporte del último Generar con el formato de
los listados (`App\Spreadsheet\ListingSpreadsheet`), con la misma distribución
de la pantalla: en radicados, las filas **TOTAL** de órdenes y entradas como
subtotales y al pie el total del valor RP; en entradas, al pie el total del
valor de las entradas. Antes de buscar avisa que se genere el reporte primero.

La URL queda con los filtros (`?fecha=&fecha2=`) y, abierta así, busca de una
vez.

## Las páginas legacy

| Página | Ahora |
|---|---|
| `cont-trazabilidadRadicados.php`, `cont-trazabilidadEntradasAlmacen.php` | Redirigen a su pantalla nueva. Solo las enlazaba el menú legacy de Trazabilidad, que ya redirige al nuevo. |
| `vue/cont-trazabilidadRadicados.php` y `.js` | Ya nadie los llama; quedan marcados `RETIRED` como registro. |
| Menú Trazabilidad (`/contabilidad/herramientas/estado-comprobantes/trazabilidad`) | Sus dos opciones apuntan a las pantallas nuevas, y el botón Atrás vuelve a él. |

El permiso es el de la opción de menú **Estado comprobantes** (`w` en
`cont-estadocomprobantes`), de la que cuelgan las pantallas. Las páginas legacy
no revisaban permisos.

## Cómo calcula

**Radicados** (`TrazaRadicadoCalculator`):

1. `ccpetdc` con `estado = 'S'` y fecha en el periodo, por `id`.
2. Por cada uno, `SUM(valor)` e `idrp` de `ccpetdc_detalle` con
   `consvigencia` = id del radicado y `destino_compra = '01'`. Sin rubros de
   stock, el radicado no sale.
3. Por cada RP: las órdenes de `tesoordenpago` con `id_rp` = RP y fecha en el
   periodo, por fecha; y las entradas de `almginventario` con `codmov` = RP,
   `vigenciadoc` = año de la fecha inicial, `tipomov = 1` y `tiporeg` de `01`
   a `06`, por `consec`. Los totales se suman en ese orden.

**Entradas** (`TrazaEntradaAlmacenCalculator`):

1. `almginventario` con `tipomov = 1` y fecha en el periodo, por `consec`.
2. Por cada una, `solicitud` (el RP) y `SUM(valortotal)` de
   `almginventario_det` con `codigo` = consec de la entrada, `tipomov = 1` y su
   `tiporeg`. Sin líneas, el valor es cero y no hay RP.
3. Por cada RP: los radicados de `ccpetdc` con `consvigencia` = RP y fecha en
   el periodo; de cada uno, todos sus rubros de `ccpetdc_detalle`
   (`consvigencia` = id del radicado) con el nombre de su destino de compra en
   `almdestinocompra`.

En las dos, después de las entradas de `almginventario` van las compras del
[inventario permanente](../almacen/inventario.md) (`EntradasPorRp`), sin las
reversadas: en radicados, las del RP y la vigencia; en entradas, las del periodo,
como tipo `01`. Su numeración es propia, así que puede repetir la de una de antes;
cada una lista solo los rubros de su RP.

## Errores de la lógica legacy que se conservaron

1. **Radicados con el mismo RP repiten las órdenes y entradas.** El RP no
   lleva vigencia, así que el RP 5 de 2023 y el RP 5 de 2024 son el mismo
   para el reporte: cada radicado de ese RP muestra sus órdenes y entradas (y
   sus totales) una vez por cada radicado del reporte con ese RP. Con todo el
   historial de financiero pasa en 359 de 497 radicados.
2. **Las órdenes de pago no se filtran por estado ni por vigencia**: salen
   también las anuladas y las de un RP con el mismo número de otro año.
3. **Las entradas de almacén de un radicado no se filtran por fecha ni por
   estado**, y su año (`vigenciadoc`) es el de la fecha inicial del filtro
   aunque el periodo abarque varios años.
4. **`codmov` se compara como número** con el RP (`'0010'` es el RP 10).
5. **En entradas, los radicados y sus rubros no se filtran por estado** y se
   listan todos los destinos de compra, no solo stock.
6. **En entradas, los rubros se asocian por número de entrada**: dos entradas
   con el mismo `consec` y distinto tipo muestran cada una los rubros de las
   dos (pasa en santa_rosalia).
7. **El valor de la entrada y su RP** salen de una consulta agregada sin
   `GROUP BY`: el RP es el de una de sus líneas, la que devuelva la base.

## Qué cambió

Las filas, sus valores, sus totales y su orden son los mismos. Cambió lo
siguiente:

- **Distribución:** las órdenes y entradas (o los rubros) van en filas propias
  debajo del radicado (o la entrada), alineadas por columna, en vez de tablas
  anidadas dentro de cada celda. El total de órdenes y entradas es una fila
  **Total** en negrilla.
- **Consultas:** son preparadas, con las fechas y los números como
  parámetros.
- **Fechas:** se piden con selector de fecha y se validan (fechas reales
  aaaa-mm-dd); una fecha inicial mayor que la final da el aviso "La Fecha
  Inicial no puede ser mayor a la Fecha Final" en vez de una lista vacía.
- **Permiso:** se exige el de la opción Estado comprobantes.
- **Excel:** es nuevo; las páginas legacy no tenían exportación.
- **Formato:** valores `$1.234,56` (coma decimal) en vez de `1,234.56`, y
  fechas dd/mm/aaaa en vez de aaaa-mm-dd, como las demás pantallas nuevas.
- **Textos:** se corrigió la ortografía ("Almacén", "Código") y los títulos de
  columna ("Registro" pasa a **RP**, "Codigo Radicado" a **Radicado**). El
  título de la tabla es el del menú y lleva el número de filas del reporte.
- **Doble clic** sobre un radicado: es nuevo.
- **Botones:** **Buscar** pasa a la fila de filtros. **Nuevo**, **Exportar
  Excel**, **Nueva ventana**, **Duplicar pantalla** y **Atrás** están en la
  barra. El enlace **Cerrar** no pasa, como en las demás pantallas nuevas.

## Cómo se comprobó

Los tests (`tests/Unit/Modules/Contabilidad/TrazabilidadAlmacen/`) cubren cada regla y
cada error sobre una base desechable, y los dos Excel.

Además, se ejecutó la lógica del endpoint legacy tal cual (las dos acciones,
con el filtrado que hacía la vista por RP y por número de entrada) y se
comparó fila por fila con las clases nuevas sobre financiero, san_juan,
cubarral (alcaldía y servicios), aguas_castillo y santa_rosalia, con 38 rangos
de fechas (todo el historial; el año, marzo y el 31 de diciembre de 2018 a
2026; de junio de cada año a 2026, y un rango invertido): 456 casos y 4.939
filas, todas iguales en radicado o entrada, fechas, RP, valores, órdenes,
entradas, rubros, totales y repeticiones.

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
- el radicado se abre con un clic en su número, que es un enlace;
- las demás líneas de un documento van debajo de la primera, más pequeñas;
- la tabla tiene una sola fila de encabezados, así que las columnas dicen a qué
  bloque pertenecen ("Fecha orden", "Valor entrada").

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Cálculo | `modules/Contabilidad/TrazabilidadAlmacen/`: `TrazaRadicadoCalculator`, `TrazaRadicado`, `DocumentoTrazado`, `TrazaEntradaAlmacenCalculator`, `TrazaEntradaAlmacen`, `DestinoEntradaAlmacen`, `TrazaFormat` |
| Reportes y filtros | `TrazabilidadAlmacenReport` (las dos pantallas), `TrazabilidadAlmacenCriteria` y `Modules\Contabilidad\ComprobanteReportRequest::dateRange()` |
| Excel | `TrazaRadicadoSpreadsheet` y `TrazaEntradaAlmacenSpreadsheet` |
| Controlador | `app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/TrazabilidadAlmacenController.php` (una acción por pantalla; `getReporte` y `exportar` reciben `reporte`) |
| Rutas | `routes/contabilidad.php`: `trazabilidad-radicados` y `trazabilidad-entradas-almacen` |
| Pantalla (stylebook) | `trazabilidad_almacen.js`, en `assets/js/Contabilidad/Herramientas/EstadoComprobantes/` |
| Partes comunes | `assets/js/Contabilidad/Herramientas/EstadoComprobantes/comun/informe.js` y `EstadoComprobantesScreen` (la página de cada controlador) |
| Tests | `tests/Unit/Modules/Contabilidad/TrazabilidadAlmacen/` |
