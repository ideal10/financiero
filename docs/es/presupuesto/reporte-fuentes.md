# Reporte por fuente de recursos (Presupuesto)

El presupuesto de ingresos y de gastos de cada fuente, lo recaudado y lo pagado,
para ver qué fuentes no cuadran y cuáles pagaron más de lo que recaudaron. Tiene
gráficas, PDF y Excel.

| Pantalla | Ruta | Permiso |
|---|---|---|
| Reportes > Reporte por fuente de recursos | `/presupuesto/reportes/ejecuciones/fuentes` | `r` de `ccp-reporteFuentesRecursos` (la opción de siempre) |

## Qué hace

1. **Filtros**: fechas (del 1 de enero a hoy al abrir), vigencia del gasto (la
   actual al abrir) y fuentes. Los dos últimos admiten varias opciones; ninguna es
   todas.
2. **Resumen**: definitivo de ingresos y de gastos, recaudos, pagos y diferencia.
3. **Tabla**: una fila por fuente y vigencia del gasto, con inicial, adición,
   reducción, traslados y definitivo de ingresos y de gastos, recaudo, pago y
   diferencia. En rojo, las parejas que no son iguales y la diferencia negativa.
   Se puede buscar o ver solo las que no cuadran; el total es el de lo que se ve.
4. **Gráficas**: superávit o déficit de caja, participación en el recaudo (las
   fuentes del 5 % o menos van juntas) y recaudo por fuente.
5. **PDF y Excel**: con los filtros de la última consulta, sin la búsqueda. El PDF
   va sin decimales.

## Reglas

| Valor | De dónde sale |
|---|---|
| Ingresos y recaudo | Los movimientos de la [ejecución de ingresos](ejecucion-ingresos.md) |
| Gastos y pago | Los de la [ejecución de gastos](ejecucion-gastos-general.md) |
| Definitivo | Inicial + adiciones − reducciones, y en gastos + créditos − contracréditos |
| Diferencia | Recaudo − pago |

Se conserva de la legacy (con prueba en `tests/Unit/Modules/Presupuesto/ReporteFuentes/`):

- La fuente es lo que va antes del primer `_`: `1.2.3.2.03_01` suma en
  `1.2.3.2.03`.
- El presupuesto inicial es el de los años del rango, aunque el rango no los
  cubra enteros. Lo demás cuenta por su fecha.
- Suma todas las bases de la red que entran al reporte CUIPO.

### Diferencias deliberadas con la legacy

- **Las reducciones van en su columna.** La legacy ponía las de ingresos en gastos y
  al revés, y con ellas calculaba los dos definitivos.
- **Los pagos son los de la ejecución de gastos y los del [PAC](reporte-pac.md).** La
  legacy sumaba los egresos anulados, contaba dos veces los reversados en vez de
  restarlos y sumaba órdenes de otras vigencias.
- **Los recaudos son los de la ejecución de ingresos**: solo los de la vigencia de
  su fecha, y con los orígenes que la legacy no leía (bienes y servicios, tránsito…).
- **Recaudos y pagos de toda la red.** La legacy leía la red para el presupuesto y las
  gráficas, pero solo la base propia para estas dos columnas.
- **Las gráficas usan los datos de la tabla.** La legacy las leía de la vista
  `vw_reporte_fuentes`, y daban otros pagos que la tabla.
- **Vigencia del gasto**: varias, "Todas" y las que faltaban en la lista.
- **Lo que no tiene fuente** sale al final, en la fila "Sin fuente registrada".
- **Aviso** de las bases de la red que no se pudieron leer.
- **PDF y Excel** se calculan en el servidor, y traen total; la legacy imprimía los
  valores que mandaba el navegador.
- **Se quita la tarjeta "Tiempo de respuesta".**

## Dónde está el código

- `modules/Presupuesto/ReporteFuentes/`: `ReporteFuentesQuery`, `ReporteFuentes`
  (totales y descuadres), `FilaFuente`, `ReporteFuentesPdf` y
  `ReporteFuentesSpreadsheet`. Los filtros son los del PAC (`FiltrosReportePac`).
- Controlador:
  `app/Http/Controllers/Presupuesto/Reportes/Ejecuciones/ReporteFuentesController.php`.
- Vista: `Vistas/Presupuesto/Reportes/Ejecuciones/reporte-fuentes.php`. JS:
  `assets/js/Presupuesto/Reportes/Ejecuciones/reporte_fuentes.js`.

## Endpoints

| Método | Ruta | Qué hace |
|---|---|---|
| GET | `presupuesto/reportes/ejecuciones/fuentes` | La pantalla |
| POST | `…/opciones` | Las listas de los filtros y las fechas por defecto |
| POST | `…/datos` | Filas, totales y bases sin leer (`fecha_inicial`, `fecha_final`, `vigencia_gasto[]`, `fuentes[]`) |
| GET | `…/pdf`, `…/excel` | Los archivos, con los mismos parámetros |

## Enlaces viejos

`ccp-reporteFuentesRecursos` (la opción del menú) redirige a la pantalla nueva. Se
borraron `ccp-reporteFuentesRecursos.php` y `presupuesto_ccpet/reporte_fuentes/`. La
vista `vw_reporte_fuentes` ya no la lee ninguna pantalla.

## Cómo se verificó

En una base con datos reales, con el código legacy y el nuevo, fuente por fuente, de
2021 a 2026 y con la vigencia del gasto 1. Inicial, adiciones, reducciones (cambiadas
de columna) y traslados son iguales al centavo en todas las fuentes. Recaudos y pagos
son los de las dos ejecuciones:

| Año | Recaudos legacy | Recaudos nuevos | Pagos legacy | Pagos nuevos |
|---|---|---|---|---|
| 2022 | 2.208.482.872,56 | 2.179.400.410,56 | 10.585.209.225,51 | 10.239.228.940,58 |
| 2023 | 14.411.773.264,75 | 14.411.629.788,75 | 13.109.732.537,21 | 12.329.576.238,07 |
| 2024 | 16.547.162.771,33 | 16.611.109.064,33 | 13.096.939.051,88 | 12.528.289.493,54 |
| 2025 | 16.898.411.188,72 | 16.898.383.188,72 | 16.331.094.116,56 | 15.469.070.934,58 |
| 2026 (al 21 de diciembre) | 22.235.723.654,58 | 22.228.463.654,58 | 21.329.042.549,34 | 18.379.860.413,27 |
