# Ejecución presupuestal de inversión (Presupuesto)

Presupuesto > Reportes > Ejecución de inversión: lo apropiado y lo ejecutado
en inversión (cuenta 2.3) entre dos fechas, por sector, programa,
subprograma, producto, programático y proyecto, con filtros por esos
clasificadores, un corte por nivel, el PDF y el Excel.

| Pantalla | Antes | Ruta nueva |
|---|---|---|
| Ejecución de inversión | `/ccp-ejecucionpresupuestal-inv.php` | `/presupuesto/reportes/ejecuciones/inversion` |

La URL vieja redirige a la nueva y sigue siendo la opción del menú, con sus
permisos. Pide permiso `r` de esa opción (la legacy no pedía ninguno). El botón
Atrás vuelve al lanzador `ccp-ejecucionpresupuestal.php`.

## Qué hace

1. Una nota explica la pantalla, el nivel, el doble clic y las filas en
   amarillo. Si una base de la red no se pudo leer, un aviso dice cuál.
2. **Filtros**, en tres filas. En pantallas angostas pasan a tres columnas y
   luego a una.
   - Primera fila:
     - fecha inicial y final (por defecto, del 1 de enero de la vigencia a hoy);
     - vigencia del gasto (por defecto Todas, como la legacy);
     - nivel: Todos (hasta el proyecto), Sector, Programa, Subprograma,
       Producto o Programático;
     - medio de pago (Todos, CSF, SSF).
   - Segunda fila:
     - sección presupuestal: las secciones de la red (`redglobal`, las que
       entran al CUIPO). Por defecto, Administración central, como en la
       ejecución general;
     - dependencia;
     - clasificador: un [clasificador de gastos](clasificadores-gastos.md), para
       ver solo sus rubros de inversión (la legacy no lo tenía);
     - fuentes: las usadas en inversión en la vigencia de la fecha inicial.
       Si no se elige ninguna, entran todas.
   - Tercera fila: sectores, programas, subprogramas y productos, cada uno
     una lista con buscador. Las listas van en cascada, como en la legacy: al
     elegir sectores, los programas, subprogramas y productos se reducen a los
     de esos sectores; al elegir programas o subprogramas, los productos se
     reducen a los de esos programas. Si un elegido de abajo ya no está en su
     lista, se quita. La lista muestra 200 opciones a la vez; para ver otras,
     hay que escribir en el buscador (los productos pasan de dos mil).

   **Generar** lee la ejecución; **Limpiar filtros** vuelve a los de por
   defecto.
3. **Resumen**: definitivo (con el inicial), disponibilidad, compromisos y
   obligaciones (con el porcentaje del definitivo y los pagos), y el saldo por
   disponer con el número de filas en amarillo.
4. **Ejecución**: la tabla, con el encabezado y el total fijos al
   desplazarse.
   - Se puede buscar por código, nombre, proyecto o fuente.
   - Se pueden ver todas las filas, solo las de detalle o solo las que están
     en amarillo.
   - Los niveles de arriba van en negrilla.
   - Doble clic en el código de un proyecto abre el [auxiliar por cuenta de
     gastos](auxiliar-presupuestal.md) del proyecto.
   - Doble clic en disponibilidad, compromisos, obligaciones o pagos de un
     proyecto abre el [auxiliar por comprobante](auxiliar-comprobantes.md),
     con la cuenta 2.3.
   - Al pie va el total de gastos de inversión (la legacy lo ponía en la
     primera fila).
5. **PDF** (nuevo) y **Excel**, de lo último generado. Son los mismos de la
   ejecución general, con el título de inversión: el nombre de la fuente va
   en el PDF debajo de su código y en el Excel en su columna, y la sección
   presupuestal en los filtros del encabezado (en el Excel, en la columna
   Sección de cada fila). La legacy exportaba con
   `ccp-ejecucionpresupuestal-vue-excel.php`.

## Reglas

