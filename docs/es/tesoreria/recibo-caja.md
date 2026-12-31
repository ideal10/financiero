# Recibo de caja

Esta guía describe la pantalla **Tesorería › Recibo de caja**: qué hace,
dónde vive su código, cómo se comparó con las páginas legacy que reemplaza
(`teso-recibocaja.php`, `teso-buscarecibocaja.php` y
`teso-recibocajaver.php`, con su ventana de notas
`notaspararevelacioneditar.php`, y las de anular, `teso-anularecibocaja.php` y
`teso-anularrecibover.php`) y qué errores de lógica de esas páginas se
conservan a propósito.

La migración **no cambia lo que se guarda**, incluidos los errores de las
páginas legacy. Buscar y Ver se rehicieron el 2026-12-25 con las pantallas
nuevas de Tesorería, y desde entonces **se anula desde Ver**: la opción "Anular
Recibo de Caja" del menú ya no existe. Cada error conservado
que toca lo que se guarda tiene su propia prueba, para que corregirlo sea una
decisión explícita de tesorería y contabilidad.

## Qué hace

Un recibo de caja (`tesoreciboscaja`) recauda una liquidación de uno de tres
tipos y lo contabiliza en un comprobante tipo **5**:

| Recaudo | Liquidación | Ingresos |
|---|---|---|
| Predial (`1`) | `tesoliquidapredial` y sus años (`tesoliquidapredial_det`) | `tesoingresos_predial` 01/02 (urbano) o 03/04 (rural), vigencia actual o anterior |
| Industria y Comercio (`2`) | `tesoindustria`, una cuota | `tesoingresos_ica` del tipo de ingreso de la declaración |
| Otros Recaudos (`3`) | `tesorecaudos` y sus líneas (`tesorecaudos_det`) | `tesoingresos` |

Si el año tiene cobro por recibo (`dominios` `COBRO_RECIBOS`, tipo `S`), se
agrega como primera línea.

Tiene tres pantallas:

