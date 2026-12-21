# Recaudo Transferencias

Tesorería › Recaudo › Recaudo Transferencias. Registra lo que llegó al banco
por una liquidación de transferencia: guarda el recaudo
(`tesorecaudotransferencia`, movimiento 101), una línea por cada ingreso de la
liquidación (`tesorecaudotransferencia_det`), la afectación presupuestal de
ingresos (`pptoingtranppto`) y el comprobante contable tipo 14, con el número
del recaudo. Reemplaza `teso-recaudotransferencia.php`,
`teso-buscarecaudotransferencia.php`, `teso-editarecaudotransferencia.php` y
`teso-recaudotransferenciaexcel.php`, que se eliminaron.

La lógica vive en `modules/Tesoreria/RecaudoTransferencia/` y la pantalla en
`RecaudoTransferenciaController`, hecha como la de
[Recaudo Transferencia SGR](recaudo-transferencia-sgr.md). Antes compartía
`RecaudosController`, `RecaudosModel` y `recaudos.js` con "Recaudo ingresos
internos" (según `tipo_recaudo`); esa pantalla se quedó con ellos y no cambió.
Ver también [liquidación recaudo transferencia](liquidacion-transferencia.md), [comprobantes](../contabilidad/comprobantes.md) y
[migrar una pantalla](../migrar-una-pantalla.md).

## Qué hace

| Pantalla | URL | Permiso |
|---|---|---|
| Crear | `tesoreria/recaudos/transferencia/crear` | `w` |
| Buscar | `tesoreria/recaudos/transferencia/buscar` | `r` |
| Ver (y editar) | `tesoreria/recaudos/transferencia/ver/{id}` | `r` (Guardar: `u`; Anular: `d`) |
| Reflejar: buscar y ver | `contabilidad/herramientas/comprobante-transferencia/buscar`, `…/ver/{id}` | `r` de la opción de reflejar (reflejar: `w` o `u`) |

El permiso es el de la opción de menú `tesoreria/recaudos/transferencia/crear`
("Recaudo Transferencias", llave `opciones.RecaudoTransferencias`). El menú abre
Crear, como antes. El `{id}` de Ver es el `idrecaudo` de las páginas viejas; sin
`{id}` abre el último recaudo.

- **Crear**: fecha, liquidación (doble clic para elegir una liquidación de
  transferencia pendiente), "Recaudado en" (banco, o medio de pago cuando la
  liquidación es sin situación de fondos, doble clic) y la cuenta. Muestra el
  contribuyente, el concepto, los ingresos con su sección presupuestal y fuente,
  y el total. Avisa si se sale con cambios sin guardar. Al guardar abre Ver.
- **Buscar**: fechas (del 1 de enero a hoy; se llenan las dos o ninguna),
  código, liquidación, CC/NIT y texto (concepto o código); de 25 en 25 hasta
  todo. Un recaudo se abre solo con doble clic. Cada fila tiene el PDF.
  **Excel**, en la barra, exporta todos los recaudos que encuentra el último
  filtro (no solo la página) con el total de los activos.
- **Ver**: flechas al anterior y al siguiente, estado, ingresos y la pestaña de
  afectación presupuestal; el enlace "Ver" de la liquidación y el botón atrás a
  Buscar. **Guardar** (fecha y banco o medio de pago; el comprobante se vuelve
  a escribir) y **Anular** salen solo si el recaudo está activo, el período
  está abierto y el usuario tiene el permiso (`u` y `d`); si no, el botón no se
  muestra. PDF siempre.
- **Reflejar** (Contabilidad › Herramientas › Reflejar documentos ›
  Comprobante de transferencia): la misma pantalla en modo reflejar. Buscar
  tiene el botón Reflejar en cada fila (y abre Ver con doble clic); Ver tiene
  el botón Reflejar. Reflejar vuelve a escribir las líneas, la afectación
  presupuestal y el comprobante de un recaudo.

## Reglas

