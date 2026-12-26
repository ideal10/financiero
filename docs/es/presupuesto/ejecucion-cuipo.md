# Ejecución presupuestal CUIPO - Inversión (Presupuesto)

Presupuesto > Reportes > Ejecución Presupuestal Cuipo: la inversión (cuenta
2.3) entre dos fechas. Cada proyecto lleva su presupuesto y, debajo, lo que
ejecutó en cada cuenta CCPET, abierto por CPC cuando la cuenta tiene más de
uno.

| Pantalla | Antes | Ruta nueva |
|---|---|---|
| Ejecución Presupuestal Cuipo | `/ccp-ejecucionpresupuestalcuipo.php` | `/presupuesto/reportes/ejecuciones/cuipo` |

La URL vieja redirige a la nueva y sigue siendo la opción del menú, con sus
permisos. Pide permiso `r` de esa opción (la legacy no pedía ninguno).

## Por qué el presupuesto no va por cuenta

Desde 2022 el inicial, las adiciones, las reducciones y los traslados de
inversión se guardan por proyecto (programático, BPIN, fuente, dependencia,
vigencia del gasto y medio), sin cuenta CCPET ni CPC. La cuenta y el CPC se
escogen al hacer el CDP. Por eso las filas de cuenta y de CPC solo tienen
disponibilidad, compromisos, obligaciones y pagos; las columnas de presupuesto
y el saldo van vacías.

## Qué hace

1. **Filtros**: fecha inicial y final (por defecto, del 1 de enero de la
   vigencia a hoy), sección presupuestal de la red, dependencia, situación de
   fondos (CSF, SSF), vigencia del gasto, [clasificador de gastos](clasificadores-gastos.md) (la
   legacy no lo tenía) y fuentes (las de inversión de la vigencia). "Todas" las secciones es el "Agregado" de la legacy.
2. **Resumen**: definitivo, disponibilidad, compromisos, obligaciones con los
   pagos, saldo por disponer y número de filas en amarillo.
3. **Ejecución**, con dos formas de agrupar:
   - **Por proyecto**: el proyecto con su presupuesto; debajo, sus cuentas.
   - **Por cuenta CCPET**: los mayores desde la 2.3; debajo de cada cuenta,
     los proyectos que la ejecutaron. El presupuesto va en la 2.3.

   Una cuenta con un solo CPC lo muestra en su columna. Con varios, sale una
   fila por cada uno; lo ejecutado sin CPC cuenta como uno más ("Sin CPC").
   Se puede buscar por proyecto, BPIN, cuenta, CPC o fuente, y ver las filas
   sin los CPC o solo las que están en amarillo.
4. **Doble clic**:
   - en el código de un proyecto, su [auxiliar](auxiliar-presupuestal.md);
   - en disponibilidad, compromisos, obligaciones o pagos, el [auxiliar por
     comprobante](auxiliar-comprobantes.md) del proyecto en esa cuenta. Una
     fila de CPC no lo abre, porque el auxiliar no filtra por CPC.
5. **PDF** (nuevo) y **Excel** de lo último generado. En el Excel cada fila
   repite todos sus códigos, para poder filtrarla. La columna Fila dice el
   nivel: sumar varios niveles a la vez repite valores. La situación de fondos
   va con el código de la legacy (1 CSF, 2 SSF).

## Reglas

Las lecturas son las de la [ejecución de inversión](ejecucion-inversion.md),
con `EjecucionGastosQuery::leer(porCuenta: true)`, que separa la ejecución por
cuenta y CPC. El total es siempre el de esa pantalla. Una reversión cuenta
aunque su cuenta o su CPC no sean los de la línea que reversa.

### Diferencias deliberadas con la legacy

1. **Solo inversión.** La legacy traía también funcionamiento y deuda, que
   están en la [ejecución por CPC](ejecucion-gastos-cpc.md).
2. **Presupuesto.** La legacy leía el inicial de los proyectos por su cuenta,
   que está vacía desde 2022, y las modificaciones de tablas que ya no se usan
   (`ccpetadiciones`, `ccpetadicion_inversion`, `ccpetreduccion`,
   `ccpettraslados`). En esas vigencias la inversión salía sin presupuesto.
