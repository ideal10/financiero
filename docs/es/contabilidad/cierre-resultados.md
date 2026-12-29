# Cierre de resultados

Esta guía describe la pantalla **Cierre de resultados**
(`/contabilidad/procesos/cierre-resultados`), que reemplaza a
`cont-cierreresultados.php`. Cubre qué hace, dónde vive su código, cómo se
comprobó que guarda los mismos comprobantes que la página legacy y qué errores
de esa página se conservaron a propósito.

La regla de esta migración fue **no cambiar lo que se guarda**. El cálculo
nuevo usa las mismas consultas que la página legacy, con sus rarezas. Quedan
listadas abajo para decidir con contabilidad cuáles corregir, y cada una tiene
su propio test, así que corregirla es un cambio deliberado.

## Qué hace

Cierra las cuentas de resultados (clases 4, 5 y 6) de una vigencia y un centro
de costo contra la cuenta de cierre del ejercicio, y luego traslada el saldo
de esa cuenta al excedente o al déficit. Guarda dos comprobantes de tipo 13
con fecha 31 de diciembre de la vigencia.

Las cuentas salen de `dominios`:

| Dominio | Uso |
|---|---|
| `CUENTA_CIERRE_EJERCICIO` | Cuenta de cierre (p. ej. 590501001) |
| `CUENTA_EXCEDENTE` | Recibe un saldo crédito de la cuenta de cierre |
| `CUENTA_DEFICIT` | Recibe un saldo débito de la cuenta de cierre |

El tercero de las líneas de la entidad es el NIT de `configbasica`.

**Formulario:** vigencia (la del usuario y las cinco anteriores, como la
página legacy) y centro de costo (los activos).

**Botones**, en el orden que la página legacy exigía:

1. **Generar:** muestra, por cuenta y tercero, débitos, créditos y saldo de
   las cuentas a cerrar, con totales.
2. **Cerrar cuentas:** pide confirmación, vuelve a calcular y guarda el
   comprobante "CIERRE DE CUENTAS DE RESULTADOS VIGENCIA {año}". Exige haber
   generado antes.
3. **Calcular resultado:** muestra el saldo de la cuenta de cierre por tercero.
   Exige haber cerrado cuentas en la pantalla.
4. **Trasladar resultado:** vuelve a calcular y guarda el comprobante
   "TRASLADO DE SALDOS DE CUENTAS DE UTILIDAD-PERDIDA VIGENCIA {año}".
   Pide confirmación y exige haber cerrado cuentas.

Cambiar la vigencia o el centro de costo obliga a generar de nuevo. Los
botones de los pasos hechos llevan un visto. La tabla pinta las filas de 200
en 200 a medida que se baja.

**Buscar** (`/contabilidad/procesos/cierre-resultados/buscar`) lista todos los
comprobantes tipo 13, también los del Cierre predial y bomberil, del más reciente al más antiguo:

- Consecutivo exacto (ignora lo demás), descripción (en cualquier fecha), valor
  exacto, fechas y estado, con cuántos hay en cada uno. Empieza sin fecha final, porque
  un cierre lleva fecha 31 de diciembre aunque se haga antes. El valor es la suma de los
  débitos de las líneas, porque el encabezado guarda sus totales en cero.
- Doble clic abre el comprobante en otra pestaña, a quien puede ver Comprobantes.
- **Deshacer** borra el comprobante y sus líneas, después de confirmar. No lo anula.
  Como en la página legacy, solo se ofrece en el primero de los encontrados; no se
  puede en un periodo cerrado ni en una conciliación cerrada. Queda en la auditoría
  con su número, fecha, concepto, totales y cantidad de líneas (antes, en `trazas`).

## Las páginas legacy

| Página | Ahora |
|---|---|
| `cont-cierreresultados.php` | Eliminada; la opción del menú abre la pantalla nueva. |
| `cont-buscaCierreResultados.php` | Eliminada con sus archivos de `contabilidad_vue/`; ahora es `cierre-resultados/buscar`. Exigía las dos fechas y no revisaba permisos: ahora pide el de la opción. |

El permiso es el de la opción **Cierre de Resultados** (`r` en
`contabilidad/procesos/cierre-resultados`), como en la página legacy, aunque la pantalla
guarda comprobantes.

