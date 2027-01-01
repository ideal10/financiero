# Impuesto predial en financiero

Esta guía recorre cada ruta de código de financiero que toca el impuesto
predial: qué la ejecuta, qué lee y escribe, cómo habla con AMS y en qué punto
está del retiro de los datos prediales propios de financiero. La versión en
inglés es [../property-tax.md](../property-tax.md).

## Quién es dueño de qué

AMS es la autoridad del impuesto predial: predios, propietarios, avalúos,
liquidaciones (assessments), facturas, estados de cuenta, acuerdos de pago y sus
abonos, prescripciones, exoneraciones y exenciones, tasas y descuentos, y
cobro. financiero conserva la contabilidad: comprobantes (`comprobante_cab` /
`comprobante_det`), el presupuesto (`ppto*`), los recibos de caja
(`tesoreciboscaja*`) y el plan que los alimenta (`conceptoscontables_det`,
`tesoingresos_predial*`, los parámetros generales de `tesoparametros`). AMS le
envía a financiero los valores a contabilizar; financiero nunca calcula el
predial por su cuenta.

financiero aún guarda dos copias antiguas del dominio, ambas en retiro:

- **Tablas gen-1** (`tesoliquidapredial*`, `tesopredios*`, `tesoprediosavaluos*`,
  `tesoacuerdopredial*`, `tesoabono*`, `tesoprescripciones*`, `tesoexoneracion*`,
  `tesoexentos*`, `tesoautorizapredial*`, `tesopreliquidacion*`,
  `tesocobropredial*`, `tesotasainteres`, `tesodescuentoincentivo`,
  `tesotarifaspredial`, `teso_clasificapredios`, `estratos`, `rangoavaluos`).
  AMS copia cada factura en `tesoliquidapredial*` (el espejo), y la caja
  escribe encima lo que responde AMS antes de recaudar.
- **Tablas de AMS v0.1** (`predios`, `predio_*`, `factura_predials`, …),
  congeladas desde la migración DFU. Algunas pantallas aún leen de ellas el
  nombre del propietario.

