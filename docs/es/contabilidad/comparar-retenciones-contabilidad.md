# Comparar retenciones - contabilidad (CxP y egreso)

Esta guía describe la pantalla **Comparar valor CxP contabilidad - CxP
tesorería (retenciones)** / **Comparar valor egreso contabilidad - egreso
tesorería (retenciones)**, en
`/contabilidad/herramientas/estado-comprobantes/comparar-retenciones`.

Reemplaza a dos páginas legacy que eran casi la misma:

| Página legacy | Modo | Ahora |
|---|---|---|
| `cont-comparacxp.php` | CxP (obligaciones, comprobante tipo 11) | Redirige a la pantalla nueva |
| `cont-comparaegresocxp.php` | Egreso (comprobante tipo 6) | Redirige a la pantalla nueva |

La regla de esta migración fue **no cambiar el resultado**: mismas filas, mismo
orden, mismos montos, mismas reglas de color y mismos errores. Cambió solo la
presentación. Los errores quedan listados abajo para decidir con contabilidad
cuáles corregir, y cada uno tiene su propio test, así que corregirlo es un
cambio deliberado.

## Qué modo se ve

Es una sola ruta. El modo lo decide el parámetro de tesorería "pagos por CxP"
(`tesoparametros.conta_pago = 1`, `Modules\Tesoreria\ParametrosContables::paysThroughPayables()`),
igual que lo leía el menú Comparación para escoger entre las dos páginas:

- **CxP** si la entidad paga por cuentas por pagar.
- **Egreso** si no.

El modo lo calcula el servidor en cada petición (no viaja en la URL). El menú
Comparación ya no escoge entre dos enlaces: tiene un solo enlace con el título
del modo vigente.

## Qué hace

Lista las órdenes de pago de tesorería (movimiento `201`) y compara su valor y
sus retenciones con lo que dejó su comprobante contable. Una fila por orden, **en
el orden en que la base devuelve las filas** (las consultas legacy no tenían
`ORDER BY`).

### Modo CxP (comprobante tipo 11)

Fuente: `tesoordenpago` con `tipo_mov = '201'` y `fecha` en el periodo.

| Columna | De dónde sale |
|---|---|
| Num. obligación | `id_orden` |
| Fecha | `fecha`, tal como está en la base (aaaa-mm-dd) |
| Concepto | `conceptorden` |
| Valor total, tesorería | Suma de `valor` de las líneas de la orden (`tesoordenpago_det`, movimiento `201`, `valor > 0`); cero si no tiene |
| Valor total, contabilidad | Por cada cuenta `cuenta_deb` distinta de `tesoordenpago_cuenta` de la orden, la suma de `valdebito` del comprobante tipo 11 de ese número en esa cuenta; se suman |
| Retenciones, tesorería | `valorretenciones` de la orden |
| Retenciones, contabilidad | Por cada cuenta `cuenta_cred` distinta de la orden, la suma de **`valdebito`** (sí, el débito) del comprobante tipo 11 en esa cuenta; se suman |

### Modo egreso (comprobante tipo 6)

Fuente: `tesoordenpago` (movimiento `201`) unida a `tesoegresos` por `id_orden`;
el periodo es el de la **fecha del egreso**. Una fila por egreso.

| Columna | De dónde sale |
|---|---|
| Num. egreso | `id_egreso` |
| Fecha | Fecha del egreso, tal como está en la base |
| Medio de pago | `CSF` si `medio_pago` de la orden es 1, `SSF` si no |
| Concepto | Concepto del egreso |
| Valor total, tesorería | Igual que en CxP (líneas de la orden) |
| Valor total, contabilidad | Por cada cuenta `cuenta_cred` distinta de la orden, la suma de `valdebito` del comprobante tipo 6 **del número del egreso** en esa cuenta; se suman |
| Retenciones, tesorería | `valorretenciones` de la orden |
| Retenciones, contabilidad | `valortotal` del egreso menos la suma de `valcredito` del comprobante tipo 6 del egreso en las cuentas que empiezan por `1110`, redondeado a centavos |

Los montos se muestran redondeados al peso (`$1.234,00`), como las páginas
legacy. Las filas muestran además una columna **Estado** con el nombre del
color de la fila.

### Convenciones (colores)

