# Comparar recibos de caja - contabilidad (recibo de ingreso y recaudo de servicios públicos)

Esta guía describe dos pantallas que comparten el mismo cálculo y la misma
vista, bajo `/contabilidad/herramientas/estado-comprobantes/`:

| Pantalla | Ruta | Reemplaza a |
|---|---|---|
| **Comparar recibo de ingreso (recibo de caja) - contabilidad** | `comparar-recibos-caja` | `adm-reciboscaja-cont.php` |
| **Comparar recaudo servicios públicos - contabilidad** | `comparar-recaudo-servicios-publicos` | `cont-recibocajasp-cont.php` |

Las dos páginas legacy eran casi la misma página con otra tabla. Son hermanas
de **Comparar ingresos - contabilidad** (ver `comparar-ingresos-contabilidad.md`)
y de **Comparar tesorería - contabilidad** (ver
`comparar-tesoreria-contabilidad.md`), y siguen el mismo camino.

La regla de esta migración fue **no cambiar el resultado, ni siquiera donde la
lógica legacy está mal**. El cálculo nuevo usa las mismas consultas,
redondeos, exclusiones y reglas de color que las páginas legacy. Los errores
quedan listados abajo para decidir con contabilidad cuáles corregir, y cada uno
tiene su propio test, así que corregirlo es un cambio deliberado.

## Qué hace

Lista los recibos con fecha en el periodo (inclusive) y, para cada uno,
compara su **valor** con el **débito** de su comprobante contable, que se busca
por tipo y por número del recibo (solo las líneas de cuentas que empiezan por
`11`). Todo se compara y se imprime en **pesos enteros** (`round()`).

| Fuente | Tabla | Concepto | Comprobante | Diferencia |
|---|---|---|---|---|
| Recibo de caja | `tesoreciboscaja` | `descripcion` | tipo 5 | valor - débito + crédito |
| Servicios públicos | `servreciboscaja` | `recaudado` | tipo 30 | valor - débito |

Los recibos salen **sin orden explícito**: la consulta legacy no tiene
`ORDER BY` (agrupa por `id_recibos`), y la nueva tampoco, para no cambiar el
orden en que los entrega la base.

Columnas: **Id recaudo**, **Concepto**, **Valor total** (tesorería), **Valor
total** (contabilidad, el débito) y **Diferencia**, con el formato de las demás
pantallas nuevas (`$1.234,00`). La tabla pinta las filas de 200 en 200 a medida
que se baja. No hay totales en pantalla, como en las páginas legacy.

**Convenciones** (las páginas legacy mostraban colores que ninguna fila de su
fuente podía tomar; la nueva muestra solo los de la fuente, a la derecha del
título de la tabla). El estado de contabilidad es **S** si el estado del
comprobante es `1` y **N** en cualquier otro caso (también si no hay
comprobante):

- **Recibo de caja:**
  - **Anulado** (rojo): el estado de contabilidad es N o el recibo está en
    estado `N`, sea cual sea la diferencia;
  - **Diferencias** (amarillo): la diferencia no es cero;
  - sin color: lo demás.
- **Servicios públicos:**
  - **Estado distinto** (morado): el estado del recibo no es el S o N de
    contabilidad (por ejemplo, un recibo en `R`, o `S` sin comprobante);
  - **Diferencias** (amarillo): la diferencia no es cero;
  - la página legacy escribía además en **texto rojo** las filas de los recibos
    en estado `N`, sea cual fuera su color; la pantalla nueva las marca con la
    etiqueta **Anulado** junto al id, que aparece en la leyenda como etiqueta.

**Filtros:** fecha inicial y final, por defecto el 1 de enero del año actual y
hoy, como las páginas legacy. Se pueden ocultar con la pestaña de la línea que
los separa de la tabla.

**Doble clic** sobre una fila: abre el comprobante en otra pestaña
(`/contabilidad/procesos/comprobantes/buscar/{categoría}/5/{id}`). En las dos
pantallas abre el tipo **5** (recibo de caja), con la categoría del tipo 5 en
`tipo_comprobante`, aunque los comprobantes de servicios públicos sean de tipo
30 (ver los errores). Si el tipo 5 no está en el catálogo, la fila no abre
nada.

