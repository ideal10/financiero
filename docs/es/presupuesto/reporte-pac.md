# Reporte PAC (Presupuesto)

Lo recaudado y lo pagado de cada fuente por mes, y su diferencia, para seguir el
Programa Anual Mensualizado de Caja. Tiene gráficas, una proyección del año, PDF
y Excel.

| Pantalla | Ruta | Permiso |
|---|---|---|
| Reportes > Reporte PAC | `/presupuesto/reportes/ejecuciones/pac` | `r` de `ccp-reportepac` (la opción de siempre) |

> Lo pagado sale de lo que cada egreso pagó de cada rubro (`PagosSql`), así que una
> obligación pagada por partes no se cuenta dos veces: ver
> [egresos](../tesoreria/egresos.md#tablas-nuevas-y-reportes).

## Qué hace

1. **Filtros**: fechas (del 1 de enero a hoy al abrir), vigencia del gasto (la
   actual al abrir) y fuentes. Los dos admiten varias opciones; sin elegir ninguna entran todas.
2. **Resumen**: recaudos, pagos y diferencia del rango.
3. **Tabla**: tres secciones (recaudos, pagos y diferencias) con una fila por
   fuente, una columna por mes con movimiento y el total. Se puede buscar una
   fuente; los totales son los de las filas que se ven.
4. **Gráficas**: recaudos y pagos de cada mes.
5. **Proyección**: los meses completos del año y la estimación de los que faltan.
6. **PDF y Excel**: con los filtros de la última consulta generada, sin la
   búsqueda. El PDF parte los meses en tablas de seis.

## Reglas

| Valor | De dónde sale |
|---|---|
| Recaudos | Los de la [ejecución de ingresos](ejecucion-ingresos.md), leídos mes a mes con su misma consulta |
| Pagos | Egresos no anulados ni reversados, por el valor de su orden, y egresos de nómina por lo devengado, sin los tipos SE, PE, DS, RE y FS. Son las reglas de la ejecución de gastos |
| Diferencia | Recaudo − pago |

Se conserva de la legacy (con prueba en `tests/Unit/Modules/Presupuesto/ReportePac/`):

- **Lo pagado de otra vigencia no entra**: un egreso de 2026 que paga una orden de
  2025 no está en el PAC de ningún año. Tampoco está en la ejecución de gastos.
- Las líneas de nómina sin cuenta presupuestal no entran.
- Solo salen los meses con movimiento.
- La proyección es una regresión por mínimos cuadrados con el mes y si cierra
  trimestre, sin valores negativos. Pide cuatro meses con recaudos y cuatro con
  pagos.

### Diferencias deliberadas con la legacy

- **Los recaudos y la nómina también son solo de la vigencia de su fecha**, como
  en las ejecuciones. La legacy sumaba, por ejemplo, retenciones de 2024 en un
  egreso de 2026.
- **La nómina de inversión sin BPIN es un pago.** La legacy la omitía.
- **Lo que no tiene fuente** sale al final, en la fila "Sin fuente registrada". La
  legacy lo omitía.
- **Las gráficas y la proyección usan los datos de la tabla.** La legacy los leía
  de la vista `vw_reporte_pac`, con los meses enteros aunque el rango los cortara.
- **La proyección es del año de la fecha final.** La legacy proyectaba siempre
  2026. Aprende solo de los meses completos del rango; la legacy contaba en cero
  los anteriores a la fecha inicial.
- **Rangos de varios años**: suman lo mismo que cada año por separado.
- **Fuentes exactas**: la legacy comparaba el comienzo del código, y una fuente con
  sufijo (`1.2.3.2.03_01`) duplicaba a la otra. Ahora se ordenan por código.
- **Vigencia del gasto**: con "Todas" y la 7, que no estaban.
- **PDF y Excel** se calculan en el servidor; la legacy imprimía los valores que
  mandaba el navegador. El Excel ya no se rompe con más de catorce meses y trae
  totales.
- **Se quita la tarjeta "Tiempo de respuesta".**

## Dónde está el código

- `modules/Presupuesto/ReportePac/`: `FiltrosReportePac`, `FilaPac`, `ReportePac`
  (totales y meses), `ReportePacQuery`, `ProyeccionPac`, `ReportePacPdf` y
  `ReportePacSpreadsheet`. Los recaudos vienen de `EjecucionIngresosQuery`; la
  regresión, de `EjecucionGastosDependencia/Predicciones`.
- Controlador:
  `app/Http/Controllers/Presupuesto/Reportes/Ejecuciones/ReportePacController.php`.
- Vista: `Vistas/Presupuesto/Reportes/Ejecuciones/reporte-pac.php`. JS:
  `assets/js/Presupuesto/Reportes/Ejecuciones/reporte_pac.js`, con `selector_multiple.js` y
  `parametros.js` de la misma carpeta, compartidos con los reportes de
  compromisos y de disponibilidades.
- Pruebas: `tests/Unit/Modules/Presupuesto/ReportePac/`.

## Endpoints

| Método | Ruta | Qué hace |
|---|---|---|
| GET | `presupuesto/reportes/ejecuciones/pac` | La pantalla |
| POST | `…/opciones` | Las listas de los filtros y las fechas por defecto |
| POST | `…/datos` | Filas, meses, resumen y proyección (`fecha_inicial`, `fecha_final`, `vigencia_gasto[]`, `fuentes[]`) |
| GET | `…/pdf`, `…/excel` | Los archivos, con los mismos parámetros |

## Enlaces viejos

`ccp-reportepac` (la opción del menú) redirige a la pantalla nueva. Se borraron
`ccp-reportepac.php` y `presupuesto_ccpet/reporte_pac/`. La vista
`vw_reporte_pac` ya no la lee ninguna pantalla.

## Cómo se verificó

En una base con datos reales, con el código legacy y el nuevo, por fuente y mes.
Los recaudos y los pagos nuevos son iguales, al centavo, a los de las dos
ejecuciones de 2021 a 2026, salvo 5.397.460,55 de pagos de 2022: la cuenta de la
orden 9172 está grabada con un tabulador delante y la ejecución de gastos no la
reconoce. Con la vigencia del gasto 1:

| Año | Recaudos legacy | Recaudos nuevos | Pagos legacy | Pagos nuevos |
|---|---|---|---|---|
| 2022 | 2.208.482.872,56 | 2.179.400.410,56 | 10.245.715.603,13 | 10.244.626.401,13 |
| 2023 | 14.411.773.264,75 | 14.411.629.788,75 | 12.327.996.485,07 | 12.329.576.238,07 |
| 2024 | 16.547.162.771,33 | 16.611.109.064,33 | 12.557.582.629,54 | 12.528.289.493,54 |
| 2025 | 16.898.411.188,72 | 16.898.383.188,72 | 15.398.181.507,58 | 15.469.070.934,58 |
| 2026 (al 21 de diciembre) | 22.235.723.654,58 | 22.228.463.654,58 | 18.379.860.413,27 | 18.379.860.413,27 |

Casi todo 2021 y buena parte de los recaudos de 2022 no tienen vigencia del gasto:
la legacy no podía mostrarlos, y ahora salen con "Todas".
