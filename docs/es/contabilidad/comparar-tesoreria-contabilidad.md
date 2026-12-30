# Comparar tesorería - contabilidad (traslados bancarios, recaudos terceros y otros egresos)

Esta guía describe tres pantallas que comparten el mismo cálculo y la misma
vista, bajo `/contabilidad/herramientas/estado-comprobantes/`:

| Pantalla | Ruta | Reemplaza a |
|---|---|---|
| **Comparar traslados bancarios - contabilidad** | `comparar-traslados-bancarios` | `cont-comparartrasladosbancos.php` |
| **Comparar pagos recaudos terceros - contabilidad** | `comparar-recaudo-terceros` | `cont-compararrecaudoterceros.php` |
| **Comparar pagos otros egresos - contabilidad** | `comparar-otros-egresos` | `cont-compararotrosegresos.php` |

Las tres páginas legacy eran la misma página con otro número de reporte y
llamaban al mismo endpoint (`vue/contabilidad/cont-compararotrosegresos.php`,
con `?accion=sel1`, `sel2` o `sel3`). Son hermanas de **Comparar valor banco -
egreso neto** y **egreso nómina neto** (ver `comparar-banco-egreso.md` y
`comparar-banco-egreso-nomina.md`) y siguen el mismo camino.

La regla de esta migración fue **no cambiar el resultado**. El cálculo nuevo
usa las mismas consultas que el endpoint legacy, errores incluidos. Los
errores quedan listados abajo para decidir con contabilidad cuáles corregir, y
cada uno tiene su propio test, así que corregirlo es un cambio deliberado.

## Qué hace

Lista los documentos de tesorería con fecha en el periodo y, para cada uno,
compara su **valor** con el **débito y el crédito** de su comprobante
contable, que se busca por tipo y por número del documento:

| Fuente | Tabla de tesorería | Comprobante |
|---|---|---|
| Traslados bancarios | `tesotraslados` (con `tesotraslados_cab`) | tipo 10 |
| Pagos recaudos terceros | `tesopagoterceros` | tipo 12 |
| Pagos otros egresos | `tesopagotercerosvigant` | tipo 15 |

Cada fila muestra, de tesorería, el estado, el código, la fecha, dos columnas
que dependen de la fuente, la descripción y el valor; y de contabilidad el
estado (S o N), el débito, el crédito y la diferencia, con el formato de las
demás pantallas nuevas (`$1.234,00`). En **traslados** las dos columnas son
**Movimiento** (SALIDA o ENTRADA) y **Tipo** de traslado; en **recaudos
terceros** y **otros egresos**, la **Cuenta** (banco) y el **CC**. La tabla
pinta las filas de 200 en 200 a medida que se baja. No hay totales en pantalla,
como en las páginas legacy.

**Convenciones** (la página legacy no tenía leyenda; la nueva la pone a la
derecha del título de la tabla). Se decide por el estado de tesorería seguido
de la S o N de contabilidad:

1. **Sin color:** `SS` y la diferencia es cero.
2. **Diferencias:** `SS` y la diferencia no es cero.
3. **Anulado:** `NN` y la diferencia es cero.
4. **Estado distinto:** cualquier otra combinación (por ejemplo, `SN`, `NS`,
   un estado de tesorería distinto de S y N, o `NN` con diferencia).

**Filtros:** fecha inicial y final, por defecto el 1 de enero del año actual y
hoy, como las páginas legacy. Se pueden ocultar con la pestaña de la línea que
los separa de la tabla.

**Doble clic** sobre una fila: abre el comprobante en otra pestaña
(`/contabilidad/procesos/comprobantes/buscar/1/{tipo}/{código}`).

**Exportar Excel:** descarga el reporte de la última comparación con el
formato de los listados (`App\Spreadsheet\ListingSpreadsheet`): una fila por
documento con las columnas de la pantalla, una columna **Estado** (Diferencias,
Anulado o Estado distinto) y los totales del valor de tesorería, el débito, el
crédito y la diferencia. Antes de comparar avisa que se genere el reporte
primero.

La URL queda con los filtros (`?fecha=&fecha2=`) y, abierta así, compara de
una vez.

## Las páginas legacy

