# Reporte de disponibilidades (Presupuesto)

Lista los certificados de disponibilidad (CDP) de un rango de fechas, uno por
rubro, con lo disponible y lo que sus RP comprometieron, obligaron y pagaron.
Tiene gráficas por mes, PDF y Excel.

| Pantalla | Ruta | Permiso |
|---|---|---|
| Reportes > Reporte disponibilidades | `/presupuesto/reportes/otros/consolidado-cdp` (la misma de antes) | `r` de `presupuesto/reportes/otros/consolidado-cdp` |

## Qué hace

1. **Filtros**: fechas (del 1 de enero a hoy al abrir), dependencia, vigencia
   del gasto y tipo de gasto.
   Dependencia y vigencia del gasto admiten varias opciones; ninguna es todas.
2. **Resumen**: los cinco totales y, si hay, el aviso de los egresos que no
   llevan a un RP con rubros.
3. **Tabla**: CDP, rubro, descripción, fecha, solicitante, objeto,
   disponibilidad, comprometido, saldo disponible, obligaciones y pagos. El CDP
   abre su pantalla de consulta. Se puede buscar, y el total al pie es el de las
   filas que se ven.
4. **Gráficas**: cuántos CDP se expidieron cada mes y por cuánto.
5. **PDF y Excel**: con los filtros de la última consulta generada, sin la
   búsqueda. El PDF recorta la descripción y el objeto; el Excel los trae
   completos.

## Reglas

| Columna | De dónde sale |
|---|---|
| Disponibilidad | Líneas 201 del CDP menos sus reversiones (4xx) del rango |
| Comprometido, Obligaciones, Pagos | Los de los RP del CDP expedidos en el rango, con las [reglas del reporte de compromisos](consolidado-rp.md#reglas) |
| Saldo disponible | Disponibilidad − comprometido |

Si un RP compromete un rubro que no está en su CDP, su valor se reparte entre
los rubros del CDP (`RepartoRubros`).

Se conserva de la legacy (con prueba en `ConsolidadoCdpQueryTest` o
`ConsolidadoCdpTest`):

- Una fila por CDP, rubro y CPC, sin los CDP anulados. El CPC no se muestra, así
  que un CDP puede tener dos filas que parecen iguales.
- Entran los CDP expedidos en el rango. Cada reversión, RP, orden y egreso
  cuenta por su propia fecha.
- El tipo de gasto se compara por el comienzo de la cuenta.
- Las gráficas usan el valor expedido, sin descontar reversiones: su total no es
  el de la columna Disponibilidad.

### Diferencias deliberadas con la legacy

- **La pantalla vuelve a funcionar.** Con PHP 8 el modelo legacy terminaba en un
  error fatal en cuanto había un RP en el rango.
- **Suman todos los RP de un CDP.** Si dos comprometían el mismo rubro, la legacy
  dejaba solo el último.
- **Las reversiones de CDP y de RP restan.** La legacy no las encontraba.
- **Cada orden y cada egreso cuentan una vez.** La legacy los duplicaba cuando su
  RP tenía una reversión.
- **El pie cruzaba** los totales de obligaciones y pagos.
- **Lo comprometido** conserva los centavos; la legacy lo redondeaba a pesos.
- **La vigencia identifica al CDP**, también en las gráficas: en un rango de
  varios años la legacy juntaba los CDP del mismo número y los meses del mismo
  nombre.
- **Dependencia y vigencia del gasto exactas**, y la lista de vigencias del gasto
  con todas las de `ccpet_vigenciadelgasto`.
- **Excel**: con la descripción, que salía vacía, y con su título: decía
  "Consolidado de registros presupuestales". Se agrega el PDF.
- **Se quita la tarjeta "Tiempo de respuesta"** de las gráficas.
- **El filtro de área** no se conserva: la pantalla no lo mostraba y la consulta
  no lo usaba.

## Dónde está el código

- `modules/Presupuesto/ConsolidadoCdp/`: `FilaConsolidadoCdp`, `ConsolidadoCdp`
  (el resultado, sus totales y los meses), `ConsolidadoCdpQuery`,
  `ConsolidadoCdpPdf` y `ConsolidadoCdpSpreadsheet`. Los filtros y lo que viene
  de los RP son de `modules/Presupuesto/ConsolidadoRp/`.
- Controlador:
  `app/Http/Controllers/Presupuesto/Reportes/Otros/ConsolidadoCdpController.php`.
- Vista: `Vistas/Presupuesto/Reportes/Otros/consolidado-cdp.php`. JS:
  `assets/js/Presupuesto/Reportes/Otros/consolidado_cdp.js`, con el componente
  `Grafica` de la ejecución por dependencia y `expedidos_por_mes.js`, compartido
  con el reporte de compromisos (igual que `ExpedidosPorMes`).
- Pruebas: `tests/Unit/Modules/Presupuesto/ConsolidadoCdp/`.

## Endpoints

| Método | Ruta | Qué hace |
|---|---|---|
| GET | `presupuesto/reportes/otros/consolidado-cdp` | La pantalla |
| POST | `…/opciones` | Las listas de los filtros y las fechas por defecto |
| POST | `…/datos` | Las filas, los totales y los meses (`fecha_inicial`, `fecha_final`, `dependencia[]`, `vigencia[]`, `tipo`) |
| GET | `…/pdf`, `…/excel` | Los archivos, con los mismos parámetros |

## Enlaces viejos

Se borraron `Modelos/Presupuesto/Reportes/Otros/ConsolidadoCdpModel.php`,
`Vistas/Presupuesto/Reportes/Otros/consolidado-cdp-excel.php` y la ruta
`presupuesto/reportes/otros/consolidado-cdp-excel`, que solo usaba esta pantalla.
La vista `vw_reporte_disponibilidades` ya no la lee ninguna pantalla.

## Cómo se verificó

En una base con datos reales, año por año de 2021 a 2026, contra el modelo
legacy (sin el bucle que lo hacía fallar): los mismos CDP y rubros, y las mismas
cantidades y valores expedidos de las gráficas. Los nombres solo cambian en
espacios invisibles.

| Año | Filas | Disponible legacy | Disponible nuevo | Comprometido legacy | Comprometido nuevo |
|---|---|---|---|---|---|
| 2021 | 1.040 | 12.013.222.549,85 | 12.013.222.549,85 | 8.582.637.967 | 12.013.222.549,85 |
| 2022 | 1.153 | 14.600.504.890,44 | 11.919.187.703,08 | 7.268.731.655 | 11.919.187.703,08 |
| 2023 | 1.217 | 14.968.857.852,25 | 13.928.104.386,50 | 7.771.105.921 | 13.928.104.886,50 |
| 2024 | 1.305 | 20.156.808.833,80 | 15.192.153.271,99 | 12.008.719.739 | 15.077.271.286,69 |
| 2025 | 1.158 | 20.496.481.111,31 | 17.431.414.484,43 | 8.832.572.870 | 17.175.296.390,65 |
| 2026 (al 21 de diciembre) | 949 | 29.541.270.916,37 | 28.221.072.178,82 | 17.853.385.665 | 26.741.865.848,31 |

Lo disponible es igual, al centavo, al de `vw_ejecucion_gastos`; lo comprometido,
obligado y pagado, al del reporte de compromisos, en los seis años.
