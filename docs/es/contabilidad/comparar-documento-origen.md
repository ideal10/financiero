# Comparar documento origen - contabilidad (liquidación ingresos, obligación - egresos, egresos - obligación y nómina - egresos)

Esta guía describe seis pantallas que comparten el mismo cálculo y la misma
vista, bajo `/contabilidad/herramientas/estado-comprobantes/`:

| Pantalla | Ruta | Reemplaza a |
|---|---|---|
| **Comparar ingresos liquidación - recaudo transferencia o ingresos internos** | `comparar-liquidacion-ingresos` | `cont-comparacion-liquidacion_ingresos.php` |
| **Comparar liquidación ingresos - recibos de caja** | `comparar-liquidacion-ingresos-recibos` | `cont-comparacion-liquidacion_ingresosb.php` |
| **Comparar obligación - egresos** | `comparar-obligacion-egresos` | `cont-comparacion-liquidacion_egreso.php` |
| **Comparar egresos - obligación** | `comparar-egresos-obligacion` | `cont-comparacion-egreso_liquidacion.php` |
| **Comparar nómina - egresos hasta 2025** | `comparar-nomina-egresos-hasta-2025` | `cont-comparacion-nomina_egreso_Old.php` |
| **Comparar nómina - egresos 2026** | `comparar-nomina-egresos` | `cont-comparacion-nomina_egreso.php` y su Excel `cont-comparacion-nomina_egreso_excel.php` |

Las seis páginas legacy eran copias unas de otras (de unas 600 líneas cada una)
con otra regla de cruce. A diferencia de las demás comparaciones del menú, no
recorren un documento de tesorería: recorren los **movimientos de una cuenta**
del libro de comprobantes y, para cada uno, buscan los comprobantes del
documento del que sale o al que da lugar.

La regla de esta migración fue **no cambiar el resultado, ni siquiera donde la
lógica legacy está mal**. El cálculo nuevo usa las mismas consultas, filtros,
exclusiones y reglas de cruce que las páginas legacy. Los errores quedan
listados abajo para decidir con contabilidad cuáles corregir, y cada uno tiene
su propio test, así que corregirlo es un cambio deliberado.

## Qué hace

Lista los movimientos de una **cuenta** (una línea por comprobante activo, o
por comprobante y tercero) con fecha en el periodo, en el orden de la consulta
legacy (fecha y, si no está agrupado, tipo de comprobante). De cada uno
muestra fecha, tipo de comprobante, número, centro de costo, tercero, detalle,
débito y crédito y, si su tipo tiene documento origen, **los números de los
comprobantes cruzados**, su **valor** en esa misma cuenta y la **diferencia**.
Los demás movimientos muestran guiones en las tres últimas columnas.

| Pantalla | Tipos que lista (Tipo) | Cruce |
|---|---|---|
| Liquidación ingresos - recaudo transferencia o ingresos internos | **1** Recaudo Transferencia: 28 y 14. **2** Ingresos Internos: 26 y 25 | **28:** los recaudos (`tesorecaudotransferencia`, `idcomp` = número, `estado = 'S'`) con su comprobante tipo **14**. **26:** los ingresos internos (`tesosinreciboscaja`, `id_recaudo` = número, `estado = 'S'`) con su comprobante tipo **25**. Valor = débito menos crédito de la cuenta. Un 26 o 28 con su comprobante de reversión (2026 o 2028, mismo número, en el periodo) no sale |
| Liquidación ingresos - recibos de caja | **1** Reconocimiento Predial: 1 y 5. **2** Reconocimiento ICA: 3 y 5. **3** Otros Ingresos: 2 y 5 | **1, 3, 2:** los recibos de caja (`tesoreciboscaja`, `id_recaudo` = número, `tipo` = `'1'`, `'2'`, `'3'` respectivamente, `estado = 'S'`) con su comprobante tipo **5**. **5:** sale solo si existe el recibo (`id_recibos` = número) del tipo elegido, y sin cruce |
| Obligación - egresos | **1** Cuentas por pagar: 11 y 6 | **11:** el egreso (`tesoegresos`, `id_orden` = número, `estado = 'S'`, `tipo_mov = '201'`, sin otro `401` activo del mismo egreso; el primero) con su comprobante tipo **6**. Diferencia = crédito - débito - valor |
| Egresos - obligación | **1** Egresos: 11 y 6 | **6:** la obligación (`tesoegresos.id_orden` del egreso `id_egreso` = número, mismas condiciones) con su comprobante tipo **11**. Valor = crédito menos débito; diferencia = débito - crédito - valor |
| Nómina - egresos (hasta 2025 y 2026) | Todos | **4:** los egresos de nómina (`tesoegresosnomina` activos con detalle `tesoegresosnomina_det`) pagados contra la liquidación, con su comprobante tipo **17**. Diferencia = crédito - débito - valor. Los tipos distintos de 17 y de 4 salen marcados |

