# Variaciones relativas

Esta guía describe la pantalla **Variaciones relativas**
(`/contabilidad/herramientas/estado-comprobantes/variaciones-relativas`), que
reemplaza a `cont-variacionesRelativas.php` y a su Excel
(`cont-var_trimestra_relativas_excel.php`). Sigue el mismo camino que las
demás pantallas de Estado comprobantes (ver
`razonabilidad-saldos-finales.md`).

La regla de esta migración fue **no cambiar el resultado**. El cálculo nuevo
usa las mismas consultas que la página legacy, errores incluidos, y cada error
tiene su propio test. Las correcciones son de visualización y están en "Qué
cambió".

## Qué hace

Para la vigencia y el periodo CHIP escogidos, compara el **saldo final** de
cada cuenta al cierre del periodo en la vigencia anterior y en la escogida.
Muestra por cuenta:

- el código y el nombre;
- el saldo final de la vigencia anterior y el de la vigencia actual;
- la **variación relativa** (actual menos anterior);
- la **variación porcentual** (esa variación sobre el saldo anterior).

Las cuentas mayores salen en negrilla, y las que no cambiaron (porcentaje en
cero) con fondo verde. La fila de total suma los saldos de las cuentas
auxiliares.

**Filtros:** la vigencia (la del usuario y las dos anteriores) y el periodo
(los periodos activos de `chip_periodos`). La URL queda con los filtros
(`?vigencias=&periodos=`) y, abierta así, genera de una vez.

**Doble clic** sobre una cuenta auxiliar: abre su auxiliar
(`/contabilidad/reportes/auxiliar-cuenta`) con las fechas del periodo.

**Notas:** cada cuenta auxiliar tiene su nota para la vigencia y el periodo
(el ícono se ve tenue cuando no tiene). La ventana permite escribirla,
guardarla y limpiarla, como la ventana legacy `notascontabilidad.php`.

**Excel:** descarga `variaciones_relativas.xlsx`, recalculado en el servidor
con los filtros del último **Generar**: la entidad, la vigencia frente a la
anterior y el periodo, todas las cuentas con las columnas de la tabla (el
porcentaje como número con formato de porcentaje), las cuentas mayores en
negrilla y la fila de totales.

El permiso es el de la opción de menú **Estado comprobantes** (`w` en
`cont-estadocomprobantes`). La página legacy no revisaba permisos.

## Cómo calcula

Lo calcula `Modules\Contabilidad\VariacionesRelativas\VariacionesRelativasCalculator`,
sobre los comprobantes activos (`estado = 1`). Toma las cuentas de 1 a
9999999999999, cortadas a los dígitos del quinto nivel activo de
`nivelesctas`. Para cada vigencia (la escogida y la anterior) suma:

1. los movimientos del periodo (débitos menos créditos), sin los tipos 7, 13,
   19 y 100 a 104;
2. la apertura: todos los comprobantes de apertura (tipo 102 si la entidad lo
   tiene, si no el 7), **de cualquier fecha**;
3. si el periodo empieza después del 1 de enero de 2018, los movimientos desde
   ese día hasta el día anterior al periodo, sin los tipos 7, 19 y 100 a 104
   ni las líneas sin cuenta.

Las cuentas auxiliares activas de `cuentasnicsp` arrancan en cero. Cada
cuenta se suma en sus cuentas mayores de los cuatro primeros niveles con el
ciclo legacy (el mismo de Razonabilidad saldos finales). Salen las cuentas
con saldo en alguna de las dos vigencias, ordenadas por código.

Las fechas salen del código del periodo: "10406" es de abril a junio. La
página legacy ponía el día 31 en cualquier mes ("2025-06-31"). MariaDB lo
compara como el último día del mes, que es la fecha que usa la clase nueva.

## Errores de la lógica legacy que se conservaron

1. **La apertura de todos los años cuenta en las dos vigencias.** La consulta
   de apertura no tiene fecha, así que las dos vigencias suman las mismas
   aperturas.
2. **Los movimientos anteriores al periodo arrancan en 2018** y, a diferencia
   de los del periodo, incluyen el tipo 13.
3. **Los centros de costo que no son la entidad** (`centrocosto.entidad =
   'N'`) y las líneas sin centro de costo quedan por fuera de la apertura y de
   los movimientos anteriores, pero no de los del periodo.
4. **Una cuenta que no está en el catálogo activo y solo tiene saldo en una de
   las dos vigencias no sale.** La página legacy dejaba vacío el otro saldo en
   el `INSERT` a su tabla temporal, y el `INSERT` fallaba.
5. **Una cuenta cuyo nombre rompe las comillas del `INSERT`** (por ejemplo,
   con un apóstrofo) no sale. Los nombres se cortan a 100 caracteres y los
   montos a 14 cifras significativas, como los guardaba la tabla temporal.
6. **Una cuenta del largo exacto de un nivel** se suma en sí misma en el
   ciclo de cuentas mayores (igual que en Razonabilidad saldos finales).
7. **Sin cinco niveles activos** no lista nada.
8. **Notas:** la consulta y la actualización no miran el módulo de la nota (una
   nota de otro módulo de la misma cuenta, vigencia y periodo se actualiza
   también); una nota nueva es del módulo `conta`, y Limpiar solo borra la del
   módulo `conta`. Guardar una nota vacía sin nota previa no hace nada; con
   nota previa la deja vacía. El saldo que se guarda con la nota es el valor
   absoluto de la variación relativa, redondeado a centavos. El mínimo de 200
   caracteres es un aviso, no una regla.