## Cómo calcula

Lo calcula `Modules\Contabilidad\CierreResultados\CierreResultadosCalculator`.

### Cierre de cuentas (Generar y Cerrar cuentas)

- Comprobantes activos de la vigencia, **sin el tipo 13**.
- Cuentas de `'4'` a `'699999999999999999'`, comparadas como texto.
- Centro de costo que **contiene** el elegido (`LIKE '%cc%'`). Si el elegido es
  de la entidad, se excluyen los centros de costo de otras entidades
  (`centrocosto.entidad = 'N'`); si es de otra entidad, no se excluye ninguno.
- Agrupado por cuenta y tercero.

Cada grupo con saldo (débitos − créditos) da dos líneas:

| Saldo | Línea 1 | Línea 2 |
|---|---|---|
| Crédito (< 0) | Débito a la cuenta, con su tercero | Crédito a la cuenta de cierre, con el NIT |
| Débito (> 0) | Débito a la cuenta de cierre, con el NIT | Crédito a la cuenta, **con tercero vacío** |

### Traslado del resultado (Calcular y Trasladar resultado)

- Todos los comprobantes activos de la vigencia, **incluido el tipo 13**.
- Solo la cuenta de cierre, con centro de costo que contiene el elegido. Aquí
  **no** se excluyen los centros de costo de otras entidades.
- Agrupado por cuenta y tercero; el saldo se redondea a 3 decimales.

| Saldo | Línea 1 | Línea 2 |
|---|---|---|
| Crédito (< 0) | Débito a la cuenta de cierre | Crédito al excedente |
| Débito (> 0) | Débito al déficit | Crédito a la cuenta de cierre |

Todas las líneas del traslado llevan el NIT de la entidad.

### Cómo se guarda

`Modules\Contabilidad\CierreResultados\CierreResultadosRecorder`: número siguiente al
mayor comprobante tipo 13, fecha 31/12 de la vigencia, totales en cero y
líneas en estado 1 con la vigencia. Las líneas llevan los montos con 14 dígitos
significativos y el tercero cortado a 30 caracteres, como los dejaba la tabla
temporal legacy.

## Errores de la página legacy que se conservaron

1. **Se puede cerrar dos veces.** Nada revisa si la vigencia ya tiene cierre.
   Como el cierre excluye el tipo 13, generar y cerrar de nuevo vuelve a
   encontrar los mismos saldos y guarda otro comprobante igual: el resultado
   queda duplicado.
2. **Se puede trasladar dos veces** sin volver a cerrar. El segundo traslado
   encuentra la cuenta de cierre en cero y, sin líneas, ya no guarda nada.
3. **Corregido:** ya no se guarda un comprobante sin líneas; la pantalla responde que no hay detalle que guardar.
4. Basta el permiso de **lectura** de la opción para guardar. **Corregido:** el comprobante se escribe con `Modules\Contabilidad\Comprobante\ComprobanteStore`, que exige que la fecha esté abierta para el usuario (`bloqueos()`), y que débitos y créditos cuadren.
5. **Totales del encabezado en cero** (`total`, `total_debito`,
   `total_credito`).
6. **Tercero vacío** en el crédito de las cuentas con saldo débito (gastos y
   costos): la página legacy escribía una variable que no existía. Esas
   cuentas quedan cerradas en total pero no por tercero.
7. **El traslado pone el NIT en todas las líneas**, aunque agrupa por tercero.
   Si la cuenta de cierre tiene movimientos con otros terceros, queda en cero
   en total pero no por tercero.
8. **El centro de costo de cada grupo es uno cualquiera de sus líneas**: la
   consulta agrupa por cuenta y tercero, no por centro de costo. Si un tercero
   tiene movimientos en varios centros de costo que coinciden con el filtro,
   todo el saldo se cierra en uno solo.
9. **El centro de costo se compara con `LIKE '%cc%'`**, no con igualdad. Con
   códigos de dos caracteres no cambia nada, pero un código de un carácter
   abarcaría a otros.
10. **El traslado no excluye los centros de costo de otras entidades**, aunque
    el cierre sí.
