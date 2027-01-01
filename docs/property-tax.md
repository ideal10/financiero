# Property tax in financiero

This guide maps every financiero code path that touches property tax
(impuesto predial): what runs it, what it reads and writes, how it talks to
AMS, and where it stands in the retirement of financiero's own property tax
data. The Spanish version is [es/impuesto-predial.md](es/impuesto-predial.md).

## Who owns what

AMS is the authority for property tax: properties, owners, appraisals,
assessments, invoices, account statements, agreements and their payments,
forgiveness, exonerations and exemptions, rates and discounts, and collections.
financiero keeps the accounting: vouchers (`comprobante_cab` / `comprobante_det`),
the budget (`ppto*`), cash receipts (`tesoreciboscaja*`) and the chart that
drives them (`conceptoscontables_det`, `tesoingresos_predial*`, the general
settings in `tesoparametros`). AMS sends financiero the amounts to book; financiero
never computes property tax itself.

financiero still holds two older copies of the domain, both being retired:

- **Gen-1 tables** (`tesoliquidapredial*`, `tesopredios*`, `tesoprediosavaluos*`,
  `tesoacuerdopredial*`, `tesoabono*`, `tesoprescripciones*`, `tesoexoneracion*`,
  `tesoexentos*`, `tesoautorizapredial*`, `tesopreliquidacion*`,
  `tesocobropredial*`, `tesotasainteres`, `tesodescuentoincentivo`,
  `tesotarifaspredial`, `teso_clasificapredios`, `estratos`, `rangoavaluos`).
  AMS copies each invoice into `tesoliquidapredial*`, and the cash desk
  writes AMS's answer over the copy before it collects.
- **AMS v0.1 tables** (`predios`, `predio_*`, `factura_predials`, …), frozen at
  the DFU migration. A few screens still read owner names from them.

