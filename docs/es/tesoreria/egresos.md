# Egresos

Tesorería › Pago › Egresos. Paga una [obligación](obligaciones.md), completa o por
partes: guarda el egreso (`tesoegresos`, movimiento 201) con lo que paga de cada
rubro, la afectación presupuestal del pago (`pptorecibopagoppto`) y de sus
retenciones (`pptoretencionpago`) y su comprobante contable (tipo 6, con el número
del egreso). Reemplazó a `teso-girarcheques-ccpet.php` y sus páginas, y se
reescribió en diciembre de 2026 para admitir pagos parciales.

Ver también [comprobantes](../contabilidad/comprobantes.md) y
[migrar una pantalla](../migrar-una-pantalla.md).

## Qué hace

| Pantalla | URL | Permiso |
|---|---|---|
| Crear | `tesoreria/pagos/egresos/crear` (`?orden=N` abre con esa obligación) | `w` |
| Buscar | `tesoreria/pagos/egresos/buscar` | `r` |
| Ver | `tesoreria/pagos/egresos/ver/{numero}` | `r` (editar: `u`; anular y reversar: `d`) |

El permiso es el de la opción `tesoreria/pagos/egresos/crear` (antes
`teso-girarcheques-ccpet`, que se usa mientras una base no sincronice el menú).

- **Crear**, en cuatro pasos:
  1. *Obligación*: la fecha, la obligación (solo salen las que tienen saldo por
     pagar) y el concepto. Muestra los pagos anteriores.
  2. *Valor*: **todo el saldo** o **una parte**. La parte se escribe por rubro, o
     se escribe un valor y se reparte según el saldo de cada uno.
  3. *Forma de pago*: transferencia, cheque (propone el primero sin usar),
     efectivo o, sin situación de fondos, un medio de pago.
  4. *Revisar y guardar*: el neto, lo que queda por pagar, los avisos y el
     comprobante que quedará.
- **Buscar**: la búsqueda compartida, con obligación, cheque o transferencia, forma
  de pago y cuenta de donde salió. El texto, la obligación y el cheque o
  transferencia buscan en todas las fechas.
- **Ver**: el egreso, los demás pagos de la obligación y el comprobante. Mientras
  esté activo y nada lo impida, cambia la fecha (en el mismo año) y el concepto, y
  se anula o se reversa. Los ingresos presupuestales de las retenciones muestran
  el rubro completo (`cuenta-fuente-dependencia-vigencia-medio`), escrito como en la
  [ejecución de ingresos](../presupuesto/ejecucion-ingresos-dependencia.md): con las
  partes que la entidad haya configurado (`CatalogoRubros::codigoIngreso()`). Los
  rubros que paga van como en la
  [ejecución de gastos por dependencia](../presupuesto/ejecucion-gastos-dependencia.md)
  (`RubroDependencia::codigo()`): los de inversión con su programático y su BPIN, y
  debajo el proyecto y la cuenta CCPET.
- **PDF**: dice que es un pago parcial y cuánto queda. Los firmantes salen de
  `pptofirmas` (documento 11), como antes.

## Reglas