El plan de retiro importa lo que le falta a AMS, reconecta las pantallas vivas
para que lean de AMS y luego archiva y elimina ambas copias. Las pantallas que
duplican páginas de AMS ya no guardan (ver
[Pantallas retiradas y bloqueadas](#pantallas-retiradas-y-bloqueadas)).

## Dónde vive el código

Las capas, el estilo de código y las reglas de nombres están en
[arquitectura.md](arquitectura.md), [guia-codigo-nuevo.md](guia-codigo-nuevo.md) y
[nombres-e-idioma.md](nombres-e-idioma.md). El código del impuesto predial es hoy
`Modules\Tesoreria\ImpuestoPredial\` (transitorio: pasa a
`Modules\Tesoreria\ImpuestoPredial\` cuando se retoque a fondo), con las pantallas
aún en las páginas `teso-*.php` de la raíz y las carpetas por pantalla bajo
`tesoreria/`.

## Código autocargado

### `modules/Tesoreria/ImpuestoPredial/Contabilizacion/ContabilizacionReciboCaja`

Arma y escribe el recibo de caja predial (comprobante tipo 5). Lo usan los
endpoints de pago electrónico y de pago de acuerdos, y el servicio de abonos de
la caja.

- `summarizeAssessments()` valida las liquidaciones que envía AMS (vea
  [El dinero](arquitectura.md#el-dinero)) y las convierte en **valores por
  vigencia**, en centavos: `fiscal_year`, `property` (predial), `property_incentive_discount`
  (descuento por pronto pago), `property_interest`, `environmental` (sobretasa
  ambiental), `environmental_interest`, `environmental_charged`,
  `fire_department` (sobretasa bomberil), `fire_department_interest`,
  `street_lighting` (alumbrado público), `administrative_charge` (cobro de
  papelería), `total` (cada interés neto de su descuento).
- `assignAdministrativeCharge()` pone el cobro de papelería en la última
  vigencia.
- `incomeCode()` elige el código de ingreso: `01`/`02` urbano vigencia
  actual/anterior, `03`/`04` rural (código catastral que empieza por `00`).
- `incomeConcepts()` lee los conceptos del código en `tesoingresos_predial_det`
  en su vigencia más reciente; `conceptAccounts()` lee las cuentas de un
  concepto en `conceptoscontables_det` (módulo 4, tipo PR) en su
  parametrización más reciente.
- `fiscalYearEntries()` aplica las reglas por concepto (las de AMS v0.1, que son
  las de la caja): predial 20–23, sobretasa ambiental 24–25 (las cuentas de
  pasivo, clase 2, se cancelan directo contra la cuenta débito), sobretasa
  bomberil 26–27, intereses 28–30, descuento por pronto pago 31, alumbrado 34,
  cobro de papelería 35. La entidad que lo cobra necesita el concepto 35 en sus
  códigos de ingreso, con cuentas: sin él el pago no se contabiliza.
- `propertyTaxBudget()` da la línea presupuestal del predial: el predial neto,
  menos la sobretasa ambiental en las vigencias en que AMS la cobró, como en
  v0.1.
- `buildEntries()` / `buildEntriesWith()` devuelven `lines` (cuenta,
  descripción, débito, crédito), `budget` (cuenta, valor, vigencia, código de
  ingreso, fuente) y `receipt_details` (código de ingreso, valor); no escriben
  nada. `assertCovered()` rechaza un valor que no generó líneas,
  `assertBalanced()` un asiento que no cuadra y `assertCollected()` uno que no
  debita el total del recibo a la cuenta débito.
- `recordReceipt()` escribe `tesoreciboscaja`, `comprobante_cab`/`_det` tipo 5,
  `pptorecibocajappto` y `tesoreciboscaja_det` dentro de la transacción del
  llamador.

### `modules/Tesoreria/ImpuestoPredial/Contabilizacion/ContabilizacionLiquidacion`

Contabiliza los saldos que AMS extingue sin pago: prescripción (tipo 18),
exoneración (32) y exento (33). Cada tipo tiene sus propios conceptos, por valor
de AMS: prescripción `01`–`03`, exoneración `04`–`06`, exento `07`–`09` para
`property`, `fire_department` y `environmental`. Intereses y alumbrado no se
contabilizan, pero hacen parte del valor (`amount`), que debe ser la suma de los
detalles. `book()` valida la solicitud y contabiliza una sola vez por
documento y ciclo de AMS (`RegistroContable`); `reverse()` anula el comprobante
(estado 0). Los dos devuelven la respuesta y son idempotentes. El
código catastral llega como `cadastral_code`; el antiguo `codigo_catastro` se
acepta hasta el corte.

### `modules/Tesoreria/ImpuestoPredial/Acuerdos/AbonoAcuerdoService`

Registra y reversa un abono a un acuerdo de pago en la caja. AMS registra
primero el pago (`AMS\PropertyTax::recordAgreementPayment()`), repartido entre
las cuotas en orden; su consecutivo numera `tesoabono.id_abono` y el comprobante
tipo 34 (el dinero entra a la cuenta de recaudo contra
`tesoparametros.cuentapuente`). Las vigencias que el pago salda reciben un
recibo tipo 5 que se cancela contra la cuenta puente. Las escrituras locales
corren en una transacción; si fallan, se reversa el pago en AMS. La reversión
(movimiento 401, comprobante 2034) refleja las líneas del recibo y reversa el
pago en AMS de último, así que si AMS se niega no cambia nada.
`amsPaymentOf()` encuentra el pago de AMS detrás de abonos antiguos.

Ninguna pantalla la usa mientras los acuerdos se lleven en financiero (ver
"Acuerdos y abonos"); `api/agreement-payment-voucher*.php` siguen numerando sus
comprobantes con sus tipos 34 / 2034.

### `modules/Tesoreria/ImpuestoPredial/Acuerdos/AcuerdoPredialRecorder`

Crea un acuerdo a partir de un estado de cuenta de AMS, para
`tesoreria/predial_acuerdos/crear`. La pantalla envía el estado de cuenta, las
vigencias y las cuotas; el predio, su propietario y todos los valores se leen otra
vez de AMS al guardar. Cada vigencia vale los pesos enteros en que AMS reparte el
estado de cuenta (`year_amounts`, `VigenciaAcuerdo`), los mismos que le da a la
factura que la salda, sin el cobro administrativo. Antes del 2026-12-31 la pantalla
guardaba los centavos de la liquidación, y cada lector los cortaba por su cuenta.
Las cuotas van en pesos enteros y suman el total.

`EstadosCuentaAms` lee los estados de cuenta. Si AMS no responde, o es de antes de
los pesos enteros, lo dice: la lista vacía es solo la que AMS dice que está vacía.
Los acuerdos ya firmados conservan sus valores.

### `modules/Tesoreria/ImpuestoPredial/Acuerdos/AbonoPredialRecorder`

Guarda y reversa los abonos de la caja a un acuerdo de financiero
(`tesoacuerdopredial`), para `tesoreria/predial_abonos/crear`. La pantalla envía
el acuerdo, el valor, dónde se recaudó, el concepto, la fecha y su llave; lo demás
se lee aquí. `AcuerdoPredial` dice cuánto se debe y qué vigencias salda el abono:
desde la más antigua, cada una completa, con lo que sobró de los abonos anteriores.

AMS es dueño de la deuda predial, así que las vigencias que un abono deja
totalmente pagas se vuelven una factura autorizada de AMS del estado de cuenta del
que se hizo el acuerdo (`tesoacuerdopredial.recibo` guarda su consecutivo), que
paga el recibo del abono (`FacturaVigenciasSaldadas`). Su consecutivo es el
`cierre` del abono y el `id_recaudo` del recibo, y **sus valores son los que se
contabilizan**. Al guardar:

1. Se revisan el periodo cerrado, el acuerdo, las cuentas y el valor, y se buscan
   las vigencias en el estado de cuenta. Todavía no se ha escrito nada.
2. **Primero se deja en `ams_salidas` la anulación de la factura**, con la llave de
   la pantalla (`fin:desk:{uuid}:annul`, grupo `desk:{uuid}`), para dentro de diez
   minutos.
3. Se le pide la factura a AMS con `fin:desk:{uuid}:invoice` y `purpose:
   agreement_payment`. Con la misma llave, AMS devuelve la misma factura.
4. Una sola transacción toma el número del abono (el bloqueo del tipo 34, ver
   `NumeracionAbonos`), cierra la anulación, vuelve a leer el acuerdo con su
   bloqueo y escribe el abono, el recibo, los dos comprobantes, las vigencias
   saldadas, la copia, el aviso del recibo para AMS y la auditoría.

Si el paso 4 no llega a ocurrir, por lo que sea, la anulación sale sola; si falla,
sale enseguida. Si AMS nunca recibió la solicitud, guarda la anulación como marca y
rechaza la solicitud cuando llegue. Una anulación que ya salió no se cierra: el
abono se rechaza y la pantalla recibe otra llave. Si AMS no responde la llave se
conserva, y guardar otra vez continúa el mismo intento. Guardar un abono que ya
quedó guardado (`tesoabono.clave`) devuelve ese mismo. Si con esa llave se guarda
otro (otro acuerdo, valor, fecha o cuenta), se rechaza, se dice cuál quedó guardado y
la pantalla recibe otra llave.

El estado de cuenta tiene que ser del mismo predio del acuerdo, porque `recibo` se
corrige a mano y versiones antiguas guardaban otros números, y la factura tiene que
ser de las vigencias que se marcan como pagas.

`reverse()` solo admite el último abono vigente del acuerdo, porque cada uno salda
vigencias con lo que sobró de los anteriores: se revisa antes de preguntarle a AMS y
otra vez con el tipo bloqueado, y la pantalla dice cuál va primero. Comprueba que el `cierre` sea el documento de AMS del mismo predio y
vigencias, y deshace todo aquí en una transacción. Deja la reversión del recibo y,
después, la anulación de la factura por su número, así que también sirve para los
abonos anteriores a las llaves. Los comprobantes se conservan y reciben su
contrario: 2034 con el número de la reversión y 2005 con el del recibo. También se
conservan las líneas de presupuesto del recibo anulado, que los informes no cuentan.

Qué cambió el 2026-12-31, cuando reemplazó el código de la pantalla:

- el recibo de las vigencias se contabiliza como en `api/agreement-payment-voucher.php`
  y en la caja (`ContabilizacionReciboCaja`): los intereses netos de su descuento y
  con el alumbrado público. La pantalla llevaba los intereses completos y dejaba por
  fuera el alumbrado;
- el recibo se recauda de la cuenta puente, donde el abono dejó el dinero. La
  pantalla debitaba la cuenta que cada concepto tenía para eso;
- un concepto sin cuentas se rechaza. La pantalla omitía la línea;
- un acuerdo antiguo puede tener unos pesos menos que AMS, de cuando se firmaba sin
  los centavos: el recibo y `tesoabono_det` llevan lo que dice AMS, y nada impide el
  abono;
- un recibo que AMS nunca registró (v0.1) ya no impide la reversión. Su aviso termina
  en «nada que reversar», y si AMS todavía tiene la factura pagada, la anulación queda
  para revisar.

### `modules/Tesoreria/ImpuestoPredial/ReciboPredialAnnulment`

Reabre lo que pagó un recibo predial anulado: `reopenLocally()` abre la factura
en el espejo (`tesoliquidapredial.estado` 'S', `tesoprediosavaluos.pago` 'N'), la
anula si eso fue lo último que dijo AMS de ella (`ams_estado`), o devuelve una cuota de un acuerdo gen-1. A AMS le avisa `AvisoReciboCaja`, abajo.

### `modules/Tesoreria/PuenteAms`: el documento, su copia y sus avisos

- `DocumentoPredial` es una factura o factura autorizada como la manda AMS, en
  centavos, desde el mensaje de la copia o desde `GET documents/{c}`. La
  respuesta tiene que venir en pesos enteros y sumar.
- `CopiaLiquidacion` es lo único que escribe la copia (`tesoliquidapredial*`,
  `tesoprediosavaluos.pago`), para los endpoints de AMS y para la caja. La
  migración 187 le agrega el tipo, el id y la revisión del documento en AMS, y
  `ams_synced_at`, la antigüedad que muestra la caja.
- `CopiaEnviada` es el mensaje de la copia con su `revision` (contenido y estado
  juntos): gana la revisión más nueva. Una anterior, o la misma con otro
  contenido, responde `superseded` con la que se tiene, y AMS sigue desde ahí (es
  lo que pasa cuando AMS restaura un respaldo; migración 189, `ams_huella`). El
  mismo mensaje otra vez no cambia nada. Otro `document_id` para el número es
  `data.document_number_taken`. Una copia en `P` sigue así mientras la bandeja de
  salida tenga un recibo del documento: AMS todavía no lo tiene. El estado que dio
  AMS se guarda de todos modos (migración 190, `ams_estado`), por si ese recibo se
  anula. Una factura
  pagada o anulada de antes de los pesos enteros puede traer una diferencia en el
  total de su última vigencia.
- `AvisoReciboCaja` deja en la bandeja de salida el recibo y su anulación
  ([arquitectura.md](arquitectura.md#lo-que-se-le-avisa-a-ams)).
- `Modules\Tesoreria\ReciboCaja\DeudaPredial` le pregunta a AMS cuánto se debe
  cuando la caja abre un documento y cuando guarda el recibo. Sin respuesta no
  hay recibo.

### `modules/Tesoreria/ImpuestoPredial/RetiredScreen` y `modules/Tesoreria/ParametrosContables`

`RetiredScreen::blockPage()` / `blockJson()` detienen la rama de guardado de una
pantalla gen-1 e indican la página de AMS a usar (410 en AJAX).
`ParametrosContables::load()` lee de `tesoparametros` la cuenta puente, la cuenta
de caja y el parámetro de sobretasa ambiental.

### `app/Http/JsonResponse`

`send()` termina un endpoint con un estado y un cuerpo JSON.

### Endpoints que llama AMS (`api/`)

Todos exigen el token de entrada y responden en el sobre del puente
(`App\Http\AmsEndpoint`, ver [arquitectura.md](arquitectura.md#endpoints-json-para-ams-api)).

**Fechas.** El comprobante y su recibo llevan el día del pago (`paid_on`) o del
documento (`date`), no el día en que se contabilizan, y los códigos de ingreso de
vigencia actual y anterior son los de esa fecha. Solo un AMS anterior al contrato
del puente (sin la cabecera `X-Bridge-Contract`) envía pagos electrónicos sin
`paid_on`: esos llevan la fecha de hoy y no revisan el periodo cerrado
(`FechaPago`). Quién debe tener abierto el periodo está en
[comprobantes.md](contabilidad/comprobantes.md).

| Endpoint | Quién llama en AMS | Qué hace | Escribe |
|---|---|---|---|
| `electronic-payment-voucher.php` | `PostElectronicPaymentVoucher` | Contabiliza un pago eCollect/Wompi como recibo tipo 5; idempotente por `electronic_payment_id` y `booking_cycle` (ver abajo) | tablas de recibo, `ams_electronic_payment_vouchers` |
| `ica-electronic-payment-voucher.php` | `FinancieroIcaLiquidation` | Contabiliza el pago electrónico de una cuota de ICA como recibo tipo 5 y avanza la liquidación (`tesoindustria.pagos`, `P` en la última); idempotente por el pago, `id_industria`, `installment` y `booking_cycle` | tablas de recibo, `tesoindustria`, `ams_ica_payment_vouchers` |
| `electronic-payment-voucher-reversal.php` | la reversión de un pago electrónico | Deshace cualquiera de los dos: anula el comprobante y el recibo, conserva su presupuesto y devuelve la cuota de ICA; `user_document` opcional | las de ambos |
| `agreement-payment-voucher.php` | `PostAgreementPaymentVoucher` | Tipo 34 a la cuenta puente más un recibo tipo 5 para las vigencias saldadas (ninguno si no tenían nada por pagar); idempotente por `payment_consecutive` y `booking_cycle` | comprobantes, tablas de recibo, `ams_agreement_payment_vouchers` |
| `agreement-payment-voucher-reversal.php` | el mismo | Anula el tipo 34 que tomó y sus recibos | las mismas |
| `forgiveness-vouchers.php` / `-voucher-reversal.php` | `PostSettlementVoucher` | Comprobante tipo 18 / anulación | comprobantes, `ams_settlement_vouchers` |
| `exemption-vouchers.php` / `-voucher-reversal.php` | `PostSettlementVoucher` | Comprobante tipo 32/33 / anulación | los mismos |
| `bridge-records.php` | la comparación diaria | Lista por páginas las copias, el registro y los recibos de caja, ver `RegistrosPuente` en [arquitectura.md](arquitectura.md#lo-que-ams-lee) | — |
| `property-tax-liquidations.php` | el mensaje de la copia de la factura | **Espejo**: escribe la factura y su estado en `tesoliquidapredial` / `_det` / `_desc`, o anula la que AMS eliminó; por `revision`, ver `CopiaEnviada` arriba (se elimina en el corte) | espejo gen-1, `tesoprediosavaluos.pago` |
| `property-tax-liquidation-state.php` | un AMS que no envía `revision` | Fija el estado del espejo (S abierta, P pagada, N anulada) y `tesoprediosavaluos.pago` | espejo gen-1 |
| `treasury-parameters.php` | nadie (retirado) | Textos de artículos del estatuto, tesorero, firmante del paz y salvo; AMS ahora los guarda en sus parámetros de documentos | — |
| `barcode-configuration.php` | nadie (retirado) | Prefijo y código de barras (`codigosbarras` tipo 01); AMS ahora los guarda en sus parámetros de documentos | — |
| `cash-receipt.php` | `ClearanceCertificateController` | Lee un recibo de caja | — |
| `treasury-bank-accounts.php` | `AgreementPaymentController` | Cuentas bancarias activas | — |
| `ams-outbox-flush.php` | AMS, cada minuto | Envía a AMS los avisos que le faltan; responde `sent`, `failed`, `pending`, `oldest_at` | `ams_salidas` |
| `health.php` | verificación del puente en AMS | Contrato, capacidades, cuentas faltantes, periodo abierto, avisos en espera | — |

La solicitud del espejo nombra los valores de cada vigencia como los tipos de
detalle de AMS (`property`, `fire_department`, `environmental` y sus intereses);
las claves antiguas `predial`/`bomberil`/`ambiental` se aceptan hasta el corte.

Los endpoints que contabilizan admiten simulación, salvo
`ica-electronic-payment-voucher.php`, que revisa y mueve la cuota en un solo
paso. Todos escriben `ams_registro_contable` además de las tablas de arriba.

**Ciclos.** AMS puede reversar un documento y volver a contabilizarlo. Numera
cada vuelta desde 0 en `booking_cycle` (0 si no llega; la reversión de un pago
electrónico lo exige) y `RegistroContable` guarda una fila por ciclo (ver
[arquitectura.md](arquitectura.md#lo-contabilizado-para-ams)):

- contabilizar un documento vigente responde `already_processed` y, si el ciclo
  es mayor, el registro toma ese ciclo;
- reversado un ciclo, solo uno mayor vuelve a contabilizar; ese mismo o uno menor
  responde 409 `data.booking_reversed` (con `already_reversed`), así un reenvío
  tardío nunca contabiliza;
- reversar el ciclo N deshace lo vigente de ese ciclo o de uno menor, nunca de
  uno mayor. Responde `reversed`, `already_reversed` o `nothing_to_reverse`, o
  422 con el motivo si se rechaza;
- AMS reversa el pago electrónico, no cada cuota de ICA que pagó: se deshacen
  juntas, y la que llegue después se rechaza.

El comprobante tipo 34 de un abono lleva el número del abono mientras esté libre,
y si no el siguiente libre, tomado con bloqueo (`Acuerdos\NumeracionAbonos`): ese
número es de un abono registrado en caja (`tesoabono`), o de este mismo abono, que
ya se contabilizó y se reversó. Los informes contables unen cabeceras y líneas por
número, así que un número que alguna vez tuvo comprobante no se vuelve a dar, y el
comprobante anulado conserva sus líneas. El número que tomó se responde en
`tipo_comp` y `numerotipo` y queda en la `referencia` del registro (sin él, es el
del abono), y la descripción del comprobante empieza por el abono de AMS: «Abono
AMS n.° 31: …». La caja toma su siguiente número después de las dos series. Un 2034
con el número de un abono de AMS no es su reversión
(`ComprobanteReader::stands()`).

**El presupuesto se conserva.** Anular un recibo, aquí o en caja, nunca borra ni
pone en cero sus filas de `pptorecibocajappto`: marca el recibo `N`, y todos los
informes de ejecución de ingresos dejan por fuera las filas de un recibo en `N` o
`R`. Una consulta que sume esa tabla debe unirla con `tesoreciboscaja` y hacer lo
mismo.

**Anulado antes por un funcionario.** Una reversión cuyo recibo o comprobante ya
anuló un funcionario se acepta y solo cierra el registro. La cuota de ICA no se
devuelve dos veces: `PagoElectronicoReversal` mira el conteo y los recibos activos
de la liquidación.

`tesoindustria.pagos` solo cuenta las cuotas, así que una cuota de ICA se
devuelve únicamente mientras sea la última pagada. Si hay cuotas posteriores
pagadas, la reversión responde 422 hasta que se reversen, de la última hacia
atrás.

### El cliente de AMS (`ams/`)

`ams/PropertyTax.php` llama las rutas `financiero/property-tax` de AMS, bajo
`/office/api/financiero` (`AMS_API_PATH` en `ams/Helpers.php`):

| Método | Ruta de AMS | Quién lo llama |
|---|---|---|
| `searchProperties`, `getPropertyOwners` | `GET properties`, `…/owners` | búsqueda y PDF del histórico predial (`teso-historicoBuscar.php`, `teso-historicoPredialPdf.php`) |
| `lookupProperty`, `getAssessments` | `GET properties/lookup`, `…/{id}/assessments` | pantalla de edición de acuerdos (retirada; su listado aún carga) |
| `bulkAssessments` | `GET properties/bulk-assessments` | `teso-causacionpredial.php`, `teso-reconocimientoPredial.php` |
| `getUnconvertedAccountStatements` | `GET account-statements?unconverted` | `EstadosCuentaAms`: pantalla de creación de acuerdos |
| `softDeleteInvoice` | `DELETE invoices/{c}` | `teso-buscapredial.php` (bloqueada) |
| `getAccountStatement` | `GET account-statements/{c}` | `EstadosCuentaAms`: pantalla de creación de acuerdos y vigencias que salda un abono |
| `recordAgreementPayment`, `reverseAgreementPayment` | `POST` / `DELETE agreement-payments` | `AbonoAcuerdoService` |
| `generateExogenaReport` | `GET exogena-1476` | `teso-exogena1476.php`, `teso-exogena1476excel.php` |
| `getEnvironmentalRate` | `GET concepts/environmental` | `teso-reconocimientoPredial.php` |
| `getDocument`, `lookupDocuments`, `listDocuments` | `GET documents/{c}`, `POST documents/lookup`, `GET documents` | la caja lee el primero con `AMS\BridgeClient`; las páginas de reflejar y los reportes pasan a usarlos (fase 5) |
| `lookupAgreementPayments`, `listAgreementPayments` | `POST agreement-payments/lookup`, `GET agreement-payments` | nadie aún; ver recibo, reflejar abonos, cierre diario |
| `getPropertyDebt`, `listPropertyDebts` | `GET property-debt`, `GET property-debts` | nadie aún; estado de cuenta, cartera, reportes de cobro |
| `searchPropertyDirectory`, `lookupProperties`, `getPropertyHistory` | `GET property-directory`, `POST property-directory/lookup`, `GET property-directory/history` | nadie aún; selectores, listados de predios, citaciones, histórico |
| `listSettlements` | `GET settlements` | nadie aún; reporte de prescripciones |

`getAssessment`, `createAgreement`, `getAgreement`, `annulAgreement`,
`createAuthorizedInvoice`, `recordPaymentReceipt`, `reversePaymentReceipt`,
`reverseInvoicePayment` y `reverseInvoicePaymentIfRecorded` ya no tienen quién los
llame en financiero. Los recibos, sus reversiones y la anulación de una
factura van por la bandeja de salida, y la factura autorizada se pide con
`AMS\BridgeClient` (`FacturaVigenciasSaldadas`).

Las páginas de Office de AMS se alojan en financiero como módulos, no página
por página: el enlace "Predial" del menú abre `/ams-treasury`, que incrusta el
módulo de tesorería de AMS y refleja su dirección, título y navegación (ver
`docs/es/modulos-ams.md`). `teso-reporteacuerdosdepago` es la única página
incrustada antigua que queda en predial. Los parámetros, estatutos y las
páginas incrustadas retiradas (`teso-ams-*`, `teso-paz-y-salvo`,
`teso-predial-autorizado`, `teso-gestionclasificacionpredial`) se alcanzan
desde ese módulo.

## Flujos heredados

### Caja

- **Recibo de caja** (`tesoreria/recaudos/recibos-caja/crear`, que reemplazó a
  `teso-recibocaja.php`; ver [recibo-caja.md](tesoreria/recibo-caja.md#predial-y-ams)):
  le pregunta la deuda a AMS (`DeudaPredial`) y la escribe en el espejo. Al
  guardar pregunta otra vez, bloquea el espejo, revisa que no exista otro recibo,
  inserta `tesoreciboscaja`, marca pagado el espejo, fija
  `tesoprediosavaluos.pago`, contabiliza el tipo 5 y el presupuesto con
  `tesoingresos_predial_det` y `conceptoscontables_det`, y deja el aviso para
  AMS, que se envía después del commit.
- **Ver / imprimir** (`tesoreria/recaudos/recibos-caja/ver`, `ReciboCajaPdf`): leen el
  recibo, el espejo y las tablas de acuerdos gen-1.
- **Anular** (desde Ver, en `tesoreria/recaudos/recibos-caja`,
  `Modules\Tesoreria\ReciboCaja\ReciboCajaAnnulment`, que reemplazó a
  `teso-anularecibocaja.php`; ver [recibo-caja.md](tesoreria/recibo-caja.md#al-anular)),
  **Buscar** (`teso-buscarecibocaja.php`) y **búsqueda para reflejar**
  (`cont-buscarecibocaja-reflejar.php`): anulan el comprobante y
  el recibo, cuyas líneas de presupuesto se conservan, reabren el espejo
  (`ReciboPredialAnnulment`) y dejan el aviso para AMS. Anular rechaza lo que se
  deshace en AMS (`OrigenRecibo::undoneInAms()`): pagos electrónicos, recibos de
  pago de ICA y abonos a acuerdos.
- **Cierre diario** (`tesoreria/recaudos/cierre-caja`,
  `Modules\Tesoreria\CierreCaja`; ver [cierre-caja.md](tesoreria/cierre-caja.md)): lee
  recibos, el detalle por vigencia del espejo y `tesoabono`; escribe
  `tesocierrecaja`. Reemplazó a `teso-cierrecaja.php` y `teso-cierrecajaver.php`,
  eliminadas el 2026-12-26.
- **Cambio de banco** (`tesoreria/cambio-banco/*`; `teso-modificabancos.php`
  y `tesoreria/modificarbanco_*` se eliminaron el 2026-12-20).
- **Archivo plano del banco** (`teso-planos.php`, eliminado el 2026-12-20, y
  `teso-planosmasivo.php`): retirados. Pagaban facturas sin AMS y la versión masiva no compila en PHP 7.4.

Las pantallas de caja que leen el espejo se reconectan para leer de AMS antes
de eliminar el espejo.

### Causación y reconocimiento

- **Reconocimiento de Liquidaciones** (menú `tesoreria/predial/reconocimiento`,
  `routes/tesoreria.php` → `Modelos/Tesoreria/Predial/ReconocimientoLiquidacionModel.php`):
  lee las filas pagadas del espejo y contabiliza comprobantes tipo 1.
- **Reconocimiento predial** (`tesoreria/reconocimiento_predial/…`) y
  **causación** (`teso-causacionpredial.php`): leen `bulkAssessments` de AMS (y
  la tarifa ambiental) y contabilizan el tipo 1.

### Páginas de reflejar

`cont-recibocaja-reflejar.php`, `ccp-recibocaja-reflejarppto.php` y
`presu-reflejarrecibosmasivo.php` reconstruyen comprobantes y presupuesto de los
recibos a partir del espejo, `tesopredios` y las tablas de acuerdos gen-1;
`cont-abono-reflejar.php` refleja abonos; `cont-prescripcion-reflejar.php`,
`cont-exoneracion-reflejar.php`, `cont-exentos-reflejar.php` y las páginas
`teso-busca*-reflejar.php` reflejan prescripciones, exoneraciones y exentos
gen-1. Las copias `presu-*` que usan las funciones `mysql_*` eliminadas están
retiradas.

### Acuerdos y abonos

Los acuerdos de pago se llevan en financiero hasta que los endpoints de acuerdos
de AMS lleguen a producción. `tesoreria/predial_acuerdos/crear` crea un acuerdo
a partir de un estado de cuenta de AMS del día: guarda el consecutivo del estado
de cuenta en `tesoacuerdopredial.recibo` y el propietario principal más reciente
del predio, ambos leídos de AMS. `tesoreria/predial_abonos/crear` registra y
reversa los abonos con `AbonoPredialRecorder` (arriba): `tesoabono*`, el recibo tipo
1, los comprobantes 34 / 2034 y 5 / 2005, y una factura de AMS por las vigencias que
saldan. `tesoreria/predial_abonos/buscar` y `editar` listan y muestran
los abonos; los nombres de propietarios y los avalúos vienen del directorio de
predios de AMS.

### Liquidaciones, maestro de predios y tarifas

Liquidación (`teso-predial.php`, `teso-predial_manual.php`, `teso-buscapredial.php`),
liquidación autorizada (`teso-autorizapredial.php`), preliquidación
(`teso-preliquidacionmax.php`), los editores de predios y avalúos
(`teso-predialcrear.php`, `teso-predialactualizar.php`, `teso-importapredial.php`,
`teso-actualizaravaluos.php`, `teso-estratificacion.php`) y los editores de
tasas y descuentos (`teso-tasasinteres`, `teso-descincentivos`,
`teso-tarifaspredial`, `teso-clasificapredios*` y sus páginas de edición) están
bloqueados. Las pantallas de solo lectura de esta área (`teso-predialver`,
`teso-predialhistorico`, `teso-estadocuenta*`, `teso-historicoPredial`, los
selectores `catastral-ventana*`, `ws/detalle_predial*`) aún leen tablas gen-1 o
de AMS y se reconectan antes de eliminar las tablas. Los editores del plan de
ingresos se quedan en financiero porque configuran la contabilidad: pasaron a
`tesoreria/ingresos/predial/` (buscar, crear, editar;
[ingresos-predial.md](tesoreria/ingresos-predial.md)). Sus líneas
(`tesoingresos_predial_det`, última `vigencia`) son con las que se
contabilizan los recibos de predial que llegan de AMS.

### Prescripciones, exoneraciones y exentos

`teso-prescripciones.php`, `teso-buscaprescripciones.php`,
`teso-exoneracionpredios.php` y `teso-buscaexoneraciones.php` están bloqueadas;
las prescripciones y exenciones de AMS contabilizan los comprobantes 18, 32 y 33
por los endpoints de arriba. El informe [Prescripciones](tesoreria/informes-tesoreria.md)
aún lee `tesoprescripciones*`.

### Cobro y reportes

Los reportes de citación, mandamiento de pago y cobro persuasivo y sus PDF
(`teso-buscareportecitacion`, `teso-buscareportemandamiento`,
`teso-reportecobropredial_masivo`, `pdfcitacion*`, `pdfcobropredial_masivo*`,
`pdfpersuasivo`), y los reportes de cartera y predial
(`teso-reportecarterapredial`, `teso-reportepredial*`, `teso-reportepredios`
y [Predial recaudado](tesoreria/informes-tesoreria.md)) leen tablas gen-1 y se reconectan a lecturas
de AMS. `teso-reportecobropredial.php` está bloqueado (escribía
`tesocobropredial`). La exógena 1476 (`teso-exogena1476*.php`) ya lee de AMS.

### Otros módulos

- `Modelos/Contabilidad/Herramientas/EstadoComprobantes/ReportePredialReciboCajaModel.php`
  (estado de comprobantes) cruza el espejo con los recibos.
- `Modelos/Presupuesto/Reportes/Detalle/AuxiliarIngresosModel.php`,
  `presupuesto_ccpet/auxiliar_cuenta_ingresos/ccp-auxiliarIngresos.php` y
  `ccp-informescgr.php` leen el contribuyente del espejo o de `tesopredios`.
- Servicios públicos: `serv-estratificacion.php` lee y actualiza `tesopredios`,
  `serv-buscarfacturas.php` lo lee.
- `funciones.inc` conserva helpers gen-1 (`generaReporteSinPagos`,
  `anularprediales`, `obtenerNombreZona`, `buscarCodigoCatastralAbono`) que usan
  los reportes antiguos.

### Parámetros en `tesoparametros`

La tabla se queda: casi todos los módulos de financiero la leen (cuentas de
caja, puente, traslados y caja menor, parámetros de pago, tesorero, parámetros
de ICA). Sus columnas prediales no necesitan copia en AMS: `interespredial`
(modo de interés), `age_prespred` (años de prescripción) y `cobro_bomberil`
(tarifa bomberil) los manejan en AMS los estatutos, las tarifas de sus
conceptos y la regla del art. 817, y solo las pantallas gen-1 los leen.
`cobro_ambiental` todavía lo lee la caja heredada (`teso-recibocaja.php`); los
recibos del puente y de los abonos presupuestan el predial con la regla de AMS
(la sobretasa ambiental se excluye en las vigencias en que AMS la cobró).

AMS guarda su propia copia de los parámetros que imprimen sus documentos, en
sus parámetros de documentos prediales: el tesorero (`nombreteso`), los
artículos del estatuto (`configbasica.art_predial` / `art_notificacion`), el
firmante del paz y salvo (`firmaspdf_det` idfirmas 8) y el prefijo y código de
barras (`codigosbarras` tipo 01). `treasury:import-document-settings` los copia
una vez.

## Pantallas retiradas y bloqueadas

- Las pantallas **bloqueadas** abren, pero se detienen en su rama de guardado o
  anulación con `RetiredScreen` e indican la página de AMS a usar. Su archivo
  empieza con un docblock `RETIRED`.
- Los archivos **retirados** son código muerto (copias sin enlace, archivos que
  usan las funciones `mysql_*` eliminadas, páginas de nómina con código predial
  pegado). Conservan un docblock `RETIRED` con el motivo. Las páginas raíz sin
  enlace (`teso-bancopredial`, `teso-buscarecibocajabanco`, `teso-planos`,
  `teso-predial_autoriza`, `teso-recibocajabancover`) se eliminaron el
  2026-12-20; el historial de git las conserva.

## Pruebas

`tests/Unit` contiene las pruebas PHPUnit del código autocargado. Necesitan PHP
8.3+ por PHPUnit, y los casos con base de datos necesitan un servidor
MariaDB/MySQL donde el usuario pueda crear bases, indicado por
`PROPERTY_TAX_TEST_DB_HOST`, `_PORT`, `_USER` y `_PASSWORD` (si no, se omiten).
El código además debe pasar `php -l` en PHP 7.4. `composer.json` fija la
plataforma en PHP 7.4.33, así que el lock solo contiene paquetes que producción
puede instalar; PHPUnit y Pint no son dependencias de Composer y se ejecutan
desde una instalación global en PHP 8.

## Anexo: inventario de archivos

Todo archivo fuera de `vendor/` que ejecuta SQL sobre una tabla predial, llama a
AMS por predial o incrusta una página predial de AMS, según un escaneo del
código. Estado: **activo** se llega desde una opción activa del menú;
**bloqueado** no puede escribir; **retirado** código muerto con docblock;
**endpoint** lo llama AMS; **cliente** código del cliente de AMS; **sin menú
activo** solo abre por URL, desde una opción inactiva o como helper;
**movido** ahora vive en `app/`.

### Código autocargado

| Archivo | Estado | Tablas | Escribe |
|---|---|---|---|
| `app/Http/JsonResponse.php` | autocargado | — | — |
| `modules/Tesoreria/ImpuestoPredial/Contabilizacion/ContabilizacionReciboCaja.php` | autocargado | `conceptoscontables_det`, `tesoingresos_predial`, `tesoingresos_predial_det` | `comprobante_cab`, `comprobante_det`, `pptorecibocajappto`, `tesoreciboscaja`, `tesoreciboscaja_det` |
| `modules/Tesoreria/ImpuestoPredial/Contabilizacion/ContabilizacionLiquidacion.php` | autocargado | `conceptoscontables_det`, `configbasica` | `comprobante_cab`, `comprobante_det` |
| `modules/Tesoreria/ImpuestoPredial/Acuerdos/AbonoAcuerdoService.php` | autocargado | `tesoabono`, `tesoabono_det`, `tesoacuerdopredial`, `tesoacuerdopredial_det`, `tesoparametros`, `tesoreciboscaja` | `tesoabono`, `tesoabono_det`, `tesoacuerdopredial_det`, `tesoreciboscaja`, `tesoreciboscaja_det`, `comprobante_cab`, `comprobante_det`, `pptorecibocajappto` |
| `modules/Tesoreria/ImpuestoPredial/Acuerdos/AcuerdoPredialRecorder.php` | autocargado | `tesoacuerdopredial` | `tesoacuerdopredial`, `tesoacuerdopredial_det`, `tesoacuerdopredial_pagos` |
| `modules/Tesoreria/ImpuestoPredial/Acuerdos/AbonoPredialRecorder.php` | autocargado | `tesoabono`, `tesoabono_det`, `tesoacuerdopredial`, `tesoacuerdopredial_det`, `tesobancosctas`, `tesoparametros`, `tesoreciboscaja` | `tesoabono`, `tesoabono_det`, `tesoacuerdopredial_det`, `tesoprediosavaluos`, `tesoliquidapredial`, `tesoreciboscaja`, `tesoreciboscaja_det`, `comprobante_cab`, `comprobante_det`, `pptorecibocajappto`, `ams_salidas` |
| `modules/Tesoreria/ImpuestoPredial/Acuerdos/FacturaVigenciasSaldadas.php` | autocargado | — | `ams_salidas` |
| `modules/Tesoreria/ImpuestoPredial/ReciboPredialAnnulment.php` | autocargado | `tesoacuerdopredial`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesoprediosavaluos` | `tesoacuerdopredial`, `tesoliquidapredial`, `tesoprediosavaluos` |
| `modules/Tesoreria/ImpuestoPredial/RetiredScreen.php` | autocargado | — | — |
| `modules/Tesoreria/PuenteAms/CopiaLiquidacion.php` | autocargado | `tesoliquidapredial`, `tesoliquidapredial_det`, `tesoliquidapredial_desc`, `tesoprediosavaluos`, `tesoreciboscaja` | las mismas menos `tesoreciboscaja` |
| `modules/Tesoreria/PuenteAms/CopiaEnviada.php` | autocargado | (`CopiaLiquidacion`), `ams_salidas` | (`CopiaLiquidacion`) |
| `modules/Tesoreria/PuenteAms/SalidasRepository.php` | autocargado | `ams_salidas` | la misma |
| `modules/Tesoreria/PuenteAms/RegistrosPuente.php` | autocargado | `tesoliquidapredial`, `tesoreciboscaja`, `ams_registro_contable`, `comprobante_cab`, `comprobante_det`, `ams_salidas` | — |
| `modules/Tesoreria/PuenteAms/RegistroContable.php`, `RegistroAnterior.php` | autocargado | `ams_registro_contable`, `ams_electronic_payment_vouchers`, `ams_ica_payment_vouchers`, `ams_agreement_payment_vouchers`, `ams_settlement_vouchers`, `ams_ica_tax_postings` | las mismas |
| `modules/Tesoreria/PagoElectronico/PagoElectronicoReversal.php` | autocargado | `tesoindustria` | `tesoindustria`, `comprobante_cab`, `comprobante_det`, `pptorecibocajappto`, `tesoreciboscaja`, `tesoreciboscaja_det` |
| `modules/Tesoreria/ParametrosContables.php` | autocargado | `tesoparametros` | — |

### Endpoints que llama AMS

| Archivo | Estado | Tablas | Escribe |
|---|---|---|---|
| `api/agreement-payment-voucher-reversal.php` | endpoint | (`RegistroContable`) | `comprobante_cab`, `comprobante_det`, `pptorecibocajappto`, `tesoreciboscaja`, `tesoreciboscaja_det` |
| `api/agreement-payment-voucher.php` | endpoint | (`RegistroContable`) | `comprobante_cab`, `comprobante_det` |
| `api/ams-outbox-flush.php` | endpoint | (`SalidasRepository`) | (`SalidasRepository`) |
| `api/barcode-configuration.php` | retirado | — | — |
| `api/bridge-records.php` | endpoint | (`RegistrosPuente`) | — |
| `api/cash-receipt.php` | endpoint | — | — |
| `api/electronic-payment-voucher.php` | endpoint | (`RegistroContable`) | (`ContabilizacionReciboCaja`) |
| `api/electronic-payment-voucher-reversal.php` | endpoint | (`RegistroContable`), `tesoindustria` | `tesoindustria`, `comprobante_cab`, `comprobante_det`, `pptorecibocajappto`, `tesoreciboscaja`, `tesoreciboscaja_det` |
| `api/exemption-voucher-reversal.php` | endpoint | — | — |
| `api/exemption-vouchers.php` | endpoint | — | — |
| `api/forgiveness-voucher-reversal.php` | endpoint | — | — |
| `api/forgiveness-vouchers.php` | endpoint | — | — |
| `api/health.php` | endpoint | — | — |
| `api/property-tax-liquidation-state.php` | endpoint | `tesoliquidapredial`, `tesoliquidapredial_desc`, `tesoliquidapredial_det`, `tesoprediosavaluos` | `tesoliquidapredial`, `tesoliquidapredial_desc`, `tesoliquidapredial_det`, `tesoprediosavaluos` |
| `api/property-tax-liquidations.php` | endpoint | (`CopiaEnviada`, `CopiaLiquidacion`) | `tesoliquidapredial`, `tesoliquidapredial_desc`, `tesoliquidapredial_det`, `tesoprediosavaluos` |
| `api/treasury-bank-accounts.php` | endpoint | — | — |
| `api/treasury-parameters.php` | retirado | — | — |

### Cliente de AMS

| Archivo | Estado | Tablas | Escribe |
|---|---|---|---|
| `ams/ApiException.php` | cliente | — | — |
| `ams/Auth.php` | cliente | — | — |
| `ams/Client.php` | cliente | — | — |
| `ams/Embed.php` | cliente | — | — |
| `ams/Helpers.php` | cliente | — | — |
| `ams/PropertyTax.php` | cliente | — | — |

### Páginas incrustadas de AMS

| Archivo | Estado | Tablas | Escribe |
|---|---|---|---|
| `teso-ams-pdf_factura_masivas.php` | sin menú activo | `predio_informacions`, `predio_propietarios` | — |
| `teso-reporteacuerdosdepago.php` | activo | — | — |

### Caja

| Archivo | Estado | Tablas | Escribe |
|---|---|---|---|
| `Modelos/Contabilidad/Herramientas/EstadoComprobantes/ReportePredialReciboCajaModel.php` | sin menú activo | `tesoliquidapredial` | — |
| `teso-anularecibocaja.php` (ahora en Ver, `Modules\Tesoreria\ReciboCaja`) | activo | `tesoacuerdopredial`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesoprediosavaluos` | `comprobante_cab`, `comprobante_det`, `tesoacuerdopredial`, `tesoliquidapredial`, `tesoprediosavaluos`, `tesoreciboscaja` |
| `teso-anularrecibover.php` (ahora en Ver, `Modules\Tesoreria\ReciboCaja`) | activo | `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios` | — |
| `teso-bancopredial.php` | eliminado | `bancopredial` | `bancopredial` |
| `teso-buscarecibocaja-rg.php` | retirado | `tesoliquidapredial` | `comprobante_cab`, `comprobante_det`, `pptorecibocajappto`, `tesoliquidapredial`, `tesoreciboscaja` |
| `teso-buscarecibocaja.php` | activo | `tesoliquidapredial`, `tesoliquidapredial_det`, `tesoprediosavaluos` | `comprobante_cab`, `comprobante_det`, `pptorecibocajappto`, `tesoliquidapredial`, `tesoprediosavaluos`, `tesoreciboscaja` |
| `teso-buscarecibocajabanco.php` | eliminado | `tesoliquidapredial`, `tesoliquidapredial_det`, `tesoprediosavaluos` | `comprobante_cab`, `comprobante_det`, `pptorecibocajappto`, `tesoliquidapredial`, `tesoprediosavaluos`, `tesoreciboscaja` |
| `teso-buscarecibocajaexcel.php` | sin menú activo | `tesoliquidapredial` | — |
| `teso-buscarecibocajaexcel1.php` | activo | `tesoliquidapredial_det` | — |
| `teso-cierrecaja.php` | eliminado | `tesoabono`, `tesoliquidapredial_det` | — |
| `teso-cierrecajaver.php` | eliminado | `tesoabono`, `tesoliquidapredial_det`, `tesoreciboscaja` | — |
| `teso-modificabancos.php` | retirado | `tesoliquidapredial` | — |
| `teso-planos.php` | eliminado | `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios`, `tesoprediosavaluos` | `tesoliquidapredial`, `tesoprediosavaluos`, `tesoreciboscaja`, `tesoreciboscaja_det` |
| `teso-planosmasivo.php` | retirado | `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios`, `tesoprediosavaluos` | `comprobante_cab`, `comprobante_det`, `pptorecibocajappto`, `tesoliquidapredial`, `tesoprediosavaluos`, `tesoreciboscaja`, `tesoreciboscaja_det` |
| `teso-recibocaja-regrabarppto.php` | retirado | `tesoliquidapredial`, `tesoliquidapredial_det`, `tesoprediosavaluos` | `comprobante_det`, `pptorecibocajappto`, `tesoliquidapredial`, `tesoprediosavaluos`, `tesoreciboscaja` |
| `teso-recibocaja.php` | activo | `predio_propietarios`, `predios`, `tesoabono`, `tesoliquidapredial` | `comprobante_det`, `pptorecibocajappto`, `tesoreciboscaja`, `tesoreciboscaja_det` |
| `teso-recibocajabancover.php` | eliminado | `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios`, `tesoprediosavaluos` | `comprobante_cab`, `comprobante_det`, `pptorecibocajappto`, `tesoliquidapredial`, `tesoprediosavaluos`, `tesoreciboscaja`, `tesoreciboscaja_det` |
| `teso-recibocajault.php` | retirado | `tesoliquidapredial`, `tesoliquidapredial_det`, `tesoprediosavaluos` | `comprobante_cab`, `comprobante_det`, `pptorecibocajappto`, `tesoliquidapredial`, `tesoprediosavaluos`, `tesoreciboscaja`, `tesoreciboscaja_det` |
| `teso-recibocajaver.php` | activo | `predio_propietarios`, `predios`, `tesoacuerdopredial_det`, `tesoingresos_predial`, `tesoliquidapredial`, `tesoliquidapredial_det` | `tesoreciboscaja` |
| `teso-recibocajaverestahoy2109.php` | sin menú activo | `tesoliquidapredial_det` | `comprobante_cab` |
| `teso-recibocajaverll.php` | sin menú activo | `tesoliquidapredial_det` | — |
| `teso-recibocajavermu1.php` | sin menú activo | `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios` | — |
| `teso-recibocajaverult.php` | sin menú activo | `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios` | — |
| `tesoreria/modificarbanco_ingresos/buscar/teso-ingresosBuscar.php` | eliminado | `tesoliquidapredial` | — |
| `tesoreria/modificarbanco_ingresos/editar/teso-ingresosEditar.php` | eliminado | `tesoliquidapredial` | `comprobante_det` |
| `tesoreria/modificarbanco_recibocaja/buscar/teso-reciboCajaBuscar.php` | eliminado | `tesoliquidapredial` | — |
| `tesoreria/modificarbanco_recibocaja/editar/teso-reciboCajaEditar.php` | eliminado | `tesoingresos_predial`, `tesoliquidapredial` | `comprobante_det`, `tesoreciboscaja` |

### Contabilidad, causación y reflejar

| Archivo | Estado | Tablas | Escribe |
|---|---|---|---|
| `Modelos/Tesoreria/Predial/ContabilidadPredialSaldada.php` | movido | `ams_settlement_vouchers` | `ams_settlement_vouchers`, `comprobante_cab`, `comprobante_det` |
| `Modelos/Tesoreria/Predial/ContabilidadPredialShared.php` | movido | `tesoingresos_predial`, `tesoingresos_predial_det` | `comprobante_cab`, `comprobante_det`, `pptorecibocajappto`, `tesoreciboscaja`, `tesoreciboscaja_det` |
| `Modelos/Tesoreria/Predial/ReconocimientoLiquidacionModel.php` | sin menú activo | `tesoliquidapredial`, `tesoliquidapredial_det` | `comprobante_cab`, `comprobante_det` |
| `routes/tesoreria.php` | activo | — | — |
| `ccp-informescgr.php` | sin menú activo | `tesoliquidapredial`, `tesopredios` | — |
| `ccp-recibocaja-reflejarppto.php` | activo | `tesoingresos_predial`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios` | `pptorecibocajappto` |
| `cont-buscarecibocaja-reflejar.php` | activo | `tesoliquidapredial`, `tesoliquidapredial_det`, `tesoprediosavaluos` | `comprobante_cab`, `comprobante_det`, `pptorecibocajappto`, `tesoliquidapredial`, `tesoprediosavaluos`, `tesoreciboscaja` |
| `cont-recibocaja-reflejar.php` | activo | `tesoliquidapredial`, `tesoliquidapredial_desc`, `tesoliquidapredial_det` | `comprobante_cab`, `comprobante_det` |
| `cont-reflejarrecibosmasivo.php` | retirado | `tesoacuerdopredial`, `tesoacuerdopredial_det`, `tesoacuerdopredial_pagos`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios`, `tesoprediosavaluos` | `comprobante_cab`, `comprobante_det`, `tesoprediosavaluos`, `tesoreciboscaja` |
| `presu-buscarecibocaja-reflejar.php` | retirado | `tesoliquidapredial`, `tesoliquidapredial_det`, `tesoprediosavaluos` | `comprobante_cab`, `comprobante_det`, `pptorecibocajappto`, `tesoliquidapredial`, `tesoprediosavaluos`, `tesoreciboscaja` |
| `presu-recibocaja-reflejar.php` | retirado | `tesoacuerdopredial`, `tesoacuerdopredial_det`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios`, `tesoprediosavaluos` | `pptorecibocajappto`, `tesoprediosavaluos`, `tesoreciboscaja` |
| `presu-recibocaja-reflejarppto.php` | retirado | `tesoacuerdopredial_det`, `tesoacuerdopredial_pagos`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesoprediosavaluos` | `pptorecibocajappto`, `tesoliquidapredial`, `tesoprediosavaluos` |
| `presu-recibocajap-reflejarppto.php` | retirado | `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios`, `tesoprediosavaluos` | `comprobante_det`, `pptorecibocajappto`, `tesoliquidapredial`, `tesoprediosavaluos`, `tesoreciboscaja` |
| `presu-reflejarrecibosmasivo.php` | activo | `tesoliquidapredial`, `tesoliquidapredial_det` | `pptorecibocajappto` |
| `teso-causacionpredial.php` | activo | `tesoingresos_predial_det` | `comprobante_cab`, `comprobante_det` |
| `teso-reconocimientoPredial.php` | sin menú activo | — | — |
| `tesoreria/reconocimiento_predial/buscar/teso-reconocimientoPredial.php` | sin menú activo | — | `comprobante_cab`, `comprobante_det` |

### Acuerdos y abonos

| Archivo | Estado | Tablas | Escribe |
|---|---|---|---|
| `abonos-ventana.php` | sin menú activo | `tesoacuerdopredial` | — |
| `cont-abono-reflejar.php` | activo | `tesoabono`, `tesoabono_det`, `tesoacuerdopredial_det` | `comprobante_cab`, `comprobante_det` |
| `reversar-abono.php` | sin menú activo | `tesoabono` | — |
| `teso-abonosPredialExcel.php` | activo | `tesoabono` | — |
| `teso-pdfrecaudostrans.php` | activo | `tesoacuerdopredial` | — |
| `teso-pdfsinrecaja.php` | activo | `tesoacuerdopredial` | — |
| `tesoreria/predial_abonos/buscar/teso-abonosPredialBuscar.php` | activo | `tesoabono`, `tesoacuerdopredial`, `tesoreciboscaja` | `tesoabono` |
| `tesoreria/predial_abonos/crear/teso-abonosPredialCrear.php` | activo | `tesoabono`, `tesoacuerdopredial`, `tesoacuerdopredial_det`, `tesoacuerdopredial_pagos`, `tesobancosctas` | — (`AbonoPredialRecorder`) |
| `tesoreria/predial_abonos/editar/teso-abonosPredialEditar.php` | activo | `tesoabono`, `tesoabono_det`, `tesoacuerdopredial`, `tesoacuerdopredial_det` | — |
| `tesoreria/predial_acuerdos/buscar/teso-acuerdosPredialBuscar.php` | bloqueado | `tesoabono`, `tesoacuerdopredial`, `tesoacuerdopredial_pagos` | `tesoacuerdopredial` |
| `tesoreria/predial_acuerdos/crear/teso-acuerdosPredialCrear.php` | activo | — | — (`AcuerdoPredialRecorder`) |
| `tesoreria/predial_acuerdos/editar/teso-acuerdosPredialEditar.php` | retirado | `tesoacuerdopredial`, `tesoacuerdopredial_det`, `tesoacuerdopredial_pagos` | — |

### Liquidaciones y estados de cuenta

| Archivo | Estado | Tablas | Escribe |
|---|---|---|---|
| `pdfpredial.php` | activo | `bancopredial`, `tesodescuentoincentivo` | — |
| `teso-autorizapredial.php` | bloqueado | `tesoautorizapredial`, `tesoautorizapredial_det`, `tesodescuentoincentivo`, `tesotasainteres` | `tesoautorizapredial`, `tesoautorizapredial_det` |
| `teso-autorizapredial01.php` | retirado | `estratos`, `rangoavaluos`, `tesoautorizapredial`, `tesoautorizapredial_det`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial` | `tesoautorizapredial`, `tesoautorizapredial_det` |
| `teso-autorizapredialmirar.php` | activo | `estratos`, `rangoavaluos`, `tesoautorizapredial`, `tesoautorizapredial_det`, `tesopredios` | — |
| `teso-buscaactualizapredial.php` | retirado | `tesoliquidapredial`, `tesoliquidapredial_det` | `tesoliquidapredial`, `tesoliquidapredial_det` |
| `teso-buscaautorizapredial.php` | activo | `tesoautorizapredial`, `tesoautorizapredial_det` | — |
| `teso-buscaigac.php` | retirado | `tesoliquidapredial`, `tesoliquidapredial_det` | `tesoliquidapredial`, `tesoliquidapredial_det` |
| `teso-buscapredial.php` | bloqueado | `tesoliquidapredial`, `tesoliquidapredial_det` | `tesoliquidapredial`, `tesoliquidapredial_det` |
| `teso-buscapredial01.php` | retirado | `tesoliquidapredial`, `tesoliquidapredial_det` | `tesoliquidapredial`, `tesoliquidapredial_det` |
| `teso-buscapredial2.php` | retirado | `tesoliquidapredial`, `tesoliquidapredial_det` | `tesoliquidapredial` |
| `teso-estadocuenta-masivo.php` | activo | `estratos`, `tesodescuentoincentivo`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial`, `tesotasainteres` | — |
| `teso-estadocuenta.php` | activo | `estratos`, `rangoavaluos`, `tesoacuerdopredial`, `tesoacuerdopredial_det`, `tesodescuentoincentivo`, `tesoingresos_predial_det`, `tesoliquidapredial`, `tesopredios`, `tesoprediosavaluos`, `tesotasainteres` | — |
| `teso-estadocuenta01.php` | sin menú activo | `estratos`, `tesodescuentoincentivo`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial`, `tesotasainteres` | — |
| `teso-estadocuentamasivo.php` | sin menú activo | `estratos`, `rangoavaluos`, `tesodescuentoincentivo`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial`, `tesotasainteres` | — |
| `teso-facturacion.php` | sin menú activo | `tesoacuerdopredial`, `tesopredios`, `tesoprediosavaluos` | — |
| `teso-historicoPredial.php` | activo | — | — |
| `teso-historicoPredialPdf.php` | activo | `tesoliquidapredial`, `tesoliquidapredial_det` | — |
| `teso-liquidapredialexcel.php` | activo | `tesoliquidapredial`, `tesoliquidapredial_desc`, `tesoliquidapredial_det`, `tesoprediosavaluos` | — |
| `teso-liquidapredialexcel1.php` | activo | `tesoliquidapredial`, `tesoliquidapredial_det` | — |
| `teso-predial-ANT.php` | retirado | `estratos`, `rangoavaluos`, `tesodescuentoincentivo`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial`, `tesotasainteres` | `tesoliquidapredial`, `tesoliquidapredial_det` |
| `teso-predial-manual.php` | retirado | `estratos`, `rangoavaluos`, `tesoacuerdopredial`, `tesoacuerdopredial_det`, `tesoautorizapredial`, `tesoautorizapredial_det`, `tesodescuentoincentivo`, `tesoliquidapredial`, `tesoliquidapredial_desc`, `tesoliquidapredial_det`, `tesopredios`, `tesoprediosavaluos`, `tesotasainteres` | `tesoautorizapredial`, `tesoautorizapredial_det`, `tesoliquidapredial`, `tesoliquidapredial_desc`, `tesoliquidapredial_det` |
| `teso-predial.php` | bloqueado | `tesoautorizapredial`, `tesoautorizapredial_det`, `tesodescuentoincentivo`, `tesoingresos_predial_det`, `tesoliquidapredial`, `tesoliquidapredial_desc`, `tesoliquidapredial_det`, `tesotasainteres` | `tesoautorizapredial`, `tesoautorizapredial_det`, `tesoliquidapredial`, `tesoliquidapredial_desc`, `tesoliquidapredial_det` |
| `teso-predial01.php` | retirado | `estratos`, `rangoavaluos`, `tesoautorizapredial`, `tesoautorizapredial_det`, `tesodescuentoincentivo`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial`, `tesotasainteres` | `tesoautorizapredial`, `tesoautorizapredial_det`, `tesoliquidapredial`, `tesoliquidapredial_det` |
| `teso-predial2.php` | retirado | `estratos`, `rangoavaluos`, `tesoautorizapredial`, `tesoautorizapredial_det`, `tesodescuentoincentivo`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial`, `tesotasainteres` | `tesoautorizapredial`, `tesoautorizapredial_det`, `tesoliquidapredial`, `tesoliquidapredial_det` |
| `teso-predial_ACTUAL.php` | retirado | `estratos`, `rangoavaluos`, `tesodescuentoincentivo`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial`, `tesotasainteres` | `tesoliquidapredial`, `tesoliquidapredial_det` |
| `teso-predial_autoriza.php` | eliminado | `teso_clasificapredios`, `tesoautorizapredial`, `tesoautorizapredial_det`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios` | `tesoautorizapredial`, `tesoliquidapredial`, `tesoliquidapredial_det` |
| `teso-predial_manual.php` | bloqueado | `estratos`, `rangoavaluos`, `tesodescuentoincentivo`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial`, `tesotasainteres` | `tesoliquidapredial`, `tesoliquidapredial_det` |
| `teso-predialactualizar.php` | bloqueado | `estratos`, `rangoavaluos`, `tesopredios`, `tesoprediosavaluos`, `tesopredioshistorico` | `tesopredios`, `tesoprediosavaluos`, `tesopredioshistorico` |
| `teso-predialactualizarliqui.php` | retirado | `estratos`, `rangoavaluos`, `tesoauditapredial`, `tesodescuentoincentivo`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios`, `tesoprediosavaluos`, `tesotasainteres` | `tesoauditapredial`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesoreciboscaja`, `tesoreciboscaja_det` |
| `teso-predialcrear.php` | bloqueado | `estratos`, `tesopredios`, `tesoprediosavaluos`, `tesopredioshistorico` | `tesopredios`, `tesoprediosavaluos`, `tesopredioshistorico` |
| `teso-predialhistorico.php` | activo | `tesopredioshistorico` | — |
| `teso-predialver.php` | activo | `estratos`, `rangoavaluos`, `tesodescuentoincentivo`, `tesoliquidapredial`, `tesoliquidapredial_desc`, `tesoliquidapredial_det`, `tesopredios`, `tesotarifaspredial` | — |
| `teso-prefacturacion.php` | activo | `tesopredios`, `tesoprediosavaluos` | — |
| `teso-preliquidacionmasver.php` | activo | `tesopreliquidacion`, `tesopreliquidacion_gen` | — |
| `teso-preliquidacionmax.php` | bloqueado | `estratos`, `tesodescuentoincentivo`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios`, `tesoprediosavaluos`, `tesopreliquidacion`, `tesopreliquidacion_gen`, `tesotarifaspredial` | `tesopreliquidacion`, `tesopreliquidacion_gen` |
| `tesoreria/historico_predial/buscar/teso-historicoBuscar.php` | activo | `tesoliquidapredial`, `tesoliquidapredial_det` | — |

### Maestro de predios

| Archivo | Estado | Tablas | Escribe |
|---|---|---|---|
| `catastral-ventana.php` | activo | `tesopredios` | — |
| `catastral-ventana01.php` | activo | `teso_clasificapredios`, `tesopredios` | — |
| `catastral-ventana02.php` | activo | `tesopredios` | — |
| `catastral-ventana2.php` | activo | `tesopredios` | — |
| `catastral-ventana3.php` | sin menú activo | `tesopredios` | — |
| `catastral-ventana4.php` | activo | `tesopredios` | — |
| `catastral-ventanaf.php` | activo | `tesopredios` | — |
| `pdfcertificadoexistencia.php` | activo | `tesopredios` | — |
| `proceso-ventana1.php` | activo | `tesoprediosavaluos` | — |
| `teso-actualizaravaluos - copia.php` | retirado | `tesopredios`, `tesoprediosavaluos` | `tesoprediosavaluos` |
| `teso-actualizaravaluos.php` | bloqueado | `teso_clasificapredios`, `tesopredios`, `tesoprediosavaluos` | `tesopredios`, `tesoprediosavaluos` |
| `teso-estratificacion.php` | bloqueado | `estratos`, `teso_clasificapredios`, `tesopredios`, `tesoprediosavaluos` | `tesopredios`, `tesoprediosavaluos` |
| `teso-estratificacionbuscar.php` | activo | `rangoavaluos`, `teso_clasificapredios`, `tesopredios` | — |
| `teso-importapredial.php` | bloqueado | `tesopredios`, `tesoprediosavaluos` | `tesopredios`, `tesoprediosavaluos` |
| `teso-importapredialb.php` | retirado | `tesoprediosavaluos` | `tesoprediosavaluos` |
| `teso-reporteestratificacion.php` | activo | `rangoavaluos`, `teso_clasificapredios`, `tesopredios` | — |
| `teso-reportepredios.php` | activo | `tesopredios` | — |
| `teso-reportexpredio.php` | sin menú activo | `estratos`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial` | — |
| `vue/tesoreria/teso-certificadoexistencia.php` | activo | `tesopredios` | — |
| `ws/detalle_predial.php` | activo | `tesoprediosavaluos` | — |
| `ws/detalle_predial_acumulado.php` | sin menú activo | `tesoprediosavaluos` | — |

### Tarifas y plan de ingresos

| Archivo | Estado | Tablas | Escribe |
|---|---|---|---|
| `teso-TasaDeInteres.php` | sin menú activo | `tesotasainteres` | — |
| `teso-buscadescincentivos.php` | activo | `tesodescuentoincentivo` | — |
| `teso-buscadescincentivosexcel.php` | activo | `tesodescuentoincentivo` | — |
| `teso-buscatasasinteres.php` | sin menú activo | `tesotasainteres` | — |
| `teso-buscaunidad.php` | sin menú activo | `tesounidadpred` | — |
| `teso-clasificapredios.php` | sin menú activo | `teso_clasificapredios` | — |
| `teso-clasificaprediosedita.php` | bloqueado | `teso_clasificapredios` | `teso_clasificapredios` |
| `teso-clasificaprediosguarda.php` | bloqueado | `teso_clasificapredios` | `teso_clasificapredios` |
| `teso-descincentivos.php` | bloqueado | `tesodescuentoincentivo` | `tesodescuentoincentivo` |
| `teso-editadescincentivos.php` | bloqueado | `tesodescuentoincentivo` | `tesodescuentoincentivo` |
| `teso-editatarifaspredial.php` | bloqueado | `estratos`, `teso_clasificapredios`, `tesotarifaspredial` | `teso_clasificapredios`, `tesotarifaspredial` |
| `teso-editatasasinteres.php` | bloqueado | `tesotasainteres` | `tesotasainteres` |
| `teso-editaunidad.php` | sin menú activo | `tesounidadpred` | `tesounidadpred` |
| `teso-procesotasa.php` | retirado | `estratos`, `teso_clasificapredios`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial`, `tesounidadpred` | `tesoprediosavaluos` |
| `teso-tarifaspredial.php` | bloqueado | `estratos`, `teso_clasificapredios`, `tesotarifaspredial` | `teso_clasificapredios`, `tesotarifaspredial` |
| `teso-tasasinteres.php` | bloqueado | `tesotasainteres` | `tesotasainteres` |
| `teso-unidad.php` | sin menú activo | `tesounidadpred` | `tesounidadpred` |
| `tesoreria/predial/teso-editaunidadpredial.php` | sin menú activo | `teso_tipos_unidad` | — |
| `tesoreria/predial/teso-tiposunidadpredial.php` | sin menú activo | `teso_tipos_unidad` | `teso_tipos_unidad` |
| `tesoreria/predial/teso-unidadpredial.php` | sin menú activo | `teso_tipos_unidad` | — |

### Prescripciones, exoneraciones y exentos

| Archivo | Estado | Tablas | Escribe |
|---|---|---|---|
| `cont-exentos-reflejar.php` | activo | `estratos`, `rangoavaluos`, `tesoexentos`, `tesoexentos_det`, `tesopredios`, `tesoprediosavaluos` | `comprobante_cab`, `comprobante_det` |
| `cont-exoneracion-reflejar.php` | activo | `estratos`, `rangoavaluos`, `tesoexoneracion`, `tesoexoneracion_det`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial` | `comprobante_cab`, `comprobante_det` |
| `cont-prescripcion-reflejar.php` | activo | `estratos`, `rangoavaluos`, `tesopredios`, `tesoprediosavaluos`, `tesoprescripciones`, `tesoprescripciones_det` | `comprobante_cab`, `comprobante_det` |
| `teso-buscaexentos-reflejar.php` | activo | `tesoexentos`, `tesoexentos_det`, `tesopredios`, `tesoprediosavaluos` | `comprobante_cab`, `comprobante_det`, `tesoexentos`, `tesoexentos_det`, `tesoprediosavaluos` |
| `teso-buscaexoneracion-reflejar.php` | activo | `tesoexentos`, `tesoexentos_det`, `tesoexoneracion`, `tesopredios`, `tesoprediosavaluos` | `comprobante_cab`, `comprobante_det`, `tesoexentos`, `tesoexentos_det`, `tesoprediosavaluos` |
| `teso-buscaexoneraciones.php` | bloqueado | `tesoexentos`, `tesoexentos_det`, `tesoexoneracion`, `tesoexoneracion_det`, `tesopredios`, `tesoprediosavaluos` | `comprobante_cab`, `comprobante_det`, `tesoexentos`, `tesoexentos_det`, `tesoexoneracion`, `tesoexoneracion_det`, `tesoprediosavaluos` |
| `teso-buscaexoneraciones1.php` | retirado | `tesoexoneracion`, `tesoexoneracion_det`, `tesopredios` | `tesoexoneracion`, `tesoexoneracion_det` |
| `teso-buscaprescripcion-reflejar.php` | activo | `tesopredios`, `tesoprediosavaluos`, `tesoprescripciones`, `tesoprescripciones_det` | `comprobante_cab`, `comprobante_det`, `tesoprediosavaluos`, `tesoprescripciones`, `tesoprescripciones_det` |
| `teso-buscaprescripciones.php` | bloqueado | `tesopredios`, `tesoprediosavaluos`, `tesoprescripciones`, `tesoprescripciones_det` | `comprobante_cab`, `comprobante_det`, `tesoprediosavaluos`, `tesoprescripciones`, `tesoprescripciones_det` |
| `teso-exentosver.php` | activo | `estratos`, `rangoavaluos`, `tesoexentos`, `tesoexentos_det`, `tesopredios`, `tesoprediosavaluos` | — |
| `teso-exoneracionpredios.php` | bloqueado | `estratos`, `tesoexentos`, `tesoexentos_det`, `tesoexoneracion`, `tesoexoneracion_det`, `tesoprediosavaluos`, `tesotarifaspredial` | `comprobante_cab`, `comprobante_det`, `tesoexentos`, `tesoexentos_det`, `tesoexoneracion`, `tesoexoneracion_det`, `tesoprediosavaluos` |
| `teso-exoneracionver.php` | activo | `estratos`, `rangoavaluos`, `tesoexoneracion_det`, `tesoprediosavaluos` | — |
| `teso-pdfexoneraciones.php` | activo | `tesoexoneracion` | — |
| `teso-prescripciones.php` | bloqueado | `teso_clasificapredios`, `tesopredios`, `tesoprediosavaluos`, `tesoprescripciones`, `tesoprescripciones_det` | `comprobante_cab`, `comprobante_det`, `tesoprediosavaluos`, `tesoprescripciones`, `tesoprescripciones_det` |
| `teso-prescripcionver.php` | activo | `estratos`, `rangoavaluos`, `tesopredios`, `tesoprediosavaluos`, `tesoprescripciones`, `tesoprescripciones_det` | — |

### Cobro

| Archivo | Estado | Tablas | Escribe |
|---|---|---|---|
| `pdfcitacion.php` | activo | `tesopredios` | — |
| `pdfcitacion1.php` | sin menú activo | `tesopredios` | — |
| `pdfcitacion2.php` | activo | `tesopredios` | — |
| `pdfcitacion3.php` | activo | `tesopredios` | — |
| `pdfcobropredial_masivo.php` | activo | `tesopredios` | — |
| `pdfcobropredial_masivo2.php` | activo | `tesopredios` | — |
| `pdfcobropredial_masivo4.php` | activo | `tesopredios` | — |
| `pdfcobropredial_masivo5.php` | activo | `tesopredios` | — |
| `pdfcobropredial_masivo6.php` | activo | `tesopredios` | — |
| `pdfpersuasivo.php` | activo | `tesopredios` | — |
| `teso-buscareportecitacion.php` | activo | `tesoprediosavaluos` | — |
| `teso-buscareportecobropredial.php` | activo | `tesopredios`, `tesoprediosavaluos` | — |
| `teso-buscareportemandamiento.php` | activo | `tesoprediosavaluos` | — |
| `teso-reportecarterapredial.php` | activo | `tesopredios`, `tesoprediosavaluos` | — |
| `teso-reportecobropredial.php` | bloqueado | `estratos`, `rangoavaluos`, `tesocobropredial`, `tesocobropredial_det`, `tesodescuentoincentivo`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial`, `tesotasainteres` | `tesocobropredial`, `tesocobropredial_det` |
| `teso-reportecobropredial_masivo.php` | activo | `estratos`, `tesoacuerdopredial`, `tesoacuerdopredial_det`, `tesodescuentoincentivo`, `tesoingresos_predial_det`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial`, `tesotasainteres` | — |
| `teso-reportecobropredial_masivoexcel.php` | sin menú activo | `tesopredios` | — |
| `xlscobropredial_masivo.php` | activo | `tesopredios` | — |

### Reportes

| Archivo | Estado | Tablas | Escribe |
|---|---|---|---|
| `Modelos/Presupuesto/Reportes/Detalle/AuxiliarIngresosModel.php` | sin menú activo | `tesoliquidapredial` | — |
| `teso-exogena1476.php` | activo | — | — |
| `teso-exogena1476excel.php` | activo | — | — |
| `teso-reporteestadoscuenta.php` | sin menú activo | `tesoliquidapredial`, `tesoliquidapredial_desc`, `tesoliquidapredial_det` | — |
| `teso-reportenotificacionpredial.php` | retirado | `estratos`, `rangoavaluos`, `tesocobropredial`, `tesocobropredial_det`, `tesodescuentoincentivo`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial`, `tesotasainteres` | `tesocobropredial`, `tesocobropredial_det` |
| `teso-reportepredial.php` | activo | `tesoautorizapredial`, `tesoautorizapredial_det`, `tesodescuentoincentivo`, `tesoingresos_predial_det`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesotasainteres` | — |
| `teso-reportepredial_contabilidad.php` | sin menú activo | `estratos`, `tesodescuentoincentivo`, `tesoliquidapredial`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial`, `tesotasainteres` | — |
| `teso-reporteprediallista.php` | sin menú activo | `estratos`, `tesodescuentoincentivo`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial`, `tesotasainteres` | — |
| `teso-reportepredialporvigencia.php` | activo | `tesopredios`, `tesoprediosavaluos` | — |

### Paz y salvo

| Archivo | Estado | Tablas | Escribe |
|---|---|---|---|
| `pdfpazysalvo.php` | sin menú activo | `tesopredios` | — |
| `pdfpazysalvo1.php` | sin menú activo | `tesopredios` | — |
| `teso-certificadoPredialPdf.php` | sin menú activo | `tesopredios`, `tesopredios_certificados` | `tesopredios_certificados` |
| `teso-pazysalvo.php` | sin menú activo | `estratos`, `rangoavaluos`, `tesodescuentoincentivo`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial`, `tesotasainteres` | — |
| `teso-pazysalvover.php` | sin menú activo | `estratos`, `rangoavaluos`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial` | — |
| `tesoreria/certificado_predial/buscar/teso-certificadoPredial.php` | sin menú activo | `predios`, `tesopredios`, `tesopredios_certificados` | `tesopredios_certificados` |

### Otros módulos

| Archivo | Estado | Tablas | Escribe |
|---|---|---|---|
| `hum-buscacesantias.php` | retirado | `tesoliquidapredial` | `comprobante_cab`, `comprobante_det`, `pptorecibocajappto`, `tesoliquidapredial`, `tesoreciboscaja` |
| `hum-buscaliquidacion.php` | retirado | `tesoliquidapredial` | `comprobante_cab`, `comprobante_det`, `pptorecibocajappto`, `tesoliquidapredial`, `tesoreciboscaja` |
| `presupuesto_ccpet/auxiliar_cuenta_ingresos/ccp-auxiliarIngresos.php` | activo | `tesoliquidapredial` | — |
| `serv-buscarfacturas.php` | sin menú activo | `tesopredios` | `comprobante_cab`, `comprobante_det`, `pptorecibocajappto` |
| `serv-estratificacion.php` | sin menú activo | `estratos`, `rangoavaluos`, `tesopredios` | `tesopredios` |

### Scripts de soporte

| Archivo | Estado | Tablas | Escribe |
|---|---|---|---|
| `actualizarTotOrd.php` | sin menú activo | `tesoprediosavaluos` | `tesoprediosavaluos` |
| `actualizarexentos.php` | sin menú activo | `tesoexentos`, `tesoexentos_det`, `tesoprediosavaluos` | `tesoexentos_det` |
| `ajustareciboscaja_det.php` | sin menú activo | `tesoliquidapredial_det` | `tesoreciboscaja_det` |
| `arreglapredios.php` | sin menú activo | `tesopredios`, `tesoprediosavaluos` | `tesopredios` |
| `soporte_varios/predial/ajuste_descuento_intereses/script.php` | activo | `factura_predials`, `tesoliquidapredial_desc` | `tesoliquidapredial_desc` |
| `soporte_varios/predial/ajuste_propietarios/script.php` | activo | `predio_informacions`, `predio_propietarios`, `predios`, `tesopredios` | `predio_informacions`, `predio_propietarios` |
| `soporte_varios/predial/ajuste_recibos_abonos/script.php` | activo | `tesoabono` | `tesoabono` |
| `soporte_varios/predial/ajuste_vigencias/script.php` | activo | `predio_informacions` | `predio_informacions` |

### Helpers compartidos

| Archivo | Estado | Tablas | Escribe |
|---|---|---|---|
| `funciones.inc` | sin menú activo | `teso_clasificapredios`, `tesoacuerdopredial`, `tesoautorizapredial`, `tesoautorizapredial_det`, `tesodescuentoincentivo`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesotasainteres` | — |
| `mamera01.php` | sin menú activo | `estratos`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial` | — |