- **Crear** (`/tesoreria/recaudos/recibos-caja/crear`), en tres pasos:
  1. Qué se recauda: el tipo y el número de la liquidación, que se escribe o se
     escoge con **Buscar pendientes**. Muestra su valor, el contribuyente y, en
     industria y comercio, la cuota que se paga.
  2. Dónde y cuándo entró el dinero: se escoge caja o banco en dos
     tarjetas y debajo van la caja (propone la principal) o la cuenta bancaria,
     y la fecha: **Ayer** y **Hoy** a un clic, la fecha en palabras, si el
     periodo está abierto y desde cuándo se admite (la de la liquidación). Con una fecha de otro año aparece, bajo la fecha, la
     vigencia que hay que elegir. Aquí también se dice **cuánto pagó** (lo liquidado,
     mayor o menor valor) y, por banco, si entró en **varias cuentas** (ver
     [Mayor valor, menor valor y varias cuentas](#mayor-valor-menor-valor-y-varias-cuentas)).
  3. El concepto, que propone el de la liquidación, y la nota para revelaciones.

  A la derecha, el resumen dice el total, el recibo siguiente y lo que falta
  para guardar. Abajo se ven los ingresos, los rubros de la ejecución de
  ingresos y el comprobante que quedarían (ver "La vista previa"). Al guardar
  abre el recibo en Ver.
- **Buscar** (`/tesoreria/recaudos/recibos-caja/buscar`): la búsqueda estándar.
  Número exacto (busca solo ese recibo), número de la liquidación, texto
  (documento o nombre del contribuyente, concepto o código catastral), valor
  exacto, fechas, estado, tipo de recaudo y cuenta donde se recaudó. El texto y
  la liquidación buscan en todas las fechas. Abre con el mes actual, y al volver
  de Ver repite la búsqueda y resalta el recibo. Doble clic lo abre. Tiene Excel
  (todas las páginas) y CSV (la página en pantalla).
- **Ver** (`/tesoreria/recaudos/recibos-caja/ver/{número}`): la ficha con el
  número entre sus flechas, el estado, la fecha y el valor; los datos del recibo;
  la nota para revelaciones, que se puede cambiar; la ejecución presupuestal
  (`pptorecibocajappto`), con el rubro completo como en la ejecución de ingresos
  (cuenta, fuente, dependencia, vigencia del gasto y medio de pago, según
  `ccpet_parametros_rubro`); los ingresos; y la discriminación contable del
  comprobante tipo 5. La liquidación y cada ingreso abren su pantalla en otra
  pestaña. El **PDF** se describe [abajo](#el-pdf); firman los
  de "Firmas pdf" (Administración > Recursos), documento "Recibo de caja", vigentes en la fecha del
  recibo (antes, los de `firmaspdf_det` 15: hay que registrarlos de nuevo); si no hay,
  sale el espacio para firmar en blanco. Con el permiso de
  eliminar tiene **Anular**, y con el de editar se cambian el contribuyente, el
  concepto y la fecha. **Guardar**, en la barra, guarda de una vez todo lo que se haya cambiado;
  cada parte conserva su botón, su permiso y su registro en la auditoría, y si una se rechaza
  dice cuáles sí quedaron.

### Al guardar

Comunes a los tres tipos:

1. Revisa el periodo cerrado (`dominios` `PERMISO_MODIFICA_DOC`), que el
   número de la pantalla siga libre y que la fecha no sea anterior a la de la
   liquidación (el mismo día sí).
2. Si el concepto está vacío toma el de la liquidación. La cuenta débito es
   la de la caja elegida (`teso_cajas`, que debe seguir activa) o la del
   banco elegido. Esa cuenta queda en `tesoreciboscaja.cuentacaja`. Las cajas
   se configuran en **Parametrización › Parámetros Tesorería**
   ([parametros-tesoreria.md](parametros-tesoreria.md)).

**Predial:**

1. Bloquea la liquidación, la rechaza si ya tiene un recibo activo y la actualiza con lo
   que respondió AMS. Dos cajas a la vez no la recaudan dos veces.
2. Escribe el recibo: su número es el que le da la base. Pone la
   liquidación en `P` y marca pagados los años (`tesoprediosavaluos`).
3. Escribe el comprobante y la contabilidad y presupuesto de cada año, por
   concepto (predial, sobretasa ambiental y bomberil, intereses, descuentos,
   alumbrado, papelería), en `Modules\Tesoreria\ReciboCaja\ContabilizacionPredial`.
   El recibo guarda en `id_comp` el id de su comprobante. Antes de repartir en
   varias cuentas revisa que cada componente con valor tenga su asiento y que a la
   caja o al banco llegue el total de la liquidación; si no, no guarda y dice qué
   cuentas faltan.
4. En la misma transacción deja escrito el aviso para AMS y, ya guardado el recibo, lo
   envía. Si AMS no responde, el recibo queda y el aviso se reintenta. Ver
   [Predial y AMS](#predial-y-ams).

Antes de todo esto le pregunta la deuda a AMS, y sin su respuesta no recauda. El predial se
recauda en pesos enteros: un valor recibido con centavos se rechaza.

**Industria y Comercio:**

1. Escribe el recibo con el número `MAX(id_recibos) + 1`, el que mostraba
   la pantalla; el comprobante, el detalle y la nota toman ese mismo número.
2. Suma la cuota pagada a `tesoindustria.pagos` y la cierra (`P`) en la
   última.
3. Contabiliza anticipo, impuesto, sanciones, avisos y bomberil por cuota, el
   presupuesto y un ajuste de redondeo, en `ContabilizacionIndustriaComercio`.

**Otros Recaudos:**

0. Rechaza un ingreso mal parametrizado (ver el último punto de «Qué cambió»).
1. Rechaza el recaudo si ya tiene un recibo activo.
2. El número es `MAX(id_recibos) + 1`. Escribe el comprobante, la
   contabilidad y el presupuesto de cada línea por su porcentaje
   (`ContabilizacionOtrosRecaudos`), y después el recibo (movimiento `101`)
   con ese mismo número.
3. Pone el recaudo en `P`.

Al final escribe el detalle (`tesoreciboscaja_det`) y la nota.

Todo se guarda en una transacción. El comprobante tipo 5 se escribe con
`Modules\Contabilidad\Comprobante\ComprobanteStore` cuando ya están todas sus líneas: los
débitos y créditos del encabezado son la suma de sus líneas, y se rechaza
(sin guardar nada) un comprobante sin líneas (falta parametrización), uno
cuyas líneas no cuadran, o un número que ya tiene un comprobante tipo 5
activo.

Los permisos son los de la opción del menú Recibo de Caja: `r` para abrir,
buscar, ver, el Excel, el PDF y la nota, `w` para guardar, `u` para cambiar el
contribuyente, el concepto y la fecha, y `d` para anular.

### Mayor valor, menor valor y varias cuentas

Desde el 2026-12-30 (`PagoRecibo`), para los tres tipos de recaudo. Lo que hace cada
opción se define en **Parametrización › Parámetros Tesorería**
([parametros-tesoreria.md](parametros-tesoreria.md#mayor-y-menor-valor-pagado)); viene
vacío, y mientras lo esté el recibo no deja usarla y dice qué falta.

| Opción | Lo que se recibe | Contabilidad | Presupuesto |
|---|---|---|---|
| Lo liquidado | El total | Como siempre | Como siempre |
| Mayor valor, **ingreso** | Más que el total | Lo que sobra va a la cuenta crédito del concepto del ingreso configurado (no a la que marca como débito, la cuenta por cobrar: nadie la causó) | Lo que sobra suma en los rubros de ese ingreso, si los tiene |
| Mayor valor, **saldo a favor** | Más que el total | Lo que sobra va a la cuenta de saldos a favor: se le debe al contribuyente | Lo que sobra no pasa |
| Menor valor | Menos que el total, hasta el tope | Lo que falta se debita a la cuenta de ajuste | Los rubros bajan en proporción: solo pasa lo recibido |

- Con menor valor **la liquidación queda pagada**. Si falta más que el tope, no se guarda.
- **AMS recibe el pago de la factura completa**, y aparte lo que entró, la diferencia y el
  cobro por recibo: allá la factura también queda pagada.
- **Varias cuentas** (solo por banco): la primera es la del recibo y se lleva lo que no
  esté en las otras. Las cuentas no se repiten, todas llevan valor y suman lo recibido.
  Los débitos se reparten al centavo en el orden de las cuentas; una línea que no cabe
  se parte.
- `tesoreciboscaja.valor` es **lo que entró**. La diferencia queda en `ajuste_tipo`
  (`mayor` o `menor`), `ajuste_valor`, `ajuste_ingreso` y `ajuste_cuenta`, y el reparto en
  `tesoreciboscaja_cuentas`, que solo tiene los recibos de varias cuentas (migración
  `2026_12_30_000178`). El ingreso del mayor valor es una línea más de
  `tesoreciboscaja_det`; en predial va de primera, porque ese detalle repite la última.
- Ver y el PDF muestran las cuentas con su valor y la diferencia como una línea más. Buscar
  encuentra el recibo por cualquiera de sus cuentas.
- Anular lo deshace todo, como en cualquier recibo.
- A un recibo de varias cuentas no se le puede
  [cambiar el banco](cambio-banco.md), y uno con diferencia o varias cuentas no se puede
  [reflejar](../contabilidad/reflejar-recibo-caja.md): se anula y se hace otro.

**Cuidado.** Las páginas viejas que rehacen el presupuesto de los recibos
(`ccp-recibocaja-reflejarppto.php` y `presu-reflejarrecibosmasivo*.php`) no conocen la
diferencia: escriben los rubros de lo liquidado. No se deben usar en estos recibos.

### El contribuyente

Es el de la liquidación, pero el recibo puede ir a nombre de otro tercero activo:
se escoge en el paso 1 de Crear o se cambia después desde Ver. Queda en
`tesoreciboscaja.contribuyente` (migración `2026_12_25_000121`; vacío es el de la
liquidación, como en todos los anteriores) y en todas las líneas del comprobante
tipo 5. Lo usan Buscar, Ver, el Excel, el PDF, Anular, Cambio de banco y Reflejar
(`ContribuyenteRecibo`). Crear y Ver muestran también el de la liquidación cuando
es otro, y Buscar encuentra el recibo por cualquiera de los dos.

**La liquidación no cambia**, y el predio en AMS tampoco. Por eso los informes
legacy que toman el tercero de `tesorecaudos` siguen mostrando el de la
liquidación: `teso-pagotercerosdetalle_fechas.php` y `teso-pagotercerosdetalle_rete.php`. La
[declaración de retenciones](declaracion-retenciones.md) y los
[informes de Tesorería](informes-tesoreria.md) sí muestran el del recibo.

### Al cambiar el contribuyente o el concepto

Desde Ver, en los datos del recibo (`ReciboCajaDatos`). En una transacción cambian
el recibo y su comprobante tipo 5: el tercero de todas las líneas
(`ComprobanteStore::reassignThirdParty()`) y el concepto del encabezado. Los
valores, las cuentas, los rubros y la liquidación quedan igual. Solo se envía lo que
cambió.

No se puede si el recibo está anulado o reversado, si su fecha está en un periodo
cerrado para el usuario, si el comprobante está en una conciliación bancaria
cerrada, si el tercero no existe o está inactivo, o si el concepto queda vacío o pasa
de 500 caracteres. A diferencia de la fecha, sí se puede en los de un acuerdo de
pago.

`tesoreciboscaja.descripcion` guardaba 100 caracteres y cortaba los conceptos más
largos; la misma migración la pasa a 500. Los recibos que ya estaban cortados
muestran el concepto completo de su comprobante o su liquidación
(`ConceptoRecibo`).

### Al cambiar la fecha

Desde Ver, en los datos del recibo (`ReciboCajaFecha`), con **Ayer** y **Hoy** a un clic
y las fechas entre las que se admite. La fecha nueva:

- no puede ser anterior a la de la liquidación (`tesoliquidapredial`,
  `tesoindustria` o `tesorecaudos`);
- tiene que ser del mismo año: los rubros y el comprobante son de esa vigencia.
  Para pasarlo a otro año se anula y se hace otro;
- tiene que estar, como la que tenía, en un periodo abierto para el usuario.

No se cambia la de un recibo anulado o reversado, la de uno de un acuerdo de
pago (`tesoabono` o `tesoacuerdopredial`) ni la de uno cuyo comprobante está en
una conciliación bancaria cerrada.

En una transacción cambian el recibo, el encabezado de su comprobante tipo 5 y
la nota, si tenía la fecha del recibo. **Las cuentas del comprobante y los rubros
no se recalculan**: si el concepto contable tiene otra parametrización en la
fecha nueva, siguen las del día en que se hizo. AMS no guarda esta fecha.

### Una fecha anterior a la del último recibo

No se impide (a diferencia de los otros recaudos, aquí no se usa
`Modules\Tesoreria\OrdenCronologico`), pero se avisa y hay que marcar "He leído
el aviso y acepto" para guardar (`ReciboCajaAvisoFecha`):

- **al crear** se compara con el recibo activo de número más alto;
- **al cambiar la fecha**, con el recibo activo anterior a ese.

El servidor también lo exige: recibe en `acepta_aviso` el número del recibo del
aviso. Si entre tanto se guardó otro recibo y el aviso ya es otro, no guarda y lo
muestra de nuevo. Cambiar la fecha desmarca la casilla. La respuesta queda en la
auditoría, en "Aviso de la fecha", con el recibo y la fecha que se le mostraron;
el usuario y la hora son los del registro.

### Qué recaudó el recibo

`id_recaudo` es solo un número: una factura de predial, un abono de un acuerdo y un
recibo de pago de ICA pueden tener el mismo. Desde el 2026-12-31 el recibo dice qué
recaudó en `origen_tipo` y `origen_id` (`OrigenRecibo`, migración `2026_12_31_000185`):

| `origen_tipo` | Lo escribe | `origen_id` |
|---|---|---|
| `invoice`, `authorized_invoice` | la caja: factura o factura autorizada de predial | su número |
| `ica_liquidation`, `other_collection` | la caja: declaración de ICA, otro recaudo | su número |
| `electronic_payment` | AMS: pago electrónico de predial o de ICA | el id del pago |
| `agreement_payment` | AMS o la pantalla de abonos | el número del abono |
| `ica_slip` | AMS: recibo de pago de ICA | el id del recibo de pago |

A los recibos anteriores se les puso cuando un registro lo prueba
(`ams_registro_contable`, `tesoabono`). Los demás quedan vacíos y se deduce por el tipo
y el número, como siempre. Con origen ya no se busca el recibo en
`tesoacuerdopredial.recibo`, que hoy guarda el número de un estado de cuenta y podía
coincidir con el de un recibo cualquiera.

### Predial y AMS

La deuda es de AMS. `tesoliquidapredial` es solo una copia, que puede estar vieja, así que
desde el 2026-12-31 la caja **le pregunta a AMS** al abrir el documento, con **Volver a
consultar** y otra vez al guardar (`DeudaPredial`). Espera hasta 5 segundos.

| AMS dice | La caja |
|---|---|
| Por pagar | Escribe la respuesta sobre la copia (`CopiaLiquidacion`) y recauda ese valor |
| Pagado o anulado | No recauda, lo dice y corrige la copia |
| Sin contribuyente, o los valores no suman | No recauda y dice por qué |
| No existe | "El documento N no existe en AMS." |
| Nada, o un error | "AMS no responde. No se puede confirmar la deuda; intente de nuevo." |

La lista de pendientes sale de la copia y dice de cuándo es cada una. También trae las
facturas autorizadas. No hace falta que el documento esté en la copia para recaudarlo.

**Los avisos.** Cada recibo de predial, y cada anulación, le deja a AMS un aviso en
`ams_salidas`, en la misma transacción (`AvisoReciboCaja`). Se envía al terminar de guardar, y
el mensaje dice cómo quedó:

- **aviso a AMS enviado**;
- **aviso a AMS pendiente**: AMS no respondió. El recibo vale; se envía solo, cuando AMS lo
  pide cada minuto (`api/ams-outbox-flush.php`) o cuando se vuelve a consultar el documento;
- **AMS rechazó el aviso y hay que revisarlo**: por ejemplo, el ciudadano pagó en línea en
  esos segundos. El recibo queda guardado y alguien tiene que decidir cuál pago se anula.

Los avisos de un documento salen en orden. El de una anulación dice de qué recibo es: si llega
tarde, no deshace el recibo siguiente. Si se anula un recibo que nunca se alcanzó a avisar, no
se envía ninguno de los dos. Mientras falte un aviso, la copia no se corrige con la respuesta de
AMS, que todavía no sabe de ese recibo.

El detalle técnico está en [arquitectura](../arquitectura.md#lo-que-se-le-avisa-a-ams).

### Al anular

El botón sale solo si el recibo se puede anular; si no, la nota de Ver dice por
qué (`ReciboCajaAnnulment::refusal()`, que se revisa otra vez al anular). No se
puede si:

- ya está anulado o reversado;
- su fecha está en un periodo cerrado para el usuario (`PeriodoCerrado`);
- lo que recaudó se deshace en AMS (`OrigenRecibo::undoneInAms()`): un pago
  electrónico, un recibo de pago de industria y comercio de AMS o un abono a un
  acuerdo de pago, que se anula reversando el abono. Ver
  [Qué recaudó el recibo](#qué-recaudó-el-recibo).

En una transacción:

1. anula el comprobante tipo 5 con `ComprobanteStore`: estado `0` en el
   encabezado y las líneas, **conservando los valores**. Si no tiene comprobante
   activo, sigue sin él;
2. reabre lo que pagó: la copia de la factura de predial o la cuota del acuerdo gen-1
   (`ReciboPredialAnnulment::reopenLocally()`), la declaración de ICA
   (`tesoindustria.estado = 'S'`, y `pagos` baja una cuota) o el otro recaudo (`tesorecaudos.estado = 'S'`);
3. marca el recibo `N` y escribe la auditoría;
4. en predial, deja el aviso de la anulación para AMS y lo envía al terminar. Si AMS no
   responde, el recibo queda anulado y el aviso se reintenta
   ([Predial y AMS](#predial-y-ams)). Los acuerdos gen-1, ICA y otros recaudos no pasan
   por AMS.

AMS lee `tesoreciboscaja` en `api/cash-receipt.php` (paz y salvo, exige
`estado = 'S'`): anular cambia lo que ve.

**Quién puede anular.** En la opción eliminada bastaba el permiso de lectura. La
migración `2026_12_25_000113_move_anular_recibo_caja_to_ver` da `d` en Recibo de
Caja a quien podía abrirla, y se lo quita a quien lo tenía sin poder abrirla,
porque en esta pantalla no servía para nada
(`App\Navigation\RetiredOptions::moveActionToDelete()`). Quien solo tenía la
opción de anular recibe también `r`. De ahí en adelante se da o se quita con el
permiso de eliminar.

### La vista previa

Con cada cambio, Crear pide `previsualizar`: `ReciboCajaRecorder::preview()`
contabiliza con el mismo código con que guarda, pero reúne las líneas sin
escribir nada (`ReciboCajaQueries` con `isDraft`) y sin avisar a AMS. En predial, al
escoger el documento (`consultar`) primero trae la deuda de AMS; los demás cambios usan esa
copia. Dice de una vez por qué no se podría guardar: la liquidación ya tiene un
recibo activo, el ingreso está mal parametrizado, no hay cuentas contables para
la fecha, el comprobante no cuadra, la caja está inactiva o el periodo está
cerrado. Sin caja ni cuenta se ven los rubros, pero no el comprobante. Al
guardar todo se revisa otra vez.

### Auditoría

Guardar queda en **Administración › Reportes › Auditoría** con la función
"Recibo de caja", el número del recibo, el usuario, la IP y la hora. El
detalle trae fecha, vigencia, tipo, liquidación, forma de recaudo y cuenta,
contribuyente (y el de la liquidación, si es otro), concepto, valor y cada ingreso. Anular guarda esos mismos datos
del recibo, el cambio de estado y qué pasó con su comprobante; el contribuyente, el concepto,
la nota y la fecha, lo que tenían antes y después. Las páginas legacy no auditaban.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Tesoreria/ReciboCaja/`: `ReciboCaja` (lo que se guarda), `PagoRecibo` (mayor o menor valor y cuentas), `CuentaRecaudo`, `ReciboCajaRecorder` (guardar y vista previa), `ContabilizacionPredial`, `ContabilizacionIndustriaComercio`, `ContabilizacionOtrosRecaudos`, `ReciboCajaQueries` (consultas y estado compartido), `ContabilizacionContext`, `ReciboCajaCatalog` (consecutivo, liquidación, cuentas, cobro por recibo), `LiquidacionReciboCaja`, `DeudaPredial` (la deuda, preguntada a AMS), `OrigenRecibo` (qué recaudó), `ReciboGuardado`, `ReciboCajaLine`, `CobroRecibo`, `ReciboCajaRepository` (buscar y ver), `ReciboCajaSearch`, `ReciboCajaAnnulment` (anular), `ReciboCajaDatos` (cambiar contribuyente y concepto), `ContribuyenteRecibo`, `ConceptoRecibo`, `ReciboCajaPdf`, `ReciboCajaFecha`, `ReciboCajaAvisoFecha`, `ReciboCajaNota`, `ReciboCajaDetail`, `ReciboCajaSpreadsheet` (Excel), `ReciboCajaAudit`, `InvalidReciboCaja` |
| Puente con AMS | `modules/Tesoreria/PuenteAms/`: `DocumentoPredial` (el documento como lo manda AMS), `CopiaLiquidacion` (`tesoliquidapredial*`), `AvisoReciboCaja` (los avisos del recibo), `SalidasRepository` y `SalidasSender` (`ams_salidas`) |
| Controlador | `app/Http/Controllers/Tesoreria/Recaudos/ReciboCajaController.php` |
| Rutas | `routes/tesoreria.php`: `tesoreria/recaudos/recibos-caja/…` |
| Vistas | `Vistas/Tesoreria/Recaudos/ReciboCaja/` |
| Vue | `assets/js/Tesoreria/Recaudos/recibo_caja_crear.js` (Crear) y `recibo_caja.js` (Buscar y Ver) |
| Pruebas | `tests/Unit/Modules/Tesoreria/ReciboCaja/` |

## Endpoints

Todos son `POST` a `/tesoreria/recaudos/recibos-caja/<ruta>`:

| Ruta | Recibe | Responde |
|---|---|---|
| `datos-iniciales` | — | `consecutivo`, `cajas` (las activas, la principal primero), `cuentas` (las bancarias activas) |
| `liquidaciones` | `tipo`, `buscar`, `pagina` | las liquidaciones pendientes, `total` y `paginas` |
| `previsualizar` | lo mismo que `guardar`; puede faltar en dónde se recaudó; con `consultar=1` en predial trae antes la deuda de AMS | `liquidacion`, `letras`, `periodo_abierto`, `aviso_fecha` (`number` y `date`, o nulo), `presupuesto`, `comprobante` y `error` (por qué no se puede guardar) |
| `guardar` | `tipo`, `liquidacion`, `fecha`, `vigencia`, `numero`, `modo`, `cuenta` (banco), `cash_box` (id de la caja), `tercero` (el contribuyente, vacío si es el de la liquidación), `concepto`, `nota`, `acepta_aviso` | `consecutivo` y el mensaje, con lo que pasó con el aviso a AMS (`leer` si hay que leerlo); si falla, el mensaje y el siguiente número libre |
| `busqueda` | `numero`, `liquidacion`, `texto`, `valor`, `tipo`, `cuenta`, `estado`, `fecha_inicial`, `fecha_final`, `pagina`, `por_pagina` | `data`, `total`, `paginas` y `estados` (cuántos y cuánto suman) |
| `excel` | los mismos filtros | el `.xlsx` con todos los resultados |
| `datos` | `recibo` | `documento` (con `refusal`: por qué no se puede anular), `rechazo_datos` (por qué no se cambian el contribuyente ni el concepto), `fecha` (`refusal`, `min`, `max`, `last`), `letras`, `vecinos` |
| `anular` | `recibo` | el mensaje de éxito o el motivo del rechazo |
| `terceros` | `keyword`, `person` | los terceros activos |
| `cambiar-datos` | `recibo` y lo que cambia: `tercero`, `concepto` | el mensaje de éxito o el motivo del rechazo |
| `pdf` | `recibo` | el PDF |
| `fecha` | `recibo`, `fecha`, `acepta_aviso` | el mensaje de éxito o el motivo del rechazo |
| `nota` | `recibo`, `nota` | el mensaje |

## La ventana de cuentas bancarias

La misma en todas las pantallas nuevas que escogen una cuenta de la entidad
(`Vistas/Tesoreria/_documento/modal_cuentas.php`; su lógica, en
`assets/js/Tesoreria/cuentas_bancarias.js`): busca sin tildes por número, banco, nombre o cuenta
contable, se escoge con un clic y resalta la elegida. Desde el 2026-12-25 también la usan
Devolución de comisión, Egresos (con la columna Saldo), Notas bancarias, Recaudo de
bienes y servicios, los recaudos de ingresos internos y de transferencias, Egresos de nómina,
Retenciones de ICA y la Conciliación bancaria. Reemplazó a la plantilla `modalCuentasBancarias.php`,
que se eliminó.

Si el documento guarda la cuenta por su número, no deja escoger una que no lo tenga. Los
medios de pago (sin situación de fondos) y las cuentas de un tercero son otras ventanas.

Las páginas antiguas (caja menor, egresos multicuenta, pago de nómina, notas bancarias, recaudos y
acuerdos de Servicios públicos…) la abren en su recuadro con
`tesoreria/cuentas-bancarias/ventana` (`CuentasBancariasVentanaController`,
`Modules\Tesoreria\CuentaBancaria\VentanaCuentas`), que reemplazó a `cuentasbancarias-ventana01`,
`02`, `03`, `05.php` y `cuentasBancarias-ventana.php`. Cada página dice en la dirección qué campos
llena (`campos[banco]=account`). Se conserva lo que ofrecía cada una:

- Para cheque, solo las cuentas corrientes, y dice cuáles tienen chequera (antes salían resaltadas).
- En los egresos multicuenta, solo los bancos amarrados a las fuentes de la orden, si los hay.
- En caja menor, el saldo de la cuenta.
- En Servicios públicos, también las cuentas inactivas y las que no tienen cuenta contable.

Diferencias: exige haber iniciado sesión, y la búsqueda ya no va pegada en el SQL.

## El PDF

`ReciboCajaPdf`, rehecho el 2026-12-25 en el formato de documentos del sistema
(`App\Pdf\DocumentPdf`): de quién se recibió, el valor y en letras, el concepto, el
recaudo y la liquidación (en un acuerdo, con las cuotas pagadas), la forma de pago,
el detalle de los ingresos, las firmas y quién lo elaboró. Uno anulado o reversado lleva
marca de agua.

Sale con lo guardado: el navegador solo envía el número, y exige sesión y permiso de
lectura. El anterior, `teso-pdfrecaja01.php`, imprimía lo que recibía, sin revisar
permiso: cualquiera podía sacar un recibo con otro valor u otro nombre. Ya no lo
abre ninguna pantalla.

## El Excel

Antes era la página de resultados en pantalla con estilos básicos. Ahora:

- trae **todos** los recibos de la búsqueda, no solo la página visible;
- usa el Excel de listados común (`App\Spreadsheet\ListingSpreadsheet`),
  con el escudo, el nombre y NIT de la entidad, los filtros y la hora;
- fechas y valores son fechas y números de Excel (antes el formato de número
  caía en otra columna);
- tiene tipo, documento, contribuyente, dirección, concepto, valor,
  liquidación y estado (Activo, Anulado, Reversado);
- los anulados y reversados van en gris y fuera del total, con una nota de
  cuántos quedan fuera;
- el encabezado queda fijo y con filtros, y se imprime horizontal, a una
  página de ancho.

El CSV conserva las columnas y valores del `reporterecibos.csv` legacy: la
página en pantalla, el estado como letra y el valor sin formato.

## Cómo se comparó con las páginas legacy

Sobre copias locales de tres bases de tenants:

- **Guardar:** un script ejecutó el bloque de guardado de
  `teso-recibocaja.php` (extraído del archivo) y el código nuevo sobre el
  mismo estado, dentro de transacciones que se revierten, y comparó fila por
  fila recibo, detalle, comprobante (encabezado y líneas) y presupuesto. Con
  los 40 recibos más recientes de cada tipo en cada base: 359 de 360
  idénticos. El que difiere es un recibo de ICA a banco cuya cuenta ya no
  tiene número de cuenta bancaria, que la pantalla tampoco deja guardar.
- **Contra lo guardado:** se reconstruyeron 150 recibos de cada tipo y se
  compararon con lo que guardó la pantalla. En Otros Recaudos, 150 de 150.
  En Predial, 143 de 150: los 7 restantes los guardó una versión anterior de
  la pantalla (otro texto en la sobretasa bomberil, concepto sin `ord/tot`,
  sin la línea de presupuesto de impresión). En ICA, la parametrización de
  `tesoingresos_ica_det` cambió después de guardarlos, por eso la
  comparación útil es la anterior.
- **Buscar y Ver:** se revisaron recibos de los tres tipos, en caja y banco,
  y con acuerdo de pago.

## Enlaces viejos

Las páginas legacy y las rutas `tesoreria/recaudos/anular-recibos-caja/…` se
borraron: git es su registro. Recibo de Caja, en el menú, abre Crear.

## Errores de lógica conservados

Estos errores venían de las páginas legacy y **siguen igual**. Se listan para
que tesorería y contabilidad decidan cuáles corregir.

### Al guardar (todos)

1. **Corregido:** todo se guarda en una transacción, con el aviso para AMS en
   Predial, así que ya no quedan recibos a medias, ni pagos en AMS sin recibo,
   ni recibos que AMS no conoce.
2. **La cuenta contable es la de la última parametrización anterior a la
   fecha del recibo**, sin contar la del mismo día, y un concepto sin
   parametrización usa la fecha del concepto anterior.
3. ~~La cuenta de caja puede quedar vacía~~: corregido con las cajas (ver
   "Qué cambió").
4. **La nota se guarda con valor vacío** y la hora sin ceros (`9:5`).

### Predial

5. **El detalle repite la línea del año actual:** se agrega otra vez al
   final, con el ingreso del último año.
6. **Corregido:** el recibo de predial queda ligado a su comprobante
   (`id_comp`), no al último id insertado.
7. **Los ingresos (vigencia actual o anterior) se eligen por la vigencia de
   la pantalla**, no por la fecha del recibo.
8. Varias descripciones del comprobante tienen errores de texto
   ("Reconocimiento deIntereses", "Sobtretasa", "impresion" e "Impresion").
   **Corregido:** en los años que no son el de la pantalla, el descuento por
   pronto pago se restaba dos veces (`predial` ya viene neto): al banco y al
   presupuesto llegaba menos de lo recaudado. Pasaba al recaudar en enero una
   factura del año anterior con descuento. Reflejar ya lo hacía bien.

### Industria y Comercio

9. **Se puede guardar otra vez para la misma declaración:** la validación de
   duplicado siempre pasa. **Corregido en parte:** un número de recibo que
   ya tiene comprobante tipo 5 activo se rechaza.
10. **Corregido:** el comprobante, el detalle y la nota usaban el número de
    la pantalla (`MAX + 1`) y la fila del recibo el que le daba la base
    (`AUTO_INCREMENT`). Cuando el contador iba adelante, el recibo quedaba
    partido en dos números (en cubarral, la fila en 49265 y su comprobante y
    detalle en 48325) y Ver no lo encontraba. Ahora la fila se guarda con
    `MAX + 1`. Lo mismo en Otros Recaudos (n.º 18).
11. **El `id_comp` del comprobante se escribe en todos los recibos de la
    declaración**, no solo en el nuevo.
12. **Las descripciones del comprobante no llevan el año.**
13. **Los descuentos de la declaración no se aplican:** sus marcas siempre
    quedan vacías.
14. **El anticipo no se divide por cuotas**, el resto sí.
15. **Las sanciones negativas se contabilizan** (la condición es
    `|| valor > 0` y deja pasar cualquier valor).
16. **El ajuste de redondeo es acumulado** y va contra la cuenta del banco;
    en caja queda sin cuenta.
17. **La línea de cobro por recibo vuelve a contabilizar toda la
    declaración.**

### Otros Recaudos

18. **El número es `MAX + 1` leído antes de escribir el recibo.**
    **Corregido:** la fila tomaba el `AUTO_INCREMENT` y podía quedar con
    otro número que su comprobante y su detalle (en cubarral, la fila en
    49267 y el resto en 49266); ahora se guarda con ese `MAX + 1`. Si dos
    usuarios guardan a la vez, el segundo choca con la clave y no se guarda
    nada.
19. **La sección presupuestal se arrastra:** una línea sin sección toma la de
    la línea anterior.
20. **El tipo de tercero del ingreso se busca comparando el código como
    número** (`'07'` encuentra `7`).

### Crear

21. **Corregido en parte:** cambiar de liquidación cambia el concepto que se
    había propuesto. Si el usuario escribió otro, se conserva.
22. **La opción de acuerdo de pago y la cuenta puente no se pueden usar:**
    el tipo "Por acuerdo" nunca se activa en Crear.

### Buscar

23 a 27. **Corregidos** al rehacer Buscar: el tipo y una sola fecha filtran, el
    número es exacto, y los recibos viejos en estado `P` salen como Activos.
    Se siguen excluyendo los documentos de reversión (movimiento `301`).

### Ver

28. **Los ingresos y el cobro por recibo se recalculan con la vigencia del
    usuario**, no con la del recibo: un recibo de otro año puede mostrar
    otros códigos.
29. **Con acuerdo de pago** (solo en los recibos sin origen): el acuerdo se
    encuentra por el número de recibo en cualquier acuerdo; el nombre del contribuyente queda vacío; las
    líneas son las del acuerdo con el número de la liquidación del recibo.
30. **Editar la nota la guarda con fecha `0000-00-00`** y con el valor del
    recibo.
31. **Corregido:** la fecha, el estado y la cuenta son siempre los del recibo.
    La legacy los buscaba por la liquidación o el acuerdo: uno de un acuerdo
    podía salir sin fecha y ACTIVO estando anulado, y uno cuya liquidación ya
    no existe, ANULADO.

### Al anular

32. **No se tocan las filas de presupuesto** (`pptorecibocajappto`). La
    ejecución de ingresos no cuenta las de un recibo anulado
    (`EjecucionIngresosQuery`).
33. **ICA reabre todas las filas de la declaración**, también la de su
    reversión (movimiento `401`). **Corregido:** la cuota no se devolvía a
    `tesoindustria.pagos`, y el recibo siguiente cobraba la que seguía.
34. Las líneas del recibo (`tesoreciboscaja_det`) no cambian.

## Qué cambió respecto a las páginas legacy

No cambia lo que se guarda. Cambia:

- **Seguridad:** todo el SQL usa sentencias preparadas.
- **Errores de SQL:** antes se ignoraban y la pantalla seguía; ahora un
  fallo detiene el guardado con un mensaje.
- **Liquidación activa:** solo se guarda con una liquidación encontrada y
  activa. Antes se podía guardar un recibo sin líneas.
- **Número ocupado:** si otro usuario tomó el número de la pantalla, avisa y
  muestra el siguiente. Antes el botón no hacía nada hasta recargar.
- **Permisos:** se revisan `r` y `w` de la opción del menú en cada endpoint.
- **El Excel:** ver arriba.
- **Ver ya no escribe** `reporterecibos.csv` en el almacenamiento cada vez
  que se abre un recibo (nadie lo leía desde Ver). El CSV de Buscar se
  descarga directamente.
- **La cuenta bancaria en Ver es de solo lectura.** Antes era un selector
  que recargaba la página sin guardar nada.
- **Crear lista las liquidaciones pendientes del tipo de recaudo** (estado
  `S`, el mismo criterio con el que acepta una), con búsqueda y paginación.
  Antes había que conocer el número.
- **Buscar abre con los recibos del mes actual hasta hoy.** Antes abría
  con las fechas vacías y había que dar Buscar.
- **Las flechas de Ver saltan los números sin recibo.** Antes iban al
  número ±1 y, en un hueco de la numeración, mostraban la pantalla vacía.
- **Un recibo que no existe** muestra "El recibo N no existe."
- **Agenda no aparece**, como en las demás pantallas nuevas.
- **Varias cajas:** el recibo en efectivo elige una caja activa de
  `teso_cajas` y debita su cuenta. Antes usaba siempre
  `tesoparametros.cuentacaja`, que podía estar vacía. Ver muestra la caja y
  la auditoría la registra en "Recaudado en".
- **Aviso de cambios sin guardar.** En Crear, una etiqueta a la derecha de
  la nota de ayuda dice "En creación" y se vuelve ámbar ("cambios sin
  guardar") en cuanto se elige o escribe algo que se perdería (recaudo,
  liquidación, modo, cuenta, concepto o nota; la fecha que viene puesta no
  cuenta). Mientras tanto, el navegador pide
  confirmar antes de salir de la página. El legacy no avisaba.
- **El contribuyente y el concepto se cambian**, y Ver los toma del recibo
  (2026-12-25). La legacy mostraba en predial e industria y comercio el concepto de
  la liquidación, aunque se hubiera guardado otro.
- **Buscar y Ver, rehechas el 2026-12-25.** Buscar suma los filtros y los
  totales por estado; Ver muestra a la vez lo que estaba en pestañas y agrega la
  discriminación contable. La nota se edita en la página, no en una ventana.
- **La fecha no puede ser anterior a la de la liquidación**, y se cambia desde Ver
  (2026-12-25). La legacy no comparaba las fechas ni dejaba cambiarla: quedan
  unos pocos recibos viejos con fecha anterior, que no se tocan.
- **Se anula desde Ver.** La pantalla Anular recibo de caja se eliminó, con su
  Excel: el de Buscar trae lo mismo. Antes también se podían anular los
  documentos de reversión.
- **Crear, rehecha el 2026-12-24** con los paneles de las pantallas nuevas. Lo
  que se guarda no cambió. Cambia: la vista previa; un número que no existe o
  ya se recaudó lo dice (antes solo se vaciaba el formulario); la nota va en el
  formulario y no en una ventana; y con fecha de otro año la vigencia se elige
  en un botón, en vez de la pregunta que se podía cancelar.
- **Un ingreso mal parametrizado se rechaza** (otros recaudos): antes de
  guardar se revisa cada ingreso de la liquidación contra `tesoingresos` /
  `tesoingresos_det` ([reglas](ingresos-otros-tributos.md#alertas-de-mala-parametrización)):
  sin líneas, porcentajes que no suman 100, concepto sin cuenta con
  `debito = 'S'` en la fecha (`'N'` para el cobro por recibo) o línea
  presupuestal sin cuenta, con cuenta no seleccionada, sin clasificadora donde
  la cuenta tiene clasificador o sin fuente (ni en la línea ni en
  `tesoingresos_fuentes`). La legacy guardaba el recibo sin ese asiento o sin
  esa fila de presupuesto sin avisar. Al comparar el recibo con la fecha se
  acepta la parametrización del concepto vigente **en** la fecha (`<=`), un
  poco más laxo que el `<` estricto con que se contabiliza; en ese caso el
  recibo se guarda como siempre
  (`test_an_income_whose_percentages_do_not_add_up_to_100_is_refused_and_nothing_is_saved`,
  `test_an_income_whose_concept_has_no_debit_account_is_refused_instead_of_leaving_the_entry_out`,
  `test_an_income_with_a_budget_account_that_is_not_selected_or_has_no_source_is_refused`).