Las dos pantallas de obligación y egresos y las de liquidación de ingresos
comparan con las reglas de la consulta legacy de cada una (ver «Cómo
calcula»). Las de nómina agregan **Saldo anterior** y **Saldo final**: un saldo
acumulado desde cero sobre todos los movimientos listados.

Columnas: **Fecha**, **Tipo comp.**, **No. comp.**, **CC**, **Tercero**,
**Detalle**, [**Saldo anterior**], **Débito**, **Crédito**, [**Saldo final**],
**Recaudo** (en las pantallas de recibos de caja, **Recibo de caja**; en
obligación - egresos y en nómina, **Egreso**; en egresos - obligación,
**Obligación**), **Valor** y **Diferencia**, con el formato de las demás
pantallas nuevas (`$1.234,00`). La tabla pinta las filas de 200 en 200 a medida
que se baja. No hay totales en pantalla, como en las páginas legacy.

**Filtros:** fecha inicial y final (por defecto el 1 de enero del año actual y
hoy, como las páginas legacy), **cuenta** (se busca con doble clic en la
lista de cuentas auxiliares; el nombre es el de `buscacuenta()`), **agrupado**
(un renglón por comprobante en vez de uno por comprobante y tercero) y, en las
cuatro primeras, el **tipo**. Se pueden ocultar con la pestaña de la línea que
los separa de la tabla.

**Interacciones** (las de las páginas legacy, que seguían siendo JavaScript
en la propia página):

- Las pantallas de liquidación, obligación y egresos: pasar el puntero por la
  celda de los números cruzados resalta, en amarillo, la fila con el id
  `{tipo}_{número}` de esos números; al salir se quita. Solo funciona con un
  número (con varios, el id no existe) y reconoce **la primera** fila con ese
  id, como `getElementById`.
- Las de nómina: un clic en una liquidación (tipo 4) resalta, o quita, las filas
  de los egresos cruzados.
- **Doble clic** sobre una fila abre su comprobante en otra pestaña
  (`/contabilidad/procesos/comprobantes/buscar/{categoría}/{tipo}/{número}`).
  Es nuevo: las páginas legacy no lo tenían.

**Convenciones:** solo en nómina, **Otro tipo**: el movimiento no es de tipo 4
ni 17 (el rosado `#e9a0ef` legacy). Las demás pantallas nunca pintaron filas.

**Exportar Excel:** descarga el reporte de la última comparación con el
formato de los listados (`App\Spreadsheet\ListingSpreadsheet`): una fila por
movimiento con las columnas de la pantalla, una columna **Estado** (solo en
nómina: Otro tipo) y los totales del débito, el crédito, el valor y la
diferencia; los filtros quedan bajo el título. Reemplaza al botón **Exportar
Excel** de las cuatro primeras pantallas, que llamaba a una función que no
existía (`excell()`: no hacía nada), y a `cont-comparacion-nomina_egreso_excel.php`,
que armaba el archivo con lo que la página legacy dejaba en la sesión y
siempre exportaba la última comparación de cualquiera de las dos páginas de
nómina. El botón **Exportar PDF** de las cuatro primeras (`pdf()` tampoco
existía) se quita.

La URL queda con los filtros (`?fecha=&fecha2=&cuenta=&agrupado=&tipoB=`) y,
abierta así, compara de una vez.

## Las páginas legacy

| Página | Ahora |
|---|---|
| `cont-comparacion-liquidacion_ingresos.php`, `…liquidacion_ingresosb.php`, `…liquidacion_egreso.php`, `…egreso_liquidacion.php`, `…nomina_egreso_Old.php`, `…nomina_egreso.php` y `…nomina_egreso_excel.php` | Redirigían a su pantalla nueva y se eliminaron el 2026-12-20, junto con el menú legacy `cont-estadoComprobantesComparacion.php`. |
| Menú Comparación (`/contabilidad/herramientas/estado-comprobantes/comparacion`) | Sus seis opciones apuntan a las pantallas nuevas, y el botón Atrás vuelve a él. |

