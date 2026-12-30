# Auxiliar por tercero

Esta guía describe la pantalla **Auxiliar por tercero**
(`/contabilidad/reportes/auxiliar-tercero`), que reemplaza a
`cont-auxiliartercero.php`. Sigue el mismo camino que el balance de prueba y
los otros auxiliares (ver `balance-prueba.md`, `auxiliar-cuenta-tercero.md` y
`auxiliar-tercero-cuenta.md`).

La regla de esta migración fue **no cambiar los números**. El cálculo nuevo usa
las mismas consultas que la página legacy, rarezas incluidas. Las rarezas quedan
listadas abajo para decidir con contabilidad cuáles corregir, y cada una tiene
su propio test, así que corregirla es un cambio deliberado.

## Qué hace

Lista, para un tercero, cada línea de comprobante del periodo en **todas las
cuentas**: fecha, tipo y número de comprobante, centro de costo, cuenta y su
nombre, tercero, detalle, saldo anterior, débito, crédito y nuevo saldo. Al
final van los totales. La tabla pinta las filas de 200 en 200 a medida que se
baja; los totales y las exportaciones usan siempre todas.

**Filtros:**

- tercero, que se escribe o se busca con la lupa o con doble clic en el campo,
  con su nombre debajo;
- fecha inicial y final;
- centro de costo.

Como en la página legacy:

- **Generar** pide las fechas y un tercero con nombre;
- al cambiar el tercero se busca su nombre y se borra el auxiliar que había
  (la página legacy recargaba para buscarlo); bajo un tercero sin nombre dice
  "Ningún tercero tiene ese documento".

Una nota arriba de los filtros dice qué sigue. Si se cambia un filtro después
de generar, avisa que la tabla y las exportaciones siguen con los
anteriores hasta volver a *Generar*. Los filtros se pliegan y los totales
quedan fijos al pie de la tabla.

**Librería Ideal 10 (29 de diciembre de 2026).** La pantalla usa solo las piezas
del [stylebook](../stylebook.md). No cambian el cálculo, los permisos ni los
archivos. Lo que se ve distinto:

- el menú **Exportar** (PDF y Excel) sale cuando ya hay un auxiliar generado;
- las dos fechas van juntas en **Periodo**, y cada una limita a la otra;
- los valores llevan el signo `$`, y los nombres se muestran como están
  guardados, en mayúscula;
- lo que falta para generar se señala en cada campo, y un tercero que no existe
  lo dice debajo del suyo, en vez de "Tercero incorrecto";
- el nombre de la cuenta va debajo de su código, en la misma columna;
- si no hay movimientos, los saldos y totales salen encima de la tabla.

**Exportaciones** (con los filtros del último Generar):

- PDF (`auxiliar_tercero.pdf`), en el formato nuevo de documentos
  (`App\Pdf\ListingPdf`), horizontal: el tercero y el periodo en el
  encabezado, el tercero con su nombre, el centro de costo, el número de
  movimientos y el saldo final en recuadros, el saldo inicial, una fila por
  línea (fecha, comprobante, centro de costo, cuenta, detalle, saldo anterior,
  débito, crédito y saldo final) y los totales;
- Excel (`auxiliar_tercero.xlsx`), en la paleta de la interfaz
  (`App\Spreadsheet\ListingSpreadsheet`): entidad con logo, título y filtros
  arriba, el saldo inicial, cada línea con sus columnas, encabezados fijos con
  filtro, celdas con su tipo (fecha, texto para comprobantes y cuentas,
  montos) y los totales al final.

**Doble clic** sobre un movimiento: abre el comprobante en otra
pestaña (`/contabilidad/procesos/comprobantes/buscar/{categoría}/{tipo}/{consecutivo}`).
Un tipo sin fila en `tipo_comprobante` no tiene categoría: no se abre, y un
aviso lo dice. La página legacy no tenía esta opción.

La URL queda con los filtros (`?tercero=&fecha=&fecha2=&cc=`) y, abierta así,
genera el auxiliar de una vez.

## Las páginas legacy

| Página | Ahora |
|---|---|
| `cont-auxiliartercero.php` | Redirige a la pantalla nueva. No recibía parámetros por URL. |
| `cont-auxiliarterceroexcel.php` | Ya nadie lo llamaba; se eliminó el 2026-12-20. |
| `pdfauxiliarcuentacon.php` | Sigue igual para otras pantallas; esta ya no lo usa. |

La opción del menú de auxiliares (`/contabilidad/reportes/auxiliares/menu`) apunta a la
pantalla nueva. El permiso es el de esa opción (`w` en
`cont-auxiliarescontabilidad`).

## Cómo calcula

Lo calcula `Modules\Contabilidad\AuxiliarTercero\AuxiliarTerceroCalculator`.

**Líneas del periodo.** Cada línea de comprobante activo (`estado = '1'`) del
tercero **exacto**, en cualquier cuenta:

- solo se excluye el tipo 7; cuentan el 13, el 19 y del 100 al 104;
- cuentan también los valores negativos o en cero;
- el centro de costo se busca en cualquier parte del código (`LIKE '%…%'`);
- orden: fecha, tipo de comprobante, número y línea.

**Saldo anterior.** Es la suma de dos partes:

- los movimientos del tercero desde el **1 de enero de la vigencia del
  usuario** (`vigencia_usuarios()`: el `tipo` de su fila
  `PERMISO_MODIFICA_DOC` en `dominios`) hasta el día anterior al periodo, sin
  el tipo 7;
- todos los comprobantes tipo **102** del tercero, de **cualquier fecha**.

Cada parte se agrupa por cuenta y se toma **solo la primera** que devuelve la
base de datos.