Las lecturas de `vue/presupuesto_ccp/ccp-ejecucionpresupuestal-inv.php`
(`action=presupuestoInicial`) eran las mismas de inversión de la ejecución
general. Por eso se leen con `EjecucionGastosQuery` y el tipo de gasto 2.3:
proyectos, adiciones, reducciones, traslados con BPIN, CDP y RP por
documento, órdenes, RP de nómina, egresos y egresos de nómina. Los detalles
de cada columna están en [ejecucion-gastos-general.md](ejecucion-gastos-general.md).

- El árbol, el rubro (programático, BPIN, fuente, dependencia, vigencia y
  medio), los mayores, las filas en amarillo, definitivo y saldo son los de
  la ejecución general.
- **Sectores, programas, subprogramas y productos.** Filtran por el inicio del programático, como
  `buscarCuentasClasificador()` de la legacy:
  - dentro de un mismo nivel basta con uno (sector 12 o 22);
  - entre niveles deben cumplirse todos (sector 12 y programa 1206).
- **Nivel.** Con un nivel, las filas de ese nivel pasan a ser de detalle
  (tipo C, como la legacy) y lo que tienen debajo no sale. Una fila sin
  programático sale como detalle donde está. El total es la suma de los
  proyectos, así que no cambia con el nivel.

### Diferencias deliberadas con la legacy

1. **Movimientos sin proyecto.** La legacy armaba el árbol con la lista de
   proyectos. Un movimiento cuyo BPIN no estaba en el banco, o que no tenía
   BPIN, no salía en el detalle ni en el total. Ahora sale con su fila, como
   en la ejecución general ("no está en el banco de proyectos", "sin BPIN").
   En 2025 esto suma 6.132.590.440 de adición y 16.491.428 de pagos al total.
   - Si ningún proyecto dice el subprograma de ese programático, cuelga de un
     "Subprograma: sin subprograma" (código del programa más `0000`). Así el
     corte por subprograma no lo pierde.
   - Un pago sin programático (105.031 en 2025) sale en la primera fila,
     "Proyecto: sin BPIN" sin código.
2. **Total.** La legacy sumaba las filas C, así que el total cambiaba con el
   nivel. Por ejemplo, en 2025 la adición era 5.015.409.510,16 con Todos y
   11.147.999.950,16 con el sector. Ahora el total es siempre la suma de los
   proyectos.
3. **Nivel programático.** La legacy, con el nivel Programático, mostraba
   igual los proyectos (no tenía corte en ese nivel). Ahora se corta en el
   programático.
4. **Subprograma.** La legacy no aplicaba la elección de subprogramas: solo
   reducía la lista de productos. Ahora filtra por el subprograma del
   proyecto, dentro de su programa (el código va como programa más
   subprograma, `12060800`). Además, la legacy sumaba en el subprograma todo
   el programa; ahora cada fila es la suma de lo que tiene debajo.
5. **Filas en cero.** La legacy sacaba proyectos de la lista de proyectos sin
   ningún valor en el rango (60 en 2025). No salen, como en la general.
6. **Red.** La legacy leía solo la base propia. Ahora se elige la sección
   presupuestal de la red, por defecto Administración central.
7. **Fuentes.** Se comparan exactas, no con `LIKE '%fuente%'`.
8. **Fecha por defecto.** La vigencia es la actual si no está bloqueada (la
   legacy tomaba la última del banco de proyectos). La fecha final es hoy, o
   el 31 de diciembre si hoy no está en la vigencia.
9. **Orden.** Va por el programático; la legacy dejaba el orden de los
   proyectos.
10. **Doble clic.** Solo en las filas de proyecto, y con la dependencia, el
    medio y la vigencia de la fila. La legacy lo permitía en cualquier fila C,
    también en las de un nivel cortado, y mandaba un código que el auxiliar no
    reconocía.

## Dónde está el código

- `modules/Presupuesto/EjecucionInversion/`:
  - `EjecucionInversionQuery`: lee con `EjecucionGastosQuery::leer()`,
    filtra por clasificador y arma el árbol; también las opciones (con los
    clasificadores de la versión vigente) y las fuentes de inversión;
  - `FiltrosInversion`: los filtros del formulario y la regla de los
    clasificadores;
  - `EjecucionInversion`: el corte por nivel, el total y los encabezados.
    Cumple `ReporteEjecucion`, así que usa `EjecucionGastosPdf` y
    `EjecucionGastosSpreadsheet`.
