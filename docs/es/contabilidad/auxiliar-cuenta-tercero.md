# Auxiliar por cuenta y tercero

Esta guía describe la pantalla **Auxiliar por cuenta y tercero**
(`/contabilidad/reportes/auxiliar-cuenta-tercero`), que reemplaza a
`cont-auxiliarcuentatercero.php`. Sigue el mismo camino que el balance de
prueba y el auxiliar por cuenta (ver `balance-prueba.md`).

La regla de esta migración fue **no cambiar los números**. El cálculo nuevo usa
las mismas consultas que la página legacy, rarezas incluidas. Las rarezas quedan
listadas abajo para decidir con contabilidad cuáles corregir, y cada una tiene
su propio test, así que corregirla es un cambio deliberado. La primera corregida
es la de los terceros que solo tienen saldo anterior (ver "Qué cambió").

## Qué hace

Para un rango de cuentas muestra una línea por cada pareja cuenta–tercero con
saldo anterior o movimientos en el periodo: saldo anterior, débitos, créditos y nuevo saldo.
Antes de las líneas de cada cuenta va una fila con la cuenta y su nombre.
Al final van los totales de todas las líneas.
El auxiliar llega completo del servidor, pero la tabla pinta las filas de 200
en 200 y agrega las siguientes a medida que se baja, como el auxiliar por
cuenta. Los totales y las exportaciones usan siempre todas las líneas.

**Filtros:**

- fecha inicial y final (obligatorias);
- centro de costo;
- tercero, que se escribe o se busca con la lupa o con doble clic en el campo,
  con su nombre debajo;
- cuenta inicial y final, que se escriben o se buscan con la lupa o con
  doble clic en el campo, cada una con su nombre debajo.
  El buscador muestra las cuentas auxiliares y, encima de cada una, en
  negrilla, las cuentas Mayor de las que dependen; las Mayor sin auxiliares
  debajo no salen. Como las cuentas son un rango, también se puede elegir una
  Mayor.
  - bajo una cuenta sin nombre de cuenta auxiliar dice "No es una cuenta auxiliar";
  - como en la página legacy, al salir de la cuenta final con una cuenta válida y las fechas puestas, el
    auxiliar se genera solo;
- **Consolidado:** incluye los comprobantes de consolidación (tipo 19).

Una nota arriba de los filtros dice qué sigue. Si se cambia un filtro después
de generar, avisa que la tabla y las exportaciones siguen con los
anteriores hasta volver a *Generar*. Los filtros se pliegan y los totales
quedan fijos al pie de la tabla.

**Librería Ideal 10 (29 de diciembre de 2026).** La pantalla usa solo las piezas
del [stylebook](../stylebook.md). No cambian el cálculo, los permisos ni los
archivos. Lo que se ve distinto:

- el menú **Exportar** (PDF, Excel y CSV) sale cuando ya hay un auxiliar generado;
- las dos fechas van juntas en **Periodo**, y cada una limita a la otra;
- los valores llevan el signo `$`, y los nombres se muestran como están
  guardados, en mayúscula;
- una cuenta que no es auxiliar o un tercero que no existe lo dicen debajo de su
  campo, en vez del mensaje "Cuenta incorrecta".

**Exportaciones** (recalculan el auxiliar con los filtros del último
**Generar**):

- PDF (`auxiliar_cuenta_tercero.pdf`), en el formato nuevo de documentos
  (`App\Pdf\ListingPdf`), horizontal: el periodo en el encabezado, las
  cuentas, el tercero, el centro de costo y la consolidación en recuadros,
  una banda por cuenta sobre sus terceros (saldo inicial, débitos, créditos y
  saldo) con el subtotal de la cuenta, y los totales;
- Excel (`auxiliar_cuenta_tercero.xlsx`), en la paleta de la interfaz
  (`App\Spreadsheet\ListingSpreadsheet`): entidad con logo, título y filtros
  arriba, una banda y un subtotal por cuenta, cada línea con su cuenta (para
  filtrar y ordenar), encabezados fijos con filtro, celdas con su tipo (texto
  para cuentas y terceros, montos) y los totales al final;
- CSV, con el formato del que la página legacy escribía en cada consulta.

Los montos de las líneas van redondeados a centavos, como los mandaba la
página legacy a sus exportaciones.

**Doble clic** sobre una línea: abre el Auxiliar por tercero y cuenta
(`/contabilidad/reportes/auxiliar-tercero-cuenta`, ver
`auxiliar-tercero-cuenta.md`) con la cuenta, el tercero y el periodo.