**Saldo por línea.** Un único saldo corrido recorre todas las líneas, sin
importar la cuenta. Los totales son saldo anterior, suma de débitos, suma de
créditos y saldo anterior + débitos − créditos.

## Errores de la lógica legacy que se conservaron

Se dejaron tal cual para que los números sean los mismos. Conviene revisarlos
con contabilidad:

1. **El saldo anterior es de una sola cuenta.** Cada parte agrupa por cuenta y
   se toma solo la primera fila, que la base de datos ordena por el tipo y
   número de comprobante de una fila cualquiera del grupo. Las demás cuentas
   del tercero no aportan saldo anterior, y las dos partes pueden venir de
   cuentas distintas.
2. **El saldo corrido mezcla cuentas.** El "nuevo saldo" de cada línea arrastra
   el de líneas de otras cuentas (y de naturalezas distintas), así que no es
   el saldo de nada en particular.
3. **El saldo anterior arranca en la vigencia del usuario, no en la del
   periodo.** Un usuario con vigencia 2026 que consulta marzo de 2025 no suma
   enero y febrero de 2025; uno con vigencia 2024 que consulta 2026 suma 2024
   y 2025 completos. Dos usuarios ven saldos distintos para el mismo reporte.
4. **Un usuario sin vigencia** suma los movimientos desde el primero: la fecha
   queda como `-01-01`, que MariaDB toma como la fecha mínima.
5. **El tipo 102 se cuenta dos veces.** La segunda parte suma los 102 de
   cualquier fecha, y la primera también los incluye cuando caen entre el 1 de
   enero de la vigencia y el día anterior al periodo (por ejemplo, el 102 del 1
   de enero en un periodo que empieza en marzo). Si el periodo empieza el 1 de
   enero, el 102 va en el saldo anterior **y** como línea del periodo. Además
   se suman los 102 de **todos los años**, también los posteriores al periodo.
6. **El tipo 7 (apertura) nunca entra**, ni en el saldo anterior ni en el
   periodo.
7. **No se excluyen el cierre (13), la consolidación (19) ni los tipos 100 a
   104** en el periodo ni en el saldo anterior, a diferencia del auxiliar por
   cuenta. Este reporte no cuadra necesariamente con el auxiliar por cuenta ni
   con el balance.
8. **No se excluyen los centros de costo de otras entidades**
   (`centrocosto.entidad = 'N'`), y no hay opciones de Consolidado, Cierre ni
   Sin reversión: los documentos reversados siempre cuentan.

## Qué cambió

Los números son los mismos. Cambió lo siguiente:

- **Consultas:** son preparadas. La página legacy metía los filtros en el SQL
  tal cual, y una comilla en un campo rompía la consulta (o la alteraba).
- **Fechas:** se validan (fechas reales aaaa-mm-dd). La página legacy aceptaba
  cualquier texto y consultaba con fechas vacías.
- **Tercero:** el servidor también exige que venga.
- **Exportaciones:** se piden después de Generar. La página legacy exportaba el
  formulario aunque estuviera vacío.
- **Excel:** es un `.xlsx` en la paleta de la interfaz. La página legacy
  mandaba una tabla HTML con extensión `.xls` en la que la columna `TERCERO`
  traía el nombre y `NOMBRE TERCERO` iba vacía, sin saldo inicial ni totales.
  Ahora el tercero va en los filtros y lleva el saldo inicial y los totales.
- **PDF:** lo genera el servidor. Antes era `pdfauxiliarcuentacon.php`, el del
  auxiliar por cuenta: el encabezado decía "Cuenta:" seguido del nombre del
  tercero, la columna Tercero traía solo el nombre y no había cuenta por
  línea.

## Cómo se comprobó

Los tests (`tests/Unit/Modules/Contabilidad/AuxiliarTercero/` y
`tests/Unit/Modules/Contabilidad/VigenciaUsuarioTest.php`) cubren cada regla y cada
rareza sobre una base desechable.

Además se comparó la lógica legacy (sus consultas y su ciclo, copiados tal
cual) con la clase nueva en las bases locales de cubarral, san_juan y
santa_rosalia: los terceros con más movimientos en varios años y los que
tienen 102 en más cuentas; periodos del año completo, desde el 1 y el 2 de
enero, de marzo a junio y de solo el 1 de enero; vigencias del año, del
anterior, 2026 y vacía; con y sin centro de costo. Dio **igual en todos los
casos**: líneas, orden, tipos de comprobante, montos en pantalla, saldos con
los 14 dígitos que iban a las exportaciones y totales.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Cálculo | `modules/Contabilidad/AuxiliarTercero/`: `AuxiliarTerceroCalculator`, `AuxiliarTerceroCriteria`, `AuxiliarTerceroEntry`, `AuxiliarTerceroResult` |
| Filtros y exportaciones | `AuxiliarTerceroRequest`, `AuxiliarTerceroSpreadsheet`, `AuxiliarTerceroPdf` |
| Vigencia del usuario | `Modules\Contabilidad\VigenciaUsuario` |
| Compartido | `Modules\Contabilidad\LegacyNames`, `Modules\Contabilidad\TerceroSearch`, `Modules\Contabilidad\CentroCostoRepository` |
| Controlador | `app/Http/Controllers/Contabilidad/Reportes/AuxiliarTerceroController.php` |
| Ruta | `routes/contabilidad.php`: `contabilidad/reportes/auxiliar-tercero` |
| Pantalla (stylebook) | `assets/js/Contabilidad/Reportes/Auxiliares/auxiliar_tercero.js`, con `codigos.js` y `movimientos.js` de la misma carpeta y `../comun/` (ver `balance-prueba.md`) |
| Tests | `tests/Unit/Modules/Contabilidad/AuxiliarTercero/` |
