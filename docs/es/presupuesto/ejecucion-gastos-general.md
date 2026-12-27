# Ejecución presupuestal de gastos - General (Presupuesto)

Presupuesto > Reportes > Ejecución de gastos - general: lo apropiado y lo
ejecutado de los gastos entre dos fechas, de las bases de la red que entran
al CUIPO. Muestra funcionamiento (con deuda y 2.4) por cuenta CCPET e
inversión por sector, programa, subprograma, producto, programático y
proyecto, con el PDF y el Excel.

| Pantalla | Antes | Ruta nueva |
|---|---|---|
| Ejecución de gastos - general | `/ccp-ejecucionpresupuestal-vue.php` | `/presupuesto/reportes/ejecuciones/gastos-general` |

La URL vieja redirige a la nueva y sigue siendo la opción del menú, con sus
permisos. La misma ejecución agrupada por sección y dependencia, con
gráficas y predicciones, está en
[ejecucion-gastos-dependencia.md](ejecucion-gastos-dependencia.md). Pide permiso `r` de esa opción (la legacy no pedía ninguno). El botón Atrás vuelve al lanzador
`ccp-ejecucionpresupuestal.php`.

> Lo pagado sale de lo que cada egreso pagó de cada rubro (`PagosSql`), así que una
> obligación pagada por partes no se cuenta dos veces: ver
> [egresos](../tesoreria/egresos.md#tablas-nuevas-y-reportes).

## Qué hace

1. Una nota explica la pantalla, el doble clic y las filas en amarillo. Si
   una base de la red no se pudo leer, un aviso dice cuál.
2. **Filtros**, en dos filas: en la primera, las fechas, la vigencia del gasto,
   el tipo de gasto y el medio de pago; en la segunda, la sección
   presupuestal, la dependencia, el clasificador y las fuentes. En pantallas angostas pasan a
   tres columnas y luego a una.
   - fecha inicial y final (por defecto del 1 de enero de la vigencia a hoy);
   - vigencia del gasto (por defecto 1, como la legacy);
   - sección presupuestal: las secciones de la red (`redglobal`, las que
     entran al CUIPO), siempre visible. Por defecto, la que se llama
     Administración central; si ninguna se llama así, la primera, como la
     legacy. "Todas" aparece solo si la red tiene más de una;
   - dependencia (las activas de la base, o de todas);
   - medio de pago (Todos, CSF, SSF);
   - tipo de gasto (`ccpettipo_gasto`: 2.1, 2.2, 2.3…);
   - [clasificador de gastos](clasificadores-gastos.md), solo los activos;
   - fuentes: una lista con buscador. Son las fuentes usadas en gastos en la
     vigencia de la fecha inicial. Si no se elige ninguna, entran todas.

   **Generar** lee la ejecución; **Limpiar filtros** vuelve a los de por
   defecto.
3. **Resumen**: definitivo (con el inicial), disponibilidad, compromisos y
   obligaciones (con el porcentaje del definitivo y los pagos), y el saldo por
   disponer con el número de rubros en amarillo.
4. **Ejecución**: la tabla, con el encabezado y los totales fijos al
   desplazarse.
   - Se puede buscar por rubro, nombre, proyecto o fuente.
   - Se puede mostrar todo, solo funcionamiento o solo inversión, y todas las
     filas, solo los rubros o solo los que están en amarillo.
   - Cada rubro muestra el código y el nombre de la fuente, en columnas
     separadas, como el Excel.
   - Los mayores van en negrilla.
   - Doble clic en el código de un rubro abre el [auxiliar por cuenta de
     gastos](auxiliar-presupuestal.md) de ese rubro.
   - Doble clic en disponibilidad, compromisos, obligaciones o pagos abre el
     [auxiliar por comprobante](auxiliar-comprobantes.md); en una fila de
     inversión, con la cuenta 2.3.
   - Al pie van los tres totales de la legacy: gastos, funcionamiento y
     servicio de la deuda, e inversión.
5. **PDF** (nuevo; la legacy no tenía) y **Excel**, de lo último generado.
   - En el PDF, la columna de la fuente lleva el código, el nombre (recortado
     a 70 caracteres) y la dependencia, la vigencia del gasto y el medio de
     pago. El Excel lleva el nombre de la fuente en su propia columna.
   - La sección presupuestal elegida (la base de `redglobal`) va en los
     filtros del encabezado; en el Excel, cada fila lleva la suya en la
     columna Sección. Si la red tiene más de una, la tabla de la pantalla
     muestra la columna Sección.

## Reglas

Se conservan las lecturas de
`vue/presupuesto_ccp/ccp-ejecucionpresupuestal-vue.php`
(`action=presupuestoInicial`) y el armado de `cuentasMayoresAux()` del JS
legacy. Las fechas dan las vigencias que se leen: los años de las dos fechas,
como `vigencia_ini` y `vigencia_fin`.

| Columna | Funcionamiento (2.1, 2.2, 2.4) | Inversión (2.3) |
|---|---|---|
| Inicial | `ccpetinicialgastosfun`, sin fecha | `ccpproyectospresupuesto_presupuesto` de los proyectos de la vigencia, CSF + SSF |
| Adición / reducción | `ccpet_adiciones` / `ccpet_reducciones` del rango | las mismas, las que tienen programático |
| Crédito / contracrédito | `ccpet_traslados` tipo C / R del rango | los mismos, con BPIN |
| Disponibilidad | CDP 201 del rango menos las reversiones (4xx) del rango, **por rubro** | por **documento**: cada CDP con 201 en el rango menos sus propias reversiones del rango |
| Compromisos | igual, con los RP | igual, con los RP |
| Obligaciones | órdenes de pago del rango no anuladas ni reversadas, más los RP de nómina aprobada (`humnomina_aprobado` no anulada) | igual |
| Pagos | el valor de la orden por cada egreso del rango no anulado ni reversado, más los egresos de nómina en estado S (`valordevengado`, sin los tipos SE, PE, DS, RE y FS) | igual, con el BPIN de la nómina (`bpin`) |

- Definitivo = inicial + adición − reducción + crédito − contracrédito.
- Saldo = definitivo − disponibilidad.
- El Excel agrega, como el exportador legacy:
  - saldos por comprometer (definitivo − compromisos);
  - compromisos en ejecución (compromisos − obligaciones);
  - cuentas por pagar (obligaciones − pagos).
- Una fila va en amarillo, como `colorFila1`, cuando el saldo es negativo,
  hay más compromisos que disponibilidad, más obligaciones que compromisos o
  más pagos que obligaciones.
- Un rubro de funcionamiento es cuenta, fuente, dependencia, vigencia del
  gasto y medio de pago. Uno de inversión es programático, BPIN, fuente,
  dependencia, vigencia y medio. Sale cuando tiene presupuesto, aunque sea
  cero, o un valor de ejecución distinto de cero.
- Cada mayor es la suma de los rubros que tiene debajo. Las cuentas mayores
  son los prefijos tipo A del catálogo vigente. Una cuenta con auxiliar cuelga
  de las mayores de su cuenta, como en la legacy.
- Funcionamiento va en el orden del `sort()` legacy: por cuenta, y en la
  misma cuenta por fuente, dependencia, vigencia y medio. Los nombres de
  sector a programático van en minúscula, como en la legacy.
- **Peculiaridades que se conservan**, cada una con su test:
  - las reversiones se restan por rubro en funcionamiento y por documento en
    inversión, como en la legacy. En funcionamiento resta incluso la reversión
    de un CDP anterior al rango si el rubro tiene otro CDP en el rango;
  - una orden pagada con dos egresos cuenta dos veces su valor;
  - en inversión, un CDP anterior al rango no descuenta su reversión del
    rango.

### Diferencias deliberadas con la legacy

1. **Movimientos sin rubro.** La legacy sumaba cada movimiento en los
   mayores, pero solo lo mostraba si su llave tenía rubro. Esos movimientos
   quedaban en los mayores y no en el detalle ni en el total de inversión.
   Ahora cada uno tiene su rubro. Son, por ejemplo:
   - un CDP o un pago sin presupuesto;
   - reservas (vigencia del gasto 2) sin apropiación;
   - una adición a un BPIN registrado con otro programático;
   - un egreso de nómina sin fuente o sin BPIN.

   El proyecto que no está en el banco se llama "Proyecto: no está en el banco
   de proyectos", y el que no tiene BPIN, "Proyecto: sin BPIN". Si no se sabe
   su subprograma, toma el de otro proyecto con el mismo programático. En 2025
   esto suma 6.132.590.440 de adición y 16.491.428 de pagos al total de
   inversión, y 54.397.999 de pagos en rubros de funcionamiento (el total de
   funcionamiento no cambia).
2. **Mayores mal sumados.** En la legacy:
   - el subprograma sumaba todo el programa;
   - un mayor de funcionamiento creado al leer adiciones o traslados sumaba
     las adiciones en las demás columnas;
   - algunos mayores de inversión salían con las columnas corridas una
     posición (2022 y 2023).

   Ahora cada mayor es la suma de sus rubros.
3. **Rubros en cero que sobraban.** La legacy sacaba rubros de inversión en
   cero por traslados de otras vigencias: unía los traslados sin filtrar la
   vigencia. Ya no salen.
4. **Orden de inversión.** Va por el programático; la legacy dejaba la
   inversión en el orden en que aparecían los proyectos.
5. **Filtros.**
   - Las fuentes se comparan exactas. La legacy usaba `LIKE '%fuente%'` por
     cada fuente elegida, así que una fuente que contiene a otra se sumaba dos
     veces.
   - Un tipo de gasto distinto de 2.3 deja por fuera toda la inversión. La
     legacy igual leía las adiciones y traslados de inversión, que solo
     sumaban en los sectores.
   - El clasificador lee el formato de la pantalla de clasificadores
     (`cuenta-fuente-dependencia-vigencia-medio` y
     `programatico-bpin-[meta-]fuente-dependencia-vigencia-medio`), además del
     viejo. Con el formato nuevo, la legacy dejaba por fuera toda la
     inversión.
6. **Red.** El rubro lleva la base: el mismo rubro en dos bases son dos
   filas. La legacy dejaba solo el de la primera base. Una nómina aprobada
   dos veces con el mismo RP cuenta una vez; la legacy duplicaba la
   obligación.
7. **Fecha final por defecto.** Si hoy no está en la vigencia, la fecha final
   por defecto es el 31 de diciembre. La legacy dejaba hoy aunque quedara
   antes de la fecha inicial.
8. **Auxiliar por comprobantes.** Abre con la dependencia, el medio y la
   vigencia del gasto de la fila. La legacy mandaba los del filtro, que
   podían ser "todos".
9. **Excel.** Los totales van al final como subtotales, con el total de
   gastos en la última fila; la legacy los ponía arriba.

## Dónde está el código

- `modules/Presupuesto/EjecucionGastos/`:
  - `EjecucionGastosQuery` lee las bases (`leer()` devuelve una
    `LecturaEjecucion`, que también usa la ejecución de inversión), las
    opciones y las fuentes;
  - `ArbolEjecucionGastos` arma las filas;
  - `CatalogoEjecucion` tiene los nombres y las cuentas mayores;
  - `FiltrosEjecucion`, `ClasificadorRubros`, `Movimiento`,
    `ValoresEjecucion`, `FilaEjecucion` y `EjecucionGastos` son los valores;
  - `EjecucionGastosPdf` y `EjecucionGastosSpreadsheet` son los reportes.
    Reciben un `ReporteEjecucion`, así que sirven también para la ejecución
    de inversión ([ejecucion-inversion.md](ejecucion-inversion.md)).
- `app/Http/Controllers/Presupuesto/Reportes/Ejecuciones/EjecucionGastosGeneralController.php`.
  Las bases son las de la red que entran al CUIPO, como `action=unidades`
  de la legacy.
- `Vistas/Presupuesto/Reportes/Ejecuciones/ejecucion-gastos-general.php` y
  `assets/js/Presupuesto/Reportes/Ejecuciones/ejecucion_gastos_general.js`.
  Los estilos están en la sección "Ejecución presupuestal de gastos - General"
  de `css/style.css`.
- Tests: `tests/Unit/Modules/Presupuesto/EjecucionGastos/`.
- Se borraron `ccp-ejecucionpresupuestal-vue.php` y
  `vue/presupuesto_ccp/ccp-ejecucionpresupuestal-vue.js`.
- Siguen, porque otras pantallas los usan:
  - el backend `vue/presupuesto_ccp/ccp-ejecucionpresupuestal-vue.php`, cuyo
    `action=fuentes` usa `ccp-ejecuPresuGastos.js`;
  - las copias `-vue-copy`.

## Endpoints

| Método | Ruta | Qué hace |
|---|---|---|
| GET | `presupuesto/reportes/ejecuciones/gastos-general` | la pantalla |
| POST | `presupuesto/reportes/ejecuciones/gastos-general/opciones` | bases y dependencias, vigencias del gasto, tipos, clasificadores, fechas por defecto y fuentes |
| POST | `presupuesto/reportes/ejecuciones/gastos-general/fuentes` | `vigencia` → las fuentes usadas en gastos |
| POST | `presupuesto/reportes/ejecuciones/gastos-general/datos` | los filtros (`fecha_inicial`, `fecha_final`, `unidad`, `seccion`, `medio_pago`, `vigencia_gasto`, `tipo_gasto`, `fuentes[]`, `clasificador`) → filas y totales |
| GET | `presupuesto/reportes/ejecuciones/gastos-general/pdf?…` | el PDF, con los mismos filtros y sus nombres (`nombre_seccion`…) |
| GET | `presupuesto/reportes/ejecuciones/gastos-general/excel?…` | el Excel |

## Enlaces viejos

`ccp-ejecucionpresupuestal-vue` (con o sin `.php`) redirige a la nueva
pantalla. El menú y el lanzador `ccp-ejecucionpresupuestal.php` no cambian.

## Cómo se verificó

Se corrió el JS legacy (`cuentasMayoresAux()` y los totales) en Node sobre la
respuesta real del backend legacy y se comparó fila por fila con el módulo
nuevo, en la base local (una base en la red). Los casos fueron:

- los años 2022 a 2026;
- del 1 de marzo al 30 de junio de 2025;
- 2025 con dependencia 21, con SSF, con vigencia del gasto 1, con los tipos
  2.1 y 2.3 y con las fuentes 1.2.1.0.00 y 1.2.4.3.03.

En todos, los rubros de la legacy dan los mismos valores. El total de
funcionamiento de 2025 es igual al centavo (inicial 2.474.323.654, definitivo
2.751.890.439, pagos 2.631.589.285,38). Todas las diferencias son las de la
lista de arriba: movimientos sin rubro, mayores mal sumados de la legacy y
rubros de inversión en cero.

Con datos reales, el PDF de 2025 tiene 31 páginas y el Excel las 23 columnas
del exportador legacy. La pantalla y el doble clic a los auxiliares se
revisan en el navegador.