La página legacy tenía una leyenda con cuatro colores, dos de los cuales
ninguna fila podía tomar. La nueva muestra solo los que cada modo produce:

| Modo | Color | Cuándo |
|---|---|---|
| CxP | **Reversado** (naranja) | El estado de la orden es `R` |
| CxP | **Diferencias** (amarillo) | No es reversada y el valor total de tesorería no es el de contabilidad, o las retenciones de tesorería no son las de contabilidad (comparación sin redondear) |
| Egreso | **Diferencias** (amarillo) | Los totales o las retenciones difieren (redondeados a centavos) y el medio de pago de la orden es 1 |
| Egreso | **SSF** (verde azulado) | Los totales o las retenciones difieren (redondeados a centavos) y el medio de pago no es 1 |

Sin color: las filas que coinciden.

**Filtros:** fecha inicial y final, por defecto el 1 de enero del año actual y
hoy, como la página legacy. Se pueden ocultar con la pestaña de la línea que
los separa de la tabla. Un periodo invertido (inicial mayor que final) no da
filas, como en la página legacy (no se avisa). En el cálculo, si no se pasan
fechas no se filtra por periodo.

**Doble clic** sobre una fila: abre el comprobante en otra pestaña
(`/contabilidad/procesos/comprobantes/buscar/{categoría}/{tipo}/{número}`): en
CxP el comprobante tipo 11 con el número de la obligación y en egreso el tipo 6
con el número del egreso. La categoría y el código salen de `tipo_comprobante`,
como en la página legacy (que en el modo egreso abría
`cont-buscacomprobantes.php`; ahora abre la pantalla nueva de comprobantes con
los mismos parámetros). Si el tipo no existe, la fila no abre nada.

**Exportar Excel:** descarga el reporte de la última comparación con el formato
de los listados (`App\Spreadsheet\ListingSpreadsheet`): una fila por documento
con las columnas de la pantalla (mismos valores, al peso), una columna
**Estado** (Diferencias, Reversado o SSF) y los totales de las cuatro columnas
de montos (suma de los valores mostrados). Antes de comparar avisa que se
genere el reporte primero. La URL queda con los filtros (`?fecha=&fecha2=`) y,
abierta así, compara de una vez.

## Las páginas legacy

`cont-comparacxp.php` y `cont-comparaegresocxp.php` redirigen a la pantalla
nueva y quedan marcadas `RETIRED`; su código se conserva como registro. Eran
independientes: se recibían a sí mismas por POST y solo las enlazaba el menú
Comparación.

El permiso es el de la opción de menú **Estado comprobantes** (`w` en
`cont-estadocomprobantes`). Las páginas legacy no revisaban permisos.

## Errores de la lógica legacy que se conservaron

1. **Las retenciones de contabilidad en CxP suman el débito**, no el crédito,
   de las cuentas `cuenta_cred`.
2. **En egreso, nunca hay filas "Reversado".** La página compara el **id de la
   orden** (no su estado) con `R`, y un id numérico nunca es `R`. Una orden con
   estado `R` se pinta según sus montos. El color y la leyenda "Anulado" de la
   página legacy tampoco los tomaba ninguna fila.
3. **En CxP los montos se comparan tal cual, sin redondear:** una diferencia de
   centavos ya es "Diferencias" (aunque la pantalla muestre el mismo valor al
   peso). En egreso se redondea a centavos.
4. **El valor de contabilidad en egreso usa la fecha del egreso** para el
   periodo, mientras que en CxP el periodo es la fecha de la orden.
5. **Cuentas repetidas:** cada cuenta distinta de `tesoordenpago_cuenta` se
   cuenta una vez, aunque aparezca en varias líneas de la orden.
6. **Sin tipo de comprobante** (11 o 6) en `tipo_comprobante`, la fila no abre
   nada al hacer doble clic (la página legacy fallaba con un script roto).
7. **Sin orden de filas:** se conserva el orden de la consulta, sin `ORDER BY`.
8. **Consulta por orden:** por cada orden se hacen varias consultas (líneas,
   cuentas, sumas), como en la página legacy; en periodos largos de entidades
   grandes tarda.
9. **Estado de la orden y medio de pago de la orden** se comparan de forma
   laxa, como en PHP legacy (`medio_pago != 1`).

