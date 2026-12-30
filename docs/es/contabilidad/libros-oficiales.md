# Libros oficiales: libro mayor y balances y libro diario

Esta guía describe las pantallas de **Libros oficiales** de Contabilidad:

- el menú (`/contabilidad/reportes/libros-oficiales/menu`), que reemplaza a
  `cont-librosoficiales.php`;
- **Libro mayor y balances** (`/contabilidad/reportes/libro-mayor`), que
  reemplaza a `cont-mayorybalance.php` y a su PDF (`pdfmayorybalance.php`);
- **Libro diario** (`/contabilidad/reportes/libro-diario`), que reemplaza a
  `cont-librodiario.php` y a su PDF (`pdflibrodiario.php`).

Siguen el mismo camino que el balance de prueba y los auxiliares (ver
`balance-prueba.md` y `movimientos-periodo.md`). Ninguna de las tres tiene
crear, ver ni editar: son reportes.

La regla de esta migración fue **no cambiar los números**. El cálculo nuevo
usa las mismas consultas que las páginas legacy, rarezas incluidas. Las
rarezas quedan listadas abajo para decidir con contabilidad cuáles corregir, y
cada una tiene su propio test, así que corregirla es un cambio deliberado.

## Permisos

Las tres pantallas piden el permiso de lectura (`r`) de la opción de menú
**Libros Oficiales** (`contabilidad/reportes/libros-oficiales/menu`), el mismo que pedía el menú
legacy. Las páginas legacy del libro mayor y del diario no revisaban permisos.

## Filtros de los dos libros

Una nota arriba de los filtros dice qué sigue. Si se cambia un filtro después
de generar, avisa que la tabla y las exportaciones siguen con los
anteriores hasta volver a *Generar*. Los filtros se pliegan y los totales
quedan fijos al pie de la tabla.

## Libro mayor y balances

Muestra, por cuenta del nivel escogido y sus cuentas padre, el saldo anterior
débito y crédito, los débitos y créditos del mes y el saldo final débito y
crédito. Las cuentas del nivel escogido salen en letra normal y suman en los
totales; las cuentas padre salen en negrilla.

**Filtros:** nivel, mes, año (los no bloqueados en `admbloqueoanio`, del más
reciente al más antiguo), centro de costo (los activos), **Consolidado** y
**Cierre**. Generar pide el mes y el año. Con Consolidado el centro de costo
no se usa (la página legacy lo borraba). La URL queda con los filtros
(`?nivel=&periodo1=&anio=&cc=&consolidado=&cierre=`) y, abierta así, genera de
una vez.

**Doble clic** sobre una cuenta del nivel escogido: abre su auxiliar
(`/contabilidad/reportes/auxiliar-cuenta`) con las fechas del mes, como la
página legacy.

**Exportaciones** (con los filtros del último Generar):

- PDF (`libro_mayor_y_balances.pdf`), en el listado compartido
  (`App\Pdf\ListingPdf`), horizontal: el mes, la vigencia y el nivel en el
  encabezado, el centro de costo y las opciones en recuadros, una fila por
  cuenta (las padre en negrilla) y los totales;
- Excel (`libro_mayor_y_balances.xlsx`), en el listado compartido
  (`App\Spreadsheet\ListingSpreadsheet`): la entidad con su logo, los filtros
  arriba, una fila por cuenta con los montos como números, las cuentas padre
  en negrilla, los totales y el número de cuentas;
- CSV (`libromayorybalance-nivel{n}.csv`), con el formato del que la página
  legacy escribía en cada consulta.

### Cómo calcula

Lo calcula `Modules\Contabilidad\LibroMayor\LibroMayorCalculator` sobre los
comprobantes activos (`estado = 1`) y solo con las líneas que tienen débito o
crédito mayor que cero. Las cuentas se cortan a los dígitos del nivel. Para el
mes escogido suma:

1. **los movimientos del mes**, sin los tipos 7, 102 y 100 a 104, ni el 13
   (cierre) salvo con **Cierre**;
2. **el saldo anterior**: todos los comprobantes de apertura (tipo 102 si la
   entidad lo tiene, si no el 7), **de cualquier fecha**, más, si el mes
   empieza después del 1 de enero de 2018, los movimientos desde ese día hasta
   el día anterior al mes, sin los tipos 7 y 100 a 104 ni las líneas sin
   cuenta. Débitos y créditos se guardan aparte: el saldo anterior débito es
   la suma de los débitos y el crédito la de los créditos, no el neto.

