# Comparar valor banco - egreso nómina neto

Esta guía describe la pantalla **Comparar valor banco - egreso nómina neto**
(`/contabilidad/herramientas/estado-comprobantes/comparar-banco-egreso-nomina`),
que reemplaza a `cont-comparabancoegresonomina.php`. Es la hermana de
**Comparar valor banco - egreso neto** (ver `comparar-banco-egreso.md`) y
sigue el mismo camino.

La regla de esta migración fue **no cambiar el resultado**. El cálculo nuevo
usa las mismas consultas que la página legacy, errores incluidos. Los errores
quedan listados abajo para decidir con contabilidad cuáles corregir, y cada
uno tiene su propio test, así que corregirlo es un cambio deliberado.

## Qué hace

Lista los egresos de nómina (`tesoegresosnomina`) con fecha en el periodo y,
para cada uno, compara la **suma de sus líneas de detalle**
(`tesoegresosnomina_det.valor`) con la **suma de los créditos a bancos**
(cuentas que empiezan por 11) de su comprobante contable tipo 17.

Cada fila muestra el id del egreso, la fecha, el medio de pago (CSF o SSF,
como lo guarda el egreso), el concepto, el valor de tesorería, el de
contabilidad y la diferencia, con el formato de la página legacy
(`$1.234,00`: los valores van redondeados a pesos). La tabla pinta las filas
de 200 en 200 a medida que se baja. No hay totales en pantalla, como en la
página legacy.

**Convenciones** (la página legacy no tenía leyenda; la nueva la pone a la
derecha del título de la tabla). Color de la fila; si aplican varios, gana el
último:

1. **Diferencias:** los dos valores, redondeados a pesos, no son iguales y el
   egreso no está reversado.
2. **Estado distinto:** el estado del egreso no es el de su comprobante: `S`
   con el comprobante no activo, `N` con el comprobante activo, y todo egreso
   reversado (`R`).
3. **SSF:** el egreso es sin situación de fondos (`medio_pago = 'SSF'`).

Además, una insignia roja **Reversado** junto al id del egreso marca las filas
que la página legacy escribía en rojo: el egreso está reversado y su
comprobante no está activo. La leyenda la muestra al final, con la misma
insignia.

**Filtros:** fecha inicial y final, por defecto el 1 de enero del año actual y
hoy, como la página legacy. Se pueden ocultar con la pestaña de la línea que
los separa de la tabla.

**Doble clic** sobre una fila: abre el comprobante en otra pestaña
(`/contabilidad/procesos/comprobantes/buscar/{categoría}/{tipo}/{consecutivo}`).

**Exportar Excel:** descarga el reporte de la última comparación con el
formato de los listados (`App\Spreadsheet\ListingSpreadsheet`): una fila por
egreso con las columnas de la pantalla, una columna **Estado** (Diferencias,
Estado distinto, SSF y, si aplica, Reversado) y los totales de los tres
valores. Antes de comparar avisa que se genere el reporte primero.

La URL queda con los filtros (`?fecha=&fecha2=`) y, abierta así, compara de
una vez.

## Las páginas legacy

| Página | Ahora |
|---|---|
| `cont-comparabancoegresonomina.php` | Redirige a la pantalla nueva. Solo se recibía a sí misma por POST. |
| Menú Comparación (`/contabilidad/herramientas/estado-comprobantes/comparacion`) | Su opción "Comparar valor banco - egreso nómina neto" apunta a la pantalla nueva, y el botón Atrás vuelve a él. |

El permiso es el de la opción de menú **Estado comprobantes** (`w` en
`cont-estadocomprobantes`), de la que cuelga la pantalla. La página legacy no
revisaba permisos.

## Cómo calcula

Lo calcula
`Modules\Contabilidad\ComparacionBancoEgresoNomina\ComparacionBancoEgresoNominaCalculator`,
con las consultas legacy:

- egresos de nómina con fecha entre las dos del filtro, de cualquier
  movimiento, unidos a su detalle y ordenados del último id al primero;
- tesorería: `SUM(valor)` de las líneas de detalle del egreso, de cualquier
  estado;
- contabilidad: `SUM(valcredito)` de las líneas tipo 17 con el número del
  egreso y cuenta que empieza por 11, unidas al encabezado por tipo y número;
- el comprobante se abre con la primera fila de `tipo_comprobante` cuyo código
  es 17 como número.

## Errores de la lógica legacy que se conservaron

1. **Un egreso sin líneas de detalle no sale.** El detalle se une con
   `INNER JOIN`.
2. **La suma de contabilidad no tiene `GROUP BY`.** Siempre devuelve una fila:
   sin líneas de banco la suma queda en cero y el estado del comprobante
   vacío, así que un egreso activo sale **Estado distinto** aunque el
   comprobante exista (por ejemplo, si no tiene línea de banco).
3. **Encabezados repetidos multiplican el valor.** Si el comprobante tiene dos
   encabezados con el mismo tipo y número, cada línea se cuenta dos veces. El
   estado leído es el del encabezado que la base une primero.
