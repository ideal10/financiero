# Comparar ingresos - contabilidad (ingresos internos, recaudo por clasificar, por transferencias, otros recaudos, retenciones ICA y las dos liquidaciones)

Esta guía describe siete pantallas que comparten el mismo cálculo y la misma
vista, bajo `/contabilidad/herramientas/estado-comprobantes/`:

| Pantalla | Ruta | Reemplaza a |
|---|---|---|
| **Comparar ingresos internos - contabilidad** | `comparar-ingresos-internos` | `cont-comparacion-ingresosInternos-contabilidad.php` |
| **Comparar recaudo por clasificar - contabilidad** | `comparar-recaudo-por-clasificar` | `cont-comparacion-ingresosClasificar-contabilidad.php` |
| **Comparar recaudo por transferencias - contabilidad** | `comparar-recaudo-transferencias` | `cont-comparacion-ingresosTransferencias-contabilidad.php` |
| **Comparar otros recaudos - contabilidad** | `comparar-otros-recaudos` | `cont-comparacion-otrosRecaudos-contabilidad.php` |
| **Comparar retenciones ICA - contabilidad** | `comparar-retenciones-ica` | `cont-comparacion-retencionica-contabilidad.php` |
| **Comparar liquidación ingresos internos - contabilidad** | `comparar-liquidacion-ingresos-internos` | `cont-comparacion-liquidacionIngresosInternos.php` |
| **Comparar liquidación recaudo transferencia - contabilidad** | `comparar-liquidacion-recaudo-transferencia` | `cont-comparacion-liquidacionRecaudoTransferencia.php` |

Las siete páginas legacy eran copias unas de otras con otra tabla y otro tipo
de comprobante. Son hermanas de **Comparar tesorería - contabilidad** (ver
`comparar-tesoreria-contabilidad.md`) y de **Comparar recibos de caja -
contabilidad** (ver `comparar-recibos-caja-contabilidad.md`), y siguen el mismo
camino.

La regla de esta migración fue **no cambiar el resultado, ni siquiera donde la
lógica legacy está mal**. El cálculo nuevo usa las mismas consultas, redondeos,
exclusiones y reglas de color que las páginas legacy. Los errores quedan
listados abajo para decidir con contabilidad cuáles corregir, y cada uno tiene
su propio test, así que corregirlo es un cambio deliberado.

## Qué hace

Lista los documentos de ingreso con fecha en el periodo, del primero al último
id, y para cada uno compara su **valor** (la suma de sus líneas de detalle
activas, `estado = 'S'`; cero si no tiene) con el **valor banco** de su
comprobante contable, que se busca por tipo y por número del documento: el
débito menos el crédito de las líneas de cuentas que empiezan por `11` (en
otros recaudos y en las dos liquidaciones, las líneas con débito mayor a cero).
La diferencia es el valor
del ingreso menos el valor banco.

| Fuente | Tabla (filtro) | Detalle | Comprobante |
|---|---|---|---|
| Ingresos internos | `tesosinreciboscaja` (`estado = 'S'`) | `tesosinreciboscaja_det` (`id_recibos`) | tipo 25 |
| Recaudo por clasificar | `tesosinidentificar` (`estado = 'S'`) | `tesosinidentificar_det` (`id_recaudo`) | tipo 27 |
| Recaudo por transferencias | `tesorecaudotransferencia` (`estado = 'S'`) | `tesorecaudotransferencia_det` (`id_recaudo`) | tipo 14 |
| Otros recaudos | `tesorecaudos` (`estado != 'N'`) | `tesorecaudos_det` (`id_recaudo`) | tipo 2 |
| Retenciones ICA | `tesoindustriaretenciones_cab` (`estado = 'S'`, columna `id`) | `tesoindustriaretenciones_det` (`id_cab`) | tipo 43 |
| Liquidación ingresos internos | `tesosinrecaudos` (`estado != 'N'`) | `tesosinrecaudos_det` (`id_recaudo`) | tipo 26 |
| Liquidación recaudo transferencia | `tesorecaudotransferencialiquidar` (`estado != 'N'`) | `tesorecaudotransferencialiquidar_det` (`id_recaudo`) | tipo 28 |