11. **La cuenta de cierre está dentro del rango 4-6** (5905…), así que sus
    movimientos que no son tipo 13 se cierran contra ella misma.
12. **Los grupos en cero se listan y suman en los totales**, pero no dan
    líneas.
13. **Corregido:** la numeración se toma con bloqueo (`FOR UPDATE`), así que dos cierres simultáneos no repiten número.

## Lo que cambió

**Librería Ideal 10 (29 de diciembre de 2026).** La pantalla usa solo las piezas
del [stylebook](../stylebook.md). No cambian el cálculo, los permisos ni lo que se
guarda:

- El botón del paso que sigue es el sólido y los hechos llevan un visto. El que
  todavía no se puede usar queda apagado, en vez de avisar al pulsarlo.
- Al cambiar un filtro la tabla se vacía. Antes seguían a la vista los saldos de los
  filtros anteriores.
- Lo que falta por elegir se señala en rojo en su campo.
- **Trasladar resultado pide confirmación**, porque guarda un comprobante. Antes
  guardaba de una vez.
- Una nota advierte que cerrar otra vez la misma vigencia duplica el resultado.
- Los nombres de cuentas y terceros se muestran como están guardados, en mayúscula.

**En la migración a `modules/`:**

- La página legacy **fallaba en PHP 8** (`TypeError`) cuando el usuario no
  tenía vigencia asignada (`"" - 5`). La pantalla nueva muestra la lista vacía
  y lo avisa.
- El encabezado y las líneas se guardan en **una transacción**. La página
  legacy los insertaba uno a uno: si una línea fallaba, el comprobante quedaba
  a medias, y si fallaba el encabezado caía con un `TypeError`
  (`mysqli_error(null)`).
- Las líneas se guardan con `numacti`, `cantarticulo` y `cedula_catastral` en
  0, 0 y vacío. La página legacy no los enviaba y dependía de que la base no
  estuviera en modo estricto; con modo estricto perdía todas las líneas.
- Las consultas son preparadas: un nombre de cuenta con apóstrofo ya no hace
  fallar la línea.
- La página legacy dejaba en el formulario la marca de "trasladar" después de
  Calcular resultado, de modo que un Generar y Cerrar cuentas posteriores
  mezclaban las líneas del traslado dentro del comprobante de cierre. La
  pantalla nueva calcula cada paso por separado.
- La tabla muestra el nombre de la cuenta y el del tercero (la legacy dejaba
  las dos columnas vacías en Generar y la del tercero también en Calcular
  resultado) y los montos con formato.

## Cómo se comprobó

Se ejecutó la lógica legacy (sus consultas, la tabla temporal y sus `INSERT`)
y la clase nueva sobre las bases locales de cubarral, san_juan, santa_rosalia
y financiero, vigencias 2018 a 2026, todos los centros de costo activos, en
cierre y traslado: **198 casos, iguales** en filas, montos y líneas del
comprobante, en el mismo orden.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Cálculo | `modules/Contabilidad/CierreResultados/`: `CierreResultadosCalculator`, `CierreResultadosCriteria`, `CierreResultadosResult`, `SaldoCierreResultados`, `CierreResultadosLine`, `ParametrosCierreResultados` |
| Buscar | `modules/Contabilidad/Cierre/` (`CierreSearch`, `CierreRepository`), `Comprobante\ComprobanteChanges::delete()` y `assets/js/Contabilidad/Procesos/Cierre/buscar.js` |
| Formulario | `CierreResultadosRequest` |
| Grabación | `CierreResultadosRecorder`, `ComprobanteCierreResultados` |
| Controlador | `app/Http/Controllers/Contabilidad/Procesos/CierreResultadosController.php`, sobre `CierreConBuscarController` (Buscar y Deshacer) y `CierreController` (lo común de los tres cierres) |
| Rutas | `routes/contabilidad.php`: `contabilidad/procesos/cierre-resultados` y `/buscar` |
| Pantalla | `assets/js/Contabilidad/Procesos/Cierre/`: `cierre_resultados.js` dice sus pasos y `cierre.js` tiene lo común de los tres cierres |
| Tests | `tests/Unit/Modules/Contabilidad/CierreResultados/` |
