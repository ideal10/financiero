# Ejecución presupuestal de gastos por CPC (Presupuesto)

Presupuesto > Reportes > Ejecución de gastos - CPC - Funcionamiento: lo
apropiado y lo ejecutado en funcionamiento y servicio de la deuda (las cuentas
que no son de inversión, 2.3) entre dos fechas. La ejecución sale por rubro
(cuenta, dependencia, vigencia del gasto, fuente y medio de pago), con el
desglose de cada rubro por CPC, los mayores del catálogo, el PDF y el Excel.

| Pantalla | Antes | Ruta nueva |
|---|---|---|
| Ejecución de gastos - CPC - Funcionamiento | `/ccp-ejecuPresuGastos.php` | `/presupuesto/reportes/ejecuciones/gastos-cpc` |

La URL vieja redirige a la nueva y sigue siendo la opción del menú, con sus
permisos. Pide permiso `r` de esa opción (la legacy no pedía ninguno). El botón
Atrás vuelve al lanzador `ccp-ejecucionpresupuestal.php`.

**La legacy no funcionaba desde el 21 de octubre de 2026.** Como la ejecución
de ingresos, armaba la lista de cuentas con `ordenarArbol()` de `funciones.js`.
El commit `f27646e41` reescribió esa función para objetos, y desde entonces la
pantalla mandaba una sola cuenta al backend. La paridad se comprobó con el
`funciones.js` anterior (`b9c221f44`).