Columnas: **Id recaudo**, **Fecha**, **Medio de pago** (solo en recaudo por
transferencias), **Concepto**, **Valor ingreso**, **Valor contabilidad** y
**Diferencia**, con el formato de las demás pantallas nuevas (`$1.234,00`). El
concepto es el del comprobante (sin comprobante, vacío), salvo en recaudo por
clasificar y por transferencias, que traen el suyo (las liquidaciones leen el
del comprobante). La tabla pinta las filas de
200 en 200 a medida que se baja. No hay totales en pantalla, como en las
páginas legacy.

**Convenciones** (las páginas legacy mostraban colores que ninguna fila de su
fuente podía tomar; la nueva muestra solo los de la fuente, a la derecha del
título de la tabla):

| Fuente | Convenciones | Regla |
|---|---|---|
| Ingresos internos y retenciones ICA | Diferencias | `round(diferencia, 2) != 0` |
| Recaudo por clasificar | Diferencias | la diferencia, sin redondear, es `<= -100` o `>= 100` |
| Recaudo por transferencias | Diferencias, SSF | Medio de pago **CSF** (`mediopago == 1`): Diferencias si la diferencia, sin redondear, es `<= -100` o `>= 100`. Si no, **SSF**, siempre, sea cual sea la diferencia |
| Otros recaudos y las dos liquidaciones | Diferencias, Sin causación contable | `round(diferencia, 2) != 0`: si el concepto del comprobante **empieza por** `ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE`, Sin causación contable; si no, Diferencias |

El resto de las filas no lleva color.

**Filtros:** fecha inicial y final, por defecto el 1 de enero del año actual y
hoy, como las páginas legacy. Se pueden ocultar con la pestaña de la línea que
los separa de la tabla.

**Doble clic** sobre una fila: abre el comprobante en otra pestaña
(`/contabilidad/procesos/comprobantes/buscar/{categoría}/{tipo}/{id}`), donde la
categoría es el `id_cat` del tipo en `tipo_comprobante`. Si el tipo no está en
el catálogo, la fila no abre nada.

**Exportar Excel:** descarga el reporte de la última comparación con el
formato de los listados (`App\Spreadsheet\ListingSpreadsheet`): una fila por
documento con las columnas de la pantalla, una columna **Estado**
(Diferencias, SSF o Sin causación contable) y los totales del valor del
ingreso, el valor contabilidad y la diferencia, tal como se imprimen en
pantalla. Antes de comparar avisa que se genere el reporte primero.

La URL queda con los filtros (`?fecha=&fecha2=`) y, abierta así, compara de
una vez.

## Las páginas legacy

| Página | Ahora |
|---|---|
| `cont-comparacion-ingresosInternos-contabilidad.php`, `cont-comparacion-ingresosClasificar-contabilidad.php`, `cont-comparacion-ingresosTransferencias-contabilidad.php`, `cont-comparacion-otrosRecaudos-contabilidad.php`, `cont-comparacion-retencionica-contabilidad.php`, `cont-comparacion-liquidacionIngresosInternos.php`, `cont-comparacion-liquidacionRecaudoTransferencia.php` | Redirigían a su pantalla nueva y se eliminaron el 2026-12-20, junto con el menú legacy `cont-estadoComprobantesComparacion.php`. |
| Menú Comparación (`/contabilidad/herramientas/estado-comprobantes/comparacion`) | Sus siete opciones apuntan a las pantallas nuevas, y el botón Atrás vuelve a él. |

El permiso es el de la opción de menú **Estado comprobantes** (`w` en
`cont-estadocomprobantes`), de la que cuelgan las pantallas. Las páginas legacy
no revisaban permisos.

## Cómo calcula

Lo calcula
`Modules\Contabilidad\ComparacionIngresos\ComparacionIngresosCalculator`, con
las consultas legacy, que son una para los documentos y, por cada uno, una
para el total del detalle, una para el concepto del comprobante (donde aplica)
y una para sus sumas. Los ids de tesorería son `FLOAT` y los del comprobante
`DOUBLE`: se comparan como números, como lo hacían las páginas legacy.

Lo que la pantalla imprime se redondea como lo hacían las páginas legacy:

- **Ingresos internos, otros recaudos, retenciones ICA y las dos
  liquidaciones:** el valor ingreso y la diferencia a centavos (`round(x, 2)`).
- **Recaudo por clasificar y por transferencias:** el valor ingreso y la
  diferencia a **pesos enteros** (`round(x)`).