| Regla | Dónde |
|---|---|
| Saldo = lo que vale la obligación menos lo que pagaron sus egresos activos (sin descontar retenciones). Con saldo sigue en `S`; al terminar de pagarla queda en `P` | `PagosSql`, `EgresoRecorder` |
| Ningún rubro se paga por más de su saldo, y al guardar el saldo debe ser el que se veía en pantalla: así dos personas, o un doble envío, no pagan dos veces | `PagoOrden`, `EgresoRecorder::create()` |
| Cada retención se reparte entre los rubros como al causarla y, en cada rubro, según lo pagado, en pesos. El último pago lleva lo que falte: los pagos suman exactamente la obligación | `PagoOrden`, `Reparto` |
| Una obligación que no cuadra (sus rubros o retenciones no suman su valor) o con una retención mal parametrizada no se paga | `EgresoRecorder` |
| La fecha no puede ser anterior a la de la obligación, ni romper el orden de los números si `restriccion_fechas` es `S`, ni caer en un periodo cerrado | `OrdenCronologico`, `WriteGuard` |
| El banco lo busca el servidor entre los que pueden pagar esa obligación (los de sus fuentes, si tienen: ver [relación fuente - banco](relacion-fuente-banco.md)) | `EgresoCatalog::bankAccount()` |
| La cuenta bancaria debe tener saldo contable para lo que sale de ella ([abajo](#saldo-contable-de-la-cuenta-bancaria)) | `SaldoContable` |
| Un cheque usado o anulado no paga; uno mismo sí puede pagar varias obligaciones del mismo beneficiario | `EgresoRecorder::assertCheque()` |
| Comprobante 6: por rubro, débito del neto a la cuenta por pagar que causó la obligación y crédito al banco, la caja o el medio de pago | `EgresoAsiento` |
| `pptorecibopagoppto`: una fila por rubro pagado. `pptoretencionpago`: los ingresos de las retenciones propias, por la parte que lleva este pago | `EgresoRecorder` |
| Anular y reversar borran esas dos afectaciones y devuelven el saldo a la obligación. Se pregunta si el cheque se puede volver a usar; si no, queda anulado | `EgresoRecorder::undo()` |
| Reversar pide una fecha igual o posterior a la del egreso y un motivo de más de 12 letras; el comprobante contrario es del tipo 2006 | `EgresoRecorder::reverse()` |
| No se cambia, anula ni reversa si está en una conciliación cerrada, si su fecha está cerrada o si una legalización o devolución de comisión depende de él | `EgresoRecorder::lockReason()` |
| Cada acción deja su auditoría con detalle en `auditoria` y en `teso_auditoria` | `AuditoriaEgreso` |

Avisa, sin impedir guardar: [embargos](notificacion-embargo.md) activos y
comisiones por legalizar del beneficiario,
fecha posterior a hoy, caja sin saldo en libros y número de cheque o
transferencia ya usado en esa cuenta.

### Saldo contable de la cuenta bancaria

Ningún comprobante saca de una cuenta bancaria más de lo que tiene en
Contabilidad. La regla está en un solo lugar,
`Modules\Tesoreria\CuentaBancaria\SaldoContable`:

- **Saldo**: el del Balance de prueba. El comprobante inicial (tipo 102, o 7 si la
  entidad no lo tiene) más los movimientos activos desde 2018, sin los centros de
  costo de otras entidades (`centrocosto.entidad = 'N'`).
- **Se toma el menor** entre el saldo a la fecha del pago y el de todo lo
  registrado: no sirve un ingreso posterior al pago, ni lo que otro ya se llevó.
- **Lo que sale** se lee de las líneas del comprobante, solo en las cuentas de
  `tesobancosctas`. La caja y los medios de pago sin situación de fondos no se
  bloquean.
- **Al guardar** se bloquea la cuenta hasta terminar: dos pagos a la vez no gastan
  el mismo saldo.
- **Al editar** no cuenta lo que ya sacaba el mismo documento. Uno viejo, guardado
  sin saldo, se puede corregir si no saca más, ni antes, ni de otra cuenta.

| Comprobante | Sin saldo |
|---|---|
| Egreso (6), también la página de multicuenta | No se guarda |
| Egreso no presupuestal (15), pago de recaudo a terceros (12) | No se guarda ni se edita por más |
| Egreso de nómina (17): empleados, planilla y descuentos | No se guarda; suma todos los egresos que se crean juntos |
| Cambio de banco de egresos y de nómina | No se cambia a esa cuenta |
| Traslado bancario (10) | No se guarda: si no, bastaría trasladar de una cuenta vacía para poder pagar |
| Nota bancaria (9) | Solo avisa: registra lo que el banco ya cobró |

Reflejar, anular y reversar no lo revisan. Cambiar solo la fecha de un egreso
tampoco.

**Efecto en el trabajo diario**: los ingresos de la cuenta deben estar registrados
antes de pagar. Antes solo lo avisaba el egreso, y sumaba también los movimientos
de 2017 y los de otras entidades.

## Tablas nuevas y reportes

La migración `…000130_create_tesoegresos_det` crea `tesoegresos_det` (lo que cada
egreso pagó de cada rubro) y `tesoegresos_retenciones`; la `…000131` ajusta la
vista `vw_ejecucion_gastos`. **Se aplican al iniciar sesión**: hasta entonces la
pantalla y los reportes que leen esas tablas fallan.

Un egreso sin filas en `tesoegresos_det` (los anteriores y los de multicuenta) pagó
la obligación completa: los egresos viejos no se tocan.

**Un reporte que necesite lo pagado nunca suma `tesoordenpago_det.valor` por cada
egreso**: con dos pagos contaría dos veces la obligación. Usa `PagosSql`
(`rubro()`, `saldo()`, `saldoNeto()`, `pendienteRubro()`, `unoPorOrden()`). Así
quedaron la ejecución de gastos y sus variantes (CPC, dependencia, CUIPO, CGR,
F15), los auxiliares, los consolidados, PAC, constitución al cierre, contratos,
comparación de retenciones, declaración de retenciones, exógena 1009, cuentas por
pagar y la relación de pagos.

Las páginas antiguas que reflejan un egreso (`cont-girarcheques-reflejar.php`,
`cont-girarcheques-reflejarccpet.php` y `cont-egresos-multicuenta-reflejarccpet.php`)
se niegan a rehacer el de un pago parcial, porque contabilizarían la obligación
completa (`EgresoParcial`).

## Dónde vive el código

- Dominio: `modules/Tesoreria/Egreso/` (`EgresoRecorder` guarda, `PagoOrden`
  calcula la parte, `EgresoCatalog` lee lo que se puede pagar, `PagosSql` lo que
  usan los reportes, `EgresoDetailRepository`, `EgresoSearch`, `EgresoSpreadsheet`,
  `EgresoPdf`).
- Controlador: `app/Http/Controllers/Tesoreria/Pagos/EgresosController.php`; rutas
  en `routes/tesoreria.php`.
- Vistas: `Vistas/Tesoreria/Pagos/Egresos/`; Vue:
  `assets/js/Tesoreria/Pagos/egresos.js`.
- Pruebas: `tests/Unit/Modules/Tesoreria/Egreso/`.

## Endpoints

Todos bajo `tesoreria/pagos/egresos/`, por POST:

| Ruta | Entrada | Salida |
|---|---|---|
| `datos-iniciales` | — | medios de pago, cuenta de caja |
| `ordenes` | `texto` | obligaciones con saldo |
| `orden` | `orden` | la obligación, sus pagos y el saldo por rubro |
| `cuentas` | `tipo_pago`, `orden` | cuentas bancarias con saldo en libros |
| `cheque` | `cuenta_bancaria` | primer cheque sin usar |
| `previsualizar` | los de `guardar` | retenciones, neto, comprobante, avisos y lo que impide guardar |
| `guardar` | `fecha`, `orden`, `saldo` (el que se veía), `rubros` (JSON de `linea` y `valor`; vacío paga todo), `tipo_pago`, `cuenta_bancaria`, `documento`, `medio`, `concepto` | `consecutivo` |
| `actualizar` | `egreso`, `fecha`, `concepto` | mensaje |
| `anular` | `egreso`, `cheque_libre` | mensaje |
| `reversar` | `egreso`, `fecha`, `descripcion`, `cheque_libre` | mensaje |
| `busqueda` | `numero`, `texto`, `valor`, `orden`, `documento`, `cuenta`, `forma`, `estado`, `fecha_inicial`, `fecha_final`, `pagina`, `por_pagina` | filas, total, totales por estado, páginas |
| `datos` | `egreso` | el egreso, el valor en letras y sus vecinos |
| `pdf` | `egreso` | el PDF |
| `excel` | los filtros de la última búsqueda | `egresos.xlsx` |

## Enlaces viejos

La entrada del menú (y las tres inactivas con la misma ruta) apunta a `crear`.
Los auxiliares de presupuesto (`ccp-auxiliarGastos*`, `ccp-auxiliarIngresos*`,
`ccp-ejecucionpresupuestalcuipoauxiliar*`, `AuxiliarGastosModel`,
`AuxiliarIngresosModel`, `ccp-ejecuGastosAuxiliar*.js`,
`ccp-ejecuIngresosAuxiliar.js`, `ccp-auxiliarporcomprobante.js`) abrían
`teso-girarchequesver-ccpet.php?idegre=`; ahora abren `ver/{numero}`. Egresos
multicuenta enlazaba a la búsqueda y a la pantalla vieja; ahora a `buscar` y a
sí misma. `egresoPdf.php` y `teso-buscagirarchequesexcel.php` siguen porque los
usa Egresos multicuenta.

## Cómo se comprobó

- Comprobantes: se recalculó el de cada egreso activo desde 2025 y se comparó con
  el guardado; los que no coinciden son obligaciones cambiadas después del pago o
  los repartos de retenciones corregidos abajo.
- Reportes: 59 consultas cambiadas, antes y después, sobre una copia de 2025: las
  mismas filas y valores. Quince no trajeron filas con esos filtros (entre ellas
  las de CUIPO), así que de esas solo se sabe que corren.
- Pagos por partes: en esa copia se partieron en dos los 1.316 egresos de 2025.
  Pagos, CUIPO, retenciones y cuentas por pagar dieron lo mismo; con las consultas
  de antes, los pagos salían al doble.
- La pantalla se recorrió en el navegador con datos inventados, sin guardar en una
  base.

## Rarezas conservadas

- Cuentan las retenciones de la obligación de cualquier estado.
- `pptorecibopagoppto.vigencia` es el año del egreso; `pptoretencionpago.vigencia`,
  el de la obligación.
- El cheque propuesto es el primero en orden de texto ("10" antes que "9").
- No se pagan obligaciones de la vigencia 2017.

## Diferencias a propósito

Con la pantalla anterior (diciembre de 2026):

- Paga una parte de la obligación.
- Anular y reversar piden el permiso `d`, y editar el `u`: antes bastaba `w`.
- Anular y reversar borran `pptorecibopagoppto` y resuelven el cheque; antes
  quedaban como si se hubiera pagado.
- `pptorecibopagoppto` ya no incluye los rubros anulados de la obligación.
- Se rechazan la obligación que no cuadra, la fecha anterior a ella o en desorden,
  el cheque usado y el banco que no puede pagarla.
- No se deshace un egreso conciliado, legalizado o con devolución de comisión.
- Editar se hace desde Ver; ya no hay página aparte.

Con la pantalla legacy:

- Las retenciones se reparten y suman exactamente su valor (antes se recalculaban y
  dejaban el comprobante distinto del pago).
- El servidor lee la obligación, los valores, las cuentas y el banco; antes confiaba
  en el formulario. Todo va en una transacción.
- La chequera solo se toca al pagar con cheque.
- Reversar borra solo las retenciones de ese egreso y siempre devuelve el saldo.
- No se portó `conta_pago` 2 (contabilizar las retenciones en el egreso): se rechaza
  con un mensaje. La cuenta del beneficiario en el RP ya no se cambia desde Ver, y
  la cuenta bancaria se cambia en [Cambio de banco](cambio-banco.md).