**Desde otras pantallas:** el auxiliar abre ya generado cuando la URL trae
`fecha`. El botón **Auxiliar por cuenta y tercero** del auxiliar por cuenta
abre esta pantalla con la cuenta en las dos puntas del rango.

## Las páginas legacy

| Página | Ahora |
|---|---|
| `cont-auxiliarcuentatercero.php` | Redirige a la pantalla nueva y **conserva su contrato** `?cod=&fec=&fec1=` (lo usaba `cont-auxiliarcuentas.php`, en una función que ningún botón llamaba). La cuenta va a las dos puntas del rango. Acepta las fechas como aaaa-mm-dd o dd/mm/aaaa. |
| `cont-auxiliarcuentaterceroexcel.php` | Ya nadie lo llamaba; se eliminó el 2026-12-20. |
| `pdfauxiliarcuentacon.php` | Sigue igual para otras pantallas; esta ya no lo usa. |

La opción del menú de auxiliares (`/contabilidad/reportes/auxiliares/menu`) apunta a la
pantalla nueva. El permiso es el de esa opción (`w` en
`cont-auxiliarescontabilidad`).

## Cómo calcula

Lo calcula `Modules\Contabilidad\AuxiliarCuentaTercero\AuxiliarCuentaTerceroCalculator`.

**Líneas.** Una por cuenta y tercero con movimientos en el periodo o con saldo
anterior distinto de cero, en orden de cuenta. Los que solo tienen saldo anterior
van al final de su cuenta, por documento, con débitos y créditos en cero. En el
periodo:

- no cuentan los tipos 7 y 100 a 104;
- el 19 cuenta solo con **Consolidado**;
- el 13 (cierre) siempre cuenta;
- cuentan también los valores negativos o en cero;
- el tercero y el centro de costo se buscan en cualquier parte del código
  (`LIKE '%…%'`).

**Saldo anterior de cada línea.** Es la suma de dos partes, para ese tercero
exacto y esa cuenta:

- todos los movimientos antes del periodo, desde el primero, sin el tipo 7
  (y sin el 19 si no es consolidado);
- los comprobantes de apertura del año de la fecha inicial, solo si el periodo
  empieza el **1 de enero** y termina después: tipo **102** si la cuenta
  inicial del filtro tiene más de 8 dígitos, tipo **7** si no.

El resultado se redondea a centavos. El nuevo saldo es saldo anterior + débitos
− créditos.

## Rarezas que se conservaron

1. **El saldo anterior depende del día en que empieza el periodo.** Los
   comprobantes de apertura del año solo se suman si el periodo empieza el 1 de
   enero y termina después:
   - un periodo que empieza el 2 de enero nunca suma el tipo 7 de ese año;
   - un periodo de solo el 1 de enero no suma ninguno.
2. **El tipo de apertura (102 o 7) lo decide la cuenta inicial del filtro, no
   la cuenta de cada línea.** Con un rango que empieza en una cuenta corta
   (por ejemplo, de 1 a 2), todas las cuentas toman el tipo 7. En ese caso el
   102 fechado en el año no entra en ninguna parte.
3. **El tipo 7 nunca entra en el saldo anterior**, de ningún año, salvo por la
   regla anterior.
4. **El saldo anterior incluye los tipos 100 a 104 y el 13**, que el periodo
   (100 a 104) o el auxiliar por cuenta (100 a 104) excluyen. Con los mismos
   filtros, este reporte puede no cuadrar con el auxiliar por cuenta ni con el
   balance.
5. **Corregida el 31 de diciembre de 2026:** un tercero con saldo y sin
   movimientos en el periodo no salía (ver "Qué cambió").
6. **No hay opciones de Cierre ni Sin reversión:** el cierre (13) y los
   documentos reversados siempre cuentan.
7. **No se excluyen los centros de costo de otras entidades**
   (`centrocosto.entidad = 'N'`), ni siquiera sin Consolidado. Solo se excluye
   el tipo 19.
8. **El tercero y el centro de costo se comparan por contenido:** el tercero
   `100` trae también al `21005`, y el centro `1` trae `01`, `10` y `11`.
9. **El orden de las líneas dentro de una cuenta lo escoge la base de datos:**
   la consulta agrupa por cuenta y tercero pero ordena por fecha, y la fecha de
   cada grupo es una cualquiera de sus filas. Se usa la misma consulta, así que
   sale en el mismo orden que en la página legacy, con los que solo tienen saldo
   anterior al final.
