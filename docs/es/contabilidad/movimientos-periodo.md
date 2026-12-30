# Movimientos por periodo

Esta guía describe la pantalla **Movimientos por periodo**
(`/contabilidad/reportes/movimientos-periodo`), que reemplaza a
`cont-auxiliarmovimientos.php`. Sigue el mismo camino que el balance de prueba y
los otros auxiliares (ver `balance-prueba.md`, `auxiliar-tercero.md`,
`auxiliar-cuenta-tercero.md` y `auxiliar-tercero-cuenta.md`).

La regla de esta migración fue **no cambiar los números**. El cálculo nuevo usa
la misma consulta que la página legacy, rarezas incluidas. Las rarezas quedan
listadas abajo para decidir con contabilidad cuáles corregir, y cada una tiene
su propio test, así que corregirla es un cambio deliberado.

## Qué hace

Lista cada línea de comprobante del periodo, de todas las cuentas, terceros y
centros de costo: fecha, tipo y número de comprobante, cuenta y su nombre,
centro de costo, tercero, detalle, débito y crédito. Antes de las líneas de
cada comprobante va una fila con su fecha, tipo y número. Al final van los
totales de débitos y créditos. La tabla pinta las filas de 200 en 200 a medida
que se baja; los totales y las exportaciones usan siempre todas.

**Filtros:**

- fecha inicial y final;
- tipo de comprobante (los activos, por nombre), o todos.

**Generar** pide las dos fechas.

Una nota arriba de los filtros dice qué sigue. Si se cambia un filtro después
de generar, avisa que la tabla y las exportaciones siguen con los
anteriores hasta volver a *Generar*. Los filtros se pliegan y los totales
quedan fijos al pie de la tabla.

**Librería Ideal 10 (29 de diciembre de 2026).** La pantalla usa solo las piezas
del [stylebook](../stylebook.md). No cambian el cálculo, los permisos ni los
archivos. Lo que se ve distinto:

- el menú **Exportar** (PDF, Excel y CSV) sale cuando ya hay un reporte generado;
- las dos fechas van juntas en **Periodo**, y cada una limita a la otra;
- los valores llevan el signo `$`, y los nombres se muestran como están
  guardados, en mayúscula;
- la fecha que falta se señala en su campo;
- el tipo de comprobante se puede buscar en la lista;
- el nombre de la cuenta va debajo de su código, en la misma columna.

**Exportaciones** (con los filtros del último Generar):

- PDF (`movimientos_por_periodo.pdf`), en el formato nuevo de documentos
  (`App\Pdf\ListingPdf`), horizontal: el periodo y el tipo de comprobante en
  el encabezado, una banda por comprobante (fecha, tipo y número) sobre sus
  líneas (cuenta, centro de costo, tercero, detalle, débito y crédito) y los
  totales;
- Excel (`movimientos_por_periodo.xlsx`), en la paleta de la interfaz
  (`App\Spreadsheet\ListingSpreadsheet`): entidad con logo, título y filtros
  arriba, una banda por comprobante y cada línea con todas sus columnas (para
  filtrar y ordenar), encabezados fijos con filtro, celdas con su tipo (fecha,
  texto para cuentas y números de comprobante, montos) y el total de débitos y
  créditos al final;
- CSV, con el formato del que la página legacy escribía en cada consulta.

**Doble clic** sobre la fila del comprobante o uno de sus movimientos: abre el
comprobante en otra pestaña
(`/contabilidad/procesos/comprobantes/buscar/{categoría}/{tipo}/{consecutivo}`).
Un tipo sin fila en `tipo_comprobante` no tiene categoría: no se abre, y un
aviso lo dice. La página legacy no tenía esta opción.

La URL queda con los filtros (`?fecha=&fecha2=&tipocomprobante=`) y, abierta
así, genera el reporte de una vez.

## Las páginas legacy

| Página | Ahora |
|---|---|
| `cont-auxiliarmovimientos.php` | Redirige a la pantalla nueva. No recibía parámetros por URL. |
| `cont-auxiliarmovimientosexcel.php` | Sigue igual: `cont-expcompman.php` todavía lo usa. |
| `pdfauxiliarcuentacon.php` | Sigue igual para otras pantallas; esta ya no lo usa. |

La opción del menú de auxiliares (`/contabilidad/reportes/auxiliares/menu`)
apunta a la pantalla nueva. El permiso es el de esa opción (`w` en
`cont-auxiliarescontabilidad`).

## Cómo calcula

Lo calcula `Modules\Contabilidad\MovimientosPeriodo\MovimientosPeriodoCalculator`, con la
consulta legacy tal cual (`SELECT DISTINCT *` sobre `comprobante_cab` y
`comprobante_det`):

- comprobantes activos (`estado = '1'`) con fecha entre las dos del filtro;
- el encabezado se une con las líneas solo por tipo y número;
- sin tipo escogido cuentan todos; con tipo, se compara como número
  (`tipo_comp = 5` para el código `05`);
- orden: fecha, tipo de comprobante, número y línea.

La fila del comprobante sale cada vez que cambia el `id_comp` del encabezado
entre una línea y la siguiente. Los nombres de cuenta y tercero son los de
`buscacuenta()` y `buscatercero()` (`Modules\Contabilidad\LegacyNames`).

La consulta tiene que ser `SELECT DISTINCT *`: con otra lista de columnas la
base de datos ordena distinto las líneas de un comprobante con el encabezado
repetido (ver el error 1). Por eso los montos del CSV se leen aparte, como los
escribe la base de datos.

## Errores de la lógica legacy que se conservaron