Sin **Consolidado** se quitan los centros de costo de otras entidades
(`centrocosto.entidad = 'N'`) de los movimientos del mes y de los anteriores.
El centro de costo escogido se compara con `LIKE '%cc%'` en las tres
consultas.

Las cuentas activas de `cuentasnicsp` del largo del nivel arrancan en cero.
Cada cuenta se suma en sus cuentas padre de los niveles de arriba, un nivel a
la vez, con el ciclo legacy (el mismo del balance de prueba). El saldo final
es saldo anterior débito − saldo anterior crédito + débitos − créditos; si es
negativo va como saldo final crédito, si no como débito. Salen las cuentas con
algún monto distinto de cero, ordenadas por código. Los nombres son los de
`existecuentanicsp()`: los de `cuentasnicsp`, de cualquier tipo o estado.

### Errores de la lógica legacy que se conservaron

1. **La apertura de todos los años cuenta siempre.** La consulta de apertura
   no tiene fecha.
2. **Los movimientos anteriores al mes arrancan en 2018** y, a diferencia de
   los del mes, incluyen el cierre (13) aunque **Cierre** esté apagado.
3. **Los centros de costo de otras entidades** quedan por fuera de los
   movimientos, pero no de la apertura.
4. **El centro de costo se busca dentro del código:** el centro `1` trae
   también los `01`, `10`, `11`…
5. **Una cuenta que no está en el catálogo activo** solo sale si tiene
   movimientos en el mes y saldo anterior (la página legacy dejaba vacío un
   monto en el `INSERT` a su tabla temporal y el `INSERT` fallaba). Sus montos
   sí suman en las cuentas padre.
6. **Una cuenta cuyo nombre tiene un apóstrofo** no sale (rompía las comillas
   del `INSERT`). Los nombres se cortan a 100 caracteres y los montos que la
   página calculaba en PHP a 14 cifras significativas, como los guardaba la
   tabla temporal.
7. **Una cuenta del largo exacto de un nivel padre** (por ejemplo, una línea
   con la cuenta `1105` en un reporte de nivel 6) se suma en sí misma en el
   ciclo de cuentas padre, como en el balance de prueba.

### Qué cambió

Las cuentas, su orden, los montos y los totales son los mismos. Cambió lo
siguiente:

- **Saldo final:** la página legacy mostraba el saldo final débito bajo
  "Saldo Final Cred" y el crédito bajo "Saldo Final Deb" (su tabla temporal
  tenía esas dos columnas en el otro orden), en la pantalla, en los totales,
  en el PDF y en el CSV. Ahora cada saldo va bajo su encabezado.
- **Excel:** el botón legacy abría `cont-balancepruebaexcel.php` sin enviarle
  nada, así que bajaba un balance de prueba vacío. Ahora es el libro mayor en
  `.xlsx`.
- **PDF:** lo genera el servidor con los filtros del último Generar, en el
  formato nuevo de documentos. El legacy imprimía las filas que la pantalla le
  enviaba y cortaba los nombres a 25 caracteres.
- **CSV:** se genera al exportarlo. La página legacy lo escribía en
  `archivos/` en cada consulta y el botón bajaba el último que hubiera.
- **Mes y año:** son obligatorios. La página legacy generaba con "Seleccione"
  y calculaba fechas inválidas.
- **Consultas preparadas**, filtros validados, permiso exigido y la barra de
  botones de las pantallas nuevas (sin **Agenda**; **Duplicar pantalla** abre
  esta pantalla, el legacy abría una ventana vacía).

## Libro diario

Lista las líneas de comprobante del mes: fecha, tipo y número de comprobante,
cuenta y su nombre, centro de costo, tercero, detalle, débito y crédito, con
los totales al final. La tabla pinta las filas de 200 en 200 a medida que se
baja; los totales y las exportaciones usan siempre todas.

**Filtros:** mes, año (los no bloqueados), **Ordenar** (el dominio
`ORDENA_LIBROS`: 1 Fecha, 2 Comprobantes, 3 Cuenta; el primero por defecto,
como en el legacy) y **Resumido**. Generar pide el mes y el año. La URL queda
con los filtros (`?periodo1=&anio=&orden=&resumido=`) y, abierta así, genera de
una vez.

- **Fecha:** las líneas por fecha, tipo, número y línea, con una banda por
  fecha. Entre una fecha y la siguiente va una fila **Acumulado** con los
  débitos y créditos de todas las líneas anteriores, como en la página legacy.
- **Comprobantes:** las mismas líneas por tipo, número, fecha y línea, con una
  banda por tipo de comprobante.