## Qué cambió

Las cuentas, su orden, los saldos, las variaciones y los totales son los
mismos. Cambió lo siguiente:

- **Variación porcentual con saldo anterior en cero:** la página legacy
  dividía por cero, y en PHP 8 se caía en la primera cuenta así (casi
  siempre). Ahora la casilla queda vacía.
- **Formato:** la página legacy mostraba los saldos como "1,234.56" y las
  variaciones como "1.234,56". Ahora todo sale como "1,234.56", y el
  porcentaje con "%". El signo de un cero no cambia lo que se ve: la página
  legacy a veces calculaba "-0", que también mostraba como 0,00.
- **Excel:** el Excel legacy calculaba la variación al revés (anterior menos
  actual, sobre el saldo actual), escribía el porcentaje sin formato y ponía
  en negrilla las cuentas de menos de 9 dígitos. Ahora tiene las mismas
  columnas, fórmulas, negrillas y totales que la pantalla, en el Excel de
  listados compartido (`App\Spreadsheet\ListingSpreadsheet`): encabezado de
  la entidad, paleta de la interfaz, encabezados fijos con filtro y `.xlsx`.
  Las cuentas sin variación ya no se sombrean: su porcentaje sale en 0,00 %.
- **Doble clic:** abre el auxiliar con el último día real del mes; la página
  legacy le pasaba el día 31.
- **Notas:** una ventana de la pantalla reemplaza al iframe. Se guardan con
  consultas preparadas, así que una nota con comillas ya no falla. Una nota de
  más de 900 caracteres da un aviso; antes la base la cortaba. Limpiar pide
  confirmación.
- **Vigencia:** si el usuario no tiene vigencia asignada, se ofrecen el año
  actual y los dos anteriores (la lista legacy salía vacía).
- **Sin archivos sueltos:** la página legacy escribía en `archivos/` un CSV y un
  TXT de CHIP que no estaban enlazados. Ya no se generan.
- **Consultas preparadas**, filtros validados, permiso exigido y botones como en
  las demás pantallas nuevas.

## Las páginas legacy

| Página | Ahora |
|---|---|
| `cont-variacionesRelativas.php` | Redirige a la pantalla nueva. Solo se recibía a sí misma por POST. |
| `cont-var_trimestra_relativas_excel.php` | Solo la llamaba la página legacy; se eliminó el 2026-12-20. |
| `notascontabilidad.php` | Sigue igual: la usan también las variaciones trimestrales. |
| Menú Estructura | Su opción "Variaciones relativas" apunta a la pantalla nueva. |

## Cómo se comprobó

Los tests (`tests/Unit/Modules/Contabilidad/VariacionesRelativas/`) cubren cada regla y
cada error sobre una base desechable, más las notas, los filtros y el Excel.

Además, se ejecutó la lógica de la página legacy, con sus consultas tal cual
(tabla temporal incluida), y se comparó con la clase nueva en las seis bases
locales: cada año con comprobantes desde 2016 con cada periodo activo. La
base financiero no tiene periodos CHIP, así que se usaron los cuatro
trimestres. Se compararon las cuentas, su orden, sus nombres, los dos saldos,
la variación y el porcentaje con todos sus decimales, la marca de cuenta
auxiliar y los totales.

## Resultado de la comparación

204 casos en las seis bases y 81.608 filas legacy, con la fila de total de
cada caso: **cero diferencias**.

## Librería Ideal 10 (29 de diciembre de 2026)

La pantalla usa solo las piezas del [stylebook](../stylebook.md). No cambian
las filas, los valores, los permisos ni el Excel. Lo que se ve distinto, por
encima de lo que digan las secciones anteriores sobre textos, colores y botones:

- el botón **Exportar Excel** sale cuando ya hay un informe generado;
- el botón de los filtros es **Generar**;
- los valores llevan el signo `$`, y los nombres y conceptos se muestran como
  están guardados, en mayúscula;
- lo que falta para generar se señala en cada campo;
- las cuentas sin variación porcentual llevan el tono verde, con su leyenda;
- la nota es un botón: un lápiz si no la hay y una hoja verde si ya está
  escrita; "Limpiar" ahora se llama "Borrar".

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Cálculo | `modules/Contabilidad/VariacionesRelativas/`: `VariacionesRelativasCalculator`, `VariacionesRelativasCriteria`, `VariacionesRelativasLine`, `VariacionesRelativasResult`, `PeriodoChip` |
| Notas | `modules/Contabilidad/VariacionesRelativas/NotaCuentaRepository.php` |
| Filtros | `modules/Contabilidad/VariacionesRelativas/VariacionesRelativasRequest.php` |
| Excel | `modules/Contabilidad/VariacionesRelativas/VariacionesRelativasSpreadsheet.php` |
| Controlador | `app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/VariacionesRelativasController.php` |
| Ruta | `routes/contabilidad.php`: `.../variaciones-relativas` |
| Pantalla (stylebook) | `variaciones_relativas.js`, en `assets/js/Contabilidad/Herramientas/EstadoComprobantes/` |
| Partes comunes | `assets/js/Contabilidad/Herramientas/EstadoComprobantes/comun/informe.js` y `EstadoComprobantesScreen` (la página de cada controlador) |
| Tests | `tests/Unit/Modules/Contabilidad/VariacionesRelativas/` |