3. **Disponibilidad.** La legacy no restaba las reversiones de los CDP, por
   una variable mal escrita. En inversión contaba de más 986.380.654,94 en
   2023, 4.810.310.892,81 en 2024, 2.233.987.430,88 en 2025 y 1.097.393.982,47
   en 2026.
4. **Obligaciones y pagos.** La legacy sumaba las órdenes reversadas y los
   egresos anulados. La obligación de nómina es la de la ejecución de
   inversión: el RP de la nómina aprobada.
5. **Compromisos.** Son los mismos en 2023, 2025 y 2026. En 2024 hay 3.932.022
   más, del RP 359: su cabecera está anulada (`N`), pero sus líneas conservan el
   valor. La ejecución de inversión lo cuenta y la legacy CUIPO no.
6. **Dependencia y medio.** Separan las filas; la legacy los juntaba y
   mostraba el medio de una cualquiera.
7. **Política pública y terceros CHIP** no salen: las líneas de ejecución no
   guardan la política, y la legacy ponía siempre "NO APLICA" y 0.
8. **Detalle.** El "+" de cada fila, que listaba los documentos de una tabla
   temporal, es ahora el doble clic a los comprobantes.

## Dónde está el código

- `modules/Presupuesto/EjecucionCuipo/`: `EjecucionCuipoQuery` (lectura y
  opciones), `FiltrosCuipo`, `ArbolCuipo` (las dos agrupaciones y los CPC),
  `FilaCuipo`, `EjecucionCuipo`, `EjecucionCuipoPdf` y
  `EjecucionCuipoSpreadsheet`.
- `app/Http/Controllers/Presupuesto/Reportes/Ejecuciones/EjecucionCuipoController.php`.
- `Vistas/Presupuesto/Reportes/Ejecuciones/ejecucion-cuipo.php` y
  `assets/js/Presupuesto/Reportes/Ejecuciones/ejecucion_cuipo.js`. Estilos:
  "Ejecución CUIPO" de `css/style.css` y los de la ejecución general.
- Tests: `tests/Unit/Modules/Presupuesto/EjecucionCuipo/`.
- Se borró `ccp-ejecucionpresupuestalcuipo.php`. Su auxiliar, sus tres Excel y
  `cpp-reportesejecuciongastos.php` siguen, porque los usan
  `ccp-ejecucionpresupuestal2022.php`, `ccp-ejecucionpresupuestalcuipo2022.php`
  y `ccp-ejecucionpresupuestalcuipo_porcuenta.php`.

## Endpoints

| Método | Ruta | Qué hace |
|---|---|---|
| GET | `presupuesto/reportes/ejecuciones/cuipo` | la pantalla |
| POST | `…/cuipo/opciones` | las listas de los filtros, las agrupaciones y las fechas por defecto |
| POST | `…/cuipo/fuentes` | `vigencia` → las fuentes de inversión |
| POST | `…/cuipo/datos` | los filtros (`fecha_inicial`, `fecha_final`, `unidad`, `seccion`, `medio_pago`, `vigencia_gasto`, `clasificador`, `fuentes[]`, `agrupar` = `proyecto` o `cuenta`) → filas y total |
| GET | `…/cuipo/pdf?…`, `…/cuipo/excel?…` | los archivos, con los mismos filtros |

## Enlaces viejos

`ccp-ejecucionpresupuestalcuipo` (con o sin `.php`) redirige a la nueva
pantalla.

## Cómo se verificó

En la base local:

- el total es igual al de la ejecución de inversión en 2023, 2024, 2025 y
  2026, en las dos agrupaciones, y la suma de las cuentas es el total;
- separar por cuenta y CPC no cambia ningún proyecto, tampoco en rangos
  parciales ni entre dos años;
- se compararon las cuentas 2.3 con las consultas de la legacy en esos cuatro
  años; las diferencias son las de arriba;
- en 2026, las 1.159 celdas de ejecución por proyecto que abren el auxiliar
  por comprobante dan su mismo neto.