10. **Los totales suman todas las cuentas del rango**, aunque sean de
    naturaleza distinta.
11. **CSV:** la cuarta columna se llama `CREDITO`, pero trae el nombre del
    tercero.
12. **Una cuenta Mayor muestra "Cuenta incorrecta"**, porque el nombre solo se
    busca entre las auxiliares, aunque el rango funciona igual.

## Qué cambió

Los números de cada línea son los mismos. Cambió lo siguiente:

- **Terceros con saldo y sin movimientos (31 de diciembre de 2026):** salen con
  su saldo anterior y suman en los totales, en la pantalla y en las
  exportaciones. La página legacy los omitía, y el nuevo saldo no era el de la
  cuenta: en Cubarral, la 130521001 de 2026 daba 173.626 y no los 359.000 del
  balance de prueba y del auxiliar por cuenta, porque faltaban 8 terceros con
  saldos de años anteriores.
- **Velocidad (31 de diciembre de 2026):** los saldos anteriores se leen en una
  consulta para todas las líneas, y los nombres por lotes
  (`LegacyNames::preload()`), no uno por uno.
- **Consultas:** son preparadas. La página legacy metía los filtros en el SQL
  tal cual, y una comilla en un campo rompía la consulta (o la alteraba).
- **Cuentas:** se validan como números.
- **Excel:** es un `.xlsx` en la paleta de la interfaz. La página legacy
  mandaba una tabla HTML con extensión `.xls`, sin totales; ahora lleva una
  banda y un subtotal por cuenta y los totales.
- **PDF:** lo genera el servidor. Antes era `pdfauxiliarcuentacon.php`, el del
  auxiliar por cuenta: decía "AUXILIAR CUENTA CONTABLE", solo mostraba la
  cuenta inicial, las líneas no mostraban su cuenta y las columnas de fecha,
  comprobante y centro de costo iban vacías.
- **CSV:** se genera al exportarlo con los filtros del último Generar. La página
  legacy lo escribía en `archivos/` en cada consulta, y el botón bajaba el de
  la última consulta del usuario, aunque los filtros hubieran cambiado.
- **Enlace `?cod=`:** acepta también fechas dd/mm/aaaa. La página legacy las
  pasaba al SQL sin convertir y no traía nada.

## Cómo se comprobó

Se comparó la lógica legacy con la clase nueva en 66 casos sobre las bases
locales de cubarral, san_juan y santa_rosalia. Incluyó:

- cuentas de 8 y 9 dígitos y rangos de cuentas cortas, hasta de 7.789 líneas;
- periodos desde el 1 de enero, desde otro día y de un solo día;
- años con apertura tipo 7 (2013) y 102 (2018, 2022, 2025);
- filtros de tercero parcial y exacto, centro de costo y Consolidado.

Dio **igual en todos los casos**: líneas, orden, nombres, montos en pantalla y
los valores que iban al PDF. Fue antes de agregar los terceros que solo tienen
saldo anterior.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Cálculo | `modules/Contabilidad/AuxiliarCuentaTercero/`: `AuxiliarCuentaTerceroCalculator`, `AuxiliarCuentaTerceroCriteria`, `AuxiliarCuentaTerceroLine`, `AuxiliarCuentaTerceroResult` |
| Filtros y exportaciones | `AuxiliarCuentaTerceroRequest`, `AuxiliarCuentaTerceroSpreadsheet`, `AuxiliarCuentaTerceroPdf` |
| Compartido | `Modules\Contabilidad\LegacyNames` (nombres de cuenta y tercero como `buscacuenta()` y `buscatercero()`), `Modules\Contabilidad\TerceroSearch`, `Modules\Contabilidad\CuentaSearch`, `Modules\Contabilidad\CentroCostoRepository` |
| Controlador | `app/Http/Controllers/Contabilidad/Reportes/AuxiliarCuentaTerceroController.php` |
| Ruta | `routes/contabilidad.php`: `contabilidad/reportes/auxiliar-cuenta-tercero` |
| Pantalla (stylebook) | `assets/js/Contabilidad/Reportes/Auxiliares/auxiliar_cuenta_tercero.js`, con `codigos.js` de la misma carpeta y `../comun/` (ver `balance-prueba.md`) |
| Tests | `tests/Unit/Modules/Contabilidad/AuxiliarCuentaTercero/`, `LegacyNamesTest`, `ThirdPartySearchTest` |