Se dejaron tal cual para que los resultados sean los mismos. Conviene
revisarlos con contabilidad:

1. **Un comprobante con el encabezado repetido sale doble.** La unión es solo
   por tipo y número, así que si `comprobante_cab` tiene dos filas activas del
   mismo comprobante (hay 20 casos en cubarral), cada línea sale dos veces,
   los totales la suman dos veces y la fila del comprobante se repite
   alternada entre las líneas. El orden entre las dos copias lo escoge la base
   de datos.
2. **Sin tipo escogido entran todos los tipos:** apertura (7), saldos iniciales
   (102), cierre (13), consolidación (19) y del 100 al 104. Tampoco se excluyen
   los centros de costo de otras entidades ni los documentos reversados.
3. **Un tipo de comprobante sin fila en `tipo_comprobante`** sale con el nombre
   vacío. Con códigos repetidos (`5` y `05`) se toma el primero que devuelve la
   base de datos.
4. **Una cuenta Mayor o un tercero que no existe** salen con el nombre vacío.
5. **CSV:** la columna `NOM CUENTA` repite el código de la cuenta, y nada va
   entre comillas, así que un `;` o un salto de línea en el detalle corre las
   columnas de esa fila.

## Qué cambió

Las líneas, el orden y los montos son los mismos. Cambió lo siguiente:

- **Consultas:** son preparadas. La página legacy metía el tipo de comprobante
  en el SQL tal cual.
- **Fechas:** son obligatorias y se validan (fechas reales aaaa-mm-dd). La
  página legacy generaba sin ellas y mostraba el reporte vacío, porque su
  consulta no encontraba ninguna fecha.
- **Tipo de comprobante:** el servidor exige un código numérico.
- **Exportaciones:** se piden después de Generar. La página legacy exportaba el
  formulario aunque estuviera vacío.
- **Excel:** es un `.xlsx` en la paleta de la interfaz. La página legacy
  mandaba una tabla HTML con extensión `.xls`, cuyos encabezados no
  coincidían con las columnas desde la cuarta (bajo `CC` iba la cuenta, bajo
  `CUENTA` el nombre y bajo `NOMBRE CUENTA` el centro de costo), sin totales
  ni filas de comprobante. Ahora cada encabezado nombra su columna, y lleva
  las bandas de comprobante y los totales.
- **PDF:** lo genera el servidor con los filtros del último Generar. Antes era
  `pdfauxiliarcuentacon.php`, el del auxiliar por cuenta: decía "AUXILIAR
  CUENTA CONTABLE" con "Cuenta:" vacío, las líneas no mostraban su cuenta ni
  su detalle, y las columnas de saldo anterior y nuevo saldo iban en 0,00.
- **CSV:** se genera al exportarlo con los filtros del último Generar. La página
  legacy lo escribía en `archivos/{usuario}movimientos-periodo.csv` en cada
  consulta, y el botón bajaba el último que hubiera, aunque los filtros
  hubieran cambiado; `cont-librodiario.php` escribe el mismo archivo, así que
  podía bajar el del libro diario.
- **Opción de menú:** la petición corre con la opción de los auxiliares. Hasta el
  29 de diciembre de 2026 dejaba en la sesión la de los estados financieros,
  como resolvía esta dirección el router anterior; esa opción de la sesión es la
  que leen la auditoría y el token de los PDF firmados. El permiso para entrar siempre fue el de los auxiliares.
- **Botones:** no está **Agenda**, que la barra de la interfaz nueva no
  tiene, y **Duplicar pantalla** abre esta pantalla (el legacy abría una
  ventana vacía, porque usaba una variable que nunca se definía).

## Cómo se comprobó

Los tests (`tests/Unit/Modules/Contabilidad/MovimientosPeriodo/`) cubren cada regla y cada
rareza sobre una base desechable.

Además se comparó la lógica legacy (su consulta y su ciclo, copiados tal cual)
con la clase nueva en 231 casos sobre las bases locales de cubarral, san_juan y
santa_rosalia: enero, marzo a junio, un solo día y diciembre del primer año, de
uno intermedio y del penúltimo; los días y meses con comprobantes de
encabezado repetido; sin tipo, con los tres tipos más usados de cada periodo,
con 7, 102 y uno inexistente; hasta 59.345 líneas. Dio **igual en todos los
casos**: líneas, orden, filas de comprobante, nombres, montos en pantalla,
totales con los 14 dígitos que iban al PDF legacy y el CSV byte a byte.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Cálculo | `modules/Contabilidad/MovimientosPeriodo/`: `MovimientosPeriodoCalculator`, `MovimientosPeriodoCriteria`, `MovimientosPeriodoEntry`, `MovimientosPeriodoResult` |
| Filtros y exportaciones | `MovimientosPeriodoRequest`, `MovimientosPeriodoSpreadsheet`, `MovimientosPeriodoPdf`, `MovimientosPeriodoCsv` |
| Formato del Excel y del PDF | `App\Spreadsheet\ListingSpreadsheet`, `App\Pdf\ListingPdf` |
| Compartido | `Modules\Contabilidad\LegacyNames` |
| Controlador | `app/Http/Controllers/Contabilidad/Reportes/MovimientosPeriodoController.php` |
| Ruta | `routes/contabilidad.php`: `contabilidad/reportes/movimientos-periodo` |
| Pantalla (stylebook) | `assets/js/Contabilidad/Reportes/Auxiliares/movimientos_periodo.js`, con `movimientos.js` de la misma carpeta y `../comun/` (ver `balance-prueba.md`) |
| Tests | `tests/Unit/Modules/Contabilidad/MovimientosPeriodo/` |