The retirement plan imports what AMS lacks, rewires the live screens to read
AMS, and then archives and drops both copies. The screens that duplicate AMS
pages already refuse to write (see [Retired and guarded screens](#retired-and-guarded-screens)).

## Where the code lives

The layers, the code style and the naming rules are in
[architecture.md](architecture.md), [new-code-guide.md](new-code-guide.md) and
[naming-and-language.md](naming-and-language.md). Property tax code is today
`Modules\Tesoreria\ImpuestoPredial\` (transitional: it moves to
`Modules\Tesoreria\ImpuestoPredial\` when it is next reworked), with the screens
still in the root `teso-*.php` pages and the per-screen folders under `tesoreria/`.

## Autoloaded code

### `modules/Tesoreria/ImpuestoPredial/Contabilizacion/ContabilizacionReciboCaja`

Builds and writes a property tax cash receipt (comprobante type 5). Used by
the electronic payment and agreement payment endpoints and by the cash-desk
agreement payment service.

- `summarizeAssessments()` checks the assessments AMS sends (see
  [The money](architecture.md#the-money)) and turns them into **year amounts**,
  in cents:
  `fiscal_year`, `property`, `property_incentive_discount`, `property_interest`,
  `environmental`, `environmental_interest`, `environmental_charged`,
  `fire_department`, `fire_department_interest`, `street_lighting`,
  `administrative_charge`, `total` (each interest net of its discount).
- `assignAdministrativeCharge()` puts the receipt fee on the latest year.
- `incomeCode()` picks the income code: `01`/`02` urban current/prior year,
  `03`/`04` rural (cadastral code starting with `00`).
- `incomeConcepts()` reads the code's concepts from `tesoingresos_predial_det`
  at its latest year; `conceptAccounts()` reads a concept's accounts from
  `conceptoscontables_det` (modulo 4, tipo PR) at its latest parametrization.
- `fiscalYearEntries()` applies the concept rules (AMS v0.1's, which are the
  cash desk's): property tax 20–23, environmental surcharge 24–25 (liability
  accounts of class 2 settle straight against the debit account), fire
  department surcharge 26–27, interest 28–30, incentive discount 31, street
  lighting 34, receipt fee 35. An entity that charges the fee needs concept 35
  in its income codes, with accounts: without it the payment is not booked.
- `propertyTaxBudget()` gives the property tax budget line: the net property
  tax, less the environmental surcharge in the years AMS charged one, as v0.1
  did.
- `buildEntries()` / `buildEntriesWith()` return `lines` (account,
  description, debit, credit), `budget` (account, amount, fiscal_year,
  income_code, source) and `receipt_details` (income_code, amount); nothing is
  written. `assertCovered()` refuses an amount that produced no line,
  `assertBalanced()` an entry that does not balance, `assertCollected()` one
  that does not debit the receipt's total to the debit account.
- `recordReceipt()` writes `tesoreciboscaja`, `comprobante_cab`/`_det` type 5,
  `pptorecibocajappto` and `tesoreciboscaja_det` inside the caller's transaction.

### `modules/Tesoreria/ImpuestoPredial/Contabilizacion/ContabilizacionLiquidacion`

Books AMS write-offs: forgiveness (prescripción, type 18), exoneration (32)
and exemption (exento, 33). Each type has its own concepts, keyed by AMS
amount: forgiveness `01`–`03`, exoneration `04`–`06`, exemption `07`–`09` for
`property`, `fire_department` and `environmental`. Interest and street lighting
are not booked, but are part of the payload's `amount`, which must be the sum
of the details. `book()` validates the payload and books once per AMS document
and cycle (`RegistroContable`); `reverse()` voids the voucher (estado 0). Both
return the answer and are idempotent. The payload's cadastral code is
`cadastral_code`; the old `codigo_catastro` is accepted until the cutover.

### `modules/Tesoreria/ImpuestoPredial/Acuerdos/AbonoAcuerdoService`

Records and reverses an agreement payment (abono) at the cash desk. AMS
records the payment first (`AMS\PropertyTax::recordAgreementPayment()`), spread
over the installments in order; its consecutive numbers `tesoabono.id_abono`
and the type 34 voucher (money into the collecting account against
`tesoparametros.cuentapuente`). The fiscal years the payment settles get a type
5 receipt that settles against the bridge account. Local writes run in one
transaction; if they fail, the AMS payment is reversed. Every voucher goes
through `ComprobanteStore` with the caller's guard. A reversal (movement 401)
leaves the original vouchers active and books their opposite: the receipt's
as type 2005 with the receipt's number, the payment's as type 2034 with the
reversal's number. It reverses the AMS payment last, so an AMS refusal leaves
nothing changed. `amsPaymentOf()` finds the AMS payment behind older abonos.

No screen uses it while agreements are kept in financiero (see "Agreements and
payments"); `api/agreement-payment-voucher*.php` still number their vouchers
with its type 34 / 2034.

### `modules/Tesoreria/ImpuestoPredial/Acuerdos/AcuerdoPredialRecorder`

Makes an agreement from an AMS account statement, for
`tesoreria/predial_acuerdos/crear`. The screen sends the statement, the fiscal
years and the installments; the property, its owner and every amount are read
from AMS again when it is saved. What each year is worth are the whole pesos AMS
splits the statement in (`year_amounts`, `VigenciaAcuerdo`), the same it gives
the invoice that settles the year, without the administrative charge. Before
2026-12-31 the screen kept the cents of the assessment, and each reader cut them
on its own. The installments are whole pesos and add up to the total.

`EstadosCuentaAms` reads the statements. When AMS does not answer, or is from
before the whole pesos, it says so: an empty list is only what AMS says is empty.
Agreements already signed keep their amounts.

### `modules/Tesoreria/ImpuestoPredial/Acuerdos/AbonoPredialRecorder`

Saves and reverses the abonos of the desk against a financiero agreement
(`tesoacuerdopredial`), for `tesoreria/predial_abonos/crear`. The screen sends
the agreement, the amount, where it was collected, the concept, the date and its
key; the rest is read here. `AcuerdoPredial` says what is owed and which fiscal
years the payment settles: from the oldest one, each whole, with what earlier
payments left over.

AMS owns the property tax debt, so the years an abono brings to fully paid
become an AMS authorized invoice of the account statement the agreement was made
from (`tesoacuerdopredial.recibo` holds its consecutive), paid by the abono's
receipt (`FacturaVigenciasSaldadas`). Its consecutive is the abono's `cierre`
and the receipt's `id_recaudo`, and **its amounts are the ones booked**. Saving:

1. The closed period, the agreement, the accounts and the amount are checked, and
   the years are found in the statement. Nothing was written yet.
2. **The annulment of the invoice is queued first** in `ams_salidas`, by the key
   of the screen (`fin:desk:{uuid}:annul`, group `desk:{uuid}`), due in ten
   minutes.
3. AMS is asked for the invoice with `fin:desk:{uuid}:invoice` and `purpose:
   agreement_payment`. The same key gets the same invoice back.
4. One transaction takes the number of the abono (the type 34 lock, see
   `NumeracionAbonos`), closes the annulment, reads the agreement again with its
   lock and writes the abono, the receipt, both vouchers, the settled years, the
   copy, the notice of the receipt for AMS and the audit entry.

If 4 never happens, whatever the reason, the annulment leaves by itself; when it
fails, it leaves at once. If AMS never got the request it keeps the annulment as
a mark, and refuses the request when it arrives. An annulment that already left
is never closed: the abono is refused and the screen gets another key. When AMS
says nothing the key stays, so saving again continues the same attempt. Saving
an abono that was already saved (`tesoabono.clave`) gives that one back. Another
one with that key (another agreement, amount, date or account) is refused: the
message says which one was saved, and the screen gets another key.

The statement has to be of the agreement's own property, because `recibo` is
corrected by hand and older releases kept other numbers in it, and the invoice has
to be of the years that are marked as paid.

`reverse()` takes only the newest standing abono of the agreement, because each
one settles years with what the earlier ones left over: it is checked before AMS
is asked and again with the type locked, and the screen says which one goes
first. It checks that the `cierre` is the AMS document of the same property and
years, and undoes everything here in one transaction. It queues the reversal of
the receipt and, after it, the annulment of the invoice by its number, so it also
works for the abonos from before the keys. The vouchers stay and get their
opposite: 2034 with the reversal's number, 2005 with the receipt's. The budget
lines of an annulled receipt stay too, and the reports leave them out.

What changed on 2026-12-31, when it replaced the code of the screen:

- each year's receipt is booked as `api/agreement-payment-voucher.php` and the
  cash desk do (`ContabilizacionReciboCaja`): interest net of its discount, and
  street lighting included. The screen booked the whole interest and left street
  lighting out;
- the receipt is collected from the bridge account, where the abono left the
  money. The screen debited the account each concept had for it;
- a concept without accounts is refused. The screen left the line out;
- an old agreement may have a few pesos less than AMS, from when it was signed
  with the cents cut: the receipt and `tesoabono_det` have what AMS says, and
  nothing stops the payment;
- a receipt AMS never recorded (v0.1) no longer stops the reversal. Its notice
  ends as "nothing to reverse", and if AMS still has the invoice paid, its
  annulment waits for staff.

### `modules/Tesoreria/ImpuestoPredial/ReciboPredialAnnulment`

Reopens what an annulled property tax receipt paid: `reopenLocally()` opens the
copy of the invoice (`tesoliquidapredial.estado` 'S', `tesoprediosavaluos.pago`
'N'), annuls it when that is the last thing AMS said of it (`ams_estado`), or takes back one gen-1 agreement installment. AMS is told by
`AvisoReciboCaja`, below.

### `modules/Tesoreria/PuenteAms`: the document, its copy and its notices

- `DocumentoPredial` is an invoice or authorized invoice as AMS sends it, in
  cents, from the copy message or from `GET documents/{c}`. The answer must be in
  whole pesos and add up.
- `CopiaLiquidacion` is the only writer of the copy (`tesoliquidapredial*`,
  `tesoprediosavaluos.pago`), for AMS's endpoints and the cash desk. Migration
  187 gives it AMS's type, id and revision of the document, and `ams_synced_at`,
  the age the cash desk shows.
- `CopiaEnviada` is the copy message with its `revision` (content and state
  together): the newest revision wins. An older one, or the same with another
  content, answers `superseded` with the one held, and AMS goes on from there
  (that is AMS after restoring a backup; migration 189, `ams_huella`). The same
  message again changes nothing. Another `document_id` for the number is
  `data.document_number_taken`. A copy that is `P` stays so while the
  outbox holds a receipt of the document: AMS does not have it yet. The state
  AMS gave is kept all the same (migration 190, `ams_estado`), for when that
  receipt is annulled. A paid or
  annulled invoice from before the whole pesos may carry a difference in the total of its
  latest year.
- `AvisoReciboCaja` queues the receipt and its annulment in the outbox
  ([architecture.md](architecture.md#what-ams-is-told)).
- `Modules\Tesoreria\ReciboCaja\DeudaPredial` asks AMS what is owed when the
  desk opens a document and when it saves the receipt. No answer, no receipt.

### `modules/Tesoreria/ImpuestoPredial/RetiredScreen` and `modules/Tesoreria/ParametrosContables`

`RetiredScreen::blockPage()` / `blockJson()` stop a gen-1 screen's save branch
and name the AMS page to use (410 for AJAX). `ParametrosContables::load()` reads
the bridge account, cash account and environmental-surcharge setting from
`tesoparametros`.

### `app/Http/JsonResponse`

`send()` ends an endpoint with a status and a JSON body.

### Endpoints AMS calls (`api/`)

All require the inbound bearer token and answer in the bridge envelope
(`App\Http\AmsEndpoint`, see [architecture.md](architecture.md#json-endpoints-for-ams-api)).

Every voucher is written through `Modules\Contabilidad\Comprobante\ComprobanteStore`, so it
must balance, its type and number must be free among active vouchers, and its
period must be open. The endpoints that write or void a voucher, but for the
electronic payments, **require `user_document`**: the ID document of the AMS
user who made the change (`Modules\Tesoreria\ImpuestoPredial\Contabilizacion\UsuarioAms`).
The voucher is written only if that user's period is open in financiero
(`dominios` `PERMISO_MODIFICA_DOC`, as for a financiero user); otherwise, or
without `user_document`, the endpoint answers 422 with the reason. Nobody in AMS
makes an electronic payment or its reversal, so there `user_document` is
optional: with it (staff retrying the message), that user's period must be open;
without it, the period must be open for at least one active user with a lock
date (`UsuarioAms::guardOrAnyUser()`).

**Dates.** A voucher and its receipt are dated the day of the payment
(`paid_on`) or of the document (`date`), not the day they are booked, and the
current and previous years' income codes are those of that date. Only an AMS
older than the bridge contract (no `X-Bridge-Contract` header) sends electronic
payments without `paid_on`: those are dated today and skip the closed-period
check (`FechaPago`, `WriteGuard::amsElectronicPayment()`).

| Endpoint | AMS caller | Does | Writes |
|---|---|---|---|
| `electronic-payment-voucher.php` | `PostElectronicPaymentVoucher` | Books an eCollect/Wompi payment as a type 5 receipt, linked to its voucher (`id_comp`); idempotent on `electronic_payment_id` and `booking_cycle` (see below) | receipt tables, `ams_electronic_payment_vouchers` |
| `ica-electronic-payment-voucher.php` | `FinancieroIcaLiquidation` | Books an electronic payment of one ICA installment as a type 5 receipt and advances the liquidation (`tesoindustria.pagos`, `P` on the last one); idempotent on the payment, `id_industria`, `installment` and `booking_cycle` | receipt tables, `tesoindustria`, `ams_ica_payment_vouchers` |
| `electronic-payment-voucher-reversal.php` | the reversal of an electronic payment | Undoes either booking: voids the voucher and the receipt, whose budget lines stay, and gives an ICA installment back; optional `user_document` | same as both |
| `agreement-payment-voucher.php` | `PostAgreementPaymentVoucher` | Type 34 into the bridge account plus a type 5 receipt for the settled years (none when they had nothing to pay); idempotent on `payment_consecutive` and `booking_cycle`; requires `user_document` | vouchers, receipt tables, `ams_agreement_payment_vouchers` |
| `agreement-payment-voucher-reversal.php` | same | Voids (header and lines) the type 34 voucher its booking took and its receipts; requires `user_document` | same |
| `forgiveness-vouchers.php` / `-voucher-reversal.php` | `PostSettlementVoucher` | Type 18 voucher / void (header and lines); requires `user_document` | vouchers, `ams_settlement_vouchers` |
| `exemption-vouchers.php` / `-voucher-reversal.php` | `PostSettlementVoucher` | Type 32/33 voucher / void (header and lines); requires `user_document` | same |
| `bridge-records.php` | the daily comparison | Lists the copies, the registry and the cash receipts by pages, see `RegistrosPuente` in [architecture.md](architecture.md#what-ams-reads) | — |
| `property-tax-liquidations.php` | the invoice copy message | **Mirror**: writes the invoice and its state into `tesoliquidapredial` / `_det` / `_desc`, or annuls the one AMS deleted; by `revision`, see `CopiaEnviada` above (deleted at the cutover) | gen-1 mirror, `tesoprediosavaluos.pago` |
| `property-tax-liquidation-state.php` | an AMS that sends no `revision` | Sets the mirror's state (S open, P paid, N annulled) and `tesoprediosavaluos.pago` | gen-1 mirror |
| `treasury-parameters.php` | none (retired) | Statute article texts, treasurer, clearance signer; AMS now keeps them in its document settings | — |
| `barcode-configuration.php` | none (retired) | Barcode prefix and code (`codigosbarras` tipo 01); AMS now keeps them in its document settings | — |
| `cash-receipt.php` | `ClearanceCertificateController` | Reads a cash receipt | — |
| `treasury-bank-accounts.php` | `AgreementPaymentController` | Active bank accounts | — |
| `ams-outbox-flush.php` | AMS, every minute | Sends AMS the notices it still lacks; answers `sent`, `failed`, `pending`, `oldest_at` | `ams_salidas` |
| `health.php` | AMS admin bridge check | Contract, capabilities, missing accounts, open period, waiting notices | — |

The mirror payload names each year's amounts after the AMS detail types
(`property`, `fire_department`, `environmental` and their interest); the old
`predial`/`bomberil`/`ambiental` keys are accepted until the cutover.

The endpoints that book a voucher take a dry run, but for
`ica-electronic-payment-voucher.php`, which checks and moves the installment in
one step. All of them write `ams_registro_contable` besides the tables above.

**Booking cycles.** AMS can reverse a document and book it again. It numbers
each round from 0 in `booking_cycle` (0 when omitted; the reversal of an
electronic payment requires it), and `RegistroContable` keeps a row per cycle
(see [architecture.md](architecture.md#what-was-booked-for-ams)):

- booking an active booking answers `already_processed` and, for a higher
  cycle, takes that cycle;
- once a cycle is reversed, only a higher one books again; that one or a lower
  answers 409 `data.booking_reversed` (with `already_reversed`), so a late
  replay never books;
- reversing cycle N undoes the active booking of cycle N or lower, never of a
  higher one. It answers `reversed`, `already_reversed` or
  `nothing_to_reverse`, or 422 with the reason when it is refused;
- AMS reverses an electronic payment, not each ICA installment it paid: they are
  undone together, and one that arrives later is refused.

The type 34 voucher of an agreement payment has the payment's number while it
is free, and the next free one otherwise, taken under a lock
(`Acuerdos\NumeracionAbonos`): a payment registered at the desk (`tesoabono`) has
that number, or this same payment was booked with it before and reversed. The
accounting reports join headers and lines by number, so a number that ever had a
voucher is not given again, and an annulled voucher keeps its lines. The number
it took is answered as `tipo_comp` and `numerotipo` and kept in the registry's
`referencia` (a booking without it has the payment's), and the voucher's
description starts with the AMS payment: "Abono AMS n.° 31: …". The desk takes
its next number after both series. A 2034 with the number of an AMS payment is
not its reversal (`ComprobanteReader::stands()`).

**Budget lines stay.** Annulling a receipt, here or at the desk, never deletes or
zeroes its `pptorecibocajappto` lines: it marks the receipt `N`, and every report
of the income budget leaves out the lines of a receipt in `N` or `R`. A query of
that table that adds amounts must join `tesoreciboscaja` and do the same.

**Annulled by staff first.** A reversal whose receipt or voucher staff already
annulled is accepted and only closes the booking. An ICA installment is not
given back twice: `PagoElectronicoReversal` looks at the count and at the active
receipts of the liquidation.

`tesoindustria.pagos` only counts installments, so an ICA installment can be
given back only while it is the last one paid. With later ones paid the
reversal answers 422 until those are reversed, newest first.

### The AMS client (`ams/`)

`ams/PropertyTax.php` calls AMS's `financiero/property-tax` routes, under
`/office/api/financiero` (`AMS_API_PATH` in `ams/Helpers.php`):

| Method | AMS route | Legacy caller |
|---|---|---|
| `searchProperties`, `getPropertyOwners` | `GET properties`, `…/owners` | historical property tax search and PDF (`teso-historicoBuscar.php`, `teso-historicoPredialPdf.php`) |
| `lookupProperty`, `getAssessments` | `GET properties/lookup`, `…/{id}/assessments` | agreement edit screen (retired; its listing still loads) |
| `bulkAssessments` | `GET properties/bulk-assessments` | `teso-causacionpredial.php`, `teso-reconocimientoPredial.php` |
| `getUnconvertedAccountStatements` | `GET account-statements?unconverted` | `EstadosCuentaAms`: agreement create screen |
| `softDeleteInvoice` | `DELETE invoices/{c}` | `teso-buscapredial.php` (guarded) |
| `getAccountStatement` | `GET account-statements/{c}` | `EstadosCuentaAms`: agreement create screen and the abono's settled years |
| `recordAgreementPayment`, `reverseAgreementPayment` | `POST` / `DELETE agreement-payments` | `AbonoAcuerdoService` |
| `generateExogenaReport` | `GET exogena-1476` | `teso-exogena1476.php`, `teso-exogena1476excel.php` |
| `getEnvironmentalRate` | `GET concepts/environmental` | `teso-reconocimientoPredial.php` |
| `getDocument`, `lookupDocuments`, `listDocuments` | `GET documents/{c}`, `POST documents/lookup`, `GET documents` | the cash desk reads the first through `AMS\BridgeClient`; re-post pages and reports move to them (phase 5) |
| `lookupAgreementPayments`, `listAgreementPayments` | `POST agreement-payments/lookup`, `GET agreement-payments` | none yet; receipt views, abono re-post, daily close |
| `getPropertyDebt`, `listPropertyDebts` | `GET property-debt`, `GET property-debts` | none yet; account statement, arrears, portfolio and collection reports |
| `searchPropertyDirectory`, `lookupProperties`, `getPropertyHistory` | `GET property-directory`, `POST property-directory/lookup`, `GET property-directory/history` | none yet; pickers, property listings, collection letters, history |
| `listSettlements` | `GET settlements` | none yet; write-off report |

`getAssessment`, `createAgreement`, `getAgreement`, `annulAgreement`,
`createAuthorizedInvoice`, `recordPaymentReceipt`, `reversePaymentReceipt`,
`reverseInvoicePayment` and `reverseInvoicePaymentIfRecorded` have no caller left
in financiero. Receipts, their reversals and the annulment of an
invoice go through the outbox, and an authorized invoice is asked for with
`AMS\BridgeClient` (`FacturaVigenciasSaldadas`).

AMS's Office pages are hosted in financiero as modules, not page by page: the
"Predial" menu link opens `/ams-treasury`, which embeds AMS's treasury module
and mirrors its address, title and navigation (see `docs/ams-modules.md`).
`teso-reporteacuerdosdepago` is the only older per-page embed left in the
property tax area. Property tax settings, statutes and the retired per-page
embeds (`teso-ams-*`, `teso-paz-y-salvo`, `teso-predial-autorizado`,
`teso-gestionclasificacionpredial`) are reached from that module.

## Legacy flows

### Cash desk

- **Recibo de caja** (`tesoreria/recaudos/recibos-caja/crear`, which replaced
  `teso-recibocaja.php`): asks AMS for the debt (`DeudaPredial`) and writes it
  over the copy. Saving asks again, locks the copy, checks for a duplicate
  receipt, inserts `tesoreciboscaja`, marks the copy paid, sets
  `tesoprediosavaluos.pago`, books type 5 plus the budget from
  `tesoingresos_predial_det` and `conceptoscontables_det`, and queues the notice
  for AMS, which is sent after the commit.
- **Ver / imprimir** (`tesoreria/recaudos/recibos-caja/ver`, `ReciboCajaPdf`): read
  the receipt, the mirror and the gen-1 agreement tables.
- **Anular** (from Ver, in `tesoreria/recaudos/recibos-caja`,
  `Modules\Tesoreria\ReciboCaja\ReciboCajaAnnulment`, which replaced
  `teso-anularecibocaja.php`), **Buscar** (`teso-buscarecibocaja.php`) and
  **re-post search** (`cont-buscarecibocaja-reflejar.php`): annul the voucher
  and the receipt, whose budget lines stay, reopen the copy
  (`ReciboPredialAnnulment`) and queue the notice for AMS. Anular refuses what
  is undone in AMS (`OrigenRecibo::undoneInAms()`): electronic payments, ICA
  payment slips and agreement payments.
- **Cierre diario** (`tesoreria/recaudos/cierre-caja`,
  `Modules\Tesoreria\CierreCaja`): reads receipts, the mirror's year detail and
  `tesoabono`; writes `tesocierrecaja`. It replaced `teso-cierrecaja.php` and
  `teso-cierrecajaver.php`, deleted on 2026-12-26.
- **Cambio de banco** (`tesoreria/cambio-banco/*`; the legacy
  `teso-modificabancos.php` and `tesoreria/modificarbanco_*` were deleted on
  2026-12-20).
- **Bank file** (`teso-planos.php`, deleted on 2026-12-20, and
  `teso-planosmasivo.php`): retired. They paid
  invoices without AMS and the mass version does not parse on PHP 7.4.

The cash-desk readers of the mirror are rewired to AMS reads before the
mirror is dropped.

### Accrual (causación / reconocimiento)

- **Reconocimiento de Liquidaciones** (menu `tesoreria/predial/reconocimiento`,
  `routes/tesoreria.php` → `Modelos/Tesoreria/Predial/ReconocimientoLiquidacionModel.php`):
  reads paid mirror rows and books type 1 vouchers.
- **Reconocimiento predial** (`tesoreria/reconocimiento_predial/…`) and
  **causación** (`teso-causacionpredial.php`): read AMS `bulkAssessments`
  (and the environmental rate) and book type 1.

### Re-post (reflejar) pages

`cont-recibocaja-reflejar.php`, `ccp-recibocaja-reflejarppto.php` and
`presu-reflejarrecibosmasivo.php` rebuild receipt vouchers and budget lines from
the mirror, `tesopredios` and the gen-1 agreement tables;
`cont-abono-reflejar.php` re-posts abonos; `cont-prescripcion-reflejar.php`,
`cont-exoneracion-reflejar.php`, `cont-exentos-reflejar.php` and the
`teso-busca*-reflejar.php` pages re-post gen-1 write-offs. The `presu-*` copies
that use the removed `mysql_*` functions are retired.

### Agreements and payments

Payment agreements are kept in financiero until AMS's agreement endpoints reach
production. `tesoreria/predial_acuerdos/crear` makes an agreement from an AMS
account statement created that day: it stores the statement's consecutive in
`tesoacuerdopredial.recibo` and the property's latest main owner, both read
from AMS. `tesoreria/predial_abonos/crear` records and reverses abonos with
`AbonoPredialRecorder` (above): `tesoabono*`, the type 1 receipt, vouchers 34 /
2034 and 5 / 2005, and an AMS invoice for the years they settle.
`tesoreria/predial_abonos/buscar` and `editar` list and show abonos; owner
names and appraisals come from AMS's property directory.

### Liquidations, property master and rates

Liquidation (`teso-predial.php`, `teso-predial_manual.php`, `teso-buscapredial.php`),
authorized liquidation (`teso-autorizapredial.php`), pre-liquidation
(`teso-preliquidacionmax.php`), property and appraisal editors
(`teso-predialcrear.php`, `teso-predialactualizar.php`, `teso-importapredial.php`,
`teso-actualizaravaluos.php`, `teso-estratificacion.php`) and the rate and
discount editors (`teso-tasasinteres`, `teso-descincentivos`, `teso-tarifaspredial`,
`teso-clasificapredios*` and their edit pages) are guarded. Read-only screens in
this area (`teso-predialver`, `teso-predialhistorico`, `teso-estadocuenta*`,
`teso-historicoPredial`, the `catastral-ventana*` pickers, `ws/detalle_predial*`)
still read gen-1 tables or AMS and are rewired before the drop. The income chart
editors stay in financiero, as they configure accounting: they moved to
`tesoreria/ingresos/predial/` (buscar, crear, editar;
[es/ingresos-predial.md](es/tesoreria/ingresos-predial.md)). Their lines
(`tesoingresos_predial_det`, latest `vigencia`) are what AMS's property tax
receipts are posted with.

### Write-offs

`teso-prescripciones.php`, `teso-buscaprescripciones.php`,
`teso-exoneracionpredios.php` and `teso-buscaexoneraciones.php` are guarded; AMS
forgiveness and exemptions post vouchers 18, 32 and 33 through the endpoints
above. The Prescripciones report (`Modules\Tesoreria\Informe`) still reads `tesoprescripciones*`.

### Collections and reports

Citation, enforced-collection and persuasive reports and their PDFs
(`teso-buscareportecitacion`, `teso-buscareportemandamiento`,
`teso-reportecobropredial_masivo`, `pdfcitacion*`, `pdfcobropredial_masivo*`,
`pdfpersuasivo`), the portfolio and property tax reports
(`teso-reportecarterapredial`, `teso-reportepredial*`, `teso-reportepredios`
and Predial recaudado in `Modules\Tesoreria\Informe`) read the gen-1 tables and are rewired to AMS
reads. `teso-reportecobropredial.php` is guarded (it wrote `tesocobropredial`).
Exogenous report 1476 (`teso-exogena1476*.php`) already reads AMS.

### Other modules

- `Modelos/Contabilidad/Herramientas/EstadoComprobantes/ReportePredialReciboCajaModel.php`
  (accounting voucher status) joins the mirror and receipts.
- `Modelos/Presupuesto/Reportes/Detalle/AuxiliarIngresosModel.php`,
  `presupuesto_ccpet/auxiliar_cuenta_ingresos/ccp-auxiliarIngresos.php` and
  `ccp-informescgr.php` read the payer from the mirror or `tesopredios`.
- Public utilities: `serv-estratificacion.php` reads and updates `tesopredios`,
  `serv-buscarfacturas.php` reads it.
- `funciones.inc` keeps gen-1 helpers (`generaReporteSinPagos`,
  `anularprediales`, `obtenerNombreZona`, `buscarCodigoCatastralAbono`) used by
  the older reports.

### Settings in `tesoparametros`

The table stays: almost every financiero module reads it (cash, bridge,
transfer and petty cash accounts, payment settings, treasurer, ICA settings).
Its property tax columns need no AMS copy: `interespredial` (interest mode),
`age_prespred` (prescription years) and `cobro_bomberil` (fire surcharge rate)
are owned in AMS by the statutes, their concept rates and the art. 817 rule,
and only the gen-1 screens read them. `cobro_ambiental` is still read by the
legacy cash desk (`teso-recibocaja.php`); the bridge and agreement payment
receipts budget the property tax by AMS's own rule instead (the environmental
surcharge is excluded in the years AMS charged it).

AMS keeps its own copy of the settings its documents print, in its property
tax document settings: the treasurer (`nombreteso`), the statute articles
(`configbasica.art_predial` / `art_notificacion`), the clearance signer
(`firmaspdf_det` idfirmas 8) and the barcode prefix and code (`codigosbarras`
tipo 01). `treasury:import-document-settings` copies them once.

## Retired and guarded screens

- **Guarded** screens open but stop at their save or annul branch with
  `RetiredScreen` and name the AMS page to use. Their file starts with a
  `RETIRED` docblock.
- **Retired** files are dead (unlinked copies, files that use the removed
  `mysql_*` functions, payroll pages with pasted property tax code). They keep a
  `RETIRED` docblock giving the reason. The unlinked root pages
  (`teso-bancopredial`, `teso-buscarecibocajabanco`, `teso-planos`,
  `teso-predial_autoriza`, `teso-recibocajabancover`) were deleted on
  2026-12-20; git history keeps them.

## Testing

`tests/Unit` holds PHPUnit tests for the autoloaded code. They need PHP 8.3+
for PHPUnit, and the database cases need a MariaDB/MySQL server the user can
create databases on, given by `PROPERTY_TAX_TEST_DB_HOST`, `_PORT`, `_USER` and
`_PASSWORD` (skipped otherwise). The code itself must also pass `php -l` on PHP
7.4. `composer.json` pins the platform to PHP 7.4.33, so the lock only holds
packages production can install; PHPUnit and Pint are not Composer
dependencies and run from a global install on PHP 8.

## Appendix: file inventory

Every file outside `vendor/` that runs SQL on a property tax table, calls AMS
for property tax, or hosts an AMS property tax page, from a scan of the code.
Status: **live** reachable from an active menu option; **guarded** writes
blocked; **retired** dead, kept with a docblock; **endpoint** called by AMS;
**client** AMS client code; **no active menu** opens only by URL, from an
inactive menu option or as a helper; **moved** now lives under `app/`.

### Autoloaded code

| File | Status | Tables | Writes |
|---|---|---|---|
| `app/Http/JsonResponse.php` | autoloaded | — | — |
| `modules/Tesoreria/ImpuestoPredial/Contabilizacion/ContabilizacionReciboCaja.php` | autoloaded | `conceptoscontables_det`, `tesoingresos_predial`, `tesoingresos_predial_det` | `comprobante_cab`, `comprobante_det`, `pptorecibocajappto`, `tesoreciboscaja`, `tesoreciboscaja_det` |
| `modules/Tesoreria/ImpuestoPredial/Contabilizacion/ContabilizacionLiquidacion.php` | autoloaded | `conceptoscontables_det`, `configbasica` | `comprobante_cab`, `comprobante_det` |
| `modules/Tesoreria/ImpuestoPredial/Acuerdos/AbonoAcuerdoService.php` | autoloaded | `tesoabono`, `tesoabono_det`, `tesoacuerdopredial`, `tesoacuerdopredial_det`, `tesoparametros`, `tesoreciboscaja` | `tesoabono`, `tesoabono_det`, `tesoacuerdopredial_det`, `tesoreciboscaja`, `tesoreciboscaja_det`, `comprobante_cab`, `comprobante_det`, `pptorecibocajappto` |
| `modules/Tesoreria/ImpuestoPredial/Acuerdos/AcuerdoPredialRecorder.php` | autoloaded | `tesoacuerdopredial` | `tesoacuerdopredial`, `tesoacuerdopredial_det`, `tesoacuerdopredial_pagos` |
| `modules/Tesoreria/ImpuestoPredial/Acuerdos/AbonoPredialRecorder.php` | autoloaded | `tesoabono`, `tesoabono_det`, `tesoacuerdopredial`, `tesoacuerdopredial_det`, `tesobancosctas`, `tesoparametros`, `tesoreciboscaja` | `tesoabono`, `tesoabono_det`, `tesoacuerdopredial_det`, `tesoprediosavaluos`, `tesoliquidapredial`, `tesoreciboscaja`, `tesoreciboscaja_det`, `comprobante_cab`, `comprobante_det`, `pptorecibocajappto`, `ams_salidas` |
| `modules/Tesoreria/ImpuestoPredial/Acuerdos/FacturaVigenciasSaldadas.php` | autoloaded | — | `ams_salidas` |
| `modules/Tesoreria/ImpuestoPredial/ReciboPredialAnnulment.php` | autoloaded | `tesoacuerdopredial`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesoprediosavaluos` | `tesoacuerdopredial`, `tesoliquidapredial`, `tesoprediosavaluos` |
| `modules/Tesoreria/ImpuestoPredial/RetiredScreen.php` | autoloaded | — | — |
| `modules/Tesoreria/PuenteAms/CopiaLiquidacion.php` | autoloaded | `tesoliquidapredial`, `tesoliquidapredial_det`, `tesoliquidapredial_desc`, `tesoprediosavaluos`, `tesoreciboscaja` | the same but `tesoreciboscaja` |
| `modules/Tesoreria/PuenteAms/CopiaEnviada.php` | autoloaded | (`CopiaLiquidacion`), `ams_salidas` | (`CopiaLiquidacion`) |
| `modules/Tesoreria/PuenteAms/SalidasRepository.php` | autoloaded | `ams_salidas` | the same |
| `modules/Tesoreria/PuenteAms/RegistrosPuente.php` | autoloaded | `tesoliquidapredial`, `tesoreciboscaja`, `ams_registro_contable`, `comprobante_cab`, `comprobante_det`, `ams_salidas` | — |
| `modules/Tesoreria/PuenteAms/RegistroContable.php`, `RegistroAnterior.php` | autoloaded | `ams_registro_contable`, `ams_electronic_payment_vouchers`, `ams_ica_payment_vouchers`, `ams_agreement_payment_vouchers`, `ams_settlement_vouchers`, `ams_ica_tax_postings` | the same |
| `modules/Tesoreria/PagoElectronico/PagoElectronicoReversal.php` | autoloaded | `tesoindustria` | `tesoindustria`, `comprobante_cab`, `comprobante_det`, `pptorecibocajappto`, `tesoreciboscaja`, `tesoreciboscaja_det` |
| `modules/Tesoreria/ParametrosContables.php` | autoloaded | `tesoparametros` | — |

### Endpoints AMS calls

| File | Status | Tables | Writes |
|---|---|---|---|
| `api/agreement-payment-voucher-reversal.php` | endpoint | (`RegistroContable`) | `comprobante_cab`, `comprobante_det`, `pptorecibocajappto`, `tesoreciboscaja`, `tesoreciboscaja_det` |
| `api/agreement-payment-voucher.php` | endpoint | (`RegistroContable`) | `comprobante_cab`, `comprobante_det` |
| `api/ams-outbox-flush.php` | endpoint | (`SalidasRepository`) | (`SalidasRepository`) |
| `api/barcode-configuration.php` | retired | — | — |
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
| `api/treasury-parameters.php` | retired | — | — |

### AMS client

| File | Status | Tables | Writes |
|---|---|---|---|
| `ams/ApiException.php` | client | — | — |
| `ams/Auth.php` | client | — | — |
| `ams/Client.php` | client | — | — |
| `ams/Embed.php` | client | — | — |
| `ams/Helpers.php` | client | — | — |
| `ams/PropertyTax.php` | client | — | — |

### Embedded AMS pages

| File | Status | Tables | Writes |
|---|---|---|---|
| `teso-amd-updateigac.php` | no active menu | — | — |
| `teso-ams-cartera_predials.php` | no active menu | — | — |
| `teso-ams-estadocuentas.php` | no active menu | — | — |
| `teso-ams-estatutos.php` | no active menu | — | — |
| `teso-ams-facturapredials.php` | live | — | — |
| `teso-ams-facturasmasivas.php` | no active menu | — | — |
| `teso-ams-facturaspersuasivas.php` | no active menu | — | — |
| `teso-ams-pdf_factura_masivas.php` | no active menu | `predio_informacions`, `predio_propietarios` | — |
| `teso-ams-prescripcion.php` | no active menu | — | — |
| `teso-ams-propertytax.php` | live | — | — |
| `teso-ams-updateigac.php` | no active menu | — | — |
| `teso-ams-uploadigac.php` | no active menu | — | — |
| `teso-gestionclasificacionpredial.php` | no active menu | — | — |
| `teso-paz-y-salvo.php` | no active menu | — | — |
| `teso-predial-autorizado.php` | no active menu | — | — |
| `teso-reporteacuerdosdepago.php` | live | — | — |

### Cash desk

| File | Status | Tables | Writes |
|---|---|---|---|
| `Modelos/Contabilidad/Herramientas/EstadoComprobantes/ReportePredialReciboCajaModel.php` | no active menu | `tesoliquidapredial` | — |
| `teso-anularecibocaja.php` (now in Ver, `Modules\Tesoreria\ReciboCaja`) | live | `tesoacuerdopredial`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesoprediosavaluos` | `comprobante_cab`, `comprobante_det`, `tesoacuerdopredial`, `tesoliquidapredial`, `tesoprediosavaluos`, `tesoreciboscaja` |
| `teso-anularrecibover.php` (now in Ver, `Modules\Tesoreria\ReciboCaja`) | live | `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios` | — |
| `teso-bancopredial.php` | deleted | `bancopredial` | `bancopredial` |
| `teso-buscarecibocaja-rg.php` | retired | `tesoliquidapredial` | `comprobante_cab`, `comprobante_det`, `pptorecibocajappto`, `tesoliquidapredial`, `tesoreciboscaja` |
| `teso-buscarecibocaja.php` | live | `tesoliquidapredial`, `tesoliquidapredial_det`, `tesoprediosavaluos` | `comprobante_cab`, `comprobante_det`, `pptorecibocajappto`, `tesoliquidapredial`, `tesoprediosavaluos`, `tesoreciboscaja` |
| `teso-buscarecibocajabanco.php` | deleted | `tesoliquidapredial`, `tesoliquidapredial_det`, `tesoprediosavaluos` | `comprobante_cab`, `comprobante_det`, `pptorecibocajappto`, `tesoliquidapredial`, `tesoprediosavaluos`, `tesoreciboscaja` |
| `teso-buscarecibocajaexcel.php` | no active menu | `tesoliquidapredial` | — |
| `teso-buscarecibocajaexcel1.php` | live | `tesoliquidapredial_det` | — |
| `teso-cierrecaja.php` | deleted | `tesoabono`, `tesoliquidapredial_det` | — |
| `teso-cierrecajaver.php` | deleted | `tesoabono`, `tesoliquidapredial_det`, `tesoreciboscaja` | — |
| `teso-modificabancos.php` | retired | `tesoliquidapredial` | — |
| `teso-planos.php` | deleted | `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios`, `tesoprediosavaluos` | `tesoliquidapredial`, `tesoprediosavaluos`, `tesoreciboscaja`, `tesoreciboscaja_det` |
| `teso-planosmasivo.php` | retired | `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios`, `tesoprediosavaluos` | `comprobante_cab`, `comprobante_det`, `pptorecibocajappto`, `tesoliquidapredial`, `tesoprediosavaluos`, `tesoreciboscaja`, `tesoreciboscaja_det` |
| `teso-recibocaja-regrabarppto.php` | retired | `tesoliquidapredial`, `tesoliquidapredial_det`, `tesoprediosavaluos` | `comprobante_det`, `pptorecibocajappto`, `tesoliquidapredial`, `tesoprediosavaluos`, `tesoreciboscaja` |
| `teso-recibocaja.php` | live | `predio_propietarios`, `predios`, `tesoabono`, `tesoliquidapredial` | `comprobante_det`, `pptorecibocajappto`, `tesoreciboscaja`, `tesoreciboscaja_det` |
| `teso-recibocajabancover.php` | deleted | `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios`, `tesoprediosavaluos` | `comprobante_cab`, `comprobante_det`, `pptorecibocajappto`, `tesoliquidapredial`, `tesoprediosavaluos`, `tesoreciboscaja`, `tesoreciboscaja_det` |
| `teso-recibocajault.php` | retired | `tesoliquidapredial`, `tesoliquidapredial_det`, `tesoprediosavaluos` | `comprobante_cab`, `comprobante_det`, `pptorecibocajappto`, `tesoliquidapredial`, `tesoprediosavaluos`, `tesoreciboscaja`, `tesoreciboscaja_det` |
| `teso-recibocajaver.php` | live | `predio_propietarios`, `predios`, `tesoacuerdopredial_det`, `tesoingresos_predial`, `tesoliquidapredial`, `tesoliquidapredial_det` | `tesoreciboscaja` |
| `teso-recibocajaverestahoy2109.php` | no active menu | `tesoliquidapredial_det` | `comprobante_cab` |
| `teso-recibocajaverll.php` | no active menu | `tesoliquidapredial_det` | — |
| `teso-recibocajavermu1.php` | no active menu | `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios` | — |
| `teso-recibocajaverult.php` | no active menu | `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios` | — |
| `tesoreria/modificarbanco_ingresos/buscar/teso-ingresosBuscar.php` | deleted | `tesoliquidapredial` | — |
| `tesoreria/modificarbanco_ingresos/editar/teso-ingresosEditar.php` | deleted | `tesoliquidapredial` | `comprobante_det` |
| `tesoreria/modificarbanco_recibocaja/buscar/teso-reciboCajaBuscar.php` | deleted | `tesoliquidapredial` | — |
| `tesoreria/modificarbanco_recibocaja/editar/teso-reciboCajaEditar.php` | deleted | `tesoingresos_predial`, `tesoliquidapredial` | `comprobante_det`, `tesoreciboscaja` |

### Accounting, accrual and re-post

| File | Status | Tables | Writes |
|---|---|---|---|
| `Modelos/Tesoreria/Predial/ContabilidadPredialSaldada.php` | moved | `ams_settlement_vouchers` | `ams_settlement_vouchers`, `comprobante_cab`, `comprobante_det` |
| `Modelos/Tesoreria/Predial/ContabilidadPredialShared.php` | moved | `tesoingresos_predial`, `tesoingresos_predial_det` | `comprobante_cab`, `comprobante_det`, `pptorecibocajappto`, `tesoreciboscaja`, `tesoreciboscaja_det` |
| `Modelos/Tesoreria/Predial/ReconocimientoLiquidacionModel.php` | no active menu | `tesoliquidapredial`, `tesoliquidapredial_det` | `comprobante_cab`, `comprobante_det` |
| `routes/tesoreria.php` | live | — | — |
| `ccp-informescgr.php` | no active menu | `tesoliquidapredial`, `tesopredios` | — |
| `ccp-recibocaja-reflejarppto.php` | live | `tesoingresos_predial`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios` | `pptorecibocajappto` |
| `cont-buscarecibocaja-reflejar.php` | live | `tesoliquidapredial`, `tesoliquidapredial_det`, `tesoprediosavaluos` | `comprobante_cab`, `comprobante_det`, `pptorecibocajappto`, `tesoliquidapredial`, `tesoprediosavaluos`, `tesoreciboscaja` |
| `cont-recibocaja-reflejar.php` | live | `tesoliquidapredial`, `tesoliquidapredial_desc`, `tesoliquidapredial_det` | `comprobante_cab`, `comprobante_det` |
| `cont-reflejarrecibosmasivo.php` | retired | `tesoacuerdopredial`, `tesoacuerdopredial_det`, `tesoacuerdopredial_pagos`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios`, `tesoprediosavaluos` | `comprobante_cab`, `comprobante_det`, `tesoprediosavaluos`, `tesoreciboscaja` |
| `presu-buscarecibocaja-reflejar.php` | retired | `tesoliquidapredial`, `tesoliquidapredial_det`, `tesoprediosavaluos` | `comprobante_cab`, `comprobante_det`, `pptorecibocajappto`, `tesoliquidapredial`, `tesoprediosavaluos`, `tesoreciboscaja` |
| `presu-recibocaja-reflejar.php` | retired | `tesoacuerdopredial`, `tesoacuerdopredial_det`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios`, `tesoprediosavaluos` | `pptorecibocajappto`, `tesoprediosavaluos`, `tesoreciboscaja` |
| `presu-recibocaja-reflejarppto.php` | retired | `tesoacuerdopredial_det`, `tesoacuerdopredial_pagos`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesoprediosavaluos` | `pptorecibocajappto`, `tesoliquidapredial`, `tesoprediosavaluos` |
| `presu-recibocajap-reflejarppto.php` | retired | `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios`, `tesoprediosavaluos` | `comprobante_det`, `pptorecibocajappto`, `tesoliquidapredial`, `tesoprediosavaluos`, `tesoreciboscaja` |
| `presu-reflejarrecibosmasivo.php` | live | `tesoliquidapredial`, `tesoliquidapredial_det` | `pptorecibocajappto` |
| `teso-causacionpredial.php` | live | `tesoingresos_predial_det` | `comprobante_cab`, `comprobante_det` |
| `teso-reconocimientoPredial.php` | no active menu | — | — |
| `tesoreria/reconocimiento_predial/buscar/teso-reconocimientoPredial.php` | no active menu | — | `comprobante_cab`, `comprobante_det` |

### Agreements and payments

| File | Status | Tables | Writes |
|---|---|---|---|
| `abonos-ventana.php` | no active menu | `tesoacuerdopredial` | — |
| `cont-abono-reflejar.php` | live | `tesoabono`, `tesoabono_det`, `tesoacuerdopredial_det` | `comprobante_cab`, `comprobante_det` |
| `reversar-abono.php` | no active menu | `tesoabono` | — |
| `teso-abonosPredialExcel.php` | live | `tesoabono` | — |
| `teso-pdfrecaudostrans.php` | live | `tesoacuerdopredial` | — |
| `teso-pdfsinrecaja.php` | live | `tesoacuerdopredial` | — |
| `tesoreria/predial_abonos/buscar/teso-abonosPredialBuscar.php` | live | `tesoabono`, `tesoacuerdopredial`, `tesoreciboscaja` | `tesoabono` |
| `tesoreria/predial_abonos/crear/teso-abonosPredialCrear.php` | live | `tesoabono`, `tesoacuerdopredial`, `tesoacuerdopredial_det`, `tesoacuerdopredial_pagos`, `tesobancosctas` | — (`AbonoPredialRecorder`) |
| `tesoreria/predial_abonos/editar/teso-abonosPredialEditar.php` | live | `tesoabono`, `tesoabono_det`, `tesoacuerdopredial`, `tesoacuerdopredial_det` | — |
| `tesoreria/predial_acuerdos/buscar/teso-acuerdosPredialBuscar.php` | guarded | `tesoabono`, `tesoacuerdopredial`, `tesoacuerdopredial_pagos` | `tesoacuerdopredial` |
| `tesoreria/predial_acuerdos/crear/teso-acuerdosPredialCrear.php` | live | — | — (`AcuerdoPredialRecorder`) |
| `tesoreria/predial_acuerdos/editar/teso-acuerdosPredialEditar.php` | retired | `tesoacuerdopredial`, `tesoacuerdopredial_det`, `tesoacuerdopredial_pagos` | — |

### Liquidations and account statements

| File | Status | Tables | Writes |
|---|---|---|---|
| `pdfpredial.php` | live | `bancopredial`, `tesodescuentoincentivo` | — |
| `teso-autorizapredial.php` | guarded | `tesoautorizapredial`, `tesoautorizapredial_det`, `tesodescuentoincentivo`, `tesotasainteres` | `tesoautorizapredial`, `tesoautorizapredial_det` |
| `teso-autorizapredial01.php` | retired | `estratos`, `rangoavaluos`, `tesoautorizapredial`, `tesoautorizapredial_det`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial` | `tesoautorizapredial`, `tesoautorizapredial_det` |
| `teso-autorizapredialmirar.php` | live | `estratos`, `rangoavaluos`, `tesoautorizapredial`, `tesoautorizapredial_det`, `tesopredios` | — |
| `teso-buscaactualizapredial.php` | retired | `tesoliquidapredial`, `tesoliquidapredial_det` | `tesoliquidapredial`, `tesoliquidapredial_det` |
| `teso-buscaautorizapredial.php` | live | `tesoautorizapredial`, `tesoautorizapredial_det` | — |
| `teso-buscaigac.php` | retired | `tesoliquidapredial`, `tesoliquidapredial_det` | `tesoliquidapredial`, `tesoliquidapredial_det` |
| `teso-buscapredial.php` | guarded | `tesoliquidapredial`, `tesoliquidapredial_det` | `tesoliquidapredial`, `tesoliquidapredial_det` |
| `teso-buscapredial01.php` | retired | `tesoliquidapredial`, `tesoliquidapredial_det` | `tesoliquidapredial`, `tesoliquidapredial_det` |
| `teso-buscapredial2.php` | retired | `tesoliquidapredial`, `tesoliquidapredial_det` | `tesoliquidapredial` |
| `teso-estadocuenta-masivo.php` | live | `estratos`, `tesodescuentoincentivo`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial`, `tesotasainteres` | — |
| `teso-estadocuenta.php` | live | `estratos`, `rangoavaluos`, `tesoacuerdopredial`, `tesoacuerdopredial_det`, `tesodescuentoincentivo`, `tesoingresos_predial_det`, `tesoliquidapredial`, `tesopredios`, `tesoprediosavaluos`, `tesotasainteres` | — |
| `teso-estadocuenta01.php` | no active menu | `estratos`, `tesodescuentoincentivo`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial`, `tesotasainteres` | — |
| `teso-estadocuentamasivo.php` | no active menu | `estratos`, `rangoavaluos`, `tesodescuentoincentivo`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial`, `tesotasainteres` | — |
| `teso-facturacion.php` | no active menu | `tesoacuerdopredial`, `tesopredios`, `tesoprediosavaluos` | — |
| `teso-historicoPredial.php` | live | — | — |
| `teso-historicoPredialPdf.php` | live | `tesoliquidapredial`, `tesoliquidapredial_det` | — |
| `teso-liquidapredialexcel.php` | live | `tesoliquidapredial`, `tesoliquidapredial_desc`, `tesoliquidapredial_det`, `tesoprediosavaluos` | — |
| `teso-liquidapredialexcel1.php` | live | `tesoliquidapredial`, `tesoliquidapredial_det` | — |
| `teso-predial-ANT.php` | retired | `estratos`, `rangoavaluos`, `tesodescuentoincentivo`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial`, `tesotasainteres` | `tesoliquidapredial`, `tesoliquidapredial_det` |
| `teso-predial-manual.php` | retired | `estratos`, `rangoavaluos`, `tesoacuerdopredial`, `tesoacuerdopredial_det`, `tesoautorizapredial`, `tesoautorizapredial_det`, `tesodescuentoincentivo`, `tesoliquidapredial`, `tesoliquidapredial_desc`, `tesoliquidapredial_det`, `tesopredios`, `tesoprediosavaluos`, `tesotasainteres` | `tesoautorizapredial`, `tesoautorizapredial_det`, `tesoliquidapredial`, `tesoliquidapredial_desc`, `tesoliquidapredial_det` |
| `teso-predial.php` | guarded | `tesoautorizapredial`, `tesoautorizapredial_det`, `tesodescuentoincentivo`, `tesoingresos_predial_det`, `tesoliquidapredial`, `tesoliquidapredial_desc`, `tesoliquidapredial_det`, `tesotasainteres` | `tesoautorizapredial`, `tesoautorizapredial_det`, `tesoliquidapredial`, `tesoliquidapredial_desc`, `tesoliquidapredial_det` |
| `teso-predial01.php` | retired | `estratos`, `rangoavaluos`, `tesoautorizapredial`, `tesoautorizapredial_det`, `tesodescuentoincentivo`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial`, `tesotasainteres` | `tesoautorizapredial`, `tesoautorizapredial_det`, `tesoliquidapredial`, `tesoliquidapredial_det` |
| `teso-predial2.php` | retired | `estratos`, `rangoavaluos`, `tesoautorizapredial`, `tesoautorizapredial_det`, `tesodescuentoincentivo`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial`, `tesotasainteres` | `tesoautorizapredial`, `tesoautorizapredial_det`, `tesoliquidapredial`, `tesoliquidapredial_det` |
| `teso-predial_ACTUAL.php` | retired | `estratos`, `rangoavaluos`, `tesodescuentoincentivo`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial`, `tesotasainteres` | `tesoliquidapredial`, `tesoliquidapredial_det` |
| `teso-predial_autoriza.php` | deleted | `teso_clasificapredios`, `tesoautorizapredial`, `tesoautorizapredial_det`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios` | `tesoautorizapredial`, `tesoliquidapredial`, `tesoliquidapredial_det` |
| `teso-predial_manual.php` | guarded | `estratos`, `rangoavaluos`, `tesodescuentoincentivo`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial`, `tesotasainteres` | `tesoliquidapredial`, `tesoliquidapredial_det` |
| `teso-predialactualizar.php` | guarded | `estratos`, `rangoavaluos`, `tesopredios`, `tesoprediosavaluos`, `tesopredioshistorico` | `tesopredios`, `tesoprediosavaluos`, `tesopredioshistorico` |
| `teso-predialactualizarliqui.php` | retired | `estratos`, `rangoavaluos`, `tesoauditapredial`, `tesodescuentoincentivo`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios`, `tesoprediosavaluos`, `tesotasainteres` | `tesoauditapredial`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesoreciboscaja`, `tesoreciboscaja_det` |
| `teso-predialcrear.php` | guarded | `estratos`, `tesopredios`, `tesoprediosavaluos`, `tesopredioshistorico` | `tesopredios`, `tesoprediosavaluos`, `tesopredioshistorico` |
| `teso-predialhistorico.php` | live | `tesopredioshistorico` | — |
| `teso-predialver.php` | live | `estratos`, `rangoavaluos`, `tesodescuentoincentivo`, `tesoliquidapredial`, `tesoliquidapredial_desc`, `tesoliquidapredial_det`, `tesopredios`, `tesotarifaspredial` | — |
| `teso-prefacturacion.php` | live | `tesopredios`, `tesoprediosavaluos` | — |
| `teso-preliquidacionmasver.php` | live | `tesopreliquidacion`, `tesopreliquidacion_gen` | — |
| `teso-preliquidacionmax.php` | guarded | `estratos`, `tesodescuentoincentivo`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesopredios`, `tesoprediosavaluos`, `tesopreliquidacion`, `tesopreliquidacion_gen`, `tesotarifaspredial` | `tesopreliquidacion`, `tesopreliquidacion_gen` |
| `tesoreria/historico_predial/buscar/teso-historicoBuscar.php` | live | `tesoliquidapredial`, `tesoliquidapredial_det` | — |

### Property master

| File | Status | Tables | Writes |
|---|---|---|---|
| `catastral-ventana.php` | live | `tesopredios` | — |
| `catastral-ventana01.php` | live | `teso_clasificapredios`, `tesopredios` | — |
| `catastral-ventana02.php` | live | `tesopredios` | — |
| `catastral-ventana2.php` | live | `tesopredios` | — |
| `catastral-ventana3.php` | no active menu | `tesopredios` | — |
| `catastral-ventana4.php` | live | `tesopredios` | — |
| `catastral-ventanaf.php` | live | `tesopredios` | — |
| `pdfcertificadoexistencia.php` | live | `tesopredios` | — |
| `proceso-ventana1.php` | live | `tesoprediosavaluos` | — |
| `teso-actualizaravaluos - copia.php` | retired | `tesopredios`, `tesoprediosavaluos` | `tesoprediosavaluos` |
| `teso-actualizaravaluos.php` | guarded | `teso_clasificapredios`, `tesopredios`, `tesoprediosavaluos` | `tesopredios`, `tesoprediosavaluos` |
| `teso-estratificacion.php` | guarded | `estratos`, `teso_clasificapredios`, `tesopredios`, `tesoprediosavaluos` | `tesopredios`, `tesoprediosavaluos` |
| `teso-estratificacionbuscar.php` | live | `rangoavaluos`, `teso_clasificapredios`, `tesopredios` | — |
| `teso-importapredial.php` | guarded | `tesopredios`, `tesoprediosavaluos` | `tesopredios`, `tesoprediosavaluos` |
| `teso-importapredialb.php` | retired | `tesoprediosavaluos` | `tesoprediosavaluos` |
| `teso-reporteestratificacion.php` | live | `rangoavaluos`, `teso_clasificapredios`, `tesopredios` | — |
| `teso-reportepredios.php` | live | `tesopredios` | — |
| `teso-reportexpredio.php` | no active menu | `estratos`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial` | — |
| `vue/tesoreria/teso-certificadoexistencia.php` | live | `tesopredios` | — |
| `ws/detalle_predial.php` | live | `tesoprediosavaluos` | — |
| `ws/detalle_predial_acumulado.php` | no active menu | `tesoprediosavaluos` | — |

### Rates and income chart

| File | Status | Tables | Writes |
|---|---|---|---|
| `teso-TasaDeInteres.php` | no active menu | `tesotasainteres` | — |
| `teso-buscadescincentivos.php` | live | `tesodescuentoincentivo` | — |
| `teso-buscadescincentivosexcel.php` | live | `tesodescuentoincentivo` | — |
| `teso-buscatasasinteres.php` | no active menu | `tesotasainteres` | — |
| `teso-buscaunidad.php` | no active menu | `tesounidadpred` | — |
| `teso-clasificapredios.php` | no active menu | `teso_clasificapredios` | — |
| `teso-clasificaprediosedita.php` | guarded | `teso_clasificapredios` | `teso_clasificapredios` |
| `teso-clasificaprediosguarda.php` | guarded | `teso_clasificapredios` | `teso_clasificapredios` |
| `teso-descincentivos.php` | guarded | `tesodescuentoincentivo` | `tesodescuentoincentivo` |
| `teso-editadescincentivos.php` | guarded | `tesodescuentoincentivo` | `tesodescuentoincentivo` |
| `teso-editatarifaspredial.php` | guarded | `estratos`, `teso_clasificapredios`, `tesotarifaspredial` | `teso_clasificapredios`, `tesotarifaspredial` |
| `teso-editatasasinteres.php` | guarded | `tesotasainteres` | `tesotasainteres` |
| `teso-editaunidad.php` | no active menu | `tesounidadpred` | `tesounidadpred` |
| `teso-procesotasa.php` | retired | `estratos`, `teso_clasificapredios`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial`, `tesounidadpred` | `tesoprediosavaluos` |
| `teso-tarifaspredial.php` | guarded | `estratos`, `teso_clasificapredios`, `tesotarifaspredial` | `teso_clasificapredios`, `tesotarifaspredial` |
| `teso-tasasinteres.php` | guarded | `tesotasainteres` | `tesotasainteres` |
| `teso-unidad.php` | no active menu | `tesounidadpred` | `tesounidadpred` |
| `tesoreria/predial/teso-editaunidadpredial.php` | no active menu | `teso_tipos_unidad` | — |
| `tesoreria/predial/teso-tiposunidadpredial.php` | no active menu | `teso_tipos_unidad` | `teso_tipos_unidad` |
| `tesoreria/predial/teso-unidadpredial.php` | no active menu | `teso_tipos_unidad` | — |

### Write-offs

| File | Status | Tables | Writes |
|---|---|---|---|
| `cont-exentos-reflejar.php` | live | `estratos`, `rangoavaluos`, `tesoexentos`, `tesoexentos_det`, `tesopredios`, `tesoprediosavaluos` | `comprobante_cab`, `comprobante_det` |
| `cont-exoneracion-reflejar.php` | live | `estratos`, `rangoavaluos`, `tesoexoneracion`, `tesoexoneracion_det`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial` | `comprobante_cab`, `comprobante_det` |
| `cont-prescripcion-reflejar.php` | live | `estratos`, `rangoavaluos`, `tesopredios`, `tesoprediosavaluos`, `tesoprescripciones`, `tesoprescripciones_det` | `comprobante_cab`, `comprobante_det` |
| `teso-buscaexentos-reflejar.php` | live | `tesoexentos`, `tesoexentos_det`, `tesopredios`, `tesoprediosavaluos` | `comprobante_cab`, `comprobante_det`, `tesoexentos`, `tesoexentos_det`, `tesoprediosavaluos` |
| `teso-buscaexoneracion-reflejar.php` | live | `tesoexentos`, `tesoexentos_det`, `tesoexoneracion`, `tesopredios`, `tesoprediosavaluos` | `comprobante_cab`, `comprobante_det`, `tesoexentos`, `tesoexentos_det`, `tesoprediosavaluos` |
| `teso-buscaexoneraciones.php` | guarded | `tesoexentos`, `tesoexentos_det`, `tesoexoneracion`, `tesoexoneracion_det`, `tesopredios`, `tesoprediosavaluos` | `comprobante_cab`, `comprobante_det`, `tesoexentos`, `tesoexentos_det`, `tesoexoneracion`, `tesoexoneracion_det`, `tesoprediosavaluos` |
| `teso-buscaexoneraciones1.php` | retired | `tesoexoneracion`, `tesoexoneracion_det`, `tesopredios` | `tesoexoneracion`, `tesoexoneracion_det` |
| `teso-buscaprescripcion-reflejar.php` | live | `tesopredios`, `tesoprediosavaluos`, `tesoprescripciones`, `tesoprescripciones_det` | `comprobante_cab`, `comprobante_det`, `tesoprediosavaluos`, `tesoprescripciones`, `tesoprescripciones_det` |
| `teso-buscaprescripciones.php` | guarded | `tesopredios`, `tesoprediosavaluos`, `tesoprescripciones`, `tesoprescripciones_det` | `comprobante_cab`, `comprobante_det`, `tesoprediosavaluos`, `tesoprescripciones`, `tesoprescripciones_det` |
| `teso-exentosver.php` | live | `estratos`, `rangoavaluos`, `tesoexentos`, `tesoexentos_det`, `tesopredios`, `tesoprediosavaluos` | — |
| `teso-exoneracionpredios.php` | guarded | `estratos`, `tesoexentos`, `tesoexentos_det`, `tesoexoneracion`, `tesoexoneracion_det`, `tesoprediosavaluos`, `tesotarifaspredial` | `comprobante_cab`, `comprobante_det`, `tesoexentos`, `tesoexentos_det`, `tesoexoneracion`, `tesoexoneracion_det`, `tesoprediosavaluos` |
| `teso-exoneracionver.php` | live | `estratos`, `rangoavaluos`, `tesoexoneracion_det`, `tesoprediosavaluos` | — |
| `teso-pdfexoneraciones.php` | live | `tesoexoneracion` | — |
| `teso-prescripciones.php` | guarded | `teso_clasificapredios`, `tesopredios`, `tesoprediosavaluos`, `tesoprescripciones`, `tesoprescripciones_det` | `comprobante_cab`, `comprobante_det`, `tesoprediosavaluos`, `tesoprescripciones`, `tesoprescripciones_det` |
| `teso-prescripcionver.php` | live | `estratos`, `rangoavaluos`, `tesopredios`, `tesoprediosavaluos`, `tesoprescripciones`, `tesoprescripciones_det` | — |

### Collections

| File | Status | Tables | Writes |
|---|---|---|---|
| `pdfcitacion.php` | live | `tesopredios` | — |
| `pdfcitacion1.php` | no active menu | `tesopredios` | — |
| `pdfcitacion2.php` | live | `tesopredios` | — |
| `pdfcitacion3.php` | live | `tesopredios` | — |
| `pdfcobropredial_masivo.php` | live | `tesopredios` | — |
| `pdfcobropredial_masivo2.php` | live | `tesopredios` | — |
| `pdfcobropredial_masivo4.php` | live | `tesopredios` | — |
| `pdfcobropredial_masivo5.php` | live | `tesopredios` | — |
| `pdfcobropredial_masivo6.php` | live | `tesopredios` | — |
| `pdfpersuasivo.php` | live | `tesopredios` | — |
| `teso-buscareportecitacion.php` | live | `tesoprediosavaluos` | — |
| `teso-buscareportecobropredial.php` | live | `tesopredios`, `tesoprediosavaluos` | — |
| `teso-buscareportemandamiento.php` | live | `tesoprediosavaluos` | — |
| `teso-reportecarterapredial.php` | live | `tesopredios`, `tesoprediosavaluos` | — |
| `teso-reportecobropredial.php` | guarded | `estratos`, `rangoavaluos`, `tesocobropredial`, `tesocobropredial_det`, `tesodescuentoincentivo`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial`, `tesotasainteres` | `tesocobropredial`, `tesocobropredial_det` |
| `teso-reportecobropredial_masivo.php` | live | `estratos`, `tesoacuerdopredial`, `tesoacuerdopredial_det`, `tesodescuentoincentivo`, `tesoingresos_predial_det`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial`, `tesotasainteres` | — |
| `teso-reportecobropredial_masivoexcel.php` | no active menu | `tesopredios` | — |
| `xlscobropredial_masivo.php` | live | `tesopredios` | — |

### Reports

| File | Status | Tables | Writes |
|---|---|---|---|
| `Modelos/Presupuesto/Reportes/Detalle/AuxiliarIngresosModel.php` | no active menu | `tesoliquidapredial` | — |
| `teso-exogena1476.php` | live | — | — |
| `teso-exogena1476excel.php` | live | — | — |
| `teso-reporteestadoscuenta.php` | no active menu | `tesoliquidapredial`, `tesoliquidapredial_desc`, `tesoliquidapredial_det` | — |
| `teso-reportenotificacionpredial.php` | retired | `estratos`, `rangoavaluos`, `tesocobropredial`, `tesocobropredial_det`, `tesodescuentoincentivo`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial`, `tesotasainteres` | `tesocobropredial`, `tesocobropredial_det` |
| `teso-reportepredial.php` | live | `tesoautorizapredial`, `tesoautorizapredial_det`, `tesodescuentoincentivo`, `tesoingresos_predial_det`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesotasainteres` | — |
| `teso-reportepredial_contabilidad.php` | no active menu | `estratos`, `tesodescuentoincentivo`, `tesoliquidapredial`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial`, `tesotasainteres` | — |
| `teso-reporteprediallista.php` | no active menu | `estratos`, `tesodescuentoincentivo`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial`, `tesotasainteres` | — |
| `teso-reportepredialporvigencia.php` | live | `tesopredios`, `tesoprediosavaluos` | — |

### Clearance certificates

| File | Status | Tables | Writes |
|---|---|---|---|
| `pdfpazysalvo.php` | no active menu | `tesopredios` | — |
| `pdfpazysalvo1.php` | no active menu | `tesopredios` | — |
| `teso-certificadoPredialPdf.php` | no active menu | `tesopredios`, `tesopredios_certificados` | `tesopredios_certificados` |
| `teso-pazysalvo.php` | no active menu | `estratos`, `rangoavaluos`, `tesodescuentoincentivo`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial`, `tesotasainteres` | — |
| `teso-pazysalvover.php` | no active menu | `estratos`, `rangoavaluos`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial` | — |
| `tesoreria/certificado_predial/buscar/teso-certificadoPredial.php` | no active menu | `predios`, `tesopredios`, `tesopredios_certificados` | `tesopredios_certificados` |

### Other modules

| File | Status | Tables | Writes |
|---|---|---|---|
| `hum-buscacesantias.php` | retired | `tesoliquidapredial` | `comprobante_cab`, `comprobante_det`, `pptorecibocajappto`, `tesoliquidapredial`, `tesoreciboscaja` |
| `hum-buscaliquidacion.php` | retired | `tesoliquidapredial` | `comprobante_cab`, `comprobante_det`, `pptorecibocajappto`, `tesoliquidapredial`, `tesoreciboscaja` |
| `presupuesto_ccpet/auxiliar_cuenta_ingresos/ccp-auxiliarIngresos.php` | live | `tesoliquidapredial` | — |
| `serv-buscarfacturas.php` | no active menu | `tesopredios` | `comprobante_cab`, `comprobante_det`, `pptorecibocajappto` |
| `serv-estratificacion.php` | no active menu | `estratos`, `rangoavaluos`, `tesopredios` | `tesopredios` |

### Support scripts

| File | Status | Tables | Writes |
|---|---|---|---|
| `actualizarTotOrd.php` | no active menu | `tesoprediosavaluos` | `tesoprediosavaluos` |
| `actualizarexentos.php` | no active menu | `tesoexentos`, `tesoexentos_det`, `tesoprediosavaluos` | `tesoexentos_det` |
| `ajustareciboscaja_det.php` | no active menu | `tesoliquidapredial_det` | `tesoreciboscaja_det` |
| `arreglapredios.php` | no active menu | `tesopredios`, `tesoprediosavaluos` | `tesopredios` |
| `soporte_varios/predial/ajuste_descuento_intereses/script.php` | live | `factura_predials`, `tesoliquidapredial_desc` | `tesoliquidapredial_desc` |
| `soporte_varios/predial/ajuste_propietarios/script.php` | live | `predio_informacions`, `predio_propietarios`, `predios`, `tesopredios` | `predio_informacions`, `predio_propietarios` |
| `soporte_varios/predial/ajuste_recibos_abonos/script.php` | live | `tesoabono` | `tesoabono` |
| `soporte_varios/predial/ajuste_vigencias/script.php` | live | `predio_informacions` | `predio_informacions` |

### Shared helpers

| File | Status | Tables | Writes |
|---|---|---|---|
| `funciones.inc` | no active menu | `teso_clasificapredios`, `tesoacuerdopredial`, `tesoautorizapredial`, `tesoautorizapredial_det`, `tesodescuentoincentivo`, `tesoliquidapredial`, `tesoliquidapredial_det`, `tesotasainteres` | — |
| `mamera01.php` | no active menu | `estratos`, `tesopredios`, `tesoprediosavaluos`, `tesotarifaspredial` | — |
