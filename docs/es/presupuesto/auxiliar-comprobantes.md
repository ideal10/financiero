# Auxiliar por comprobante (Presupuesto)

Lista los comprobantes que suman en una celda de la ejecución de gastos o de
inversión: las disponibilidades, compromisos, obligaciones o egresos del
rubro. Cada uno sale con su valor, sus reversiones y la cadena de documentos a
la que pertenece. Tiene PDF y Excel.

| Pantalla | Antes | Ruta nueva |
|---|---|---|
| Auxiliar por comprobante | `/ccp-auxiliarporcomprobante.php` | `/presupuesto/reportes/auxiliar/comprobantes` |

No tiene opción de menú: se abre con doble clic en la disponibilidad, los
compromisos, las obligaciones o los pagos de una fila de la [ejecución
general](ejecucion-gastos-general.md) o de la [de
inversión](ejecucion-inversion.md) o de la [CUIPO](ejecucion-cuipo.md). Pide
permiso `r` de alguna de esas opciones; la legacy no pedía ninguno. La URL vieja redirige a la nueva con la
misma consulta, porque la abre también la ejecución legacy que sigue
abierta (`ccp-ejecucionpresupuestal-vue-copy`).

> Lo pagado sale de lo que cada egreso pagó de cada rubro (`PagosSql`), así que una
> obligación pagada por partes no se cuenta dos veces: ver
> [egresos](../tesoreria/egresos.md#tablas-nuevas-y-reportes).

## Qué hace

1. **Filtros**:
   - el tipo de comprobante (Disponibilidades, Compromisos, Obligaciones,
     Egresos), que se puede cambiar sin volver a la ejecución;
   - las fechas;
   - "Una fila por cuenta", el "Detallado por cuenta" de la legacy.

   Encima va el rubro: la cuenta, o el indicador, el BPIN y la cuenta.
   Debajo, la fuente, la dependencia, la vigencia del gasto y el medio de
   pago, con sus nombres. La pantalla genera al abrir.
2. **Resumen**: valor, reversado y neto. El neto es el valor de la celda de la
   ejecución.
3. **Tabla**, con las columnas de la legacy: número, fecha, objeto, tipo de
   movimiento, cuenta CCPET, CPC, valor, valor reversado, CDP, RP, CxP y
   egreso.
   - Cada número es un enlace al documento. Abren:
     - el CDP y el RP, en su pantalla nueva;
     - la orden de pago, en `teso-egresoverccpet.php`;
     - la nómina, en `hum-liquidarnominamirar.php`;
     - el egreso, en `tesoreria/pagos/egresos/ver`;
     - el egreso de nómina, en `teso-pagonominaver.php`.
   - Las reversiones van en rojo y las filas de nómina llevan la marca
     "Nómina".
   - Se puede buscar por número, objeto, cuenta, CPC o cualquier documento de
     la cadena.
   - Al pie va el total de lo que se ve.

## Reglas

Se conserva de la legacy (cada punto tiene su prueba en
`AuxiliarComprobantesQueryTest`):

- Los parámetros de la URL: `tipo_comprobante`, `fechaIni`, `fechaFin`
  (`dd/mm/aaaa`), `seccion_presupuestal`, `medio_pago`, `vigencia_gasto`,
  `fuente`, `cuenta_f`, `bpim_inv` y `programatico_inv`. `-1` o `todos` no
  filtra.
- Disponibilidades y compromisos van en una fila por documento y movimiento.
  El 201 va en Valor y cada reversión en Valor reversado. La cuenta y el CPC
  son los de la primera línea del rubro. Con "Una fila por cuenta", sale una
  fila por cuenta.
- La cuenta se compara por el comienzo (`LIKE 'cuenta%'`). La fuente, el BPIN
  y el indicador se comparan exactos aunque estén vacíos, así que en
  funcionamiento solo entran las líneas sin BPIN.
- La cadena de documentos:
  - los RP del CDP;
  - las órdenes de pago de esos RP y sus egresos;
  - las nóminas del RP (`hum_nom_cdp_rp`) y sus egresos de nómina.

  En la cadena salen todos los documentos, también los anulados. Si una fila
  no tiene órdenes, la columna CxP muestra las nóminas; si no tiene egresos,
  la columna Egreso muestra los de nómina.
- Las obligaciones son las órdenes de pago y, después, las de nómina. Los
  egresos son los de tesorería y, después, los de nómina.
- El nombre del CPC sale de servicios si el código empieza por 5 o más, y de
  bienes transportables si no.

### Diferencias deliberadas con la legacy

El auxiliar sigue las reglas de la ejecución nueva para que el neto sea el
valor de la celda. La legacy listaba otros documentos y su total no cuadraba
con la ejecución.

- **Órdenes y egresos anulados o reversados no entran.** La legacy los
  listaba con su valor. En 2026, un proyecto sumaba 4.193.668.574 de egresos
  con dos anulados, cuando eran 2.830.563.974.
- **Una reversión suma sus líneas 4xx aunque el tipo no sea el de la
  cabecera.** La legacy unía el tipo exacto, así que un RP reversado con
  cabecera 401 y líneas 402 seguía vivo: en 2026, dos rubros de la deuda
  mostraban 34.047.610 y 13.110.742 de más.
- **En inversión solo entran los documentos con su 201 en el rango**, sin la
  reversión de uno anterior. En funcionamiento, si el rubro no tiene ningún
  201 en el rango, no sale nada. La legacy listaba toda reversión del rango.
- **La obligación de nómina** es el RP de la nómina aprobada no anulada: sus
  líneas del rubro menos sus reversiones del rango, por la fecha del RP. Una
  nómina aprobada dos veces cuenta una vez. La legacy sumaba también las
  líneas reversadas y tomaba la fecha de la nómina.
- **Egresos de nómina**: solo los activos, sin los tipos SE, PE, DS, RE y FS.
- **Dependencia, medio de pago y vigencia del gasto se comparan exactos.** La
  legacy usaba `LIKE '%valor%'`, y la dependencia 16 traía también la 160.
- **Vigencia**: la de las dos fechas. La legacy tomaba la de la fecha inicial
  y no veía los documentos del año siguiente.
- **En inversión, una fila de proyecto sin cuenta lee la 2.3**, como la
  ejecución de inversión. Las ejecuciones nuevas mandan `cuenta_f=2.3`.
- **Cadena de documentos**: los números no se repiten. La legacy repetía el RP
  una vez por cada reversión.
- **Excel**: lo arma el servidor, con las columnas CxP y Egreso completas. La
  legacy solo copiaba las de nómina y dejaba vacías las órdenes y los
  egresos. Se agrega un PDF.
- **Fechas**: se validan. La legacy, sin fechas, leía todo el año.
- **Base de la red**: el auxiliar lee la base de la red de la dependencia,
  como la ejecución. La legacy leía solo la propia.

## Dónde está el código

- `modules/Presupuesto/AuxiliarComprobantes/`:
  - `FiltrosComprobantes`;
  - `Comprobante`, una fila;
  - `AuxiliarComprobantes`, el resultado con sus totales;
  - `AuxiliarComprobantesQuery`;
  - `AuxiliarComprobantesPdf` y `AuxiliarComprobantesSpreadsheet`.
- El controlador es
  `app/Http/Controllers/Presupuesto/Reportes/Detalle/AuxiliarComprobantesController.php`.
  Lee la base de la red con `ConRedPresupuestal`.
- La vista es `Vistas/Presupuesto/Reportes/Detalle/auxiliar-comprobantes.php`
  y el JS es `assets/js/Presupuesto/Reportes/Detalle/auxiliar_comprobantes.js`.
  Los estilos están en la sección "Auxiliar por comprobante" de
  `css/style.css`.
- Las pruebas están en `tests/Unit/Modules/Presupuesto/AuxiliarComprobantes/`.

## Endpoints

| Método | Ruta | Qué hace |
|---|---|---|
| GET | `ccp-auxiliarporcomprobante` | Redirige a la nueva con la misma consulta |
| GET | `presupuesto/reportes/auxiliar/comprobantes` | La pantalla |
| POST | `…/datos` | Los comprobantes, el resumen y el encabezado (los parámetros de arriba y `por_cuenta`) |
| GET | `…/pdf`, `…/excel` | Los archivos, con los mismos parámetros |

## Enlaces viejos

Se borraron:

- `ccp-auxiliarporcomprobante.php`;
- `presupuesto_ccpet/AuxiliarGastos/ccp-auxiliarporcomprobante.js`;
- `ccp-auxiliarporcomprobantedata.php`;
- `ccp-excelAuxiliarComprobante.php`.

Algunos JS legacy tienen comentada la URL de ese backend; no la usan.

## Cómo se verificó

- **Contra la ejecución nueva**: el neto del auxiliar coincidió con la celda
  de disponibilidad, compromisos, obligaciones y pagos en todos los rubros de
  funcionamiento y proyectos de inversión de la dependencia 16, en cinco
  rangos:

  | Rango | Celdas |
  |---|---|
  | 2026 completo | 569 |
  | 2025 completo | 780 |
  | Marzo a junio de 2025 | 374 |
  | Febrero a mayo de 2026 | 264 |
  | Diciembre de 2025 a enero de 2026 | 454 |

- **Contra la legacy, 2026**: coincidieron todas las disponibilidades y todos
  los compromisos de inversión. También coincidieron 40 de 42 compromisos de
  funcionamiento; los otros dos son RP reversados con líneas 402. Las
  obligaciones y los egresos difieren donde hay órdenes o egresos anulados,
  y en la nómina.
- **Pruebas unitarias** del módulo con base desechable, y de las rutas
  (`RoutingTest`).
- **Pendiente**: revisar la pantalla en el navegador, en particular:
  - el doble clic desde las dos ejecuciones;
  - la redirección desde la URL vieja;
  - los enlaces de la cadena;
  - el cambio de tipo;
  - el PDF y el Excel.
