# Pago recaudo a terceros

Esta guía describe la pantalla **Tesorería › Pagos › Pago Recaudo Terceros**
(`tesopagoterceros`, comprobante tipo **12**) y su reflejar en Contabilidad: qué
hace, dónde vive su código, qué se conserva de la pantalla anterior y qué cambió.

## Qué hace

Le paga a un tercero (el departamento, la DIAN, un hospital) lo que la entidad
retuvo o recaudó para él en un periodo. El usuario dice qué conceptos y qué periodo;
el sistema busca los documentos y calcula cuánto se debe. No toca el presupuesto. Para
pagar un valor escrito a mano está [Egreso no presupuestal](egreso-no-presupuestal.md).

- **Buscar** (`/tesoreria/pagos/terceros/buscar`), con la búsqueda común: número exacto; la orden, el egreso o la liquidación que se pagó; tercero,
  concepto, cheque o transferencia; valor exacto; cuenta de la que salió; retención o
  ingreso; fechas y estados. El **Excel** repite la última búsqueda con todas las
  páginas; los anulados salen en gris y fuera del total.
- **Crear** (`…/crear`), que abre el menú (quien solo puede consultar pasa a Buscar), en pasos con el resumen al lado:
  1. *A quién, cuándo y por qué se paga*: tercero, fecha y concepto.
  2. *De dónde sale el dinero*: transferencia o cheque, con su cuenta y su número, o
     efectivo si la entidad tiene cuenta de caja.
  3. *Qué periodo se paga*: propone el mes anterior; también este mes, el trimestre
     anterior o las fechas que se escriban.

  Debajo, **lo que se paga**: se marcan varios conceptos a la vez y cada uno se abre para
  ver sus documentos. Aparte sale lo que **no se incluye porque ya se pagó**, con el pago
  que lo tiene, y el **comprobante contable que quedará**.
- **Ver** (`…/ver/{número}`): si está activo, su fecha está en un periodo abierto y el
  usuario puede editar, el mismo formulario; si no, los datos de consulta. Además, el
  comprobante guardado, el PDF y **Anular**.
- **Reflejar** (`/contabilidad/herramientas/pago-recaudo-terceros/buscar` y
  `…/ver/{número}`): vuelve a escribir el comprobante desde el detalle guardado.

## Cómo se liquida

`PagoTercerosLiquidacion` da una línea por documento, centro de costo y cuenta:

| Concepto | De dónde sale | Fecha que cuenta |
|---|---|---|
| Retención | Nómina no anulada, si es la retención de los parámetros de nómina | La de la nómina |
| | Egresos no presupuestales activos | La del egreso |
| | Órdenes de pago sin anular ni reversar, si la retención se causa en la orden (`conta_pago` = 1) | La de la orden |
| | Sus egresos activos, si se causa al girar | La del egreso |
| Ingreso | Otros tributos, ingresos internos y transferencias, **ya recaudados** | La de la **liquidación**, no la del recaudo |

- **Cuenta y reparto de una retención**: los mismos con que se causó
  ([retenciones](retenciones-pago.md)). Una compuesta se paga por destino (nacional,
  departamental o municipal), cada uno a su tercero.
- **Cuenta de un ingreso**: la de **crédito** de su concepto contable, vigente en la fecha
  de la liquidación, en su centro de costo o, si no la tiene ahí, en el primero. Lo que no
  va a una cuenta por pagar (clase 2) no se incluye, y se avisa.
- **Qué se puede pagar**: todas las retenciones y los ingresos activos, como antes. La
  ventana muestra primero los marcados de terceros y se filtra por tipo y por destino
  (municipal, departamental, nacional u otro). El destino es el del detalle de la
  retención, que es el que se paga; si el detalle no lo dice, el de su encabezado
  (`tesoretenciones.destino`), y en un ingreso, `tesoingresos.terceros`. Lo que no
  tiene ninguno sale en "Otro".
- **Lo que ya se pagó** en otro pago activo no se liquida otra vez. Los documentos se
  reconocen por su clase (`origen`) y su número (`consecutivo`). Los pagos sin
  `origen` se comparan por número y periodo; los que tampoco tienen número
  (hasta agosto de 2026) solo producen un aviso. Por eso, para pagar una liquidación
  registrada tarde basta volver a liquidar ese periodo.

## Reglas