4. **Solo cuentan créditos.** Un débito a bancos en el comprobante no resta.
5. **Se compara en pesos.** Los dos valores se redondean a pesos antes de
   restarlos, así que diferencias de centavos no se marcan.
6. **Estado distinto y SSF tapan lo demás.** Un egreso SSF sale solo como SSF,
   y uno con estado distinto no muestra si además tiene diferencias.
7. **El fondo rojo nunca se veía.** La página legacy pintaba de rojo un egreso
   reversado con comprobante activo, pero la regla siguiente (estado distinto)
   siempre lo tapaba de morado. La pantalla nueva no tiene ese color.

## Qué cambió

Las filas, sus textos, sus montos, sus colores y el doble clic son los
mismos. Cambió lo siguiente:

- **Orden:** del último egreso al primero; la página legacy los listaba del
  primero al último.

- **Consultas:** son preparadas. La agrupación es por `T.id_egreso` (la clave
  del egreso) en vez de `TD.id_egreso`: por la unión son los mismos grupos, y
  así también corre con `ONLY_FULL_GROUP_BY`.
- **Fechas:** se validan (fechas reales aaaa-mm-dd); una fecha mal escrita da
  un aviso en vez de un reporte vacío.
- **Permiso:** se exige el de la opción Estado comprobantes.
- **Excel:** es nuevo. La página legacy no tenía exportación.
- **Textos:** se corrigió la ortografía ("Tesorería", "nómina"); la barra
  ":: Buscar .: Compara bancos - neto a pagar" y la de "Resultados Busqueda"
  quedan en un solo título de tabla, con el número de egresos. El concepto va en
  minúscula con mayúscula inicial, como las demás pantallas nuevas, y
  escapado (la página legacy lo escribía como HTML). La columna "Id Recaudo"
  se llama "Id egreso", que es lo que muestra.
- **Botones:** **Comparar** pasa a la fila de filtros. **Nuevo**, **Exportar
  Excel**, **Nueva ventana**, **Duplicar pantalla** y **Atrás** están en la
  barra. El enlace **Cerrar** (que llevaba a presupuesto) no pasa, como en
  las demás pantallas nuevas.
- **Colores:** los mismos estados, en tonos de la paleta de la interfaz
  (fondo pastel y franja a la izquierda) en vez de los fondos saturados de la
  página legacy (amarillo, `9F33FF` y `7DE8B3`), con su leyenda. El texto
  rojo de los reversados pasa a ser una insignia **Reversado** junto al id,
  que no compite con el color de fondo de la fila.
- **Recarga al cambiar el tamaño de la ventana:** la página legacy se
  recargaba para alinear sus dos tablas; la nueva usa una sola tabla.

## Cómo se comprobó

Los tests (`tests/Unit/Modules/Contabilidad/ComparacionBancoEgresoNomina/`) cubren
cada regla y cada error sobre una base desechable, y el Excel.

Además, se ejecutó la lógica de la página legacy, con sus consultas tal cual,
en el contenedor de la aplicación, y se comparó fila por fila con la clase
nueva en 174 casos (22.589 filas) sobre financiero, san_juan, cubarral
(alcaldía y servicios), aguas_castillo y santa_rosalia: todo el historial, y
el año, marzo y el 31 de diciembre de 2018 a 2026, más un rango invertido.
Dio **igual en todos los casos** (con el orden legacy, antes de invertirlo):
filas, orden, medio de pago, conceptos,
montos formateados, color, marca de reversado y doble clic. En esas bases salieron
filas sin marca, con diferencias, con estado distinto y SSF; ninguna tenía
egresos de nómina reversados, que quedan cubiertos por los tests.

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
  derecha del título: Diferencias en ámbar, Estado distinto en azul
  y SSF en verde; "Reversado" es una insignia roja junto al número;
- la tabla tiene una sola fila de encabezados, así que cada columna de valor
  dice de dónde es ("Valor tesorería", "Valor contabilidad").

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Cálculo | `modules/Contabilidad/ComparacionBancoEgresoNomina/`: `ComparacionBancoEgresoNominaCalculator`, `ComparacionBancoEgresoNominaEntry`, `ComparacionBancoEgresoNominaStatus` |
| Excel | `modules/Contabilidad/ComparacionBancoEgresoNomina/ComparacionBancoEgresoNominaSpreadsheet.php` |
| Filtros | `Modules\Contabilidad\ComprobanteReportRequest::dateRange()` y `Modules\Contabilidad\ComparacionBancoEgreso\ComparacionBancoEgresoCriteria` |
| Controlador | `app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/CompararBancoEgresoNominaController.php` |
| Ruta | `routes/contabilidad.php`: `contabilidad/herramientas/estado-comprobantes/comparar-banco-egreso-nomina` |
| Pantalla (stylebook) | `comparar_banco_egreso.js` (el mismo de Comparar banco - egreso), en `assets/js/Contabilidad/Herramientas/EstadoComprobantes/` |
| Partes comunes | `assets/js/Contabilidad/Herramientas/EstadoComprobantes/comun/informe.js` y `EstadoComprobantesScreen` (la página de cada controlador) |
| Tests | `tests/Unit/Modules/Contabilidad/ComparacionBancoEgresoNomina/` |
