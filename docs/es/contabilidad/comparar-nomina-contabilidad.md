# Comparar nómina - contabilidad (liquidación de nómina hasta 2025 y 2026, egreso de nómina 2026)

Esta guía describe tres pantallas que comparten el mismo cálculo y la misma
vista, bajo `/contabilidad/herramientas/estado-comprobantes/`:

| Pantalla | Ruta | Reemplaza a |
|---|---|---|
| **Comparar liquidación de nómina - contabilidad hasta 2025** | `comparar-liquidacion-nomina-hasta-2025` | `cont-comparacion-liquidacionNomina.php` |
| **Comparar liquidación de nómina - contabilidad 2026** | `comparar-liquidacion-nomina-2026` | `cont-comparacion-liquidacionNomina2026.php` |
| **Comparar egreso de nómina - contabilidad 2026** | `comparar-egreso-nomina-2026` | `cont-comparacion-egresoNomina2026.php` |

Las tres páginas legacy eran copias unas de otras. Son hermanas de **Comparar
ingresos - contabilidad** (ver `comparar-ingresos-contabilidad.md`), de
**Comparar recibos de caja - contabilidad** y de **Comparar tesorería -
contabilidad**, y siguen el mismo camino.

La regla de esta migración fue **no cambiar el resultado, ni siquiera donde la
lógica legacy está mal**. El cálculo nuevo usa las mismas consultas, fórmulas,
redondeos y reglas de color que las páginas legacy. Los errores quedan
listados abajo para decidir con contabilidad cuáles corregir, y cada uno tiene
su propio test, así que corregirlo es un cambio deliberado.

**El corte 2025/2026 está solo en los títulos.** Ninguna página lo aplica en
el código (no filtran por vigencia): cada una es una fuente propia y no se
fusionaron.

## Qué hace

Lista los documentos de nómina con fecha en el periodo y compara su **valor**
con el **valor banco** de su comprobante contable, que se busca por tipo y por
número. El valor banco es el débito menos el crédito de las líneas del
comprobante **con débito mayor a cero**; la diferencia es el valor del
documento menos el valor banco.

| Fuente | Documentos | Orden | Comprobante | Se lee por |
|---|---|---|---|---|
| Liquidación hasta 2025 | `humnomina_aprobado` con `estado = 'S'`, unido a `humnomina` | número de liquidación (`id_nom`), ascendente | tipo 4 | `id_nom` |
| Liquidación 2026 | `humnomina_aprobado` con `estado = 'S'`, unido a `humnomina` | número de aprobación (`id_aprob`), descendente | tipo 4 | `id_nom` si el centro de costo de la liquidación es `-2`; si no, `id_aprob` |
| Egreso 2026 | `tesoegresosnomina` con `estado = 'S'` | número de egreso, descendente | tipo 17 | `id_egreso` |

**Valor del documento:**

- *Egreso:* la suma de `valor` de las líneas de `tesoegresosnomina_det` que no
  están anuladas (`estado != 'N'`); cero si no tiene.
- *Liquidaciones:* la suma, sobre las líneas de `humnomina_det` no anuladas de
  la liquidación, de `CASE WHEN netopagar != 0 THEN totaldev ELSE 0 END` más
  las columnas que dependen del caso:

| Caso | Columnas que suma |
|---|---|
| Todo (ver abajo cuándo) | cajacf, sena, icbf, instecnicos, esap, arp, salud, saludemp, pension, pensionemp, fondosolid, retefte, otrasdeduc |
| Parte del empleado | salud, pension, fondosolid, retefte, otrasdeduc |
| Parte del empleador | cajacf, sena, icbf, instecnicos, esap, arp, saludemp, pensionemp |

Hasta 2025: sin solicitud (`id_solicitud = 0`) es *todo*; con solicitud, tipo 1
con centro de costo `-1` es *todo*, tipo 1 con otro centro es *parte del
empleado* y los demás tipos *parte del empleador*. 2026: tipo 1 es *parte del
empleado* (con centro de costo `-1` o `-2` de toda la liquidación; con otro, solo
las líneas cuya `cedulanit` es el tercero de la aprobación) y los demás tipos
*parte del empleador*.

Columnas: **Id**, **Fecha**, **Concepto**, **Valor liquidación** (o **Valor
egreso**; las páginas legacy decían "Valor Ingreso"), **Valor contabilidad** y
**Diferencia**, con el formato de las demás pantallas nuevas (`$1.234,00`). El
Id muestra el número del documento y entre paréntesis el otro: `id_nom
(id_aprob)` hasta 2025, `id_aprob (id_nom)` en 2026 y `id_egreso (id_orden)` en
el egreso. El concepto es el del comprobante (sin comprobante, vacío); en las
dos pantallas 2026 va seguido de ` - ` y el nombre del tercero, tal como lo da
`buscatercero()` (`Modules\Contabilidad\LegacyNames::thirdParty()`). No hay totales en
pantalla, como en las páginas legacy; el Excel sí los lleva.

