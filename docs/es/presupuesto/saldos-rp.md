# Saldos de registros presupuestales (Presupuesto)

Cuánto falta por ejecutar de cada registro presupuestal (RP): su valor a hoy menos
lo obligado, por rubro o acumulado por RP. Tiene Excel.

| Pantalla | Antes | Ruta | Permiso |
|---|---|---|---|
| Reportes > Reportes saldos Registros Presupuestales | `/ccp-saldosrp.php` | `/presupuesto/reportes/otros/saldos-rp` | `r` de la misma opción (`opciones.legacy.375`), que conserva los permisos ya dados |

## Qué hace

1. **Filtros**: número de contrato (todo o una parte) y fechas de expedición del RP,
   del 1 de enero a hoy al abrir. Hace falta el contrato o las dos fechas; con solo el
   contrato busca en todos los años.
2. **Por rubro o acumulado**: una fila por rubro, con cuenta, fuente, CPC, medio de
   pago, vigencia del gasto, BPIN, programático y sección; o una por RP.
3. **Todos o solo con saldo**: la segunda deja las filas con saldo por ejecutar mayor
   que cero; por rubro mira el de cada rubro y, acumulado, el del RP. Los negativos solo
   salen con Todos. La legacy no tenía este filtro.
4. **Tabla**: el RP y el CDP abren su pantalla de consulta. Se puede buscar en el
   resultado, y el total es el de las filas que se ven.
5. **Excel**: la vista elegida, con los filtros de la última consulta y sin la
   búsqueda.

## Reglas

| Columna | De dónde sale |
|---|---|
| Valor RP | Líneas 201 del RP menos todas sus reversiones (4xx) |
| Obligado | Órdenes de pago sin anuladas ni reversadas; en un RP de nómina aprobada, su valor |
| Saldo por ejecutar | Valor RP − obligado |

Los valores los calcula `ConsolidadoRpQuery::valores()`, el del [reporte de
compromisos](consolidado-rp.md), con su reparto de lo obligado en otro rubro. La
diferencia es la fecha: aquí las fechas solo eligen los RP y el saldo es el de hoy;
allá, las reversiones y órdenes posteriores al rango no cuentan.

Se conserva de la legacy (con prueba en `SaldosRpQueryTest`):

- Los RP anulados no salen; los reversados sí, en cero.
- Van del último al primero.
- El acumulado trae también los RP sin rubros, en cero.
- El RP de una nómina pagada (`hum_nom_cdp_rp`, `humnom_presupuestal` en `P`) está
  obligado aunque la aprobación apunte a otro RP. Pasa cuando el RP se anuló y se hizo
  de nuevo. El reporte de compromisos no lo mira: ahí ese RP sale con saldo.

### Diferencias deliberadas con la legacy

- **El acumulado resta las reversiones.** La legacy leía una columna que no existía y
  mostraba el RP bruto: por rubro y acumulado no daban lo mismo.
- **El rubro sigue la [configuración de rubros](parametros-rubro.md)** (desde diciembre
  de 2026). La legacy ponía todas las partes en inversión y solo la cuenta en lo demás.
- **Todas las reversiones restan.** Por rubro, la legacy solo tomaba la primera.
- **Las líneas de un RP con el mismo rubro son una fila.** La legacy restaba a cada
  una todas las órdenes de ese rubro, y el saldo salía negativo.
- **Las órdenes anuladas no obligan.** La legacy solo quitaba las reversadas.
- **La nómina aprobada obliga.** La legacy la buscaba en `humnom_presupuestal`, donde
  la nómina de 2026 ya no escribe: todos sus RP salían sin ejecutar.
- **Lo obligado con otro rubro que el del RP** se reparte entre los suyos.
- **La columna Pagos se llama Obligado**: siempre fueron órdenes de pago.
- **Entre varios años**, primero el más reciente. La legacy mezclaba los números.
- **Pide permiso** para los datos y el Excel, y las consultas van con parámetros.
- Total, buscador, enlaces a los documentos y fechas del año al abrir.