- **Saldo de la cuenta**: si la cuenta bancaria no tiene
  [saldo contable](egresos.md#saldo-contable-de-la-cuenta-bancaria) no se guarda. Reflejar no lo revisa.
- **Ajuste a miles**, opcional: redondea al mil más cercano. La diferencia va contra la
  cuenta `CUENTA_MILES` (`dominios`), en el centro de costo de la primera línea.
- **Comprobante** (12, con el número del pago): por cada línea, un débito a la cuenta por
  pagar y un crédito al banco o a la caja.
- `tesopagoterceros.valor` es **lo que sale del banco**, ya ajustado; `diferencia`, lo que
  sumó o restó el ajuste; `mes` y `anos`, los de la fecha final del periodo.
- **Guardar** liquida otra vez en el servidor, con un candado: dos usuarios a la vez no
  pagan lo mismo. Si lo que se debe cambió desde que se vio, no guarda y lo dice.
- **Editar** (permiso `u`) conserva lo liquidado de los conceptos que siguen, salvo que
  cambie el periodo o se oprima **Volver a liquidar**.
- **Anular** (permiso `d`): deja en `N` el pago, su detalle y su comprobante; lo que
  pagaba queda otra vez por pagar. Un pago anulado no se puede cambiar.
- **Fechas**: en un periodo abierto para el usuario; al editar, también la guardada.
- **Un cheque** solo sale de una cuenta corriente. El número es obligatorio.
- **Auditoría** ("Pago Recaudo Terceros" y "Reflejar Pago Recaudo Terceros"): al crear,
  lo guardado; al editar o reflejar, lo que cambió; al anular, el cambio de estado.
- **Firmas del PDF**: de "Firmas pdf" (Administración > Recursos), documento "Pago recaudo
  a terceros" (llave `tesoreria.pago-terceros`), vigentes en la fecha del pago; si no hay,
  sale en blanco para firmar a mano.

## Datos antiguos

- `tesopagoterceros_det.movimiento` es el **id** de la retención o el código del ingreso.
- Hasta julio de 2026, un pago ajustado guardó en `valor` lo liquidado y no lo pagado: al
  leerlo se ajusta a miles.
- Antes de agosto de 2026 solo se guardaba el mes: se lee como el mes completo.
- Entre agosto y diciembre de 2026 no se guardó el número del cheque o de la
  transferencia: salen como "Banco, sin número", y al editarlos hay que escribirlo.
- En algunos de 2022 el detalle no suma lo pagado. Ver lo dice, y no se pueden reflejar.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Tesoreria/PagoTerceros/`: `PagoTerceros` (lo que envía el formulario), `PagoTercerosLiquidacion` (lo que se debe), `PagoTercerosAsiento` (el comprobante), `PagoTercerosRecorder` (guardar, editar, anular, reflejar), y el catálogo, la consulta, la búsqueda, el PDF y el Excel |
| Controladores | `app/Http/Controllers/Tesoreria/Pagos/PagoTerceros/PagoTercerosController.php`, `app/Http/Controllers/Contabilidad/Herramientas/Reflejar/ReflejarPagoTercerosController.php` |
| Rutas | `routes/tesoreria.php` y `routes/contabilidad.php` |
| Vistas | `Vistas/Tesoreria/Pagos/PagoTerceros/` (las dos pantallas) |
| Vue | `assets/js/Tesoreria/Pagos/pago_terceros.js` |
| Migración | `…000118_add_origen_tesopagoterceros_det` (`origen`, índices y llave de la firma) |
| Pruebas | `tests/Unit/Modules/Tesoreria/PagoTerceros/` |

| Ruta (`tesoreria/pagos/terceros/…`) | Qué hace |
|---|---|
| GET `crear`, `buscar`, `ver/{número}` | Las pantallas |
| POST `datos-iniciales`, `terceros` | Los catálogos |
| POST `liquidar` | Lo que se debe y el comprobante que quedaría; no guarda |
| POST `guardar`, `actualizar`, `anular` | Lo que dicen |
| POST `busqueda`, `excel` | Una página, y todas en Excel |
| POST `datos`, `pdf` | Uno guardado, y su PDF |

Reflejar tiene `busqueda`, `datos`, `pdf` y `reflejar`, bajo
`contabilidad/herramientas/pago-recaudo-terceros/`. Los permisos son los de la opción
`tesoreria/pagos/terceros/crear` (`opciones.legacy.141`; antes `…/buscar`, que se usa
mientras una base no haya sincronizado el menú) y, en Reflejar, los del menú de
reflejar documentos.

## Qué cambió frente a la pantalla anterior

- No se puede pagar de una cuenta bancaria sin saldo contable; antes no se revisaba.

**Seguridad**

- Todo el SQL usa sentencias preparadas; antes las fechas, los códigos y el destino iban
  dentro de la consulta.
- El navegador ya no envía valores ni cuentas: antes el servidor guardaba los que
  llegaran, y se podía registrar un pago por cualquier valor o cuenta.
- Guardar, editar, anular y reflejar piden cada uno su permiso; antes guardar solo pedía
  el de consultar. Los errores internos no se muestran.

**Lógica**

- No se paga dos veces el mismo documento.
- Un recibo anulado y vuelto a hacer ya no duplica el ingreso.
- Editar o reflejar no le suma otra vez el ajuste al valor.
- Un ingreso se descarga de la cuenta por pagar en que quedó. Antes tomaba la primera del
  concepto, que podía ser la del débito (una cuenta por cobrar).
- Se pide y se guarda el número del cheque o de la transferencia; editar guarda también
  el periodo.
- Si algo no tiene cuenta no se guarda y se dice qué; antes se omitía en silencio.
- Los ingresos se reparten al centavo y con todos sus conceptos.
- Un pago anulado ya no vuelve a quedar activo al guardarlo.
- "Municipal" ya no sale como "Otros", y quitar una retención no quita un ingreso con el
  mismo código.

**Páginas eliminadas**

- Las viejas de la raíz (`teso-pagoterceros.php`, `teso-editapagoterceros.php`,
  `teso-buscapagoterceros.php`, `teso-pagoterceros-buscar.php`, `cont-pagoterceros-reflejar.php`),
  sus PDF y Excel, y sus archivos de `tesoreria/ingresos/`. Los informes de comprobantes
  abren ahora el reflejar nuevo. Siguen los reportes `teso-pagotercerosdetalle*.php` y
  `teso-pagotercerosbancos*.php`.

## Cómo se verificó

Pruebas con una base temporal, y la liquidación nueva, sin escribir, sobre los pagos
reales de una entidad desde el 560 (2023 a 2026), concepto por concepto: 474 iguales y 20
distintos. Los revisados se explican por documentos registrados o anulados después del
pago, valores redondeados a pesos o conceptos excluidos a mano.

En los pagos desde el 600 (2024) la cuenta es la misma, salvo en los 680, 683, 687 y 688 (septiembre a
noviembre de 2026): descargaron cuentas por cobrar (130588003 y 131190001) en vez de las
cuentas por pagar. No se corrigen solos: "Volver a liquidar" y guardar les pone la
cuenta correcta si su periodo está abierto.