**Convenciones:** Diferencias cuando `round(diferencia, 2) != 0`; si además el
concepto del comprobante (sin el tercero) **empieza por** `ESTE DOCUMENTO NO
REQUIERE CAUSACION CONTABLE`, Sin causación contable. El resto de las filas no
lleva color. La leyenda de las páginas legacy mostraba además *Anulado*, que
ninguna fila podía tomar.

**Filtros:** fecha inicial y final, por defecto el 1 de enero del año actual y
hoy. Las dos pantallas 2026 tienen además **Estado**: *Todos* o *Con
diferencias*, que deja los documentos cuya diferencia, **sin redondear**, no es
cero (una diferencia de 0,004 se muestra aunque no se pinte). La de hasta 2025
no tiene ese filtro. Los filtros se pueden ocultar con la pestaña de la línea
que los separa de la tabla.

**Doble clic** sobre una fila: abre el comprobante en otra pestaña
(`/contabilidad/procesos/comprobantes/buscar/{categoría}/{tipo}/{número}`),
donde la categoría es el `id_cat` del tipo en `tipo_comprobante`. Si el tipo no
está en el catálogo, la fila no abre nada.

**Exportar Excel:** descarga el reporte de la última comparación (con su filtro
de Estado) con el formato de los listados (`App\Spreadsheet\ListingSpreadsheet`):
una fila por documento con las columnas de la pantalla, una columna **Estado**
(Diferencias o Sin causación contable) y los totales del valor del documento, el
valor contabilidad y la diferencia. Antes de comparar avisa que se genere el
reporte primero.

La URL queda con los filtros (`?fecha=&fecha2=&estado=`) y, abierta así, compara
de una vez.

## Las páginas legacy

| Página | Ahora |
|---|---|
| `cont-comparacion-liquidacionNomina.php`, `cont-comparacion-liquidacionNomina2026.php`, `cont-comparacion-egresoNomina2026.php` | Redirigían a su pantalla nueva y se eliminaron el 2026-12-20, junto con el menú legacy `cont-estadoComprobantesComparacion.php`. |
| Menú Comparación (`/contabilidad/herramientas/estado-comprobantes/comparacion`) | Sus tres opciones apuntan a las pantallas nuevas. |

El permiso es el de la opción de menú **Estado comprobantes** (`w` en
`cont-estadocomprobantes`). Las páginas legacy no revisaban permisos.

## Cómo calcula

Lo calcula
`Modules\Contabilidad\ComparacionNomina\ComparacionNominaCalculator`,
con las consultas legacy: una para los documentos y, por cada uno, una para el
valor del detalle, una para el concepto del comprobante y una para sus sumas
(más el nombre del tercero, que se lee una vez por tercero). Los números de
egreso y de comprobante son `DOUBLE`: se comparan como números, como lo hacían
las páginas legacy. Lo que la pantalla imprime se redondea a centavos en el
valor del documento y en la diferencia; el valor contabilidad nunca se
redondea. El estado de la fila se decide con la diferencia antes de redondearla.
Una consulta que falla (una entidad sin la tabla o una columna) deja la pantalla
vacía, o el valor en cero si falla la del detalle, como en las páginas legacy.

## Errores de la lógica legacy que se conservaron

1. **El valor del documento depende de la solicitud, el tipo y el centro de
   costo** (fórmulas de arriba), y la parte del empleado, la del empleador y
   *todo* no suman lo mismo; la columna "Valor contabilidad" se compara igual
   con las tres.
2. **`totaldev` solo cuenta cuando `netopagar` no es cero.**
3. **2026 lee el comprobante por un número y abre otro.** Con centro de costo
   `-2` lo lee por el número de la liquidación (`id_nom`) y si no por el de la
   aprobación (`id_aprob`), pero el doble clic abre siempre el de la aprobación.
4. **Hasta 2025 la liquidación se compara por `id_nom`:** si una liquidación
   tiene dos aprobaciones activas, sale dos veces con el mismo valor y el mismo
   comprobante.
5. **El filtro Estado usa la diferencia sin redondear,** mientras que el color
   usa la redondeada.
6. **«Sin causación contable»** solo se marca cuando hay diferencia y el
   concepto del comprobante empieza (en mayúsculas, sin tilde) por el texto
   indicado; sin comprobante, el concepto es vacío y la fila sale Diferencias.
7. **Encabezados repetidos.** Con dos comprobantes del mismo tipo y número, el
   concepto es el del primero que devuelve la base; las líneas se buscan por
   tipo y número, así que no se repiten.
8. **Concepto con tercero sin tercero:** si el tercero no existe, el concepto
   termina en ` - `, como en las páginas legacy.
9. **El valor del documento vacío es cero** (documento sin líneas activas).
10. **Una columna que falta.** Si una entidad tiene `humnomina_det` sin alguna
    de las columnas de la fórmula, la consulta legacy fallaba sin avisar y el
    valor salía en cero; la clase nueva hace lo mismo (las seis bases locales
    tienen todas las columnas).

