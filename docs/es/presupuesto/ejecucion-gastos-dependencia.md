# Ejecución de gastos - por dependencia (Presupuesto)

Presupuesto > Reportes > Ejecución de gastos - por dependencia: lo apropiado
y lo ejecutado de los gastos entre dos fechas, agrupado por sección
presupuestal (base de la red) y dependencia. Trae las gráficas del periodo,
las de inversión por sector y las predictivas, con el Excel general, el
detallado y el PDF.

| Pantalla | Antes | Ruta nueva |
|---|---|---|
| Ejecución de gastos - por dependencia | `/presupuesto/reportes/ejecuciones/gastos` (`EjecucionGastosPttoController`) | la misma, `EjecucionGastosDependenciaController` |

La URL no cambia y sigue siendo la opción del menú (`opciones.legacy.366`).
Pide el permiso `r` de **su propia opción**
(`presupuesto/reportes/ejecuciones/gastos`). La legacy usaba la de la
ejecución de ingresos. El botón Atrás vuelve al lanzador
`ccp-ejecucionpresupuestal.php`.

> Lo pagado sale de lo que cada egreso pagó de cada rubro (`PagosSql`), así que una
> obligación pagada por partes no se cuenta dos veces: ver
> [egresos](../tesoreria/egresos.md#tablas-nuevas-y-reportes).

## Qué hace

1. Una nota explica la pantalla, el doble clic y las filas en amarillo. Si
   una base de la red no se pudo leer, un aviso dice cuál. Los avisos (y el de
   las predictivas) se cierran con su ×; al abrir de nuevo la página vuelven
   a salir.
2. **Filtros**:
   - fecha inicial y final. Por defecto van del 1 de enero de la vigencia a
     hoy, o al 31 de diciembre si hoy no está en la vigencia;
   - secciones presupuestales: las bases de la red que entran al CUIPO;
   - dependencias: las activas de las secciones elegidas, o de todas;
   - situación o medio de pago: Todos, CSF o SSF;
   - tipos de gasto (2.1, 2.2, 2.3, 2.4). Empiezan todos elegidos, como en la
     legacy;
   - vigencias del gasto;
   - clasificadores: catálogos con los rubros que se eligen, para sacar el
     reporte solo con ellos. Un aviso bajo el filtro lo explica y abre en
     otra pestaña Herramientas > Clasificadores de gastos
     (`presupuesto/herramientas/clasificadores-gastos/buscar`), donde se
     crean;
   - fuentes: las usadas en gastos en la vigencia de la fecha inicial;
   - sectores, programas, productos, indicadores y metas. Solo salen cuando se
     lee inversión, es decir, con 2.3 elegido o sin ningún tipo. Cada nivel
     muestra solo los que caben en el anterior.

   La legacy tenía además rubro inicial y final; ya no están: para sacar
   rubros escogidos se usa un clasificador.

   Al pie de los filtros y del resumen, un botón con flecha los oculta o
   los muestra. Ocultos, cada panel queda en una sola línea ("Mostrar
   filtros", "Mostrar resumen" con el rango), sin título ni botones. Las
   listas de varias opciones se ven como un select, con una flecha al final
   que gira al abrirlas; la opción elegida va resaltada.
   En las listas, no elegir nada es "todos". **Generar** lee la tabla y las
   gráficas a la vez; la tabla aparece primero. **Limpiar filtros** vuelve a
   los de por defecto.
3. **Resumen**: definitivo con el inicial, compromisos, obligaciones y pagos
   con su porcentaje del definitivo, y el tiempo de respuesta con el número de
   rubros en amarillo.
4. **Pestañas**:
   - **Tabla**: primero el total general; luego cada sección y cada
     dependencia con su encabezado, sus tres totales (gastos, funcionamiento,
     inversión) y sus filas, en el orden del Excel. Lleva dos columnas
     antes de los valores: el rubro y su descripción.
     - Se puede buscar, mostrar funcionamiento o inversión, y ver solo los
       rubros o solo los que están en amarillo.
     - Doble clic en el código de un rubro abre el
       [auxiliar de gastos](auxiliar-presupuestal.md).
     - Doble clic en disponibilidad, compromisos, obligaciones o pagos abre el
       [auxiliar por comprobante](auxiliar-comprobantes.md) con la
       dependencia, el medio y la vigencia del gasto de la fila.
   - **Gráficas**:
     - ejecución del periodo;
     - ejecución por mes;
     - comprometido y obligado frente a lo que falta;
     - tendencia acumulada;
     - compromisos, obligaciones y pagos por mes;
     - ritmo de pagos;
     - compromisos por ejecutar sobre el definitivo;
     - adiciones y reducciones por mes.
   - **Gráficas de inversión**: definitivo, compromisos, obligaciones y pagos
     por sector, en barras y en líneas, y un sector elegido en detalle.
   - **Predictivas**: proyecciones a diciembre por regresión lineal (php-ml
     `LeastSquares`) sobre los meses completos:
     - pagos pendientes y saldo por disponer al cierre;
     - meses críticos, con lo histórico y lo proyectado;
     - meses para agotar el saldo de cada fuente;
     - brecha entre recaudo y compromisos;
     - escenarios con el recaudo 5, 10 y 15 % abajo o arriba;
     - anomalías (puntaje z);
     - tablas del riesgo de no ejecutar por fuente, de las cuentas que
       necesitan traslado y de los posibles retrasos de pagos.
5. **Excel** pregunta si general o detallado.
   - El **general** lleva las 18 columnas del periodo.
   - El **detallado** lleva 39 columnas (A a AM): el periodo anterior (del 1
     de enero al día antes de la fecha inicial), el del rango y el total de
     cada columna, con el medio de pago.
   - Ambos van en el orden de la tabla y con las filas en alerta en amarillo.
   - El **PDF** es nuevo, horizontal, con 15 columnas.

## Reglas

Se conserva lo que leían `EjecucionGastosPttoModel::selectCuentas()` y
`EjecucionCuentasFiltro::filtrarCuentas()`, y lo que calculaban
`EjecucionCuentasOrdenar::setCuentaGeneralDatos()` y
`generarResumenGraficasGastos()`. Las predictivas siguen los métodos
`generar…` del controlador legacy.

- Un rubro de funcionamiento es cuenta, fuente, dependencia, vigencia del
  gasto y medio de pago. Uno de inversión es programático, BPIN, meta,
  fuente, dependencia, vigencia y medio.
- El árbol se arma como el de la [liquidación del
  presupuesto](liquidacion-presupuesto-inicial.md). Funcionamiento cuelga de
  sus cuentas mayores CCPET. Inversión cuelga de su sector, programa,
  subprograma, producto e indicador (`ArbolInversion::niveles()`), con los
  códigos con puntos: `17`, `17.02`, `17.02.1100`, `17.02.1100.010`,
  `17.02.1100.010.00`. El subprograma es el del programa en
  `ccpetprogramas`. Si la parametrización del rubro lo apaga, no sale ese
  nivel y su tramo no entra en los códigos.
- El código y el nombre de cada rubro son los de la liquidación
  (`CatalogoRubros::describir()`) y siguen la parametrización del rubro
  (`ccpet_parametros_rubro`, Parametrización > Presupuesto > Parámetros >
  Rubro):
  - funcionamiento: `2.1.1.01.01.001.01-1.2.1.0.00-16-1-CSF`, con
    "Sueldo básico -1.2.1.0.00-Ingresos corrientes de Libre Destinación";
  - inversión: `19.05.0300.015.00-202400000001699-1.2.4.2.02-02-1-CSF`, con
    el nombre del proyecto, la fuente y su nombre;
  - con meta, si la entidad maneja metas (`configbasica.meta`): la meta va
    en el código y su nombre del plan indicativo en la descripción
    ("… - Meta: Apoyar 480 productores … -1.2.4.3.03-SGP-Propósito
    General-…"). Un rubro sin meta no la lleva: no toma la de su proyecto,
    como sí hace la liquidación;
  - si el medio de pago es SSF, la descripción termina en
    " / Sin situación de fondos".

  La fuente, la vigencia del gasto y el medio de pago ya van en el código,
  así que la tabla no tiene columnas aparte para ellos.
- Definitivo = inicial + adición − reducción + crédito − contracrédito.
- Saldos:
  - saldo por disponer = definitivo − disponibilidad;
  - saldo por comprometer = definitivo − compromisos;
  - compromisos por ejecutar = compromisos − obligaciones;
  - cuentas por pagar = obligaciones − pagos.
- Una fila va en amarillo, como `validarPresupuesto()`, cuando:
  - un saldo es negativo;
  - hay más compromisos que disponibilidad;
  - hay más obligaciones que compromisos;
  - hay más pagos que obligaciones.
- Las gráficas salen de una sola lectura con fecha de `vw_ejecucion_gastos`
  por base. Los recaudos por fuente salen de `vw_ejecucion_ingresos`.
- El año de las predictivas es el de la fecha final. El último mes completo
  depende de hoy:
  - en un año pasado, diciembre;
  - en el año en curso, el mes anterior;
  - en un año futuro, ninguno.
- **Peculiaridades que se conservan**, cada una con su test:
  - los tipos de gasto eligen funcionamiento y/o inversión;
  - un rubro cuyo total sumado no es mayor que cero no sale;
  - el [clasificador](clasificadores-gastos.md) se lee en sus tres formatos y en
    los viejos (`cuenta-fuente`, `programatico-bpin-fuente`), y una línea del clasificador
    sin meta toma cualquier meta;
  - en las gráficas, cada mes lleva todo el inicial. El definitivo mensual
    acumula las modificaciones del mes, y vuelve a partir del inicial cuando
    queda en cero;
  - los saldos y porcentajes de cada mes usan el definitivo del propio mes,
    calculado antes de reemplazarlo por el acumulado;
  - en las predictivas:
    - cada indicador pide cuatro (o cinco) meses con movimiento;
    - la tendencia acumulada nunca baja de lo comprometido;
    - un mes con un compromiso y su liberación cuenta como mes con
      movimiento para la fecha de agotamiento;
    - la disponibilidad proyectada usa las fuentes fijas 1.2.1.0.00 y
      1.2.4.3.03;
    - los escenarios de recaudo usan solo los compromisos SGP.

### Diferencias deliberadas con la legacy

1. **Opción del menú.** El middleware usa la opción de gastos; la legacy
   usaba la de ingresos.
2. **Una lectura por base.** La legacy releía la base una vez por
   dependencia y por mes, y armaba el SQL pegando los filtros. Ahora hay una
   lectura con parámetros por base.
3. **Año fijo.** La legacy tenía 2026 escrito en los recaudos y en las
   predictivas, y tomaba el mes actual. Ahora el año sale de la fecha final y
   el mes, de hoy. En enero del año en curso no hay ningún mes completo: la
   legacy tomaba diciembre.
4. **Tipos de gasto.**
   - Los tipos también filtran las reducciones.
   - En las gráficas, eligen funcionamiento y/o inversión como en la tabla.
     La legacy dejaba siempre la inversión y, con solo 2.3, también todo
     funcionamiento.
   - En las gráficas, el sector, el programa, el producto, el indicador y
     la meta filtran la inversión y dejan el funcionamiento, como en la tabla.
5. **Nómina.** Una nómina aprobada dos veces con el mismo RP cuenta una vez.
   Sus reversiones se restan sea cual sea el área.
6. **Inicial de un proyecto.** Va a CSF o SSF según cuál de sus valores es.
   Solo cuentan los proyectos y las filas activos (`estado` S), como en
   `vw_ejecucion_gastos`.
7. **Cuentas.** Solo se leen cuentas de gastos (2…) para funcionamiento.
8. **Rubros huérfanos.** Los rubros cuya cuenta o indicador no está en el
   catálogo vigente se listan. La legacy solo los sumaba en los totales. En
   2023 (del 15 al 30 de junio) sale una fila más por un indicador que no está
   en el catálogo.
9. **Nombres y listas.**
   - El rubro lleva el código y el nombre de la liquidación del presupuesto,
     según la parametrización. La legacy mostraba la cuenta o el programático
     y aparte la fuente, la vigencia y el medio.
   - Los niveles de inversión se llaman como en el catálogo ("Sector:
     GOBIERNO TERRITORIAL"); la legacy los ponía en minúscula. El subprograma
     es el del programa, como en la liquidación.
   - La lista de fuentes es la de las fuentes usadas en la vigencia.
   - Las metas se muestran por su código.
   - Las vigencias del gasto se leen de la tabla.
   - Las cuentas auxiliares del clasificador se leen enteras.
10. **Predicciones que fallan.** Si una regresión no se puede calcular, su
    fila no sale; la legacy fallaba todo el reporte.
11. **Orden.** Las fuentes, los traslados y los retrasos van por código. Las
    anomalías empatadas van por fuente, tipo y mes. La legacy dejaba el orden
    de la base.
12. **Porcentajes.** Son números en la pantalla y porcentajes de Excel en el
    Excel. La legacy los mandaba como texto.
13. **Encabezado de los exportes.** Es el de los listados nuevos: entidad,
    NIT, título y todos los filtros, incluidos los que la legacy no ponía. Las
    bases que no se pudieron leer van en una nota bajo la tabla.
14. **PDF.** Es nuevo; la legacy no tenía.
15. **Sin rango de rubros.** La pantalla no tiene rubro inicial y final; los
    rubros escogidos se sacan con un clasificador.

## Dónde está el código

- `modules/Presupuesto/EjecucionGastosDependencia/`:
  - `FiltrosDependencia` (con `InvalidEjecucionDependencia`);
  - `EjecucionDependenciaQuery` lee la tabla, las opciones, las fuentes y los
    rubros del rango;
  - `ArbolDependencia`, `RubroDependencia`, `FilaDependencia`,
    `ValoresDependencia`, `ClasificadorDependencia`,
    `DependenciaEjecucion`, `BaseEjecucion` y `EjecucionDependencia` arman la
    tabla y los totales;
  - `RegistrosEjecucionQuery`, `RegistroEjecucion`, `MesesEjecucion` y
    `GraficasEjecucion` arman las gráficas;
  - `Predicciones/` tiene una clase por indicador; `PrediccionesEjecucion`
    los reúne;
  - `EjecucionDependenciaSpreadsheet` y `EjecucionDependenciaPdf` son los
    exportes.
- `app/Http/Controllers/Presupuesto/Reportes/Ejecuciones/EjecucionGastosDependenciaController.php`.
- `Vistas/Presupuesto/Reportes/Ejecuciones/ejecucion-gastos-dependencia.php`
  y `assets/js/Presupuesto/Reportes/Ejecuciones/ejecucion_gastos_dependencia.js`.
  Las gráficas son un solo componente de Chart.js 2
  (`graficas/grafica.js`) con una configuración por gráfica
  (`graficas/configuraciones.js`). Los estilos están en "Ejecución de gastos
  por dependencia" de `css/style.css`.
- Tests: `tests/Unit/Modules/Presupuesto/EjecucionGastosDependencia/`.
- Se borraron:
  - `EjecucionGastosPttoController.php` y `EjecucionGastosPttoModel.php`;
  - `ejecucion-gastos-ptto.php`, `-excel-general.php` y
    `-excel-detallado.php`;
  - `ejecucion_gastos_ptto.js`;
  - de `EjecucionCuentasFiltro`, `EjecucionCuentasOrdenar`,
    `EjecucionCuentasReporte` y `EjecucionCuentasUtiles`, las ramas de
    gastos. Las clases se borraron después, con la
    [ejecución de ingresos por dependencia](ejecucion-ingresos-dependencia.md).

## Endpoints

| Método | Ruta | Qué hace |
|---|---|---|
| GET | `presupuesto/reportes/ejecuciones/gastos` | la pantalla |
| POST | `presupuesto/reportes/ejecuciones/gastos/opciones` | bases con sus dependencias, tipos, vigencias del gasto, clasificadores, listas del banco de proyectos, fechas por defecto y fuentes |
| POST | `presupuesto/reportes/ejecuciones/gastos/fuentes` | `vigencia` → las fuentes usadas en gastos |
| POST | `presupuesto/reportes/ejecuciones/gastos/datos` | los filtros (`fecha_inicial`, `fecha_final`, `secciones[]`, `dependencias[]`, `vigencias_gasto[]`, `medio_pago`, `tipos[]`, `sectores[]`, `programas[]`, `productos[]`, `indicadores[]`, `metas[]`, `fuentes[]`, `clasificadores[]`) → bases, totales, sectores y alertas |
| POST | `presupuesto/reportes/ejecuciones/gastos/graficas` | los mismos filtros → gastos, fuentes, serie mensual y predicciones |
| GET | `presupuesto/reportes/ejecuciones/gastos/pdf?…` | el PDF |
| GET | `presupuesto/reportes/ejecuciones/gastos/excel?tipo=general\|detallado&…` | el Excel |

## Enlaces viejos

La URL de la pantalla no cambia. `presupuesto/reportes/ejecuciones/excel` y
`Presupuesto/Reportes/Ejecuciones/EjecucionGastosPtto/…` (los endpoints del
JS legacy) ya no existen. El menú y el lanzador
`ccp-ejecucionpresupuestal.php` no cambian.

## Cómo se verificó

Sobre la base local, contra los métodos legacy llamados directamente:

- **Tabla.** Para 2026, del 1 de marzo al 30 de septiembre de 2025, 2024 y
  del 15 al 30 de junio de 2023, los totales por dependencia son iguales. Las
  filas también, salvo la fila del indicador huérfano de 2023.
- **Gráficas.** El resumen, por fuente y por mes, de
  `generarResumenGraficasGastos()` es igual para 2026 y para el 15 de marzo
  de 2024 al 10 de febrero de 2025.
- **Predictivas.** Con hoy en 2026-12-21, las once salidas son iguales una
  vez ordenadas, para todo 2026 y para el 1 de marzo al 31 de octubre de
  2026.

La pantalla, las pestañas, el doble clic a los auxiliares y los exportes se
revisan en el navegador.