- **Cuenta:** las mismas líneas por cuenta, tipo, número, fecha y línea, con
  una banda por cuenta.
- **Resumido:** una línea por comprobante (en Fecha y Comprobantes), con el
  concepto del comprobante como detalle y la suma de sus débitos y créditos;
  en Cuenta, una línea por cuenta con la suma del mes.

**Doble clic** sobre una línea: abre su comprobante en otra pestaña
(`/contabilidad/procesos/comprobantes/buscar/{categoría}/{tipo}/{consecutivo}`).
La página legacy no tenía esta opción.

**Exportaciones** (con los filtros del último Generar):

- PDF (`libro_diario.pdf`), en el listado compartido, horizontal: el mes, la
  vigencia y el orden en el encabezado, una banda por fecha, tipo o cuenta,
  los acumulados entre fechas, las líneas y los totales;
- Excel (`libro_diario.xlsx`), en el listado compartido: los filtros arriba,
  las mismas bandas y acumulados, cada línea con todas sus columnas (para
  filtrar y ordenar) y los totales;
- CSV (`libro_diario.csv`), con el formato del que la página legacy escribía.

### Cómo calcula

Lo calcula `Modules\Contabilidad\LibroDiario\LibroDiarioCalculator` con la
consulta legacy del orden por fecha:

- comprobantes activos (`estado = 1`) con fecha en el mes, sin los tipos 7,
  102 y 100 a 104 (el cierre, 13, y la consolidación, 19, sí entran);
- el encabezado se une con las líneas solo por tipo y número;
- **Resumido** agrupa por número y tipo de comprobante (`GROUP BY` legacy) y
  suma los montos.

Los nombres de cuenta y tercero son los de `buscacuenta()` y `buscatercero()`
(`Modules\Contabilidad\LegacyNames`); el del tipo de comprobante, el de
`buscacomprobante()`.

### Errores de la lógica legacy que se conservaron

1. **Un comprobante con el encabezado repetido sale doble.** La unión es solo
   por tipo y número, así que cada línea sale dos veces y los totales la suman
   dos veces.
2. **Resumido toma la cuenta, el tercero y el centro de costo de una sola
   línea** del comprobante: la que escoge la base de datos al agrupar.
3. **El nombre del tipo de comprobante se busca comparando el código como
   texto** (`codigo = '5'`): un tipo guardado como `05` sale sin nombre.
4. **CSV:** nada va entre comillas; se quitan los `;` de los nombres y del
   detalle, y un salto de línea `\r\n` del detalle se vuelve un punto. Los
   montos van como los escribe la base de datos.

### Qué cambió

Las líneas del orden por fecha, su orden, los montos y los totales son los
mismos. Cambió lo siguiente:

- **Órdenes Comprobantes y Cuenta:** en la página legacy no mostraban nada.
  Su SQL usaba `comprobante_DET` en mayúsculas, que un servidor Linux
  (`lower_case_table_names = 0`) no reconoce, así que la consulta fallaba y
  quedaba la tabla vacía con totales en cero. Además, esas consultas no
  filtraban el estado ni los tipos, y sumaban los totales con columnas que no
  existían. Se decidió que tomen **las mismas líneas que el orden por fecha**,
  solo en otro orden y con otras bandas; Resumido suma por comprobante o por
  cuenta.
- **Bandas:** la primera fecha también lleva su banda (la página legacy solo
  ponía banda desde la segunda) y el acumulado sale con formato de moneda (la
  página legacy lo mostraba sin formato).
- **Excel:** el botón legacy enviaba a `cont-librodiarioexcel.php`, que no
  existe. Ahora es un `.xlsx`.
- **PDF:** lo genera el servidor. El legacy imprimía las filas que la pantalla
  le enviaba, convertía cada fecha en una fila "fecha-" y en los órdenes 2 y 3
  no tenía encabezados.
- **CSV:** se genera al exportarlo, con su propio nombre. La página legacy lo
  escribía en `archivos/{usuario}movimientos-periodo.csv`, el mismo archivo
  que Movimientos por periodo, así que el botón podía bajar el de la otra
  pantalla.
- **Mes y año:** son obligatorios. La página legacy generaba sin ellos.
- **Consultas preparadas**, filtros validados, permiso exigido y la barra de
  botones de las pantallas nuevas.

## Las páginas legacy

