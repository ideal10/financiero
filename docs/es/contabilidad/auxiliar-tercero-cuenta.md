# Auxiliar por tercero y cuenta

Esta guía describe la pantalla **Auxiliar por tercero y cuenta**
(`/contabilidad/reportes/auxiliar-tercero-cuenta`), que reemplaza a
`cont-auxiliartercerocuenta.php`. Sigue el mismo camino que el balance de
prueba, el auxiliar por cuenta y el auxiliar por cuenta y tercero (ver
`balance-prueba.md` y `auxiliar-cuenta-tercero.md`).

La regla de esta migración fue **no cambiar los números**. El cálculo nuevo usa
las mismas consultas que la página legacy, rarezas incluidas. Las rarezas quedan
listadas abajo para decidir con contabilidad cuáles corregir, y cada una tiene
su propio test, así que corregirla es un cambio deliberado.

## Qué hace

Lista, para un tercero y un rango de cuentas, cada línea de comprobante del
periodo: fecha, tipo y número de comprobante, centro de costo, cuenta, tercero,
detalle, saldo anterior, débito, crédito y nuevo saldo. Al final van los
totales. La tabla pinta las filas de 200 en 200 a medida que se baja, como el
auxiliar por cuenta; los totales y las exportaciones usan siempre todas.

**Filtros:**

- fecha inicial y final;
- tercero, que se escribe o se busca con la lupa o con doble clic en el campo,
  con su nombre debajo;
- centro de costo;
- cuenta inicial y final, que se escriben o se buscan con la lupa o con
  doble clic, cada una con su nombre debajo.
  El buscador muestra las cuentas auxiliares y, encima de cada una, en
  negrilla, las cuentas Mayor de las que dependen; las Mayor sin auxiliares
  debajo no salen. Como las cuentas son un rango, también se puede elegir una
  Mayor.

Como en la página legacy:

- **Generar** pide las fechas y las dos cuentas;
- al salir del tercero o de una cuenta con algo escrito, el auxiliar se vuelve
  a generar si están las fechas, aunque falte la otra cuenta. Si nada
  cambió desde el último, no lo repite.

Una nota arriba de los filtros dice qué sigue. Si se cambia un filtro después
de generar, avisa que la tabla y las exportaciones siguen con los
anteriores hasta volver a *Generar*. Los filtros se pliegan y los totales
quedan fijos al pie de la tabla.

**Librería Ideal 10 (29 de diciembre de 2026).** La pantalla usa solo las piezas
del [stylebook](../stylebook.md). No cambian el cálculo, los permisos ni los
archivos. Lo que se ve distinto:

- el menú **Exportar** (Excel y CSV) sale cuando ya hay un auxiliar generado;
- las dos fechas van juntas en **Periodo**, y cada una limita a la otra;
- los valores llevan el signo `$`, y los nombres se muestran como están
  guardados, en mayúscula;
- lo que falta para generar se señala en cada campo;
- un tercero que no existe o una cuenta que no es auxiliar lo dicen debajo de su
  campo, en vez de "Tercero incorrecto" y "Cuenta incorrecta";
- el nombre de la cuenta va debajo de su código, en la misma columna;
- si no hay movimientos, los saldos y totales salen encima de la tabla.

**Exportaciones** (con los filtros del último Generar):

- Excel (`auxiliar_tercero_cuenta.xlsx`), en la paleta de la interfaz
  (`App\Spreadsheet\ListingSpreadsheet`): entidad con logo, título y filtros
  (tercero, cuentas, periodo y centro de costo) arriba, el saldo inicial, cada
  línea con su fecha, comprobante, centro de costo, cuenta y su nombre,
  detalle, tercero y su nombre, saldo anterior, débito, crédito y nuevo saldo,
  encabezados fijos con filtro, celdas con su tipo (fecha, texto para
  comprobantes, cuentas y terceros, montos) y los totales al final;
- CSV, con el formato del que la página legacy escribía en cada consulta.

La página legacy no tenía botón de PDF (la función existía, pero nada la
llamaba), así que la nueva tampoco lo tiene.

