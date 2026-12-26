# Ejecución presupuestal de ingresos (Presupuesto)

Presupuesto > Reportes > Ejecución de ingresos: lo presupuestado y lo
recaudado de los ingresos entre dos fechas, por rubro (cuenta, fuente,
dependencia, vigencia del gasto, medio de pago y clasificador), con el
desglose de los recaudos por CPC, los mayores del catálogo, un corte por
nivel, el PDF y el Excel.

| Pantalla | Antes | Ruta nueva |
|---|---|---|
| Ejecución de ingresos (menú "Ejecución de ingresos Ant") | `/ccp-ejecuPresuIngresos.php` | `/presupuesto/reportes/ejecuciones/ingresos-general` |

La URL vieja redirige a la nueva y sigue siendo la opción del menú, con sus
permisos. Pide permiso `r` de esa opción (la legacy no pedía ninguno). El botón
Atrás vuelve al lanzador `ccp-ejecucionpresupuestal.php`.

La ruta `presupuesto/reportes/ejecuciones/ingresos` ya es de otra pantalla
([por dependencia](ejecucion-ingresos-dependencia.md), opción "Ejecución de
ingresos"). Por eso esta se llama `ingresos-general`.

**La legacy no funcionaba desde el 21 de octubre de 2026.** Ese día, el
commit `f27646e41` reescribió `ordenarArbol()` de `funciones.js` para objetos.
Desde entonces, la pantalla mandaba una sola cuenta al backend y la tabla salía
casi vacía. La paridad se comprobó con el `funciones.js` anterior
(`b9c221f44`).

## Qué hace

1. Una nota explica la pantalla, el desglose por CPC y el doble clic. Si una
   base de la red no se pudo leer, un aviso dice cuál.
2. **Filtros**, en dos filas:
   - Primera fila:
     - fecha inicial y final (por defecto, del 1 de enero de la vigencia a hoy);
     - vigencia del gasto (por defecto Todas);
     - nivel (Todos, o hasta el 1 a 9);
     - medio de pago (Todos, CSF, SSF).
   - Segunda fila:
     - sección presupuestal: las secciones de la red (`redglobal`, las que
       entran al CUIPO), por defecto Administración central;
     - dependencia;
     - clasificador de ingresos (`ccpet_clasificadoringresos_cab`);
     - fuentes: las usadas en la vigencia de la fecha inicial. Si no se elige
       ninguna, entran todas.

   **Generar** lee la ejecución; **Limpiar filtros** vuelve a los de por
   defecto.
3. **Resumen**: presupuesto inicial, definitivo (con adiciones y
   reducciones), recaudos (con el porcentaje del definitivo) y saldo por
   recaudar.
4. **Ejecución**: la tabla, con el encabezado y el total fijos al
   desplazarse.
   - Se puede buscar por rubro, nombre, fuente o CPC.
   - Se pueden ver todas las filas, solo los rubros, o todo sin el desglose
     por CPC.
   - Los mayores van en negrilla. El desglose por CPC va en cursiva, con más
     sangría que su rubro, y solo con el recaudo.
   - Doble clic en el código de un rubro o de un CPC abre
     `ccp-auxiliarIngresosCuenta.php` con la misma llave de la legacy (`vig`,
     `sec`, `cuenta`, `fuente`, `medio`, `cpc`, `fechaIni` y `fechaFin` en
     dd/mm/aaaa).
   - Al pie va el total de ingresos.
5. **PDF** (nuevo) y **Excel**, de lo último generado.
   - El PDF va en hojas horizontales. La fuente lleva su nombre debajo del
     código, y luego la dependencia, la vigencia del gasto y el medio.
   - El Excel tiene las columnas del exportador legacy
     `ccp-excelPresuIngresos.php`, más la sección presupuestal y el tipo de
     fila. Los valores van como números y la ejecución como porcentaje.

## Reglas

Las lecturas son las de `presupuesto_ccpet/ejecucionIngresos/ccp-ejecuPresuIngresos.php`:

- **Inicial**: `ccpetinicialing` de las vigencias, sin las filas en cero.
- **Adición**: `ccpet_adiciones` de ingresos (`tipo_cuenta = 'I'`), aprobadas
  (`estado = 'S'`), por fecha, con su clasificador.
- **Reducción**: `ccpet_reducciones` con las mismas condiciones, sin
  clasificador.
- **Recaudo**: la suma de:
  - los recibos de caja, sin los anulados ni los reversados, y sin las líneas
    de tipo R;
  - los ingresos sin recibo;
  - recaudos de bienes y servicios (`teso_ingreso_bienes_servicios`);
  - tránsito (sin recibo e impuesto vehicular);
  - notas bancarias (el CPC es la cuenta clasificadora);
  - recaudos por transferencia;
  - retenciones de egresos y de órdenes de pago (tipo 201, sin su
    reversión 401);
  - retenciones de otros egresos;
  - retenciones de industria y comercio (`tesoindustriaretencione_ppto`), sin
    las líneas de tipo R;
  - servicios públicos (recaudo de facturas, acuerdos, recibos antiguos y
    recibos sin factura);
  - superávit, con su clasificador;
  - reservas.

  Las tablas que no existen en la base se saltan.

Reglas que se mantienen (cada una con su test):

- **Vigencias.** El inicial y los recaudos con columna de vigencia se leen de
  los años de las dos fechas. Adiciones, reducciones, superávit, reservas y
  recibos antiguos de servicios públicos se filtran solo por fecha.
- **Filas que se muestran.** Un rubro sale si tiene definitivo, recaudo,
  inicial o adición mayor que cero. Uno con solo una reducción no sale, y los
  mayores y el total suman solo los rubros que salen.
- **Orden.** Las filas se ordenan como texto, como `arbol.sort()` de la
  legacy. El mayor va antes de sus cuentas y el desglose por CPC después de
  su rubro (1.1.10 va antes que 1.1.2).
- **Nivel.** Cuenta las partes del código separadas por punto. El total no
  cambia con el nivel.
- **Clasificador.** Filtra por los pares cuenta-fuente de sus rubros de
  captura (`ccpet_clasificadoringresos_det.rubros`, tipo C), también los de una
  cuenta con auxiliar, que la legacy partía mal. Ver
  [clasificadores-ingresos.md](clasificadores-ingresos.md).
- **Líneas sin cuenta.** No cuentan: 15.400.629 de ingresos sin recibo de 2025
  tienen la cuenta vacía y la legacy no los mostraba. Tampoco cuentan las
  líneas con fuente, dependencia, medio o vigencia del gasto en NULL.
- **Nombre de la fuente.** Es el primero que aparece en `ccpet_fuentes_cuipo`,
  como `encontrarFuente()`.

### Diferencias deliberadas con la legacy

- Las retenciones de industria y comercio suman como recaudo desde el
  22-12-2026, como en la [ejecución por
  dependencia](ejecucion-ingresos-dependencia.md): esta legacy no las leía. En
  2026 son 200.235.373. Con ellas suman también el [tablero](tablero-presupuestal.md),
  el [PAC](reporte-pac.md) y el [reporte por fuentes](reporte-fuentes.md), que leen
  los mismos recaudos. La paridad de abajo se comprobó antes de este cambio.

1. **Reservas.** La consulta de reservas de la legacy fallaba
   (`tesoreservas_det` no tiene `codigo_vigenciag`), así que solo entraban por
   el recálculo "Acu", y solo en rubros sin otro recaudo. Ahora siempre
   suman como recaudo.
   - En 2023 aparece un rubro que la legacy perdía: 1.2.10.01, vigencia 2,
     fuente 1.3.3.3.20, una reserva de 136.951.746,95.
   - Del 1 de marzo al 30 de junio de 2025 aparecen 13 rubros de vigencia 2
     (reservas del 14 de marzo cuyas adiciones son de febrero).
2. **Totales por CPC.** `validarTotales()` copiaba la suma de los CPC de una
   cuenta y dependencia a cada fila sin CPC de esa cuenta, en todas las
   fuentes. En 2026, 1.1.02.05.002.07 y .09 en las fuentes 1.2.2.0.00 y
   1.2.3.4.02 mostraban 61.909.579,66 que no recaudaron, y el mayor 1.1.02.05
   decía 186 millones en vez de 62. Ahora cada fila lleva lo suyo.
3. **Recaudos solo con CPC.** Un recaudo con CPC en un rubro sin presupuesto
   tiene su fila de rubro y suma en los mayores (en 2026, 1.1.02.05.002.08 por
   2.600). La legacy solo mostraba el desglose.
4. **Porcentaje.** Sin definitivo es 0 (la legacy mostraba el recaudo por
   cien). Los mayores llevan dos decimales, no un entero redondeado.
5. **Fuentes.** Se comparan exactas, no con `LIKE 'fuente%'`.
6. **Cuentas.** Entran todas las cuentas con movimientos en el rango, no solo
   las usadas en la vigencia de la fecha inicial.
7. **Recálculo "Acu".** Ya no existe, y con él sus errores:
   - contaba dos veces las facturas de servicios públicos (corría la consulta
     de facturas en vez de la de acuerdos);
   - daba 0 en bienes y servicios por la tabla mal escrita
     `resobienesservicios`.
8. **Servicios públicos sin recibo.** Sus filas llevan dependencia, medio y
   vigencia del gasto (la legacy las dejaba corridas).
9. **Red.** La legacy leía solo la base propia. Ahora se elige la sección
   presupuestal de la red, por defecto Administración central.
10. **Desglose por CPC.** Muestra solo el recaudo: definitivo, saldo y
    porcentaje van en blanco en la pantalla, el PDF y el Excel.
11. **Permiso.** Se pide `r` de la opción.

## Dónde está el código

- `modules/Presupuesto/EjecucionIngresos/`:
  - `EjecucionIngresosQuery`: las lecturas (declaradas en `RECAUDOS`), las
    opciones, las fuentes de la vigencia y los nombres;
  - `FiltrosIngresos`: los filtros del formulario;
  - `MovimientoIngreso`, `ValoresIngresos`, `FilaIngresos` y
    `CatalogoIngresos`: los datos del árbol;
  - `ArbolEjecucionIngresos`: rubros, desglose por CPC, mayores, nivel y
    orden;
  - `EjecucionIngresos`: el resultado y los encabezados;
  - `EjecucionIngresosPdf` y `EjecucionIngresosSpreadsheet`.
- `app/Http/Controllers/Presupuesto/Reportes/Ejecuciones/EjecucionIngresosGeneralController.php`.
- `Vistas/Presupuesto/Reportes/Ejecuciones/ejecucion-ingresos-general.php` y
  `assets/js/Presupuesto/Reportes/Ejecuciones/ejecucion_ingresos_general.js`.
  Los estilos son los de "Ejecución presupuestal de gastos - General" y
  "Ejecución presupuestal de ingresos" de `css/style.css`.
- Tests: `tests/Unit/Modules/Presupuesto/EjecucionIngresos/`.
- Se borraron `ccp-ejecuPresuIngresos.php`,
  `presupuesto_ccpet/ejecucionIngresos/ccp-ejecuPresuIngresos.js` y su backend
  `presupuesto_ccpet/ejecucionIngresos/ccp-ejecuPresuIngresos.php`. Con
  la gráfica `ccp-ejecuPresuIngresosGraf` se borró `ccp-excelPresuIngresos.php`
  (ver [tablero-presupuestal.md](tablero-presupuestal.md)). Sigue el auxiliar
  `ccp-ejecuIngresosAuxiliar`.

## Endpoints

| Método | Ruta | Qué hace |
|---|---|---|
| GET | `presupuesto/reportes/ejecuciones/ingresos-general` | la pantalla |
| POST | `presupuesto/reportes/ejecuciones/ingresos-general/opciones` | bases y dependencias, vigencias del gasto, clasificadores, niveles, fechas por defecto y fuentes |
| POST | `presupuesto/reportes/ejecuciones/ingresos-general/fuentes` | `vigencia` → las fuentes usadas en ingresos |
| POST | `presupuesto/reportes/ejecuciones/ingresos-general/datos` | los filtros (`fecha_inicial`, `fecha_final`, `unidad`, `seccion`, `medio_pago`, `vigencia_gasto`, `fuentes[]`, `clasificador`, `nivel`) → filas y total |
| GET | `presupuesto/reportes/ejecuciones/ingresos-general/pdf?…` | el PDF, con los mismos filtros y sus nombres (`nombre_seccion`…) |
| GET | `presupuesto/reportes/ejecuciones/ingresos-general/excel?…` | el Excel |

## Enlaces viejos

`ccp-ejecuPresuIngresos` (con o sin `.php`) redirige a la nueva pantalla. El
menú y el lanzador `ccp-ejecucionpresupuestal.php` no cambian.

## Cómo se verificó

Se corrió el JS legacy en Node, con el `funciones.js` de antes del 21 de
octubre de 2026, sobre la respuesta real del backend legacy. Luego se comparó
fila por fila con el módulo nuevo, en la base local. Los casos fueron:

- los años 2023 a 2026;
- del 1 de marzo al 30 de junio de 2025;
- 2025 con SSF, con vigencia del gasto 2, con dependencia 16, con dos fuentes
  y con los niveles 3 y 5.

En 2024 y 2025 y en todos los casos con filtros, las filas, los valores y el
orden son iguales. En 2023, 2026 y el rango parcial, las únicas diferencias
son las de los puntos 1 a 3 de la lista de arriba. La consulta nueva tarda
0,14 s en 2025.

Con datos reales de 2026, el PDF tiene 11 páginas y el Excel 20 columnas. La
pantalla y el doble clic al auxiliar se revisan en el navegador.
