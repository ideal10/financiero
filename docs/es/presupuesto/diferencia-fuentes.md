# Diferencia entre fuentes de financiamiento (Presupuesto)

Presupuesto > Captura de presupuesto inicial > Diferencia entre fuentes de
financiamiento: compara, por fuente, el presupuesto inicial de ingresos con
el de gastos de la vigencia, para corregir las fuentes que no cuadran antes de
aprobar el presupuesto. Es el paso *Revisar* de la
[captura de presupuesto inicial](presupuesto-inicial.md).

| Pantalla | Antes | Ruta nueva |
|---|---|---|
| Diferencia entre fuentes | `/cpp-diferenciaFuentes` (`cpp-diferenciaFuentes.php`) | `/presupuesto/procesos/presupuesto-inicial/diferencia-fuentes/buscar` |

La pantalla pide permiso `r` de la opción `ccp-capturapresupuestoinicial`
(la legacy no pedía ninguno).

## Qué hace

1. Una nota explica qué se compara y dónde se corrige. Si una base de la red
   no se pudo leer, un aviso dice cuál: sus gastos no están incluidos.
2. **Resumen de la vigencia**, con la vigencia a elegir (las no bloqueadas;
   por defecto la actual). Cambiarla vuelve a cargar todo, sin botón
   *Generar reporte*. Muestra los ingresos, los gastos (con funcionamiento y
   deuda e inversión), la diferencia (en rojo si no es cero) y cuántas
   fuentes están descuadradas.
3. **Fuentes**: una fila por fuente con su código y nombre, los ingresos, los
   gastos de funcionamiento y deuda, los de inversión, el total de gastos y la
   diferencia, y el total de la vigencia al pie. Las que cuadran llevan una
   marca verde; las descuadradas, roja y la diferencia en rojo. Se filtra con
   **Buscar** (código o nombre) y **Mostrar** (todas / descuadradas /
   cuadradas).

**PDF** y **Excel** (barra) traen las mismas columnas y el total, con las
fuentes descuadradas en negrilla y, si faltó una base de la red, cuál.

## Reglas

Son las del resumen de la captura de presupuesto inicial
(`ResumenPresupuestoInicialQuery`, ver
[presupuesto-inicial.md](presupuesto-inicial.md)), que se escribió como
copia de `fuenteModel::dataFuentes()` de esta pantalla:

- Ingresos: `ccpetinicialing` de la base propia.
- Gastos: en cada base de la red, `ccpetinicialgastosfun` y, de inversión,
  `valorcsf + valorssf` de los proyectos de la vigencia en estado `S`.
- La fuente es lo que va antes del primer `_`; su nombre, el de
  `ccpet_fuentes_cuipo`; las fuentes van ordenadas por código. Cada suma por
  fuente (de cada tabla y base) se redondea a dos decimales antes de
  acumularla.
- Las vigencias son las no bloqueadas, de la más reciente.
- El archivo se llama `comparativo_fuentes_<vigencia>`.

Diferencias deliberadas:

- Los gastos de cada fuente se separan en funcionamiento y deuda e inversión
  (la legacy solo daba el total), para saber en qué pantalla corregir.
- El botón *Exportar Excel* de la legacy abría el PDF; ahora cada botón da su
  archivo. Los dos los arma el servidor con lo que lee de la base (la legacy
  los armaba con lo que enviaba el navegador). El Excel trae los valores
  como números y no como texto con `$`.
- PDF y Excel: hojas horizontales con el formato de los listados nuevos y un
  total general (la legacy no tenía total); las fuentes descuadradas van en
  negrilla.
- Si la red no tiene miembros, los gastos se leen de la base propia (la
  legacy no sumaba gastos), y una base que no abre no detiene la pantalla:
  se avisa cuál faltó.
- La legacy no se podía usar dos veces en la misma petición (declaraba una
  función dentro del cálculo); no tiene efecto en pantalla.

## Dónde está el código

- `modules/Presupuesto/DiferenciaFuentes/`: `ReporteDiferenciaFuentes`,
  `ReporteDiferenciaFuentesPdf` y `ReporteDiferenciaFuentesSpreadsheet`.
- `modules/Presupuesto/PresupuestoInicial/ResumenPresupuestoInicialQuery.php`:
  el cuadre por fuente, el mismo del resumen de la captura.
- `app/Http/Controllers/Presupuesto/Procesos/PresupuestoInicial/DiferenciaFuentesController.php`
  (la pantalla, el PDF y el Excel; los datos, de
  `PresupuestoInicialController::getResumen()`).
- `Vistas/Presupuesto/Procesos/PresupuestoInicial/DiferenciaFuentes/buscar.php` y
  `assets/js/Presupuesto/Procesos/PresupuestoInicial/presupuesto_inicial_diferencia_fuentes.js`.
- Estilos: "Pantallas en paneles", el resumen de "Modificación a la
  programación presupuestal" y "Diferencia entre fuentes de financiamiento"
  en `css/style.css`.
- Pruebas: `tests/Unit/Modules/Presupuesto/DiferenciaFuentes/ReporteDiferenciaFuentesTest.php`
  y `tests/Unit/Modules/Presupuesto/PresupuestoInicial/ResumenPresupuestoInicialQueryTest.php`.

Se borraron `cpp-diferenciaFuentes.php`, `ccp-diferenciaFuentesPdf.php`,
`cpp-diferenciaFuentesExcel.php` y `presupuesto_ccpet/diferenciaFuentes/`
(modelo, controlador y JS), y de `planeacion/paa/js/paa_functions.js` las dos
constantes que nombraban esos archivos sin usarlos.

## Endpoints

| Método | Ruta | Qué hace |
|---|---|---|
| GET | `presupuesto/procesos/presupuesto-inicial/diferencia-fuentes/buscar` | la pantalla |
| POST | `presupuesto/procesos/presupuesto-inicial/resumen` | `vigencia` → vigencias, la elegida y el resumen con las fuentes |
| GET | `presupuesto/procesos/presupuesto-inicial/diferencia-fuentes/pdf?vigencia=` | el PDF |
| GET | `presupuesto/procesos/presupuesto-inicial/diferencia-fuentes/excel?vigencia=` | el Excel |

## Enlaces viejos

`cpp-diferenciaFuentes` (con o sin `.php`) redirige a la nueva pantalla.
`ccp-diferenciaFuentesPdf.php` y `cpp-diferenciaFuentesExcel.php` recibían
las fuentes por POST desde la pantalla y ya no existen.

## Cómo se verificó contra la pantalla legacy

En la base local (una base en la red), contra `fuenteModel`:
`getVigencias()` dio las mismas vigencias y `dataFuentes()` las mismas
fuentes, en el mismo orden, con los mismos nombres, ingresos, gastos y
diferencias en 2027 (sin captura), 2026 (36 fuentes, todas cuadran:
15.307.478.636), 2025 (22 fuentes, todas cuadran: 13.215.199.277) y 2024
(25 fuentes, 7 descuadradas: 11.795.170.516 de ingresos y 11.380.057.804 de
gastos). En todas, funcionamiento más inversión da los gastos de cada
fuente. La pantalla se revisa en el navegador.
