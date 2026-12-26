# Egresos CCPET

Tesorería › Pago › Egresos CCPET. Paga una orden de pago (obligación): guarda el
egreso (`tesoegresos`, movimiento 201), la afectación presupuestal del pago
(`pptorecibopagoppto`) y de sus retenciones (`pptoretencionpago`) y su
comprobante contable (tipo 6, con el número del egreso). Reemplaza
`teso-girarcheques-ccpet.php`, `teso-girarcheques-buscar.php`,
`teso-buscagirarcheques-ccpet.php`, `teso-girarchequesver-ccpet.php`,
`ordenpago-ventana2.php` y el backend `tesoreria/ingresos/` de Girar cheques
(`GirarChequesController`, `GirarChequesExportController`, `GirarChequesModel`,
`functions_girar_cheques.js`), que se eliminaron.

Ver también [comprobantes](../contabilidad/comprobantes.md) y
[migrar una pantalla](../migrar-una-pantalla.md).

## Qué hace

| Pantalla | URL | Permiso |
|---|---|---|
| Crear | `tesoreria/pagos/egresos/crear` | `w` |
| Buscar | `tesoreria/pagos/egresos/buscar` | `r` (anular: `w`) |
| Ver | `tesoreria/pagos/egresos/ver/{numero}` | `r` (editar y reversar: `w`) |
| Editar | `tesoreria/pagos/egresos/editar/{numero}` | `w` |

El permiso es el de la opción de menú `tesoreria/pagos/egresos/crear` (antes
`teso-girarcheques-ccpet`; mientras una base no haya sincronizado el menú, el
controlador usa la clave vieja).