**Exportar Excel:** descarga el reporte de la última comparación con el
formato de los listados (`App\Spreadsheet\ListingSpreadsheet`): una fila por
recibo con las columnas de la pantalla, el estado de tesorería y el de
contabilidad (S o N), una columna **Estado** (Diferencias, Anulado o Estado
distinto) y los totales del valor, el débito y la diferencia. Antes de comparar
avisa que se genere el reporte primero.

La URL queda con los filtros (`?fecha=&fecha2=`) y, abierta así, compara de
una vez.

## Las páginas legacy

| Página | Ahora |
|---|---|
| `adm-reciboscaja-cont.php`, `cont-recibocajasp-cont.php` | Redirigían a su pantalla nueva y se eliminaron el 2026-12-20, junto con el menú legacy `cont-estadoComprobantesComparacion.php`. |
| Menú Comparación (`/contabilidad/herramientas/estado-comprobantes/comparacion`) | Sus dos opciones apuntan a las pantallas nuevas, y el botón Atrás vuelve a él. |

El permiso es el de la opción de menú **Estado comprobantes** (`w` en
`cont-estadocomprobantes`), de la que cuelgan las pantallas. Las páginas legacy
no revisaban permisos.

## Cómo calcula

Lo calcula
`Modules\Contabilidad\ComparacionRecibosCaja\ComparacionRecibosCajaCalculator`,
con las consultas legacy: una para los recibos y, por cada uno, una para las
sumas del comprobante unido a su encabezado y el estado de este. Los ids de
tesorería son `FLOAT` (o `DOUBLE`) y los del comprobante `DOUBLE`: se comparan
como números, como lo hacían las páginas legacy.

En **recibo de caja**, la base de la alcaldía `u657666394_alcaldiarosa`
(cuando aparece entre los miembros de la red, `App\TenantNetwork`) deja fuera
los recibos 1188, 1189, 2442, 2443, 3208 y 3209, como la página legacy.
Servicios públicos no excluye ninguno.

## Errores de la lógica legacy que se conservaron

1. **La columna «Valor total» de contabilidad muestra solo el débito.** En
   recibo de caja la diferencia también suma el crédito del comprobante
   (`valor - débito + crédito`), que la pantalla no muestra: por eso la
   diferencia puede no ser igual a las dos columnas restadas.
2. **Los montos se redondean a pesos antes de restar.** `round(valor) -
   round(débito) (+ round(crédito))`; una diferencia de centavos no se ve.
3. **Sin orden.** Los recibos se entregan en el orden en que la base los agrupa.
4. **La consulta agrupa por `id_recibos`** y lee columnas que no están en el
   grupo (`valor`, `estado`, `descripcion`). La base de producción lo acepta;
   un servidor con `ONLY_FULL_GROUP_BY` la rechazaría. Se conservó tal cual,
   como en la consulta de traslados bancarios. Un recibo con el id repetido
   sale una sola vez.
5. **Encabezados repetidos.** La consulta del comprobante une las líneas con
   sus encabezados por tipo y número: con dos encabezados repetidos, las sumas
   cuentan cada línea dos veces, y el estado es el del encabezado que la base
   lea primero.
6. **Estado de contabilidad.** Es S solo si el estado del comprobante es `1`
   (comparado de forma laxa: `1`, `01`); cualquier otro, o ningún comprobante,
   es N. En recibo de caja eso basta para marcar el recibo **Anulado**.
7. **Recibo de caja: Anulado manda sobre Diferencias.** Un recibo en `N` o con
   comprobante inactivo se pinta como anulado aunque además tenga diferencia;
   un recibo en `R` con comprobante activo y sin diferencia no se pinta.
8. **Servicios públicos: «Estado distinto» manda sobre Diferencias,** y un
   recibo en `N` sin comprobante (N y N) no es «Estado distinto» sino
   Diferencias si tiene diferencia.
9. **Servicios públicos: el doble clic abre el comprobante de tipo 5,** no el
   de tipo 30 que es el que el recibo contabiliza; por eso muchas veces abre
   un comprobante que no es el del recibo (o ninguno). Es lo que hacía la
   página legacy.
10. **Un esquema sin la tabla o la columna.** `servreciboscaja` solo existe en
    las entidades con servicios públicos, y algunas bases antiguas no tienen
    `descripcion` en `tesoreciboscaja`: la consulta legacy fallaba sin avisar
    y la página salía vacía; la clase nueva también devuelve lista vacía.
11. **Los colores muertos de la leyenda legacy** (Reversado, SSF) no
    correspondían a ninguna regla; las convenciones nuevas muestran solo las
    que la fuente puede producir.