| Página | Ahora |
|---|---|
| `cont-comparartrasladosbancos.php`, `cont-compararrecaudoterceros.php`, `cont-compararotrosegresos.php` | Redirigen a su pantalla nueva. Solo se recibían a sí mismas. |
| `vue/contabilidad/cont-compararotrosegresos.php` y `.js` | Ya nadie los llama; quedan marcados `RETIRED` como registro. |
| Menú Comparación (`/contabilidad/herramientas/estado-comprobantes/comparacion`) | Sus tres opciones apuntan a las pantallas nuevas, y el botón Atrás vuelve a él. |

El permiso es el de la opción de menú **Estado comprobantes** (`w` en
`cont-estadocomprobantes`), de la que cuelgan las pantallas. Las páginas legacy
no revisaban permisos.

## Cómo calcula

Lo calcula
`Modules\Contabilidad\ComparacionTesoreria\ComparacionTesoreriaCalculator`,
con las consultas legacy, que son una para los documentos y, por cada uno, una
para el estado de su comprobante y otra para sus sumas:

- **Traslados:** `tesotraslados` unido a `tesotraslados_cab`, con fecha entre
  las dos del filtro, agrupado por traslado (suma de los valores) y del último
  traslado al primero. Se descartan los traslados cuyo encabezado no tiene
  origen. Las líneas del comprobante son las de cuentas que empiezan por
  `1110`. Si el origen es la unidad propia de la entidad (el primer miembro
  interno de la red, `App\TenantNetwork`) es una **SALIDA**:
  `valor - (crédito - débito)`, y si el traslado es interno (`INT`),
  `valor * 2 - (crédito + débito)`. Si no, es una **ENTRADA**:
  `valor - (débito - crédito)`.
- **Recaudos terceros:** `tesopagoterceros`, del último pago al primero. Las
  líneas del comprobante son las de la cuenta del banco del pago (igual, no
  por prefijo). Si el pago tiene ajuste, su valor se redondea al millar
  (`round(valor / 1000) * 1000`). Diferencia: `valor - (crédito - débito)`.
- **Otros egresos:** `tesopagotercerosvigant`, igual que recaudos terceros pero
  sin ajuste.
- **Estado de contabilidad:** `estado` del comprobante; es **N** si no hay
  comprobante o su estado es cero, y **S** si no. Las sumas vacías valen cero.
- **Estado de la fila:** ver las convenciones. La diferencia no se redondea y se
  compara contra cero como lo hacía el script legacy.

## Errores de la lógica legacy que se conservaron

1. **El estado de contabilidad se compara de forma laxa contra cero.** Sin
   comprobante o con estado `0` sale **N**; con cualquier otro estado, incluso
   uno que no sea número (una `S`), sale **S**.
2. **Encabezados repetidos.** Si hay dos comprobantes con el mismo tipo y
   número, el estado es el del primero que devuelve la base, y las sumas de las
   líneas se cuentan una sola vez (las líneas se buscan por tipo y número, no
   por encabezado).
3. **El traslado compara el origen de forma laxa** con la unidad propia
   (`01` y `1` son iguales). Sin unidad propia en la red, todos los traslados
   salen **ENTRADA**.
4. **La consulta de traslados agrupa por `id_trasladocab`** y lee columnas que
   no están en el grupo (`fecha`, `ncuentaban1`, `tipo_traslado` y las del
   encabezado). La base de producción lo acepta; un servidor con
   `ONLY_FULL_GROUP_BY` la rechazaría. Se conservó tal cual para no cambiar los
   resultados.
5. **El ajuste de los recaudos de terceros** solo cambia el valor de tesorería
   (el comprobante se compara contra el valor ya redondeado); un ajuste `0`
   también redondea, solo el vacío (o nulo) no.
6. **Solo cuenta un tipo de línea según la fuente:** en traslados, cualquier
   cuenta que empiece por `1110`; en los pagos, solo la cuenta exacta del banco
   del documento.

## Qué cambió

Las filas, sus textos, sus montos, sus colores y el doble clic son los
mismos. Cambió lo siguiente:

- **Columna "Cuenta" de traslados:** la página legacy la rotulaba **Cuenta**
  pero mostraba la dirección del traslado (SALIDA o ENTRADA); la pantalla nueva
  la llama **Movimiento**. En recaudos terceros y otros egresos sigue siendo la
  cuenta del banco.