- **Valor contabilidad:** nunca se redondea.

El estado de la fila se decide con la diferencia **antes** de redondearla.

## Errores de la lógica legacy que se conservaron

1. **Recaudo por clasificar y por transferencias redondean a pesos.** El valor
   ingreso y la diferencia se imprimen en pesos enteros mientras el valor
   contabilidad conserva los centavos; así, la columna Diferencia puede no ser
   igual a Valor ingreso menos Valor contabilidad en pantalla.
2. **El umbral de 100 pesos** de recaudo por clasificar y de las transferencias
   con fondos se compara con la diferencia sin redondear, en un sentido y en
   el otro; las demás fuentes marcan cualquier diferencia de un centavo o más.
3. **SSF siempre pinta,** aunque la diferencia sea cero: en recaudo por
   transferencias, todo lo que no es CSF (`mediopago` distinto de 1, incluido
   vacío) sale SSF. El medio de pago `1` se compara de forma laxa (`1`, `01` y
   `1.0` son CSF).
4. **Otros recaudos y las dos liquidaciones** incluyen todo estado distinto
   de `N` (por ejemplo `R`) y leen solo las líneas del comprobante con **débito
   mayor a cero** (no las de cuenta 11), restando el crédito de **esas mismas**
   líneas.
5. **«Sin causación contable»** (otros recaudos y liquidaciones) solo se
   marca cuando hay diferencia y el
   concepto del comprobante empieza (en mayúsculas, sin tilde) por el texto
   indicado; sin comprobante, el concepto es vacío y la fila sale Diferencias.
6. **Encabezados repetidos.** Si hay dos comprobantes con el mismo tipo y
   número, el concepto es el del primero que devuelve la base; las líneas se
   buscan por tipo y número, no por encabezado, así que no se repiten.
7. **Valor ingreso vacío es cero.** Un documento sin líneas de detalle
   activas muestra cero (la suma es nula).
8. **Recaudo por clasificar y por transferencias abrían el comprobante con un
   clic;** las otras tres, con doble clic. Ahora las siete usan doble clic.
9. **Un esquema sin la columna.** Hay entidades con la tabla antigua (por
   ejemplo, `tesorecaudotransferencia` sin `mediopago`): la consulta legacy
   fallaba sin avisar y la página salía vacía; la clase nueva también devuelve
   lista vacía en ese caso.
10. **Los colores muertos de la leyenda legacy** (Reversado, SSF en las que no
    eran de transferencias, Anulado) no corresponden a ninguna regla de
    esas páginas; las convenciones nuevas muestran solo las que la fuente puede
    producir. El rojo (`FE5050`) de recaudo por clasificar y de las
    transferencias con fondos es ahora el mismo amarillo de «Diferencias».

## Qué cambió

Las filas, sus textos, sus montos, sus colores (como estado) y el comprobante
que abren son los mismos. Cambió lo siguiente:

- **Pantalla:** una sola vista para las siete, con la leyenda de la fuente, el
  número de documentos en el título de la tabla y los filtros plegables. Al
  abrirse, las páginas de ingresos internos, recaudo por clasificar, recaudo
  por transferencias y retenciones ICA listaban de una vez el periodo por
  omisión (las de otros recaudos y las dos liquidaciones esperaban al botón);
  la pantalla nueva espera
  siempre a **Comparar** (o a la URL con fechas).
- **Consultas:** son preparadas, con las fechas como parámetros.
- **Fechas:** se piden como fecha real (`aaaa-mm-dd`) y se validan, además de
  los avisos que daba la página legacy: "Se debe ingresar Fecha Inicial y
  Fecha Final" y "La Fecha Inicial no puede ser mayor a la Fecha Final" (la
  legacy comparaba los textos `dd/mm/aaaa` y no avisaba bien con años
  distintos). Los avisos ahora también los da el servidor.
- **Permiso:** se exige el de la opción Estado comprobantes.
- **Excel:** es nuevo. Las páginas legacy no tenían exportación (su botón
  estaba comentado).
- **Formato de valores y fechas:** `$1.234,56` y `dd/mm/aaaa` en vez del
  formato en dólares (`$ 1,234.56`) y `dd-mm-aaaa` de las páginas legacy, como
  las demás pantallas nuevas.
