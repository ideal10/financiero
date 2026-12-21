# Cierre de costos

Esta guía describe la pantalla **Cierre de costos**
(`/contabilidad/procesos/cierre-costos`), que reemplaza a
`cont-cierrecostos.php`. Cubre qué hace, dónde vive su código, cómo se
comprobó que guarda los mismos comprobantes que la página legacy y qué errores
de esa página se conservaron a propósito.

La regla de esta migración fue **no cambiar lo que se guarda**. El cálculo
nuevo usa las mismas consultas que la página legacy, con sus rarezas. Quedan
listadas abajo para decidir con contabilidad cuáles corregir, y cada una tiene
su propio test, así que corregirla es un cambio deliberado.

## Qué hace

Cierra las cuentas de costos de un mes contra sus cuentas de cierre y luego
traslada el saldo de cada cuenta de cierre a su cuenta de traslado. Guarda dos
comprobantes de tipo 31 con fecha del último día del mes.

Las cuentas salen de **Parámetros Cierre de Costos**
(`contparametroscierrecostos`, pantalla `cont-parametroscierrecostos.php`).
Cada fila tiene:

| Columna | Uso |
|---|---|
| `cuentacerrar` | Prefijo de las cuentas a cerrar (p. ej. 7502) |
| `cuentacierre` | Cuenta de cierre que las recibe (p. ej. 750295001) |
| `cuentatras` | Cuenta a la que se traslada la de cierre (p. ej. 636002001) |

El tercero de las líneas de la entidad es el NIT de `configbasica`.

**Formulario:** vigencia (la del usuario y las cuatro anteriores, como la
página legacy) y mes (los activos de `meses`). La página legacy lo llamaba
"Mes Inicial", pero solo cuenta ese mes.

**Botones**, con las reglas de la página legacy:

1. **Generar:** muestra, por cuenta y tercero, débitos, créditos y saldo de
   las cuentas a cerrar, con totales.
2. **Cerrar cuentas:** pide confirmación, vuelve a calcular y guarda el
   comprobante "CIERRE DE COSTOS VIGENCIA {año} {mes}". Exige haber generado
   antes.
3. **Calcular resultado:** muestra el saldo de cada cuenta de cierre por
   centro de costo. No exige ningún paso anterior.
4. **Trasladar resultado:** vuelve a calcular y guarda el comprobante
   "CIERRE DE COSTOS TRASLADO DE SALDOS DE COSTOS DE CUENTAS VIGENCIA {año}
   {mes}", sin pedir confirmación, como la página legacy. No exige ningún paso
   anterior.

Todos los pasos piden vigencia y mes. Cambiar cualquiera de los dos obliga a
generar de nuevo antes de cerrar. Los botones de los pasos hechos quedan en
verde. La tabla pinta las filas de 100 en 100 a medida que se baja.

**Buscar** abre la búsqueda legacy de cierres de costos
(`cont-buscaCierreCostos.php`).

## Las páginas legacy

| Página | Ahora |
|---|---|
| `cont-cierrecostos.php` | Redirige a la pantalla nueva. La opción del menú sigue apuntando a ella. Conserva su código debajo del `exit`, solo como registro. |
| `cont-buscaCierreCostos.php` | Sigue igual; su botón Nuevo pasa por la redirección. |

El permiso es el de la opción **Cierre de Costos** (`w` en
`cont-cierrecostos`), como en la página legacy.

## Cómo calcula

Lo calcula `Modules\Contabilidad\CierreCostos\CierreCostosCalculator`.

### Cierre de cuentas (Generar y Cerrar cuentas)

Por cada fila de parámetros, en el orden de la tabla:

- Comprobantes activos del mes, **de todos los tipos** (también el 31).
- Cuentas que **empiezan** por `cuentacerrar`
  (`SUBSTR(cuenta, 1, largo) = cuentacerrar`).
- Agrupado por cuenta y tercero.

Cada grupo con saldo (débitos − créditos) da dos líneas:

| Saldo | Línea 1 | Línea 2 |
|---|---|---|
| Débito (> 0) | Débito a la cuenta de cierre, con el NIT | Crédito a la cuenta, con su tercero |
| Crédito (< 0) | Débito a la cuenta, con su tercero | Crédito a la cuenta de cierre, con el NIT |

Los totales suman todas las filas de todos los parámetros.

### Traslado (Calcular y Trasladar resultado)

Por cada cuenta de cierre, una sola vez (con la cuenta de traslado de la
primera fila en que aparece):

- Comprobantes activos del mes, de todos los tipos, en esa cuenta.
- Agrupado por centro de costo; el saldo se redondea a 3 decimales.

| Saldo | Línea 1 | Línea 2 |
|---|---|---|
| Débito (> 0) | Débito a la cuenta de traslado | Crédito a la cuenta de cierre |
| Crédito (< 0) | Débito a la cuenta de cierre | Crédito a la cuenta de traslado |

Todas las líneas llevan el NIT de la entidad. Antes de guardar, las líneas se
juntan **por cuenta y centro de costo** (sumando débitos y créditos por
separado) y quedan ordenadas por cuenta y centro de costo, como lo hacía el
`GROUP BY` de la página legacy.

### Cómo se guarda

`Modules\Contabilidad\CierreCostos\CierreCostosRecorder`: número siguiente al mayor
comprobante tipo 31, fecha del último día del mes, totales en cero y líneas en
estado 1 con la vigencia. Las líneas llevan los montos con 14 dígitos
significativos y el tercero cortado a 30 caracteres, como los dejaba la tabla
temporal legacy. La descripción de las líneas del cierre lleva **dos
espacios** antes del mes ("CIERRE DE COSTOS VIGENCIA 2026  09"), como la
legacy.

## Errores de la página legacy que se conservaron