**Doble clic** sobre el **No. comp.** de un movimiento (no sobre el resto de la fila): abre el comprobante en otra
pestaña (`/contabilidad/procesos/comprobantes/buscar/{categoría}/{tipo}/{consecutivo}`),
con la categoría (`id_cat`) y el código de su tipo de comprobante. Un tipo sin
fila en `tipo_comprobante` no tiene categoría: no se abre, y un aviso lo dice. La
página legacy no tenía esta opción.

**Desde otras pantallas:** el auxiliar abre ya generado cuando la URL trae
`fecha`. El doble clic en una línea del auxiliar por cuenta y tercero abre esta
pantalla con la cuenta, el tercero y el periodo.

## Las páginas legacy

| Página | Ahora |
|---|---|
| `cont-auxiliartercerocuenta.php` | Redirige a la pantalla nueva y **conserva su contrato** `?cuenta=&tercero=&fini=&ffin=`. Como antes, solo toma los filtros si vienen la cuenta y el tercero; la cuenta va a las dos puntas del rango. Acepta las fechas como aaaa-mm-dd o dd/mm/aaaa. |
| `cont-auxiliartercerocuentaexcel_new.php` | Ya nadie lo llamaba; se eliminó el 2026-12-20. |
| `cont-auxiliartercerocuentaexcel.php` | Ya nadie lo llamaba antes de esta migración; se eliminó el 2026-12-20. |

La opción del menú de auxiliares (`/contabilidad/reportes/auxiliares/menu`) apunta a la
pantalla nueva. El permiso es el de esa opción (`w` en
`cont-auxiliarescontabilidad`).

## Cómo calcula

Lo calcula `Modules\Contabilidad\AuxiliarTerceroCuenta\AuxiliarTerceroCuentaCalculator`.

**Líneas del periodo.** Cada línea de comprobante activo (`estado = '1'`) del
rango de cuentas cuyo tercero **contiene** el filtro:

- solo se excluye el tipo 7; cuentan el 13, el 19 y del 100 al 104;
- cuentan también los valores negativos o en cero;
- el centro de costo se busca en cualquier parte del código (`LIKE '%…%'`);
- orden: fecha, tipo de comprobante, número y línea.

**Saldo anterior.** Es del tercero **exacto** y la suma de dos partes:

- todos los movimientos antes del periodo, desde el primero, sin los tipos 7
  y 19;
- los comprobantes tipo **7** del año de la fecha inicial, solo si el periodo
  empieza el **1 de enero**, termina después y la cuenta inicial tiene más de
  8 dígitos.

Las dos sumas se agrupan por cuenta y se toma **solo la primera** que devuelve
la base de datos.

**Saldo por línea.** Un único saldo corrido recorre todas las líneas, sin
importar la cuenta: cada una parte del saldo de la anterior. Los totales son
saldo anterior, suma de débitos, suma de créditos y saldo anterior + débitos −
créditos.

## Errores de la lógica legacy que se conservaron

Se dejaron tal cual para que los números sean los mismos. Conviene revisarlos
con contabilidad:

1. **Con un rango de cuentas el saldo anterior es de una sola cuenta.** La
   consulta agrupa por cuenta y se toma solo la primera fila, que la base de
   datos escoge según el tipo y número de comprobante de una fila cualquiera
   del grupo. El resto de cuentas no aporta saldo anterior.
2. **El saldo corrido mezcla cuentas.** Con un rango, el saldo de cada línea
   arrastra el de líneas de otras cuentas, así que el "nuevo saldo" no es el de
   ninguna cuenta.
3. **Sin tercero, el saldo anterior es cero.** El periodo trae todos los
   terceros (`LIKE '%%'`), pero el saldo anterior busca el tercero vacío.
4. **El tercero se compara distinto en cada parte:** en el periodo por
   contenido (el `100` trae también al `21005`), en el saldo anterior exacto.
   Con un tercero parcial, las líneas de los otros terceros arrancan del saldo
   de uno solo.
5. **El periodo y el saldo anterior no excluyen lo mismo.** El periodo cuenta
   el tipo 19 (consolidación), que el saldo anterior excluye. Los dos cuentan
   los tipos 100 a 104 y el 13 (cierre), que el auxiliar por cuenta excluye.
   Por eso este reporte no cuadra necesariamente con el auxiliar por cuenta ni
   con el balance.