## Qué cambió

Las filas, sus textos, sus montos, sus colores (como estado) y el comprobante
que abren son los mismos. Cambió lo siguiente:

- **Pantalla:** una sola vista para las tres, con la leyenda, el número de
  documentos en el título de la tabla y los filtros plegables. Las páginas
  legacy no listaban nada hasta pulsar el botón; la pantalla nueva tampoco:
  espera a **Comparar** (o a la URL con fechas).
- **Consultas:** son preparadas, con las fechas y los números como parámetros.
- **Fechas:** se piden como fecha real (`aaaa-mm-dd`) y se validan, con los
  avisos "Se debe ingresar Fecha Inicial y Fecha Final" y "La Fecha Inicial no
  puede ser mayor a la Fecha Final" (la legacy comparaba los textos
  `dd/mm/aaaa` y no avisaba bien con años distintos). Los da también el
  servidor.
- **Permiso:** se exige el de la opción Estado comprobantes.
- **Excel:** es nuevo; las páginas legacy no tenían exportación.
- **Formato de valores y fechas:** `$1.234,56` y `dd/mm/aaaa` en vez del
  formato en dólares (`$ 1,234.56`) y `dd-mm-aaaa`.
- **Textos:** el concepto va en minúscula con mayúscula inicial y escapado; la
  columna "Valor Ingreso" se llama **Valor liquidación** o **Valor egreso**; la
  columna "Herramientas" de la cabecera se llama **Comparación**; el primer
  grupo es **Nómina** (liquidaciones) o **Tesorería** (egreso). El título es el
  del menú.
- **Botones:** **Comparar** pasa a la fila de filtros. **Nuevo**, **Exportar
  Excel**, **Nueva ventana**, **Duplicar pantalla** y **Atrás** están en la
  barra. El enlace **Cerrar** no pasa, como en las demás pantallas nuevas.
- **Colores:** los mismos estados, en tonos de la paleta de la interfaz (fondo
  pastel y franja a la izquierda) en vez de los fondos saturados de la página
  legacy, con su leyenda. Las filas sin color ya no alternan verde y gris.

## Cómo se comprobó

Los tests (`tests/Unit/Modules/Contabilidad/ComparacionNomina/`) cubren cada
fuente, cada fórmula del valor, cada regla de estado, el filtro Estado y cada
error sobre una base desechable, y el Excel.

Además, se copió el código de las tres páginas legacy tal cual (consultas,
fórmulas, redondeos, estilos, filtro y enlace del doble clic) y se comparó fila
por fila con la clase nueva sobre financiero, san_juan, cubarral (alcaldía y
servicios), aguas_castillo y santa_rosalia, con siete rangos de fechas (todo el
historial, 2026, marzo de 2025, 2024, del 31 de diciembre de 2018 a 2026, el 31
de diciembre de 2018 y un rango invertido) y, en las dos pantallas 2026, con
los dos valores del filtro Estado: 210 casos y 42.298 filas, todas iguales en id, fecha,
concepto, valor del documento, valor contabilidad, diferencia (en los textos
impresos), estado y comprobante que abre.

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
  derecha del título: Diferencias en ámbar y Sin causación contable en
  verde;
- la tabla tiene una sola fila de encabezados, así que cada columna de valor
  dice de dónde es ("Valor tesorería", "Valor contabilidad");
- un tipo que no está en el catálogo avisa al hacer doble clic que no se puede
  abrir, en vez de no hacer nada.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Cálculo | `modules/Contabilidad/ComparacionNomina/`: `ComparacionNominaCalculator`, `ComparacionNominaEntry`, `ComparacionNominaStatus`, `ComparacionNominaSource` |
| Excel | `modules/Contabilidad/ComparacionNomina/ComparacionNominaSpreadsheet.php` |
| Filtros | `Modules\Contabilidad\ComprobanteReportRequest::dateRange()` y `Modules\Contabilidad\ComparacionBancoEgreso\ComparacionBancoEgresoCriteria` |
| Controlador | `app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/CompararNominaContabilidadController.php` (una acción por pantalla; `getReporte` y `exportar` reciben `fuente` y `estado`) |
| Rutas | `routes/contabilidad.php`: `comparar-liquidacion-nomina-hasta-2025`, `comparar-liquidacion-nomina-2026` y `comparar-egreso-nomina-2026` |
| Pantalla (stylebook) | `comparar_nomina_contabilidad.js`, en `assets/js/Contabilidad/Herramientas/EstadoComprobantes/` |
| Partes comunes | `assets/js/Contabilidad/Herramientas/EstadoComprobantes/comun/informe.js` y `EstadoComprobantesScreen` (la página de cada controlador) |
| Tests | `tests/Unit/Modules/Contabilidad/ComparacionNomina/` |