- **Crear**: fecha, orden de pago (doble clic abre las órdenes por pagar; también
  se escribe el número), concepto (se propone el de la orden) y forma de pago:
  cheque o transferencia (cuenta bancaria con doble clic, en la
  [ventana compartida](recibo-caja.md#la-ventana-de-cuentas-bancarias) más el saldo; para cheque propone el
  primer cheque libre), efectivo (cuenta de caja de los parámetros) o, si la
  orden es sin situación de fondos (`medio_pago` 2), medio de pago. Muestra el
  beneficiario, su cuenta, los valores, el detalle de la orden con la cuenta
  débito de cada rubro y las retenciones. Al guardar abre Ver.
- **Buscar**: al abrir lista los egresos del año (del 1 de enero a hoy), del más
  nuevo al más viejo, de 25 en 25. Filtra por egreso o concepto, beneficiario,
  orden, fechas y estado. Anula un egreso activo. Excel con todos los egresos
  del filtro.
- **Ver**: datos, forma de pago, la reversión si la tiene, detalle de la orden,
  retenciones, afectación presupuestal de retenciones y el comprobante; flechas
  al anterior y al siguiente; PDF; Editar y Reversar si está activo y la fecha
  no está bloqueada.
- **Editar** (nueva): fecha (dentro del mismo año) y concepto, también en el
  comprobante.

## Reglas

| Regla | Origen |
|---|---|
| Órdenes por pagar: activas (S, movimiento 201), sin egreso activo, de cualquier vigencia salvo 2017 | `ordenpago-ventana2.php` |
| Valor orden = `valorpagar`, retenciones = `valorretenciones`, valor a pagar = la resta | legacy |
| Número: el mayor `id_egreso` más uno (201 y 401), tomado con bloqueo al guardar | legacy |
| `tesoegresos.vigencia` y `pptorecibopagoppto.vigencia`: el año del egreso; `pptoretencionpago.vigencia`: el de la orden | legacy |
| `pptorecibopagoppto`: una fila por línea de la orden (movimiento 201, de cualquier estado) | legacy |
| `pptoretencionpago`: por cada retención de la orden que no es de terceros, una fila por línea de la retención con cuenta presupuestal: su parte según el porcentaje, en pesos, sumando exactamente la retención (`Reparto`), `tipo` egreso, `medio_pago` CSF, `vigencia_gasto` 1 | legacy |
| Comprobante 6 (solo con `conta_pago` 1): por rubro, débito del valor neto a la `cuenta_cred` de la orden y crédito al banco, caja o medio de pago; detalle "Pago …" / "Pago Banco …" con el nombre del rubro; centro de costo de la sección presupuestal; tercero el beneficiario | legacy (`EgresoAsiento`) |
| Neto de un rubro: su valor menos su parte de cada retención de la orden (de cualquier estado), con el mismo reparto con que la obligación las causó | corregido (`Reparto`) |
| Una orden con una retención propia mal parametrizada (sin cuenta presupuestal o fuente, o que no suma 100 %) no se paga; el mensaje dice qué falta | nuevo |
| Cheque: suma uno al consecutivo de la chequera y marca el cheque P, destino EGRESO | legacy |
| La orden queda P; las retenciones de la orden, `pasa_ppto` S; `tesoegresos_cheque` con el número de cheque o transferencia | legacy |
| Reversar (401): fecha ≥ la del egreso, descripción de más de 12 caracteres; egreso R, fila 401, borra sus `pptoretencionpago`, la orden vuelve a S, comprobante 2006 con las líneas invertidas. No libera el cheque ni borra `pptorecibopagoppto` | legacy |
| Anular: egreso N, la orden vuelve a S, anula el comprobante; no toca presupuesto ni cheque | `GirarChequesController` |
| Auditoría: `teso_auditoria` (función "Egreso": Crear, Reversar, Anular, Editar) y `auditoria` con la opción del menú | legacy |

## Dónde vive el código

- Dominio: `modules/Tesoreria/Egreso/` (`EgresoCatalog`, `OrdenPorPagar`,
  `NuevoEgreso`, `FormaPago`, `EgresoAsiento`, `EgresoRecorder`,
  `EgresoDetailRepository`, `EgresoSearch`; el PDF sigue en `EgresoPdf` y
  `EgresoRepository`, el Excel en `ListadoEgresosSpreadsheet`).
- Controlador: `app/Http/Controllers/Tesoreria/Pagos/EgresosController.php`.
- Rutas: `routes/tesoreria.php`.
- Vistas: `Vistas/Tesoreria/Pagos/Egresos/`.
- Vue: `assets/js/Tesoreria/Pagos/egresos.js`.
- Pruebas: `tests/Unit/Modules/Tesoreria/Egreso/`.

## Endpoints

Todos bajo `tesoreria/pagos/egresos/`, por POST:

| Ruta | Entrada | Salida |
|---|---|---|
| `datos-iniciales` | — | fecha, medios de pago, cuenta de caja |
| `ordenes` | `buscar` | órdenes por pagar |
| `orden` | `orden` | la orden con líneas y retenciones |
| `cuentas` | `tipo_pago`, `orden` | cuentas bancarias con saldo |
| `cheque` | `cuenta_bancaria` | primer cheque libre |
| `guardar` | `fecha`, `orden`, `tipo_pago`, `cuenta_bancaria`, `documento`, `medio`, `concepto` | `consecutivo` |
| `busqueda` | `texto`, `tercero`, `orden`, `estado`, `fecha_inicial`, `fecha_final`, `pagina`, `por_pagina` | filas, total, páginas |
| `anular` | `egreso` | mensaje |
| `reversar` | `egreso`, `fecha`, `descripcion` | mensaje |
| `actualizar` | `egreso`, `fecha`, `concepto` | `consecutivo` |
| `datos` | `egreso` | el egreso y sus vecinos |
| `pdf` | `egreso` | el PDF |
| `excel` | filtros de la última búsqueda | `giro_cheques.xlsx` |

## Enlaces viejos

La entrada del menú (y las tres inactivas con la misma ruta) apunta a `crear`.
Los auxiliares de presupuesto (`ccp-auxiliarGastos*`, `ccp-auxiliarIngresos*`,
`ccp-ejecucionpresupuestalcuipoauxiliar*`, `AuxiliarGastosModel`,
`AuxiliarIngresosModel`, `ccp-ejecuGastosAuxiliar*.js`,
`ccp-ejecuIngresosAuxiliar.js`, `ccp-auxiliarporcomprobante.js`) abrían
`teso-girarchequesver-ccpet.php?idegre=`; ahora abren `ver/{numero}`. Egresos
multicuenta enlazaba a la búsqueda y a la pantalla vieja; ahora a `buscar` y a
sí misma. `egresoPdf.php` y `teso-buscagirarchequesexcel.php` siguen porque los
usa Egresos multicuenta. No hace falta migración: las tablas no cambian.

## Equivalencia y rarezas conservadas

Se recalculó con `EgresoAsiento` el comprobante de cada egreso activo desde 2025
y se comparó con el guardado (cuenta, centro de costo, detalle y valor):
`cubarral_alcal` 2.407 de 2.426 iguales, `aguas_castillo` 367 de 380,
`financiero` 374 de 379. Las diferencias revisadas son órdenes cambiadas después
del pago (retenciones agregadas, cuentas reflejadas) o diferencias de centavos
de esos cambios. `pptoretencionpago` sale igual en `aguas_castillo` (374) y
`financiero` (379); en `cubarral_alcal` 177 egresos de 2026 no tienen filas en
la copia local (borradas después) y uno tenía el cruce corregido abajo. Rarezas
conservadas, cada una con su prueba (`EgresoAsientoTest`, `EgresoRecorderTest`,
`EgresoCatalogTest`):

- Cuentan las retenciones de la orden de cualquier estado.
- `pptorecibopagoppto` incluye las líneas anuladas de la orden.
- Las vigencias distintas de `pptorecibopagoppto` y `pptoretencionpago`.
- El cheque propuesto es el primero en orden de texto ("10" antes que "9").
- Reversar y anular no liberan el cheque.

## Diferencias con la pantalla legacy

Errores corregidos a propósito, cada uno con su prueba:

- **Reparto de las retenciones.** `generaRetenciones()` las volvía a calcular
  por cada línea de su parametrización: una de IVA con varias líneas se restaba
  varias veces, y los redondeos (a pesos, o a miles con `redondeo_miles`) dejaban
  el comprobante distinto del valor pagado. Ahora cada retención se reparte entre
  los rubros y suma exactamente su valor. Comprobado con los 2.553 egresos activos
  de `financiero` desde 2025: 2.539 iguales; en los otros 14 el neto nuevo es el
  `valorpago` guardado y el del comprobante no (11 por pesos o centavos, 2 con el
  mismo total repartido distinto entre rubros y el 13384, por $14.520.000).
- El servidor lee la orden, sus valores, cuentas y el banco (antes confiaba en
  el formulario) y todo va en una transacción con bloqueo del número.
- La chequera y el cheque solo se tocan al pagar con cheque (antes también con
  transferencia o efectivo).
- El campo cheque del comprobante guarda el número de cheque o transferencia
  (antes dos espacios y la transferencia; el cheque nunca).
- Cada línea de una retención se une a su propia cuenta presupuestal (antes se
  cruzaban: dos líneas escribían cuatro filas).
- Reversar borra solo los `pptoretencionpago` del egreso (antes los de cualquier
  documento con el mismo número) y siempre devuelve la orden a S (antes la
  buscaba por el año de la reversión y podía no hacerlo); exige un egreso activo.
- Anular solo cambia el movimiento 201 (antes también la fila 401), solo anula
  activos y audita como "Egreso" (antes "Pago Terceros").
- El concepto ya no acumula espacios al final y se limita a 300 caracteres.
- Una orden sin cuenta contable para un rubro se rechaza (antes el comprobante
  quedaba con cuenta vacía).
- Pregunta antes de guardar; Buscar ya no oculta egresos cuyo tercero no existe
  y la búsqueda por texto no anula los demás filtros (precedencia de `OR`).
- No se portó: `conta_pago` 2 (contabilizar retenciones en el egreso; ninguna
  entidad conocida lo usa: se rechaza con un mensaje) y el cambio de la cuenta
  del beneficiario en el RP desde Ver (cambiaba el RP de todos sus egresos sin
  auditoría). La cuenta bancaria se cambia en Cambio de banco de egresos.
- Nuevo: Editar, PDF desde la base (antes desde el formulario), el valor del
  Excel es el pagado (antes el de la orden), filtro y auditoría de editar.
- Nuevo: aviso de cambios sin guardar. Una etiqueta sobre el título dice "En
  creación" (Crear) o "En edición" (Editar) y se vuelve ámbar ("cambios sin
  guardar") cuando se elige una orden o se escribe algo que se perdería, o
  cuando la fecha o el concepto difieren de lo guardado. El navegador pide
  confirmar antes de salir de la página. El legacy no avisaba.

Las pantallas no se probaron en el navegador.