El permiso es el de la opción de menú **Estado comprobantes** (`w` en
`cont-estadocomprobantes`), de la que cuelgan las pantallas. Las páginas legacy
no revisaban permisos.

## Cómo calcula

Lo calcula `Modules\Contabilidad\ComparacionDocumentoOrigen\ComparacionDocumentoOrigenCalculator`
con las consultas legacy, preparadas, con la cuenta y las fechas como
parámetros. La consulta de movimientos es:

```sql
SELECT cab.numerotipo, cab.tipo_comp, cab.fecha, cab.concepto, det.cuenta, det.tercero, det.centrocosto, det.detalle,
       SUM(det.valdebito), SUM(det.valcredito)
FROM comprobante_cab cab, comprobante_det det
WHERE det.cuenta = ? AND cab.fecha BETWEEN ? AND ?
  AND det.tipo_comp = cab.tipo_comp AND det.numerotipo = cab.numerotipo
  AND cab.estado = '1' AND det.id_comp NOT IN ('') [AND cab.tipo_comp <> '7']
  AND cab.tipo_comp <> '102' AND cab.tipo_comp <> '103' AND cab.tipo_comp <> '101'
  AND det.centrocosto LIKE '%%' AND det.cuenta != ''
GROUP BY cab.numerotipo, cab.tipo_comp ORDER BY cab.fecha ASC                      -- agrupado
GROUP BY det.tercero, det.id_comp HAVING COUNT(DISTINCT det.id_comp) = 1
ORDER BY cab.fecha ASC , cab.tipo_comp ASC                                         -- no agrupado
```

Las pantallas de obligación - egresos y de egresos - obligación cambian los
tipos excluidos por `cab.tipo_comp NOT IN (101, 102, 103)` y agregan el bloque
`NOT EXISTS` que deja fuera un comprobante 6, 11, 2006 o 2011 cuyo par de
cancelación (6 con 2006, 11 con 2011, mismo número) está activo. La de nómina
2026 agrega `det.bodega_ubicacion` y `det.cedula_catastral`, y, no agrupado,
agrupa por `CASE WHEN det.cedula_catastral IS NOT NULL AND det.cedula_catastral != ''
THEN det.cedula_catastral ELSE det.tercero END, det.id_comp`.

Por cada movimiento se buscan el nombre del tipo (`tipo_comprobante.codigo`,
comparado como número) y el del tercero (`terceros.cedulanit`, como
`buscatercero()`), y se recorre la lista una vez más aplicando el filtro del
tipo y el cruce de su pantalla. Los ids de tesorería son `FLOAT` o `DOUBLE` y
los del comprobante `DOUBLE`: se comparan como números, como lo hacían las
páginas legacy. Una consulta que falla (una tabla o columna que no tiene una
entidad antigua) no avisa: queda sin filas, como en las páginas legacy.

## Errores de la lógica legacy que se conservaron

1. **El orden de los empates no está definido.** Las consultas ordenan solo
   por fecha (agrupado) o por fecha y tipo (no agrupado), y MariaDB no ordena
   igual los empates en dos ejecuciones (incluso de la propia consulta
   legacy, entre conexiones). Lo mismo pasa con las columnas que no están en
   el `GROUP BY` (centro de costo, detalle y, agrupado, tercero): el valor sale
   de una línea cualquiera del grupo. Ni la página legacy ni la nueva los
   fijan. Las de nómina, además, calculan el saldo acumulado en ese orden.
2. **Los saldos iniciales no cuentan.** Las páginas legacy calculaban el saldo
   inicial de la cuenta con consultas que nunca se mostraban: una con un error
   de digitación (`AMD` en vez de `AND`), que no se ejecutaba, otra del
   comprobante 102, y la lista de cuentas homologadas. Ninguna llega a la
   pantalla, y no se reproducen. En nómina el saldo parte de cero
   (`$saldant = 0`, con el cálculo del saldo inicial comentado).
3. **La reversión nunca se aplica.** `$_POST['sinReversion']` no existe en
   ningún formulario: la condición es siempre `det.id_comp NOT IN ('')`, que
   además deja fuera las líneas con `id_comp` vacío o nulo.
4. **El centro de costo `LIKE '%%'` deja fuera las líneas sin centro de
   costo** (nulo).