1. **Se puede cerrar y trasladar dos veces.** Nada revisa si el mes ya tiene
   cierre. Como el cierre incluye los comprobantes tipo 31, las cuentas ya
   cerradas quedan en cero y el segundo cierre guarda un comprobante vacío,
   o, si la cuenta de cierre está dentro del prefijo a cerrar (p. ej. 7502 y
   750295001), uno que la cierra contra sí misma (débito y crédito a la misma
   cuenta). Un segundo traslado, sin líneas, ya no guarda nada.
2. **Corregido:** ya no se guarda un comprobante sin líneas; la pantalla responde que no hay detalle que guardar.
3. **Corregido:** el comprobante se escribe con `Modules\Contabilidad\Comprobante\ComprobanteStore`, que exige que la fecha esté abierta para el usuario (`bloqueos()`), y que débitos y créditos cuadren.
4. **Totales del encabezado en cero** (`total`, `total_debito`,
   `total_credito`).
5. **El centro de costo de cada grupo del cierre es uno cualquiera de sus
   líneas**: la consulta agrupa por cuenta y tercero, no por centro de costo.
   Si un tercero tiene movimientos de una cuenta en varios centros de costo,
   todo el saldo se cierra en uno solo, y el traslado, que sí separa por
   centro de costo, lo arrastra así.
6. **El traslado pone el NIT en todas las líneas** y no agrupa por tercero:
   la cuenta de cierre queda en cero en total, pero no por tercero.
7. **Un `cuentacerrar` vacío cierra todas las cuentas** (activos, pasivos,
   ingresos…), porque `SUBSTR(cuenta, 1, 0)` siempre es vacío.
8. **Filas de parámetros que se traslapan** (p. ej. 7502 y 750201) cierran el
   mismo saldo dos veces.
9. **Una cuenta de cierre en varias filas con distintas cuentas de traslado**
   se traslada solo a la de la primera fila; las demás se ignoran.
10. **Las líneas del traslado se juntan por cuenta y centro de costo**: si
    varias cuentas de cierre se trasladan a la misma cuenta (como en los
    parámetros de Cubarral y Santa Rosalía, todas a 63600101), esa cuenta
    queda con una sola línea que tiene débito **y** crédito a la vez.
11. **Los grupos en cero se listan y suman en los totales**, pero no dan
    líneas.
12. **Corregido:** la numeración se toma con bloqueo (`FOR UPDATE`), así que dos cierres simultáneos no repiten número.

## Lo que cambió

- La página legacy **fallaba en PHP 8** (`TypeError`) cuando el usuario no
  tenía vigencia asignada (`"" - 4`). La pantalla nueva muestra la lista vacía
  y lo avisa.
- **Calcular y Trasladar resultado piden vigencia y mes.** La página legacy
  no los validaba: trasladar sin elegirlos guardaba un comprobante vacío con
  fecha `0000-00-00`.
- El encabezado y las líneas se guardan en **una transacción**. La página
  legacy los insertaba uno a uno: si una línea fallaba, el comprobante quedaba
  a medias, y si fallaba el encabezado del traslado caía con un `TypeError`
  (`mysqli_error()` de una variable que no existía).
- Las líneas se guardan con `numacti`, `cantarticulo` y `cedula_catastral` en
  0, 0 y vacío. La página legacy no los enviaba y dependía de que la base no
  estuviera en modo estricto; con modo estricto perdía todas las líneas.
- Las consultas son preparadas: un nombre de cuenta con apóstrofo ya no hace
  perder la línea en la tabla temporal.
- La página legacy dejaba en el formulario las marcas de "generar" y
  "trasladar" de un paso a otro: Cerrar cuentas después de Calcular resultado
  guardaba las líneas del traslado como comprobante de cierre, y Generar
  después de Calcular mezclaba las dos. La pantalla nueva calcula cada paso
  por separado.
- Cambiar la vigencia o el mes obliga a generar de nuevo antes de cerrar (la
  legacy dejaba cerrar otro mes con el Generar del anterior, aunque recalculaba
  al guardar).
- Los parámetros se leen en cada paso; la legacy los leía al abrir la página y
  los arrastraba en campos ocultos.
- La tabla muestra el nombre de la cuenta y el del tercero (la legacy dejaba
  vacío el del tercero en Calcular resultado) y los montos con formato.

## Cómo se comprobó

Se ejecutó la lógica legacy (sus consultas, la tabla temporal y sus `INSERT`)
y la clase nueva sobre las bases locales con parámetros de cierre de costos
(aguas_castillo, cubarral_alcal, cubarral_servicios y santa_rosalia_alcal),
todos los meses de todas las vigencias con comprobantes, en cierre y
traslado: **912 casos (63 con líneas), iguales** en filas, montos y líneas del
comprobante, en el mismo orden.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Cálculo | `modules/Contabilidad/CierreCostos/`: `CierreCostosCalculator`, `CierreCostosCriteria`, `ParametroCierreCostos`, `CierreCostosResult`, `SaldoCierreCostos`, `CierreCostosLine` |
| Formulario | `CierreCostosRequest`, `Modules\Contabilidad\MesRepository` |
| Grabación | `CierreCostosRecorder`, `ComprobanteCierreCostos` |
| Controlador | `app/Http/Controllers/Contabilidad/Procesos/CierreCostosController.php` |
| Ruta | `routes/contabilidad.php`: `contabilidad/procesos/cierre-costos` |
| Vista | `Vistas/Contabilidad/Procesos/CierreCostos/crear.php` |
| Vue | `assets/js/Contabilidad/Procesos/cierre_costos.js` |
| Tests | `tests/Unit/Modules/Contabilidad/CierreCostos/`, `tests/Unit/Modules/Contabilidad/MesRepositoryTest.php` |