- **Textos:** el concepto va en minúscula con mayúscula inicial y escapado, y
  la columna "Herramientas" de la cabecera se llama **Comparación**. El título
  de la tabla es el del menú.
- **Botones:** **Comparar** pasa a la fila de filtros. **Nuevo**, **Exportar
  Excel**, **Nueva ventana**, **Duplicar pantalla** y **Atrás** están en la
  barra. El enlace **Cerrar** no pasa, como en las demás pantallas nuevas.
- **Colores:** los mismos estados, en tonos de la paleta de la interfaz
  (fondo pastel y franja a la izquierda) en vez de los fondos saturados de la
  página legacy, con su leyenda. Las filas sin color ya no alternan verde y
  gris.

## Cómo se comprobó

Los tests (`tests/Unit/Modules/Contabilidad/ComparacionIngresos/`) cubren cada
fuente, cada regla de estado y cada error sobre una base desechable, y el
Excel.

Además, se copió el código de las cinco primeras páginas legacy tal cual
(consultas, redondeos, estilos y enlace del doble clic) y se comparó fila por
fila con la clase nueva sobre financiero, san_juan, cubarral (alcaldía y
servicios), aguas_castillo y santa_rosalia, con siete rangos de fechas (todo
el historial, 2026, marzo de 2025, 2024, del 31 de diciembre de 2018 a 2026,
el 31 de diciembre de 2018 y un rango invertido): 210 casos y 54.620 filas,
todas iguales en id, fecha, medio de pago, concepto, valor ingreso, valor
contabilidad, diferencia (en los textos impresos), estado y comprobante que
abre. El script legacy emite avisos de PHP (`round(null)`, "offset on null")
cuando un documento no tiene detalle o comprobante; esos casos salieron y dan
cero y concepto vacío, como en la clase nueva.

Las dos liquidaciones se comprobaron igual, con el código de sus páginas
copiado tal cual, sobre las mismas seis bases y los mismos siete rangos: 84
casos y 19.343 filas (2 + 501 + 15.681 + 400 + 1.496 + 1.263 por base, en el
orden de arriba), todas iguales en id, fecha, concepto, valor ingreso, valor
contabilidad, diferencia, estado y comprobante que abre. Las filas se reparten
en 363 con diferencia, 2.014 sin causación contable y 16.966 sin color
(cada fila aparece en los rangos que la contienen, así que se cuenta más de
una vez). Cada fuente tiene documentos en casi todas las bases (ingresos
internos de 1 a 5.389 por base; recaudo transferencia de 0 a 1.983).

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
  derecha del título: Diferencias en ámbar; SSF y Sin causación
  contable en verde;
- la tabla tiene una sola fila de encabezados, así que cada columna de valor
  dice de dónde es ("Valor tesorería", "Valor contabilidad");
- un tipo que no está en el catálogo avisa al hacer doble clic que no se puede
  abrir, en vez de no hacer nada.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Cálculo | `modules/Contabilidad/ComparacionIngresos/`: `ComparacionIngresosCalculator`, `ComparacionIngresosEntry`, `ComparacionIngresosStatus`, `ComparacionIngresosSource` |
| Excel | `modules/Contabilidad/ComparacionIngresos/ComparacionIngresosSpreadsheet.php` |
| Filtros | `Modules\Contabilidad\ComprobanteReportRequest::dateRange()` y `Modules\Contabilidad\ComparacionBancoEgreso\ComparacionBancoEgresoCriteria` |
| Controlador | `app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/CompararIngresosContabilidadController.php` (una acción por pantalla; `getReporte` y `exportar` reciben `fuente`) |
| Rutas | `routes/contabilidad.php`: `comparar-ingresos-internos`, `comparar-recaudo-por-clasificar`, `comparar-recaudo-transferencias`, `comparar-otros-recaudos`, `comparar-retenciones-ica`, `comparar-liquidacion-ingresos-internos` y `comparar-liquidacion-recaudo-transferencia` |
| Pantalla (stylebook) | `comparar_ingresos_contabilidad.js`, en `assets/js/Contabilidad/Herramientas/EstadoComprobantes/` |
| Partes comunes | `assets/js/Contabilidad/Herramientas/EstadoComprobantes/comun/informe.js` y `EstadoComprobantesScreen` (la página de cada controlador) |
| Tests | `tests/Unit/Modules/Contabilidad/ComparacionIngresos/` |
