# Reporte de compromisos (Presupuesto)

Lista los registros presupuestales (RP) de un rango de fechas, uno por rubro,
con lo comprometido, lo obligado, lo pagado y los saldos. Tiene PDF y Excel.

| Pantalla | Ruta | Permiso |
|---|---|---|
| Reportes > Reporte compromisos | `/presupuesto/reportes/otros/consolidado-rp` (la misma de antes) | `r` de `presupuesto/reportes/otros/consolidado-rp` |

> Lo pagado sale de lo que cada egreso pagó de cada rubro (`PagosSql`), así que una
> obligación pagada por partes no se cuenta dos veces: ver
> [egresos](../tesoreria/egresos.md#tablas-nuevas-y-reportes).

## Qué hace

1. **Filtros**: fechas (del 1 de enero a hoy al abrir), dependencia, vigencia
   del gasto, tipo de gasto, saldo del compromiso y por pagar.
   Dependencia y vigencia del gasto admiten varias opciones; ninguna es todas.
2. **Resumen**: los cinco totales.
3. **Tabla**: RP, rubro, descripción, fecha, CDP, documento, nombre, objeto,
   contrato, compromiso, obligaciones, saldo del compromiso, pagos y por pagar.
   El RP y el CDP abren su pantalla de consulta. Se puede buscar, y el total al
   pie es el de las filas que se ven.
   Si hay egresos que no llevan a un RP con rubros, un aviso encima dice cuántos
   son y cuánto suman; al abrirlo los lista con su motivo.
4. **Gráficas**: cuántos RP se expidieron cada mes y por cuánto, sin descontar
   reversiones: su total no es el de la columna Compromiso. Siguen los filtros,
   no la búsqueda. En un rango de varios años, cada mes lleva su año.
5. **PDF y Excel**: con los filtros de la última consulta generada, sin la
   búsqueda. El PDF recorta la descripción y el objeto; el Excel los trae
   completos.

## Reglas

| Columna | De dónde sale |
|---|---|
| Compromiso | Líneas 201 del RP menos sus reversiones (4xx) del rango |
| Obligaciones | Órdenes de pago del rango, sin anuladas ni reversadas; en un RP de nómina aprobada, además, el compromiso neto |
| Pagos | Egresos del rango, sin anulados ni reversados, por las líneas de su orden; egresos de nómina por lo devengado, sin los tipos SE, PE, DS, RE y FS |
| Saldo compromiso | Compromiso − obligaciones |
| Por pagar | Obligaciones − pagos |

Las órdenes y los egresos se enlazan con su RP así (`RepartoRubros`,
`PagoSinRp`):

- Si el rubro coincide con uno del RP, suman en esa fila.
- Si no coincide (nóminas sin fuente o sin BPIN, órdenes con otro medio de
  pago), se reparten entre las filas de ese RP que tengan pendiente, primero las
  de la misma cuenta. Lo que sobre queda en la primera, en negativo. El total
  del RP es exacto; su reparto por rubro es una aproximación.
- El egreso de nómina se enlaza por la aprobación que guardan sus líneas, no por
  la del encabezado.
- El egreso cuya nómina no tiene aprobación vigente, cuyo RP no existe o cuyo RP
  no tiene rubros no suma en ninguna fila: sale en el aviso, en pantalla, PDF y
  Excel. Su RP puede aparecer por pagar sin estarlo. El aviso solo mira las
  fechas, no los demás filtros.
- El egreso de un RP anterior al rango no suma ni se avisa: ese RP no está en el
  reporte.

Se conserva de la legacy (con prueba en `ConsolidadoRpQueryTest` o
`ConsolidadoRpTest`):

- Una fila por RP, rubro y CPC. El CPC no se muestra, así que un RP puede tener
  dos filas que parecen iguales.
- Entran los RP expedidos en el rango. Cada reversión, orden y egreso cuenta
  por su propia fecha.
- El tipo de gasto se compara por el comienzo de la cuenta.
- "Con saldo" es mayor que cero y "Sin saldo" es cero. Un valor negativo solo
  sale con "Todo".
- Un RP cuyo tercero no existe en `terceros` sale sin nombre.

### Diferencias deliberadas con la legacy

- **Las reversiones restan.** La legacy las consultaba sin la cuenta, no las
  encontraba y mostraba el compromiso bruto. La página anterior a esa
  (`ccpet-informe-consolidado-rp`) sí las restaba.
- **Los pagos de un rubro con meta suman.** La legacy los buscaba sin la meta y
  daban cero.
- **Lo pagado u obligado con otro rubro que el del RP suma.** La legacy lo perdía
  y el RP salía por pagar.
- **Gráficas por mes**, como las del reporte de disponibilidades. La legacy no
  las tenía.
- **Los egresos sin RP se avisan.** La legacy no decía nada.
- **La nómina** descuenta lo reversado de su RP, y su obligación y su pago
  cuentan una vez aunque se aprobara dos veces.
- **Un egreso grabado con otra vigencia que su orden** cuenta por su fecha. La
  legacy lo perdía.
- **La vigencia identifica al RP.** En un rango de dos años la legacy juntaba en
  una fila los RP del mismo número.
- **Dependencia y vigencia del gasto exactas.** Con `LIKE '16%'` entraba la 160.
- **Lista de vigencias del gasto**: la de `ccpet_vigenciadelgasto`. La legacy
  tenía seis fijas y le faltaba la 7, pasivos exigibles.
- **Excel**: valores como números, con la descripción (salía vacía) y con los
  filtros de saldo y por pagar (no se aplicaban). Se agrega el PDF.
- **Permiso**: usa su propia opción. La legacy cargaba además los permisos del
  reporte de disponibilidades.
- **Valores** con dos decimales y fechas `dd/mm/aaaa`, también en pantalla.
- **El filtro de área** no se conserva: la pantalla no lo mostraba y la consulta
  no lo usaba.

## Dónde está el código

- `modules/Presupuesto/ConsolidadoRp/`: `FiltrosConsolidadoRp`,
  `FilaConsolidadoRp`, `ConsolidadoRp` (el resultado con sus totales),
  `RepartoRubros`, `PagoSinRp`, `LineaRubro`, `ExpedidosPorMes` (las gráficas), `ConsolidadoRpQuery`,
  `ConsolidadoRpPdf` y `ConsolidadoRpSpreadsheet`. El
  [reporte de disponibilidades](consolidado-cdp.md) usa los filtros,
  `ExpedidosPorMes` y `ConsolidadoRpQuery::valores()`. El
  código y el nombre del rubro los arma `Modificaciones\CatalogoRubros`.
- Controlador:
  `app/Http/Controllers/Presupuesto/Reportes/Otros/ConsolidadoRpController.php`.
- Vista: `Vistas/Presupuesto/Reportes/Otros/consolidado-rp.php`. JS:
  `assets/js/Presupuesto/Reportes/Otros/consolidado_rp.js`; las gráficas, en
  `expedidos_por_mes.js`, que comparte con disponibilidades. Estilos: "Reportes de
  compromisos y de disponibilidades" en `css/style.css`.
- Pruebas: `tests/Unit/Modules/Presupuesto/ConsolidadoRp/`.

## Endpoints

| Método | Ruta | Qué hace |
|---|---|---|
| GET | `presupuesto/reportes/otros/consolidado-rp` | La pantalla |
| POST | `…/opciones` | Las listas de los filtros y las fechas por defecto |
| POST | `…/datos` | Las filas y los totales (`fecha_inicial`, `fecha_final`, `dependencia[]`, `vigencia[]`, `tipo`, `filtro_saldo`, `filtro_pagar`) |
| GET | `…/pdf`, `…/excel` | Los archivos, con los mismos parámetros |

## Enlaces viejos

Se borraron `Modelos/Presupuesto/Reportes/Otros/ConsolidadoRpModel.php`,
`Vistas/Presupuesto/Reportes/Otros/consolidado-rp-excel.php` y la ruta
`presupuesto/reportes/otros/consolidado-rp-excel`, que solo usaba esta pantalla.

También se borraron, porque ya no tenían opción de menú ni enlaces:

- `ccpet-informe-consolidado-rp.php`, la versión anterior de este reporte;
- `ccpet-informe-consolidado-inv.php`, el mismo reporte solo con inversión. Tenía
  además programa, producto, fuente y detalle sectorial, que este reporte no
  trae como columnas;
- su backend en `presupuesto_ccpet/reportes/`: `ConsolidadoRpController.php`,
  `ConsolidadoRpExportController.php`, `ConsolidadoRpModel.php` y
  `functions_consolidado_rp.js`.

## Cómo se verificó

En una base con datos reales, año por año de 2021 a 2026, contra el modelo
legacy: las mismas filas y, antes de repartir lo de otros rubros, las mismas
obligaciones. Los nombres de los rubros
solo cambian en espacios invisibles. Las diferencias son las de arriba:

| Año | Filas | Compromiso legacy | Compromiso nuevo | Rubros con otro compromiso |
|---|---|---|---|---|
| 2021 | 1.088 | 12.017.712.789,85 | 12.013.222.549,85 | 2 |
| 2022 | 1.314 | 11.980.230.786,95 | 11.919.187.703,08 | 28 |
| 2023 | 1.586 | 14.801.843.443,17 | 13.928.104.886,50 | 42 |
| 2024 | 1.427 | 15.983.080.416,32 | 15.077.271.286,69 | 75 |
| 2025 | 1.672 | 17.864.319.394,07 | 17.175.296.390,65 | 93 |
| 2026 (al 21 de diciembre) | 2.007 | 26.909.178.308,39 | 26.741.865.848,31 | 26 |

El compromiso nuevo es igual, al centavo, al de `vw_ejecucion_gastos` en los
seis años.

### Frente a la ejecución de gastos

La ejecución suma los pagos por rubro y no mira su RP. En los años completos y
sin filtros:

| Año | Por pagar, reporte | Por pagar, ejecución | Por qué difieren |
|---|---|---|---|
| 2021 | 268.607.931,51 | 289.053.931,51 | La ejecución suma una orden sin RP (25.430.000) y, como pago, un egreso reversado (4.984.000) |
| 2022 | 60.432.991,00 | 13.328.902,00 | 19 egresos de nómina de RP sin rubros (47.104.089), en el aviso |
| 2023 | 78.433.575,91 | 78.433.575,91 | Iguales |
| 2024 | 334.141.795,00 | 334.141.795,00 | Iguales |
| 2025 | 756.102.987,67 | 756.102.987,67 | Iguales |
| 2026 (al 21 de diciembre) | 217.980.705,00 | 77.346.600,00 | 67 egresos de nómina en el aviso (156.011.205); y la ejecución no cuenta la planilla 591, pagada sin rubro (15.377.100) |

Esa base no maneja metas, así que los pagos de rubros con meta solo están
cubiertos por las pruebas unitarias.
