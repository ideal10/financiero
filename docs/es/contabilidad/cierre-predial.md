# Cierre predial y bomberil

Esta guía describe la pantalla **Cierre predial y bomberil**
(`/contabilidad/procesos/cierre-predial`), que reemplaza a
`cont-cierrepredial.php`. Cubre qué hace, dónde vive su código, cómo se
comprobó que guarda el mismo comprobante que la página legacy y qué errores
de esa página se conservaron a propósito.

La regla de esta migración fue **no cambiar lo que se guarda**. El cálculo
nuevo usa las mismas consultas que la página legacy, con sus rarezas. Quedan
listadas abajo para decidir con contabilidad cuáles corregir, y cada una tiene
su propio test, así que corregirla es un cambio deliberado.

## Qué hace

Traslada el saldo de la vigencia de las cuentas "emisoras" del predial y la
sobretasa bomberil a sus cuentas "receptoras" (por ejemplo, de la cartera de la
vigencia actual, 1305, a la de vigencias anteriores, 1310), tercero por
tercero. Guarda un comprobante de tipo 13 con fecha 31 de diciembre de la
vigencia.

Las cuentas salen de `dominios` (se configuran en **Parámetros de Cierre**,
`cont-parametroscierre.php`):

| Traslado | Cuenta emisora | Cuenta receptora |
|---|---|---|
| Predial urbano | `CUENTA_EMISORA_PREDIAL` | `CUENTA_RECEPTORA_PREDIAL` |
| Predial rural | `CUENTA_EMISORA_PREDIAL_RURAL` | `CUENTA_RECEPTORA_PREDIAL_RURAL` |
| Bomberil | `CUENTA_EMISORA_BOMBERIL` | `CUENTA_RECEPTORA_BOMBERIL` |

**Formulario:** vigencia (la del usuario y las dos anteriores, como la página
legacy) y centro de costo (los activos).

**Botones:**

1. **Generar:** muestra, por cada cuenta emisora, débitos, créditos y saldo
   por tercero; un total bajo el predial (urbano más rural) y otro bajo el
   bomberil.
2. **Contabilizar** (también el botón **Guardar** de la barra): exige haber
   generado, pide confirmación, vuelve a calcular y guarda el comprobante
   "TRASLADO SALDOS PREDIAL Y BOMBERIL VIGENCIA {año}".

Cambiar la vigencia o el centro de costo obliga a generar de nuevo. La tabla
pinta las filas de 200 en 200 a medida que se baja.

## La página legacy

| Página | Ahora |
|---|---|
| `cont-cierrepredial.php` | Eliminada; la opción del menú abre la pantalla nueva. |

El permiso es el de la opción **Cierre Predial y Bomberil** (`w` en
`contabilidad/procesos/cierre-predial`), como en la página legacy.

## Cómo calcula

Lo calcula `Modules\Contabilidad\CierrePredial\CierrePredialCalculator`.
Para cada cuenta emisora, en el orden urbano, rural, bomberil:

- Comprobantes activos con fecha dentro de la vigencia (1 de enero a 31 de
  diciembre), **sin el tipo 19** (agregación). El tipo 13 sí entra.
- Solo la cuenta emisora.
- Centro de costo que **contiene** el elegido (`LIKE '%cc%'`).
- Agrupado por cuenta y tercero.

Cada grupo con saldo (débitos − créditos) da dos líneas, las dos con el
tercero del grupo y el centro de costo **01**:

| Saldo | Línea 1 | Línea 2 |
|---|---|---|
| Débito (> 0) | Débito a la receptora | Crédito a la emisora |
| Crédito (< 0) | Débito a la emisora | Crédito a la receptora |

### Cómo se guarda

`Modules\Contabilidad\CierrePredial\CierrePredialRecorder`: número
siguiente al mayor comprobante tipo 13, fecha 31/12 de la vigencia, totales en
cero, líneas en estado 1 con la vigencia y el detalle "TRASLADO SALDO VIGENCIA
{año}". Las líneas llevan los montos con 14 dígitos significativos y el tercero
cortado a 30 caracteres, como los dejaba la tabla temporal legacy.

## Errores de la página legacy que se conservaron

1. **Solo cuenta el movimiento de la vigencia**, no el saldo acumulado. La
   emisora es una cuenta de balance (clase 1): si una vigencia anterior no se
   trasladó, o si el saldo inicial no entró como comprobante dentro de la
   vigencia, ese saldo se queda en la emisora.
2. **Todas las líneas van al centro de costo 01**, sin importar el centro de
   costo elegido. Con otro centro de costo (p. ej. el 02) la cuenta emisora
   queda en cero en total, pero no por centro de costo: el 02 conserva su
   saldo y el 01 queda con el saldo contrario.
3. **El centro de costo se compara con `LIKE '%cc%'`**, no con igualdad. Con
   códigos de dos caracteres no cambia nada, pero un código de un carácter
   abarcaría a otros (el `1` toma el `01` y el `10`).