5. **El tipo 7 (saldo inicial) se excluye desde 2018:** la condición mira el
   año de la **fecha inicial**, no el de cada fecha.
6. **«Agrupado» solo agrupa de otra forma:** no agrupado es una fila por tercero
   y `id_comp` (un comprobante con dos terceros sale dos veces); agrupado, una
   por comprobante, con el tercero de una línea cualquiera.
7. **Liquidación ingresos: el tipo de comprobante lleva la posición.** La
   columna dice `{x} {código} - {nombre}`, donde `x` es el lugar del
   movimiento en la lista completa (cuenta también los que no se listan).
8. **Liquidación ingresos: las reversiones.** Un 26 o 28 no sale si hay un
   comprobante 2026 o 2028 con el mismo número y fecha en el periodo, **sea
   cual sea su estado** (incluso anulado).
9. **El filtro de tipo es laxo** (`in_array` sin modo estricto) y deja fuera
   los demás tipos.
10. **Los números cruzados se unen sin revisar.** Si un documento de origen
    no tiene comprobante o líneas en la cuenta, su número queda vacío y, si
    siguen otros, la lista termina en guion (`70 - `): las páginas de
    liquidación, obligación y egresos unían lo que devolviera la consulta.
    Las de nómina saltan los que no tienen número (`!empty`).
11. **El resaltado** reconoce la primera fila con el id (y el de números
    múltiples no existe). En **liquidación ingresos - recibos de caja**, para
    el reconocimiento de ICA (tipo 3), al entrar resalta `14_{números}` y al
    salir limpia `5_{números}`: un prefijo errado de la página legacy, que
    deja el resaltado sin efecto.
12. **Recibos de caja, tipo 5.** Sale solo si existe un recibo con ese número
    **del tipo elegido** (`tipo = tipoB`), y sin cruce; si no, no sale.
13. **Los cruces de los tipos 1, 3 y 2** buscan el tipo de recibo `'1'`, `'2'` y
    `'3'`: el reconocimiento de ICA (3) busca los recibos de tipo `'2'` y los
    otros ingresos (2), los de tipo `'3'`.
14. **Egresos - obligación suma al revés** (crédito menos débito) y su diferencia
    es débito - crédito - valor; obligación - egresos suma débito menos
    crédito y su diferencia es crédito - débito - valor.
15. **Nómina: ningún corte de 2025 a 2026 en el código.** Las dos páginas solo
    se distinguen en el título: la de 2026 sigue la liquidación por
    `humnomina_aprobado` (el id de la orden es `id_nom` si `id_solicitud` es 0,
    si no `id_aprob`; sin fila de aprobación, vacío), busca el tercero por
    `ntercero_det` cuando la línea trae cédula catastral y limita el
    comprobante de egreso a la bodega de la orden; el detalle lleva
    ` - {tercero de la cédula catastral}` (no si la cédula es `0`). La de hasta
    2025 no hace nada de eso. No se fusionaron por vigencia.
16. **Nómina: el saldo acumulado corre sobre todos los movimientos,** incluidos
    los que no son de tipo 4 ni 17, y en el orden (no definido, ver 1) de la
    consulta.
17. **Nómina: el rosado** marca los tipos distintos de 17 y de 4, sin importar
    la diferencia; una liquidación con diferencia no se colorea.
18. **Las dos pantallas del menú de nómina** quedaban con un `Nuevo` que
    apuntaba a la otra página de nómina; ahora cada una abre una nueva de sí
    misma.
19. **Tipo por defecto.** La primera carga de las cuatro primeras páginas dejaba
    el tipo en `0`, un valor que no es de ninguna lista y que, si llegaba al
    servidor, terminaba en un error de PHP; la lista del navegador envía el
    primero. La pantalla nueva solo ofrece los tipos válidos.
20. **El código de colores muerto:** la celda amarilla `#e6b33d` de las
    páginas de liquidación y obligación (una fila de otro tipo) no llegaba a
    imprimirse.
21. **La validación de fechas legacy** comparaba los textos `dd/mm/aaaa`, así
    que avisaba mal con años distintos. La nueva valida fechas reales.

## Qué cambió

Las filas, sus textos, sus montos y el resaltado son los mismos. Cambió lo
siguiente:

- **Pantalla:** una sola vista para las seis, con la leyenda de la fuente, el
  número de movimientos en el título de la tabla y los filtros plegables. Las
  páginas legacy esperaban al botón **Generar informe**; la nueva espera a
  **Comparar** (o a la URL con fechas y cuenta). Pide la cuenta.