- **Consultas:** son preparadas, con las fechas como parámetros.
- **Fechas:** se validan (fechas reales aaaa-mm-dd), además de los avisos que
  ya daba la página legacy: "Se debe ingresar Fecha Inicial y Fecha Final" y
  "La Fecha Inicial no puede ser mayor a la Fecha Final". Los avisos ahora
  también los da el servidor.
- **Permiso:** se exige el de la opción Estado comprobantes.
- **Excel:** es nuevo. Las páginas legacy no tenían exportación (su botón
  estaba comentado).
- **Formato de valores:** `$1.234,56` (coma decimal) en vez del formato en
  dólares de la página legacy (`$1,234.56`), como las demás pantallas nuevas.
- **Textos:** se corrigió la ortografía ("Tesorería", "Débito", "Crédito"); el
  concepto va en minúscula con mayúscula inicial y escapado, como las demás
  pantallas nuevas. El título de la tabla es el del menú y lleva el número de
  documentos. Las tres pantallas ya no se llaman "Comparar Egresos Traslados
  Bancarios", "Comparar Egresos Recaudo Terceros" y "Comparar Otros Egresos"
  sino como las nombra el menú.
- **Botones:** **Comparar** pasa a la fila de filtros. **Nuevo**, **Exportar
  Excel**, **Nueva ventana**, **Duplicar pantalla** y **Atrás** están en la
  barra. El enlace **Cerrar** no pasa, como en las demás pantallas nuevas.
- **Colores:** los mismos estados, en tonos de la paleta de la interfaz
  (fondo pastel y franja a la izquierda) en vez de los fondos saturados de la
  página legacy (amarillo, `9F33FF` y texto rojo), con su leyenda. Las filas
  sin color ya no alternan verde y gris.

## Cómo se comprobó

Los tests (`tests/Unit/Modules/Contabilidad/ComparacionTesoreria/`) cubren cada
regla y cada error sobre una base desechable, y el Excel.

Además, se ejecutó el código del endpoint legacy tal cual (los tres casos
`sel1`, `sel2` y `sel3`) y se comparó fila por fila con la clase nueva sobre
financiero, san_juan, cubarral (alcaldía y servicios), aguas_castillo y
santa_rosalia, con cinco rangos de fechas (todo el historial, 2026, marzo de
2025, 2024 y un rango invertido) y tres unidades propias (`01`, `02` y
ninguna): 270 casos y 18.615 filas, todas
iguales en código, fecha, columnas, valores, estados, débito, crédito,
diferencia y color. El script legacy emite un aviso de PHP ("offset on null")
cuando un documento no tiene comprobante; ese caso salió y da **N**, como en
la clase nueva.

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
  derecha del título: Diferencias en ámbar, Estado distinto en azul y
  Anulado en rojo;
- la tabla tiene una sola fila de encabezados: el estado se llama "Estado
  tesorería" o "Estado contabilidad".

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Cálculo | `modules/Contabilidad/ComparacionTesoreria/`: `ComparacionTesoreriaCalculator`, `ComparacionTesoreriaEntry`, `ComparacionTesoreriaStatus`, `ComparacionTesoreriaSource` |
| Excel | `modules/Contabilidad/ComparacionTesoreria/ComparacionTesoreriaSpreadsheet.php` |
| Filtros | `Modules\Contabilidad\ComprobanteReportRequest::dateRange()` y `Modules\Contabilidad\ComparacionBancoEgreso\ComparacionBancoEgresoCriteria` |
| Controlador | `app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/CompararTesoreriaContabilidadController.php` (una acción por pantalla; `getReporte` y `exportar` reciben `fuente`) |
| Rutas | `routes/contabilidad.php`: `comparar-traslados-bancarios`, `comparar-recaudo-terceros` y `comparar-otros-egresos` |
| Pantalla (stylebook) | `comparar_tesoreria_contabilidad.js`, en `assets/js/Contabilidad/Herramientas/EstadoComprobantes/` |
| Partes comunes | `assets/js/Contabilidad/Herramientas/EstadoComprobantes/comun/informe.js` y `EstadoComprobantesScreen` (la página de cada controlador) |
| Tests | `tests/Unit/Modules/Contabilidad/ComparacionTesoreria/` |