| Regla | Origen |
|---|---|
| Fecha, liquidación y cuenta (o caja) son obligatorias | `NuevoRecaudoTransferencia` |
| La fecha no puede estar bloqueada (período cerrado), para guardar, editar, anular y reflejar | `WriteGuard`, `PeriodoCerrado` |
| Una liquidación ya recaudada (estado P) no se vuelve a ofrecer ni a guardar | `RecaudoTransferenciaRepository`, `RecaudoTransferenciaRecorder::create` |
| Número del recaudo: el `id_recaudo` que da el insert; es el del comprobante 14, de las líneas y de la afectación presupuestal | `RecaudoTransferenciaRecorder` |
| Cabecera: `idcomp` = liquidación, `banco` = tercero de la cuenta, `ncuentaban` = número de la cuenta, `concepto` y `tercero` los de la liquidación, `valortotal` de la liquidación, `presupuesto` = 3, `tipo_mov` = 101 (se escribe explícito), `cc` sin escribir | `RecaudoTransferenciaRecorder::create` |
| Al recaudar la liquidación pasa a P; al anular el recaudo vuelve a S (por su número solamente) | `RecaudoTransferenciaRecorder` |
| Líneas, valores y secciones presupuestales se leen de la liquidación, no del navegador | `Liquidacion`, `RecaudoTransferenciaRepository` |
| Afectación presupuestal: por cada ingreso, una fila de `pptoingtranppto` por cada línea activa de `tesoingresos_det` **de la última vigencia** del ingreso que tenga cuenta presupuestal, con **su porcentaje** del valor (la última toma lo que queda para que sumen el valor), la fuente y la sección de la línea y el medio de pago CSF (con situación de fondos) o SSF | `AfectacionPresupuestal`, `IngresoPresupuestoQuery` |
| Comprobante 14, por cada ingreso: crédito a la cuenta del concepto contable (módulo 4, tipo C, la fila de débito) y débito a la cuenta del banco, con el contribuyente de la liquidación y el centro de costo de la sección del ingreso (`centrocostos_seccionpresupuestal`, "01" si no hay); detalle "Ingreso NOMBRE" | `RecaudoTransferenciaAsiento` |
| El comprobante toma, por cada línea (por `id_det`) de la última vigencia del ingreso, el concepto contable de esa línea con su porcentaje del valor | `RecaudoTransferenciaAsiento`, `AfectacionPresupuestal::shares` |
| Un ingreso mal parametrizado se rechaza antes de guardar, editar o reflejar: sin líneas, con porcentajes que no suman 100, con un concepto sin cuenta con `debito = 'S'` en la fecha, o con una línea presupuestal sin cuenta, con cuenta no seleccionada o sin cuenta clasificadora donde la cuenta tiene clasificador (la fuente sale de la liquidación, no del ingreso). El mensaje dice qué falta y dónde corregirlo | `IngresoParametrizacionCheck` ([guía](ingresos-otros-tributos.md#alertas-de-mala-parametrización)) |
| La cuenta del concepto es la versión vigente en la **fecha del documento**: de cada lado (débito y crédito) la de `fechainicial` más reciente que no pase la fecha | `ConceptoCuentaQuery` |
| Editar (solo activos): se cambian fecha, vigencia, banco y cuenta, y se borran y vuelven a escribir las líneas, la afectación presupuestal y el comprobante | `RecaudoTransferenciaRecorder::update` |
| Anular (solo activos): estado N en el recaudo y su comprobante anulado (cabecera y líneas, conservando valores); la liquidación vuelve a S; la afectación presupuestal **no** se borra, quienes la leen filtran por estado N/R | `RecaudoTransferenciaRecorder::annul` |
| Reflejar: un recaudo anulado (N) no se refleja; uno reversado (R) sí | `RecaudoTransferenciaRecorder::reflect` |
| Todos los accesos al recaudo son por `tipo_mov = '101'`: `tesorecaudotransferencia` guarda también las filas del cambio de banco (`tipo_mov = '301'`, mismo `id_recaudo`) | `RecaudoTransferenciaRepository`, `Recorder` |
| Crear, editar, anular y reflejar escriben auditoría con detalle (qué se guardó, o antes → después, tomado en la misma transacción). Crear, editar y anular van con la opción de esta pantalla ("Recaudo transferencia"); reflejar, con la de reflejar ("Comprobante de transferencia") | `AuditDetail`, `AuditSnapshot` |
| Buscar: solo `tipo_mov = '101'`, con `LIKE` en concepto y código, y el rango de fechas; código, liquidación y documento comparan como número; fecha inicial vacía lista hasta la final y fecha final vacía no lista nada | `RecaudoTransferenciaRepository::search` |

### Particularidades que se mantienen

Cada una tiene prueba, para que cambiarla sea una decisión:

- Buscar une la liquidación sin su movimiento: una liquidación reversada lista
  su recaudo dos veces.
- Ver lee las líneas con `INNER JOIN` a los ingresos y Crear con `LEFT JOIN`.
- El comprobante del PDF se suma por cuenta sobre todas las líneas del tipo 14,
  y la afectación presupuestal se nombra desde la primera fila de la cuenta.
- El total del desglose presupuestal del PDF es el total del recaudo.
- El PDF imprime el banco solo con `mediopago = 1`; con otro imprime SSF.
- Un recaudo sin situación de fondos (SSF) se crea con el tercero del medio de
  pago como `banco`, pero al editarlo o reflejarlo `banco` queda vacío.
- Editar y reflejar escriben el total de la liquidación; la afectación toma el
  valor completo de la línea.
- Anular conserva las líneas y la afectación presupuestal.
- Un recaudo reversado (R) se puede reflejar.

## Dónde vive el código

- Controladores: `app/Http/Controllers/Tesoreria/Recaudos/RecaudoTransferenciaController.php`
  y `app/Http/Controllers/Contabilidad/Herramientas/Reflejar/ReflejarRecaudoTransferenciaController.php`.
- Dominio: `modules/Tesoreria/RecaudoTransferencia/`: lectura
  (`RecaudoTransferenciaRepository`, `RecaudoTransferenciaCatalog`,
  `RecaudoTransferencia`, `Liquidacion`, `LiquidacionLine`, `CuentaRecaudo`,
  `RecaudoTransferenciaSearch`, `RecaudoTransferenciaFilters`,
  `RecaudoTransferenciaListed`), escritura (`RecaudoTransferenciaRecorder`,
  `NuevoRecaudoTransferencia`, `CambioRecaudoTransferencia`,
  `RecaudoTransferenciaAsiento`, `AfectacionPresupuestal`,
  `IngresoPresupuestoQuery`, `ConceptoCuentaQuery`,
  `InvalidRecaudoTransferencia`) y documentos (`RecaudoTransferenciaPdf`,
  `RecaudoTransferenciaSpreadsheet`).
- Rutas: `routes/tesoreria.php` y `routes/contabilidad.php`.
- Vistas: `Vistas/Tesoreria/Recaudos/RecaudoTransferencia/{_modal,buscar,crear,ver}.php`.
- Vue: `assets/js/Tesoreria/Recaudos/recaudo_transferencia.js` (en modo
  reflejar usa las URL de Contabilidad).
- Pruebas: `tests/Unit/Modules/Tesoreria/RecaudoTransferencia/`.

## Endpoints

| Ruta | Método | Salida |
|---|---|---|
| `tesoreria/recaudos/transferencia/buscar`, `crear`, `ver/{id?}` | GET | la pantalla |
| `tesoreria/recaudos/transferencia/pdf/{id?}` | GET | el PDF |
| `tesoreria/recaudos/transferencia/excel` | POST (`fecha_inicial`, `fecha_final`, `buscar`, `codigo`, `liquidacion`, `documento`) | el Excel |
| `tesoreria/recaudos/transferencia/busqueda`, `liquidaciones`, `cuentas-bancarias`, `medios-pago`, `datos` | POST | JSON |
| `tesoreria/recaudos/transferencia/guardar`, `actualizar`, `anular` | POST | JSON |
| `contabilidad/herramientas/comprobante-transferencia/buscar`, `ver/{id?}`, `pdf/{id?}` | GET | pantalla y PDF del reflejar |
| `contabilidad/herramientas/comprobante-transferencia/busqueda`, `datos`, `reflejar` | POST | JSON |

Las URL automáticas `Tesoreria/Recaudos/Recaudos/…` con `tipo_recaudo` =
`transferencia` ya no sirven el recaudo de transferencia: quedan solo para
ingresos internos. La ruta del PDF ya no lleva el segundo segmento `{tipo}`.

## Enlaces viejos

El auxiliar de ingresos (presupuesto), la ejecución de ingresos y las páginas
de reflejar apuntaban a `teso-editarecaudotransferencia.php?idrecaudo=N` y a
`teso-buscarecaudotransferencia.php?id=N`; ahora abren
`tesoreria/recaudos/transferencia/ver/N` y `…/buscar` (el `?id=` solo resaltaba
una fila y no se conservó). `teso-liquidacionrecaudo.php` (la ventana de
liquidaciones de la página de crear) y `teso-recaudoTransferencia(Crear|Buscar|Ver).php`
(sin su carpeta de JavaScript, ya no funcionaban) se eliminaron.
`teso-pdfrecaudostrans.php` se queda: lo usan las páginas de reflejar.
`teso-liquidacionRecaudoTransferenciaVer.php` (la liquidación, ya migrada y
eliminada; ver [liquidación recaudo transferencia](liquidacion-transferencia.md))
enlazaba a `teso-recaudoTransferenciaVer?id=`; ahora el número del recaudo abre
`tesoreria/recaudos/transferencia/ver/N` con doble clic. No hace falta
migración: las tablas no cambian.

## Diferencias con la página vieja

Decididas, no accidentales:

- Anular rechaza un recaudo que no está activo (la vieja ponía la liquidación en
  S aunque el recaudo ya estuviera anulado).
- Un ingreso cuyo concepto no tiene cuenta vigente en la fecha rechaza el
  guardado (la vieja guardaba el comprobante sin las líneas de ese ingreso).
- Las líneas, los valores y las secciones presupuestales se leen de la
  liquidación, no del navegador.
- El pie del PDF dice quién lo imprimió y desde dónde ("Impreso por", IP), como
  los demás documentos rediseñados, y ya no "Hecho por" ni los datos de contacto
  de la entidad; el título "Discriminación presupuestal" se escribe bien.
- Buscar pide las dos fechas o ninguna, como SGR; el PDF ya no lleva `{tipo}`.
- Ver muestra "Reversado" para el estado R (la vieja lo mostraba como
  "Anulado"), y su Guardar y Anular no se muestran si no se pueden usar.
- El Reflejar buscar tiene los botones de ventana y atrás, como el de recibo de
  caja.
- El detalle de las líneas del comprobante es "Ingreso NOMBRE" (antes "Recaudo
  TransferenciaNOMBRE") y el concepto no se pasa a mayúsculas.
- Al recaudar, la liquidación queda en P y al anular vuelve a S (la vieja no la
  tocaba).
- Anular no borra la afectación presupuestal y ya no descuenta
  `pptocuentaspptoinicial.ingresos`; la vieja lo descontaba aunque al crear
  nunca lo había sumado.
- El centro de costo se resuelve por la sección presupuestal del ingreso; ya no
  se elige en la cabecera. La columna `cc` no se escribe y `presupuesto` es
  siempre 3.
- Ya no existe "¿Ingresa presupuesto? NO" ni la salida "No contabiliza" de los
  medios de pago sin situación de fondos.
- Ver permite cambiar la fecha y el banco o medio de pago (la vieja era de solo
  lectura).
- **Los porcentajes del ingreso se aplican** (2026-12-21): la vieja escribía el
  valor completo en cada fila de afectación (el presupuesto de un ingreso
  partido en dos quedaba duplicado) y contabilizaba todo en el concepto de la
  primera línea. Los 79 conceptos que usa `cubarral_alcal` tienen una sola
  línea al 100 %, así que ahí el resultado es el mismo; el único ingreso
  partido que hay en los tenants de prueba (11 de `aguas_castillo`, 85,73 % y
  14,27 %) no se ha recaudado por transferencia
  (`test_the_percentages_of_the_income_split_the_budget_rows_and_the_voucher`).
- **Un ingreso mal parametrizado se rechaza** en vez de guardar el recaudo
  incompleto (`test_an_income_whose_percentages_do_not_add_up_to_100_is_refused`,
  `test_an_income_with_a_budget_account_that_is_not_a_selected_income_account_is_refused`).
- Leer, editar y anular van siempre con `tipo_mov = '101'` (con las 17 filas de
  cambio de banco de `cubarral_alcal` se podía tocar la fila equivocada), y el
  número es el que da el insert, no `MAX + 1`.
- Solo la última vigencia del ingreso entra a la afectación y al concepto
  contable (códigos 57, 64, 77, 79 y 104 en `cubarral_alcal`), y la cuenta del
  comprobante es la vigente en la fecha del documento.
- Buscar con un recaudo de liquidación reversada lo lista dos veces (se mantiene
  la unión de la vieja; ver las particularidades).
- La consulta de liquidaciones pendientes ya no une los recaudos (la unión no
  repetía ninguna fila).

## Cómo se verificó la equivalencia

Contra el código de las páginas eliminadas (en el historial de git) y contra la
copia de `cubarral_alcal`, solo lectura:

- **Buscar**: 69 combinaciones de filtros (7 rangos de fechas por 8 textos,
  códigos, liquidaciones y documentos): mismas filas, orden, nombres y totales.
- **Ver**: los 2594 recaudos de movimiento 101: cabecera, líneas, afectación,
  comprobante por cuenta y banco o medio, idénticos.
- **Liquidaciones pendientes**: 5 textos (48 filas con ninguno): mismas filas,
  nombres y líneas.
- **Escritura**: se rehízo el comprobante, la afectación y las líneas de los 267
  recaudos activos escritos en el formato actual. Líneas: 267 de 267 iguales.
  Comprobante: 257 iguales; los otros 10 solo difieren en la cuenta crédito,
  cuyo concepto se reconfiguró después de guardar. Afectación: 251 iguales; de
  los otros 16, 15 difieren en la sección presupuestal (la vieja guardaba la
  que mandaba el navegador) y 1 en la cuenta presupuestal (ingreso
  reconfigurado). Los 1067 recaudos anteriores los escribieron versiones viejas
  con otros detalles y no son comparables.
- Las pruebas con base de datos temporal (se omiten sin `PROPERTY_TAX_TEST_DB_*`)
  cubren el repositorio, el catálogo, el escritor, el asiento, el Excel y el PDF.
  Los controladores, las vistas y el JavaScript no se probaron en navegador:
  hace falta una pasada de crear, buscar, ver (con los permisos `u` y `d` y con
  período abierto y cerrado), los selectores, el doble clic, el PDF con sus
  marcas de agua, el Excel y el reflejar.