4. **Una cuenta sin configurar toma las líneas con cuenta vacía.** Si falta el
   dominio de una emisora, o está vacío, la consulta busca `cuenta = ''` y
   traslada los movimientos sin cuenta de '' a la receptora, que también suele
   estar vacía: el comprobante lleva líneas con cuenta vacía. En las bases
   locales falta el predial rural en financiero, aguas_castillo y
   santa_rosalia_alcal, y todo menos el rural en cubarral_servicios; financiero,
   santa_rosalia_alcal y cubarral_servicios tienen movimientos sin cuenta.
5. **Se puede contabilizar dos veces.** Nada revisa si la vigencia ya tiene
   traslado, y después de guardar el botón sigue habilitado (en la legacy,
   recargar la página también guardaba de nuevo). Como el tipo 13 sí entra en
   la consulta, el segundo traslado encuentra los saldos en cero y no tiene
   líneas, así que ya no guarda nada.
6. **Corregido:** ya no se guarda un comprobante sin líneas; la pantalla responde que no hay detalle que guardar.
7. **Corregido:** el comprobante se escribe con `Modules\Contabilidad\Comprobante\ComprobanteStore`, que exige que la fecha esté abierta para el usuario (`bloqueos()`), y que débitos y créditos cuadren.
8. **Totales del encabezado en cero** (`total`, `total_debito`,
   `total_credito`).
9. **El tipo 13 es compartido con el Cierre de Resultados.** **Corregido:** la numeración se toma con bloqueo (`FOR UPDATE`), así que dos cierres simultáneos no repiten número.
10. **Los grupos en cero se listan y suman en los totales**, pero no dan
    líneas.
11. **No se excluyen los centros de costo de otras entidades**
    (`centrocosto.entidad = 'N'`), a diferencia del cierre de resultados.
12. **Un tercero de más de 30 caracteres se corta** en las líneas, así que el
    traslado no lo cancela por tercero.
13. **El orden de los terceros** sale de una consulta que agrupa por cuenta y
    tercero pero ordena por la fecha y el número de una línea cualquiera del
    grupo; la clase nueva usa la misma consulta, así que el orden coincide.

## Lo que cambió

**Librería Ideal 10 (29 de diciembre de 2026).** La pantalla usa solo las piezas
del [stylebook](../stylebook.md). No cambian el cálculo, los permisos ni lo que se
guarda:

- El botón del paso que sigue es el sólido y los hechos llevan un visto. El que
  todavía no se puede usar queda apagado, en vez de avisar al pulsarlo.
- Al cambiar un filtro la tabla se vacía. Antes seguían a la vista los saldos de los
  filtros anteriores.
- Lo que falta por elegir se señala en rojo en su campo.
- El botón **Guardar** de la barra solo sale después de generar.
- Los saldos totales del predial y del bomberil también se ven encima de la tabla.
- Los nombres de cuentas y terceros se muestran como están guardados, en mayúscula.

**En la migración a `modules/`:**

- La página legacy **fallaba en PHP 8** (`TypeError`) cuando el usuario no
  tenía vigencia asignada (`"" - 2`). La pantalla nueva muestra la lista vacía
  y lo avisa.
- El encabezado y las líneas se guardan en **una transacción**. La página
  legacy los insertaba uno a uno: si una línea fallaba, el comprobante quedaba
  a medias, y si fallaba el encabezado caía con un `TypeError`
  (`mysqli_error(null)`).
- Las líneas se guardan con `numacti`, `cantarticulo` y `cedula_catastral` en
  0, 0 y vacío. La página legacy no los enviaba y dependía de que la base no
  estuviera en modo estricto; con modo estricto perdía todas las líneas.
- Las consultas son preparadas: un tercero o centro de costo con apóstrofo ya
  no hace fallar la consulta ni la línea.
- En la legacy, cambiar la vigencia o el centro de costo después de Generar y
  luego Contabilizar guardaba con los valores nuevos sin mostrarlos antes. La
  pantalla nueva obliga a generar de nuevo.
- La tabla muestra los montos con formato y el total del bomberil con
  título (la legacy lo dejaba sin rótulo).

## Cómo se comprobó

Se ejecutó la lógica legacy (sus consultas, la tabla temporal y sus `INSERT`)
y la clase nueva sobre las bases locales aguas_castillo, cubarral_alcal,
cubarral_servicios, san_juan_alcal, santa_rosalia_alcal y financiero, todas las
vigencias con movimientos y todos los centros de costo activos: **374 casos,
iguales** en filas, totales y las 30.108 líneas de comprobante, en el mismo
orden.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Cálculo | `modules/Contabilidad/CierrePredial/`: `CierrePredialCalculator`, `CierrePredialCriteria`, `CierrePredialResult`, `SeccionCierrePredial`, `SaldoCierrePredial`, `CierrePredialLine`, `ParametrosCierrePredial`, `CuentasCierrePredial` |
| Formulario | `CierrePredialRequest` |
| Grabación | `CierrePredialRecorder` |
| Controlador | `app/Http/Controllers/Contabilidad/Procesos/CierrePredialController.php`, sobre `CierreController` (lo común de los tres cierres) |
| Ruta | `routes/contabilidad.php`: `contabilidad/procesos/cierre-predial` |
| Pantalla | `assets/js/Contabilidad/Procesos/Cierre/`: `cierre_predial.js` dice sus pasos y `cierre.js` tiene lo común de los tres cierres |
| Tests | `tests/Unit/Modules/Contabilidad/CierrePredial/` |