6. **Los comprobantes de apertura dependen del día y de la cuenta inicial.**
   El tipo 7 solo entra en el saldo anterior si el periodo empieza el 1 de
   enero y la cuenta inicial tiene más de 8 dígitos. Nunca usa el 102, a
   diferencia del auxiliar por cuenta. Un periodo que empieza el 2 de enero
   nunca suma la apertura de ese año, y el tipo 7 de años anteriores nunca
   entra.
7. **No se excluyen los centros de costo de otras entidades**
   (`centrocosto.entidad = 'N'`), y no hay opciones de Consolidado, Cierre ni
   Sin reversión: los documentos reversados siempre cuentan.
8. **CSV:** la columna `SALDO ANT` trae el nuevo saldo (la página legacy
   actualizaba la variable antes de escribirla) y la columna `TERCERO` trae el
   nombre, no el documento.
9. **Una cuenta Mayor muestra "Cuenta incorrecta"**, porque el nombre solo se
   busca entre las auxiliares, aunque el rango funciona igual.

## Qué cambió

Los números son los mismos. Cambió lo siguiente:

- **Consultas:** son preparadas. La página legacy metía los filtros en el SQL
  tal cual, y una comilla en un campo rompía la consulta (o la alteraba).
- **Cuentas y fechas:** se validan (números y fechas reales aaaa-mm-dd). La
  página legacy aceptaba fechas con `/` que luego no traían nada.
- **CSV:** se genera al exportarlo. La página legacy lo escribía en
  `archivos/` en cada consulta, y el botón fallaba si no se había generado.
- **Excel:** es un `.xlsx` en la paleta de la interfaz. En el Excel legacy la
  columna `CONCEPTO` traía el detalle y la cuenta iba unida a su nombre en
  `CUENTA`; ahora cada encabezado nombra su columna (la cuenta y su nombre
  van aparte, el detalle en `Detalle`) y lleva el saldo inicial.
- **Código muerto:** la página legacy armaba, sin ejecutarlo, un
  `UPDATE comprobante_det SET centrocosto='04'` del tercero en cada línea. No
  se trasladó.

## Cómo se comprobó

Los tests (`tests/Unit/Modules/Contabilidad/AuxiliarTerceroCuenta/`) cubren cada regla y cada
rareza sobre una base desechable.

Además se comparó la lógica legacy (sus consultas y su ciclo, copiados tal
cual) con la clase nueva en 180 casos sobre las bases locales de cubarral,
san_juan y santa_rosalia, hasta de 14.284 líneas. Incluyó:

- los terceros con más movimientos en 2013, 2018, 2022 y 2025;
- periodos del año completo, desde el 1 y el 2 de enero, de marzo a junio y
  de solo el 1 de enero;
- una sola cuenta, rangos de cuentas cortas y de cuentas de 4 dígitos;
- tercero exacto, parcial y vacío, y centro de costo.

Dio **igual en todos los casos**: líneas, orden, tipos de comprobante, nombres,
montos en pantalla, saldos con los 14 dígitos que iban a las exportaciones y
totales.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Cálculo | `modules/Contabilidad/AuxiliarTerceroCuenta/`: `AuxiliarTerceroCuentaCalculator`, `AuxiliarTerceroCuentaCriteria`, `AuxiliarTerceroCuentaEntry`, `AuxiliarTerceroCuentaResult` |
| Filtros y Excel | `AuxiliarTerceroCuentaRequest`, `AuxiliarTerceroCuentaSpreadsheet` |
| Compartido | `Modules\Contabilidad\LegacyNames`, `Modules\Contabilidad\TerceroSearch`, `Modules\Contabilidad\CuentaSearch`, `Modules\Contabilidad\CentroCostoRepository` |
| Controlador | `app/Http/Controllers/Contabilidad/Reportes/AuxiliarTerceroCuentaController.php` |
| Ruta | `routes/contabilidad.php`: `contabilidad/reportes/auxiliar-tercero-cuenta` |
| Pantalla (stylebook) | `assets/js/Contabilidad/Reportes/Auxiliares/auxiliar_tercero_cuenta.js`, con `codigos.js` y `movimientos.js` de la misma carpeta y `../comun/` (ver `balance-prueba.md`) |
| Tests | `tests/Unit/Modules/Contabilidad/AuxiliarTerceroCuenta/` |