- En `modules/Presupuesto/EjecucionGastos/`, para este reporte:
  - `ArbolEjecucionGastos` tiene la opción `conSinSubprograma`;
  - `FilaEjecucion::comoRubro()` vuelve detalle una fila de un nivel cortado.
- `app/Http/Controllers/Presupuesto/Reportes/Ejecuciones/EjecucionInversionController.php`.
- `Vistas/Presupuesto/Reportes/Ejecuciones/ejecucion-inversion.php` y
  `assets/js/Presupuesto/Reportes/Ejecuciones/ejecucion_inversion.js` (con el
  componente `selector-codigos`). Los estilos son los de "Ejecución
  presupuestal de gastos - General" y "Ejecución presupuestal de inversión"
  de `css/style.css`.
- Tests: `tests/Unit/Modules/Presupuesto/EjecucionInversion/`.
- Se borraron `ccp-ejecucionpresupuestal-inv.php`,
  `vue/presupuesto_ccp/ccp-ejecucionpresupuestal-inv.js` y su backend
  `vue/presupuesto_ccp/ccp-ejecucionpresupuestal-inv.php`. La gráfica
  `ccp-ejecucionpresupuestal-inv-graf` es ahora el [tablero
  presupuestal](tablero-presupuestal.md).

## Endpoints

| Método | Ruta | Qué hace |
|---|---|---|
| GET | `presupuesto/reportes/ejecuciones/inversion` | la pantalla |
| POST | `presupuesto/reportes/ejecuciones/inversion/opciones` | bases y dependencias, vigencias del gasto, niveles, sectores, programas, subprogramas, productos, fechas por defecto y fuentes |
| POST | `presupuesto/reportes/ejecuciones/inversion/fuentes` | `vigencia` → las fuentes usadas en inversión |
| POST | `presupuesto/reportes/ejecuciones/inversion/datos` | los filtros (`fecha_inicial`, `fecha_final`, `unidad`, `seccion`, `medio_pago`, `vigencia_gasto`, `clasificador`, `fuentes[]`, `sectores[]`, `programas[]`, `subprogramas[]`, `productos[]`, `nivel`) → filas y total |
| GET | `presupuesto/reportes/ejecuciones/inversion/pdf?…` | el PDF, con los mismos filtros y sus nombres (`nombre_unidad`, `nombre_seccion`, `nombre_vigencia_gasto`) |
| GET | `presupuesto/reportes/ejecuciones/inversion/excel?…` | el Excel |

## Enlaces viejos

`ccp-ejecucionpresupuestal-inv` (con o sin `.php`) redirige a la nueva
pantalla. El menú y el lanzador `ccp-ejecucionpresupuestal.php` no cambian.

## Cómo se verificó

Se corrió el JS legacy (`buscarCuentasClasificador()`,
`cuentasMayoresAux()` y `sumaTotalInversion()`) en Node sobre la respuesta
real del backend legacy y se comparó fila por fila con el módulo nuevo, en la
base local. Los casos fueron:

- los años 2024, 2025 y 2026;
- del 1 de marzo al 30 de junio de 2025;
- 2025 con SSF, con vigencia del gasto 1 y con las fuentes 1.2.1.0.00 y
  1.2.4.3.03;
- 2025 con los niveles sector, programa, subprograma y producto.

En todos, cada fila que muestran las dos da los mismos valores. Las
diferencias son las de la lista de arriba: movimientos sin proyecto, filas en
cero de la legacy y el total que en la legacy cambiaba con el nivel. El rango
parcial y SSF dan el total igual al centavo. En 2025 el inicial es
10.740.875.623 y las disponibilidades 14.747.397.092,02 en las dos.

Con datos reales, la consulta de 2025 tarda 0,14 s y el PDF tiene 25 páginas.
La pantalla, la cascada de los clasificadores y el doble clic a los
auxiliares se revisan en el navegador.