| Página | Ahora |
|---|---|
| `cont-librosoficiales.php` | Se eliminó; la opción de menú abre el menú nuevo. |
| `cont-mayorybalance.php` | Se eliminó. Solo la enlazaba el menú, sin parámetros. |
| `cont-librodiario.php` | Se eliminó. Solo la enlazaba el menú, sin parámetros. |
| `pdflibrodiario.php` | Solo la llamaba `cont-librodiario.php`; se eliminó el 2026-12-20. |
| `pdfmayorybalance.php` | Solo la usaba `cont-libromayorybalance.php`, a la que ya no se llegaba; ambas se eliminaron el 2026-12-20. |
| `cont-balancepruebaexcel.php` | Sigue igual: la usan otras pantallas. |

## Cómo se comprobó

Los tests (`tests/Unit/Modules/Contabilidad/LibroMayor/` y
`tests/Unit/Modules/Contabilidad/LibroDiario/`) cubren cada regla y cada rareza sobre
una base desechable, más los filtros y las exportaciones.

Además se ejecutó la lógica de las páginas legacy, con sus consultas y sus
ciclos copiados tal cual (la tabla temporal del libro mayor incluida), y se
comparó con las clases nuevas en las cuatro bases locales (cubarral,
san_juan, santa_rosalia y financiero):

- **Libro mayor:** cada año con comprobantes desde 2016, en enero, marzo,
  junio y diciembre, con cinco combinaciones de nivel (1, 3, 4 y 5), centro de
  costo, Consolidado y Cierre. Se compararon las cuentas, su orden, sus
  nombres, los seis montos como los muestra la pantalla, la marca de nivel y
  los totales.
- **Libro diario:** uno de cada tres meses con comprobantes desde 2016,
  normal y resumido, en el orden por fecha. Se compararon las líneas, su
  orden, los nombres, los montos en pantalla, los acumulados, los totales y el
  CSV byte a byte. En los mismos meses se verificó que los órdenes
  Comprobantes y Cuenta tienen las mismas líneas y los mismos totales.

## Resultado de la comparación

- **Libro mayor:** 680 casos y 208.813 filas legacy: **cero diferencias**.
- **Libro diario:** 240 casos y 693.748 filas legacy (con bandas, acumulados y
  totales), con el CSV byte a byte y los órdenes Comprobantes y Cuenta con
  las mismas líneas y totales: **cero diferencias**.

## Librería Ideal 10 (29 de diciembre de 2026)

Las tres pantallas usan solo las piezas del [stylebook](../stylebook.md). No
cambian los números, los filtros, los permisos ni los archivos. Exportar es un
solo botón que sale cuando ya hay un informe, y los nombres se ven como están
guardados, casi siempre en mayúsculas, igual que en los auxiliares.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Cálculo del libro mayor | `modules/Contabilidad/LibroMayor/`: `LibroMayorCalculator`, `LibroMayorCriteria`, `SaldoLibroMayor`, `LibroMayorLine`, `LibroMayorResult` |
| Filtros y exportaciones del libro mayor | `LibroMayorRequest`, `LibroMayorSpreadsheet`, `LibroMayorPdf`, `LibroMayorCsv` |
| Cálculo del libro diario | `modules/Contabilidad/LibroDiario/`: `LibroDiarioCalculator`, `LibroDiarioCriteria`, `OrdenLibroDiario`, `LibroDiarioEntry`, `LibroDiarioResult` |
| Filtros y exportaciones del libro diario | `LibroDiarioRequest`, `LibroDiarioSpreadsheet`, `LibroDiarioPdf`, `LibroDiarioCsv` |
| Compartido | `Modules\Contabilidad\BalancePrueba\Valor`, `Modules\Contabilidad\LegacyNames`, `Modules\Contabilidad\MesRepository`, `Modules\Contabilidad\VigenciaDesbloqueadaRepository`, `Modules\Contabilidad\CentroCostoRepository` |
| Controladores | `app/Http/Controllers/Contabilidad/Reportes/LibrosOficialesController.php`, `LibroMayorController.php`, `LibroDiarioController.php` |
| Rutas | `routes/contabilidad.php`: `contabilidad/reportes/libros-oficiales/menu`, `libro-mayor`, `libro-diario` |
| Pantallas (stylebook) | `assets/js/Contabilidad/Reportes/LibrosOficiales/`: `menu.js`, `libro_mayor.js`, `libro_diario.js` y `meses.js` |
| Tests | `tests/Unit/Modules/Contabilidad/LibroMayor/`, `tests/Unit/Modules/Contabilidad/LibroDiario/`, `tests/Unit/Modules/Contabilidad/VigenciaDesbloqueadaRepositoryTest.php` |