## Qué cambió

- **Una sola pantalla** con los dos modos en vez de dos páginas, con la ruta
  `comparar-retenciones` y el enlace único del menú.
- **Consultas preparadas**, con las fechas como parámetros.
- **Fechas:** `type="date"` (aaaa-mm-dd), validadas, en vez del calendario
  legacy `aaaa/mm/dd`. Los campos legacy eran de solo lectura; los nuevos se
  pueden escribir.
- **Permiso:** se exige el de la opción Estado comprobantes.
- **Excel:** es nuevo (el botón de las páginas legacy estaba comentado).
- **Formato de valores:** el mismo (`$1.234,00`, coma decimal).
- **Textos:** el título de la tabla es el del menú y lleva el número de
  documentos; el concepto va en minúscula con mayúscula inicial y escapado; el
  encabezado agrupa "Valor total" y "Retenciones" sobre Tesorería y
  Contabilidad.
- **Botones:** **Comparar** pasa a la fila de filtros. **Nuevo**, **Exportar
  Excel**, **Nueva ventana**, **Duplicar pantalla** y **Atrás** están en la
  barra. El enlace **Cerrar** no pasa, como en las demás pantallas nuevas.
- **Colores:** los mismos estados, en tonos de la paleta de la interfaz (fondo
  pastel y franja a la izquierda) en vez de los fondos saturados legacy, con su
  leyenda. Las filas sin color ya no alternan verde y gris.
- **Doble clic en egreso:** abre la pantalla nueva de comprobantes en vez de
  `cont-buscacomprobantes.php`.

## Cómo se comprobó

Los tests (`tests/Unit/Modules/Contabilidad/ComparacionRetenciones/`) cubren cada regla,
cada error y cada modo sobre una base desechable, y el Excel.

Además, se ejecutó el código de las dos páginas legacy tal cual (copiado a una
función, consultas incluidas) y se comparó fila por fila con la clase nueva
sobre las seis bases locales (financiero, san_juan_alcal, cubarral_alcal,
cubarral_servicios, aguas_castillo y santa_rosalia_alcal), **forzando los dos
modos** con quince periodos cada uno (todo el historial, 2026, marzo de 2025,
2024, el 31 de diciembre de cada año de 2018 a 2026, un rango invertido y sin
fechas): 180 casos (30 por base) y 120.121 filas, todas iguales. Se compararon el número, la
fecha, el concepto, el medio de pago, los cuatro montos mostrados, los cuatro
montos sin redondear, el color de la fila y el tipo y la categoría del doble
clic, con comparación estricta; todo igual.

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
- las filas se marcan con los tonos de la librería, y la leyenda va a la
  derecha del título: Diferencias en ámbar, Reversado en azul y SSF en
  verde;
- la tabla tiene una sola fila de encabezados: "Valor tesorería", "Valor
  contabilidad", "Retenciones tesorería" y "Retenciones contabilidad";
- un tipo que no está en el catálogo avisa al hacer doble clic que no se puede
  abrir, en vez de no hacer nada.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Cálculo | `modules/Contabilidad/ComparacionRetenciones/`: `ComparacionRetencionesCalculator`, `ComparacionRetencionesEntry`, `ComparacionRetencionesMode`, `ComparacionRetencionesStatus`, `ComparacionRetencionesCriteria` |
| Excel | `modules/Contabilidad/ComparacionRetenciones/ComparacionRetencionesSpreadsheet.php` |
| Modo | `Modules\Tesoreria\ParametrosContables::paysThroughPayables()` |
| Filtros | `Modules\Contabilidad\ComprobanteReportRequest::dateRange()` y `ComparacionRetencionesCriteria` |
| Controlador | `app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/CompararRetencionesContabilidadController.php` |
| Ruta | `routes/contabilidad.php`: `comparar-retenciones` |
| Pantalla (stylebook) | `comparar_retenciones_contabilidad.js`, en `assets/js/Contabilidad/Herramientas/EstadoComprobantes/` |
| Partes comunes | `assets/js/Contabilidad/Herramientas/EstadoComprobantes/comun/informe.js` y `EstadoComprobantesScreen` (la página de cada controlador) |
| Tests | `tests/Unit/Modules/Contabilidad/ComparacionRetenciones/` |