## Qué cambió

Las filas, su orden, sus textos, sus montos, sus estados y el comprobante que
abren son los mismos. Cambió lo siguiente:

- **Consultas:** son preparadas, con las fechas como parámetros (las páginas
  legacy las interpolaban en el SQL).
- **Fechas:** se piden como fecha real (`aaaa-mm-dd`) y se validan; se avisa
  "Se debe ingresar Fecha Inicial y Fecha Final" y "La Fecha Inicial no puede
  ser mayor a la Fecha Final", ahora también desde el servidor.
- **Permiso:** se exige el de la opción Estado comprobantes.
- **Excel:** es nuevo. Las páginas legacy no tenían exportación (su botón
  estaba comentado).
- **Formato de valores:** `$1.234,56` (coma decimal) en vez del formato en
  dólares (`$1,234.56`) de las páginas legacy.
- **Textos:** el concepto va en minúscula con mayúscula inicial y escapado, y
  el título de la tabla es el del menú con el número de recibos.
- **Servicios públicos:** el texto rojo es ahora la etiqueta **Anulado**.
- **Botones:** **Comparar** pasa a la fila de filtros. **Nuevo**, **Exportar
  Excel**, **Nueva ventana**, **Duplicar pantalla** (y **Atrás**) están en la
  barra. El enlace **Cerrar** no pasa, como en las demás pantallas nuevas.
- **Colores:** los mismos estados, en tonos de la paleta de la interfaz
  (fondo pastel y franja a la izquierda) en vez de los fondos saturados de la
  página legacy (amarillo, rojo `DF2A33` y morado `9F33FF`), con su leyenda.
  Las filas sin color ya no alternan verde y gris.

## Cómo se comprobó

Los tests (`tests/Unit/Modules/Contabilidad/ComparacionRecibosCaja/`) cubren cada
fuente, cada regla de estado y cada error sobre una base desechable, y el
Excel.

Además, se copió el código de las dos páginas legacy tal cual (consultas,
redondeos, estilos y enlace del doble clic) y se comparó fila por fila, en el
orden en que las entrega la base, con la clase nueva sobre financiero,
san_juan, cubarral (alcaldía y servicios), aguas_castillo y santa_rosalia, con
siete rangos de fechas (todo el historial, 2026, marzo de 2025, 2024, del 31 de
diciembre de 2018 a 2026, el 31 de diciembre de 2018 y un rango invertido) y,
en recibo de caja, con y sin la exclusión de recibos: 126 casos y
377.703 filas, todas iguales en id, concepto, valor, débito, diferencia
(en los textos impresos), color, texto rojo, estados de tesorería y de
contabilidad y comprobante que abre.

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
  derecha del título: Diferencias en ámbar, Anulado en rojo y Estado
  distinto en azul; el "Anulado" del texto es una insignia roja;
- la tabla tiene una sola fila de encabezados, así que cada columna de valor
  dice de dónde es ("Valor tesorería", "Valor contabilidad");
- un tipo que no está en el catálogo avisa al hacer doble clic que no se puede
  abrir, en vez de no hacer nada.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Cálculo | `modules/Contabilidad/ComparacionRecibosCaja/`: `ComparacionRecibosCajaCalculator`, `ComparacionRecibosCajaEntry`, `ComparacionRecibosCajaStatus`, `ComparacionRecibosCajaSource` |
| Excel | `modules/Contabilidad/ComparacionRecibosCaja/ComparacionRecibosCajaSpreadsheet.php` |
| Filtros | `Modules\Contabilidad\ComprobanteReportRequest::dateRange()` y `Modules\Contabilidad\ComparacionBancoEgreso\ComparacionBancoEgresoCriteria` |
| Controlador | `app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/CompararRecibosCajaContabilidadController.php` (una acción por pantalla; `getReporte` y `exportar` reciben `fuente`) |
| Rutas | `routes/contabilidad.php`: `comparar-recibos-caja` y `comparar-recaudo-servicios-publicos` |
| Pantalla (stylebook) | `comparar_recibos_caja_contabilidad.js`, en `assets/js/Contabilidad/Herramientas/EstadoComprobantes/` |
| Partes comunes | `assets/js/Contabilidad/Herramientas/EstadoComprobantes/comun/informe.js` y `EstadoComprobantesScreen` (la página de cada controlador) |
| Tests | `tests/Unit/Modules/Contabilidad/ComparacionRecibosCaja/` |