## Dónde está el código

- `modules/Presupuesto/SaldosRp/`: `SaldosRpQuery`, `FiltrosSaldosRp`, `SaldosRp` (el
  resultado con sus totales), `FilaSaldoRp`, `RubroRp`, `SaldosRpSpreadsheet`.
- Controlador: `app/Http/Controllers/Presupuesto/Reportes/Otros/SaldosRpController.php`.
- Vista: `Vistas/Presupuesto/Reportes/Otros/saldos-rp.php`. JS:
  `assets/js/Presupuesto/Reportes/Otros/saldos_rp.js`.
- Pruebas: `tests/Unit/Modules/Presupuesto/SaldosRp/`.

## Endpoints

| Método | Ruta | Qué hace |
|---|---|---|
| GET | `presupuesto/reportes/otros/saldos-rp` | La pantalla |
| POST | `…/datos` | Filas y totales (`fecha_inicial`, `fecha_final`, `contrato`, `acumulado`, `con_saldo`) |
| GET | `…/excel` | El Excel, con los mismos parámetros |

## Enlaces viejos

`ccp-saldosrp` (con o sin `.php`) redirige a la pantalla nueva. Se borraron
`ccp-saldosrp.php`, `ccp-buscarSaldosRpExcel.php` y, de `presupuesto_ccpet/contrato/`,
`ccp-saldosrp.js` y `ccp-saldosrp.php`.

También se retiraron, sin reemplazo ni redirección:

- **Reportes Registros Presupuestales - Contratos**: `ccp-buscarContratos.php`,
  `ccp-buscarContratosExcel.php` y su backend en `presupuesto_ccpet/contrato/`.
- **Gastos de inversión**, con "Por Sector" y "Reporte inversion por codigo indicador y
  meta PDM": `ccp-reportegastosinversion.php`, `ccp-reportegastosinversionsector.php`,
  `ccp-reportegastosinversionsectorexcel.php`,
  `ccp-reportegastosinversionprogramatico.php` y su backend en `vue/`.

Sus opciones quedan en estado 0 en `Variables.php`; las que no tienen llave las oculta
la migración `2026_12_22_000097_retire_presupuesto_report_options`.

## Cómo se verificó

En una base con datos reales, contra el backend legacy, año por año de 2021 a 2026: los
mismos RP y rubros, en el mismo orden y con los mismos textos (sin espacios sobrantes).
Por rubro, el valor de cada fila es igual, salvo las líneas repetidas (32), que ahora son
una, y las dos del RP 30 de 2026, que tiene dos reversiones. Acumulado:

| Año | RP | Obligado legacy | Obligado nuevo | Saldo legacy | Saldo nuevo |
|---|---|---|---|---|---|
| 2021 | 397 | 9.600.275.575,12 | 10.499.110.598,85 | 2.417.437.214,73 | 1.514.111.951,00 |
| 2022 | 505 | 10.861.750.678,73 | 10.861.413.075,73 | 1.118.480.108,22 | 1.057.774.627,35 |
| 2023 | 626 | 12.501.836.815,98 | 12.499.428.434,98 | 2.300.006.627,19 | 1.428.676.451,52 |
| 2024 | 603 | 14.265.355.472,24 | 14.261.674.633,24 | 1.713.792.922,08 | 811.664.631,45 |
| 2025 | 796 | 17.007.701.611,25 | 17.010.698.882,25 | 856.617.782,82 | 164.597.508,40 |
| 2026 (al 22 de diciembre) | 1.067 | 17.740.320.332,50 | 18.488.107.013,27 | 9.180.204.307,89 | 8.264.592.167,04 |

Lo obligado cambia en 550 RP: 466 de nómina suben porque está aprobada; 10 de 2021, porque
sus órdenes usan otro rubro; 49 bajan, con órdenes anuladas; 7, con órdenes contadas varias
veces; y 18 de nómina, porque la legacy pasaba del valor del RP.