> Lo pagado sale de lo que cada egreso pagó de cada rubro (`PagosSql`), así que una
> obligación pagada por partes no se cuenta dos veces: ver
> [egresos](../tesoreria/egresos.md#tablas-nuevas-y-reportes).

## Qué hace

1. Una nota explica la pantalla, el desglose por CPC, las filas en azul, las
   filas en amarillo y el doble clic. Si una base de la red no se pudo leer, un
   aviso dice cuál.
2. **Filtros**, en dos filas:
   - Primera fila:
     - fecha inicial y final (por defecto, del 1 de enero de la vigencia a hoy);
     - vigencia del gasto (por defecto Todas);
     - "Bienes y servicios: solo los diferentes de activos (2.1.2.02)", la
       casilla de la legacy;
     - medio de pago (Todos, CSF, SSF).
   - Segunda fila:
     - sección presupuestal: las secciones de la red (`redglobal`, las que
       entran al CUIPO), por defecto Administración central;
     - dependencia;
     - clasificador: un [clasificador de gastos](clasificadores-gastos.md), para
       ver solo sus rubros (la legacy no lo tenía);
     - fuentes: las usadas en gastos en la vigencia de la fecha inicial. Si no
       se elige ninguna, entran todas.

   **Generar** lee la ejecución; **Limpiar filtros** vuelve a los de por
   defecto.
3. **Resumen**: definitivo (con el inicial), disponibilidad y compromisos (con
   su porcentaje del definitivo), obligaciones (con los pagos) y saldo por
   disponer, con el número de filas en amarillo.
4. **Ejecución**: la tabla, con el encabezado y el total fijos al
   desplazarse.
   - Se puede buscar por rubro, nombre, fuente o CPC.
   - Se pueden ver todas las filas, solo los rubros, o todo sin el desglose
     por CPC.
   - Los mayores van en negrilla. El desglose por CPC va en cursiva, con más
     sangría que su rubro, y solo con disponibilidad, compromisos,
     obligaciones y pagos.
   - Las cuentas 2.1.2.02 van en azul y las filas con alerta en amarillo, como
     en la legacy. La alerta es: saldo negativo, o más compromisos que
     disponibilidad, más obligaciones que compromisos o más pagos que
     obligaciones. El desglose por CPC no tiene saldo.
   - Doble clic en el código de un rubro o de un CPC abre
     `ccp-ejecuGastosAuxiliar.php` con la misma llave de la legacy (`vig`,
     `sec`, `cuenta`, `fuente`, `medio`, `cpc`, `fechaIni` y `fechaFin` en
     dd/mm/aaaa).
   - Al pie va el total de gastos (la legacy no tenía total; el mayor 2 hacía
     sus veces).
5. **PDF** (nuevo) y **Excel**, de lo último generado.
   - El PDF va en hojas horizontales. La fuente lleva su nombre debajo del
     código, y luego la dependencia, la vigencia del gasto y el medio.
   - El Excel tiene las columnas del exportador legacy
     `ccp-excelPresuGastos.php`, más la sección presupuestal y el tipo de
     fila. Los valores van como números.

## Reglas

Las lecturas son las de los rubros de
`presupuesto_ccpet/ejecucionGastos/ccp-ejecuPresuGastos.php`
(`action=datosFormulario`):

- **Inicial**: `ccpetinicialgastosfun` de los años de las dos fechas.
- **Adición y reducción**: de gastos (`tipo_cuenta = 'G'`), aprobadas
  (`estado = 'S'`), del rango de fechas.
- **Crédito y contracrédito**: `ccpet_traslados` tipo C y R, aprobados, del
  rango.
- **Disponibilidad**: CDP 201 del rango, de cualquier vigencia, menos sus
  reversiones (4xx) del rango y de los años de las fechas.
- **Compromisos**: RP 201 del rango y de esos años, menos sus reversiones.
- **Obligaciones**: órdenes de pago del rango no anuladas ni reversadas, más
  los RP de nómina (`humnomina_aprobado` no anulada, por la fecha de la
  nómina).
- **Pagos**: egresos del rango no anulados ni reversados (el valor de la
  orden), más los egresos de nómina (`valordevengado`, sin los tipos SE, PE,
  DS, RE y FS).

El CPC de cada línea es su `productoservicio`.

Reglas que se mantienen (cada una con su test):

- **Rubro.** Suma todo lo suyo. El desglose por CPC va debajo, con la
  ejecución de cada CPC. En la legacy, la fila del rubro llevaba el total de
  sus CPC cuando no tenía disponibilidad sin CPC, que es el caso de todos los
  rubros con CPC en la base.
- **Filas que se muestran.**
  - Un rubro sale si su definitivo o su disponibilidad no son negativos.
  - Un mayor sale si su definitivo es mayor que cero.
- **Bienes y servicios.** Con la casilla, salen solo las cuentas 2.1.2.02 y el
  mayor 2.1.2.02. Los mayores de arriba no salen, porque la legacy filtraba la
  lista de cuentas por el inicio del código.
- **Orden.**
  - Las cuentas se ordenan como texto, como `ordenarArbol()`: el mayor va
    antes de sus cuentas y 2.1.10 va antes que 2.1.9.
  - Dentro de una cuenta, las filas van por fuente.
- **Disponibilidad.** Los CDP de otra vigencia fechados en el rango cuentan.
- **Vigencias.** Las de los años de las dos fechas.
- **Nombres.** El nombre de la fuente y el del CPC son el primero que aparece
  en su catálogo, sin mirar la versión. El CPC que empieza por 0 a 4 es de
  bienes transportables; por 5 a 9, de servicios.

### Diferencias deliberadas con la legacy

1. **Cuentas.** La legacy armaba la lista de cuentas al abrir la pantalla, con
   las que tenían presupuesto en el año actual, aunque luego se consultara
   otro año. Ahora entran todas las cuentas con movimientos en el rango. En
   2025 aparecen 2.1.3.04.02.002 y 2.1.8.01.14, y en 2024 2.1.3.05.04.001.15
   y 2.1.3.07.02.002.02, que la legacy no mostraba aunque sí sumaba en sus
   mayores.
2. **Mayores.** La legacy los calculaba aparte. Ahora son la suma de los
   rubros que salen. Con eso desaparecen dos errores:
   - la legacy sumaba en ellos las órdenes anuladas, porque excluía el estado
     `C` en vez de `N`: 12.488.235 en 2.1.2.02 en 2025 y 99.983.989,83 en el
     mayor 2 en 2026;
   - con varias fuentes elegidas, la legacy repetía cada mayor una vez por
     fuente, sin decir de cuál. Ahora sale un mayor con la suma de las
     fuentes elegidas.
3. **Obligaciones de nómina en el recálculo.** Cuando un rubro no tenía
   disponibilidad sin CPC, la legacy recalculaba sus columnas con una
   consulta de nómina mal escrita (`HN.vigencia = CAB.vigencia BETWEEN …`).
   Esa consulta no filtraba la fecha ni comparaba la vigencia de la nómina, y
   sumaba como obligación cualquier RP con el número de una nómina de otro
   año. Por ejemplo, en 2025, 2.1.2.02.02.006 ICLD mostraba 167.211.769 de
   obligaciones y tenía 147.087.887. Ahora las obligaciones de nómina son las
   de la lectura principal de la legacy, que daba 0 en esos rubros.
4. **Nómina.** Una nómina aprobada dos veces con el mismo RP cuenta una vez, y
   la reversión de un RP de nómina se resta. La legacy unía las tablas y
   duplicaba ambas cosas.
5. **Ejecución sin presupuesto.** Sale como fila de rubro, con su desglose. La
   legacy la mostraba como fila D suelta: por ejemplo, los egresos de nómina
   sin fuente, o en el rango parcial 2.1.2.02.02.007 vigencia 2.
6. **Fuentes.** Se comparan exactas, no con `LIKE 'fuente%'`.
7. **Red.** La legacy leía solo la base propia. Ahora se elige la sección
   presupuestal de la red, por defecto Administración central.
8. **Total.** Hay una fila de total de gastos al pie.
9. **Permiso.** Se pide `r` de la opción.

## Dónde está el código

- `modules/Presupuesto/EjecucionGastosCpc/`:
  - `EjecucionGastosCpcQuery`: las lecturas, las opciones (las de la
    ejecución general), las fuentes de la vigencia y los nombres;
  - `FiltrosGastosCpc`: los filtros del formulario;
  - `MovimientoGastoCpc`, `FilaGastosCpc` y `CatalogoGastosCpc`: los datos del
    árbol (los valores son `ValoresEjecucion` de la ejecución general);
  - `ArbolGastosCpc`: rubros, desglose por CPC, mayores, visibilidad y orden;
  - `EjecucionGastosCpc`: el resultado y los encabezados;
  - `EjecucionGastosCpcPdf` y `EjecucionGastosCpcSpreadsheet`.
- `app/Http/Controllers/Presupuesto/Reportes/Ejecuciones/EjecucionGastosCpcController.php`.
- `Vistas/Presupuesto/Reportes/Ejecuciones/ejecucion-gastos-cpc.php` y
  `assets/js/Presupuesto/Reportes/Ejecuciones/ejecucion_gastos_cpc.js`. Los
  estilos son los de "Ejecución presupuestal de gastos - General",
  "Ejecución presupuestal de ingresos" y "Ejecución presupuestal de gastos
  por CPC" de `css/style.css`.
- Tests: `tests/Unit/Modules/Presupuesto/EjecucionGastosCpc/`.
- Se borraron:
  - `ccp-ejecuPresuGastos.php`;
  - `presupuesto_ccpet/ejecucionGastos/ccp-ejecuPresuGastos.js`;
  - su backend `presupuesto_ccpet/ejecucionGastos/ccp-ejecuPresuGastos.php`;
  - el exportador `ccp-excelPresuGastos.php`, que solo usaba esta pantalla.

  Sigue el auxiliar `ccp-ejecuGastosAuxiliar`.

## Endpoints

| Método | Ruta | Qué hace |
|---|---|---|
| GET | `presupuesto/reportes/ejecuciones/gastos-cpc` | la pantalla |
| POST | `presupuesto/reportes/ejecuciones/gastos-cpc/opciones` | bases y dependencias, vigencias del gasto, fechas por defecto y fuentes |
| POST | `presupuesto/reportes/ejecuciones/gastos-cpc/fuentes` | `vigencia` → las fuentes usadas en gastos |
| POST | `presupuesto/reportes/ejecuciones/gastos-cpc/datos` | los filtros (`fecha_inicial`, `fecha_final`, `unidad`, `seccion`, `medio_pago`, `vigencia_gasto`, `clasificador`, `fuentes[]`, `solo_bienes_servicios`) → filas y total |
| GET | `presupuesto/reportes/ejecuciones/gastos-cpc/pdf?…` | el PDF, con los mismos filtros y sus nombres (`nombre_seccion`…) |
| GET | `presupuesto/reportes/ejecuciones/gastos-cpc/excel?…` | el Excel |

## Enlaces viejos

`ccp-ejecuPresuGastos` (con o sin `.php`) redirige a la nueva pantalla. El
menú y el lanzador `ccp-ejecucionpresupuestal.php` no cambian.

## Cómo se verificó

Se corrió el JS legacy en Node sobre la respuesta real del backend legacy y se
comparó fila por fila con el módulo nuevo, en la base local:

- el JS usaba el `funciones.js` de antes del 21 de octubre de 2026;
- la lista de cuentas se cargaba con el año actual, como al abrir la
  pantalla.

Los casos fueron:

- 2024, 2025 y 2026;
- del 1 de marzo al 30 de junio de 2025;
- 2025 con SSF, con vigencia del gasto 2, con dependencia 16, con las fuentes
  1.2.1.0.00 y 1.2.4.3.04 y con la casilla de bienes y servicios.

Las filas de CPC son iguales en todos los casos. Las de rubro también, salvo
las obligaciones del punto 3. Las demás diferencias son las de los puntos 1,
2 y 5. En 2025 el total nuevo es igual al mayor 2 de la legacy, salvo las
obligaciones anuladas: inicial 2.474.323.654, definitivo 2.751.890.439,
disponibilidad 2.684.017.392,41 y pagos 2.631.589.285,38. La consulta nueva
tarda 0,13 s en 2025.

Con datos reales de 2025, el PDF tiene 8 páginas. La pantalla y el doble clic
al auxiliar se revisan en el navegador.