- **Consultas:** son preparadas.
- **Fechas:** se piden como fecha real (`aaaa-mm-dd`) y se validan, como las
  demás pantallas nuevas; las muestra `dd/mm/aaaa` (las legacy imprimían
  `aaaa-mm-dd`).
- **Valores:** `$1.234,56` en vez de `1,234.56`.
- **Textos:** el detalle y el tipo van en minúscula con mayúscula inicial; el
  tercero se muestra tal cual. El encabezado de la columna cruzada dice
  Recaudo, Recibo de caja, Egreso u Obligación según la pantalla (las legacy
  decían siempre «Recaudo» o «Egreso»).
- **Permiso:** se exige el de la opción Estado comprobantes.
- **Excel:** nuevo (ver arriba). Se quitan los botones muertos de Excel y PDF.
- **Botones:** **Nuevo**, **Exportar Excel**, **Nueva ventana**, **Duplicar
  pantalla** y **Atrás** están en la barra. El enlace **Cerrar** no pasa, como
  en las demás pantallas nuevas. Los **Agenda** y **Exportar PDF** (muerto) no
  pasan.
- **Colores:** el rosado de nómina es el morado pastel de la paleta de la
  interfaz, con su leyenda.

## Cómo se comprobó

Los tests (`tests/Unit/Modules/Contabilidad/ComparacionDocumentoOrigen/`) cubren cada
pantalla, cada regla de cruce y cada error sobre una base desechable, y el
Excel.

Además, se extrajo el código de las seis páginas legacy tal cual (consultas,
cruces, estilos y atributos de resaltado) y se comparó fila por fila con la
clase nueva sobre las seis bases locales (financiero, san_juan_alcal,
cubarral_alcal, cubarral_servicios, aguas_castillo y santa_rosalia_alcal): por
pantalla y tipo, las tres cuentas con más movimientos de sus tipos (más la de
más movimientos de cada tipo), agrupado SI y NO, y los rangos de todo el
historial, cada año de 2018 a 2026, marzo de 2025 y un rango invertido. Cada
fila se compara en id, celdas, color, resaltado y clic; el empate del orden y las
columnas que no están en el `GROUP BY` (ver el error 1) se comparan como en
cada grupo de empate (mismo conjunto de filas, y el valor de una línea del
comprobante).

Resultado: **3.840 casos y 2.813.272 filas, todas iguales** (0 diferencias). Por
pantalla (casos y filas, sumando las seis bases):

| Pantalla | Casos | Filas |
|---|---:|---:|
| Liquidación ingresos - recaudo transferencia o ingresos internos | 744 | 76.458 |
| Liquidación ingresos - recibos de caja | 1.320 | 477.972 |
| Obligación - egresos | 456 | 220.878 |
| Egresos - obligación | 456 | 220.878 |
| Nómina - egresos hasta 2025 | 432 | 907.968 |
| Nómina - egresos 2026 | 432 | 909.118 |

En 339 casos (cubarral_servicios, santa_rosalia_alcal y aguas_castillo) hubo
filas de un grupo de empate o con columnas fuera del `GROUP BY` que salen
distintas entre dos ejecuciones de la propia consulta legacy; en ellas se
comprobó el conjunto de filas y que el valor impreso fuera el de una línea del
comprobante (error 1).
## Librería Ideal 10 (29 de diciembre de 2026)

La pantalla usa solo las piezas del [stylebook](../stylebook.md). No cambian
las filas, los valores, los permisos ni el Excel. Lo que se ve distinto, por
encima de lo que digan las secciones anteriores sobre textos, colores y botones:

- el botón **Exportar Excel** sale cuando ya hay un informe generado;
- el botón de los filtros es **Generar**;
- los valores llevan el signo `$`, y los nombres y conceptos se muestran como
  están guardados, en mayúscula;
- lo que falta para generar se señala en cada campo;
- las filas se marcan con los tonos de la librería, y la leyenda va a la
  derecha del título: en nómina, Otro tipo en azul;
- el resaltado de los documentos cruzados usa el tono ámbar y sale al pasar el
  puntero por los números, no por toda la celda;
- la cuenta se busca con el botón de la lupa o con doble clic, y su nombre va
  debajo del campo;
- un tipo que no está en el catálogo avisa al hacer doble clic que no se puede
  abrir, en vez de no hacer nada.

