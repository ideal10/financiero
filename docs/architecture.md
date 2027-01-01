# Architecture

How financiero is organized, where new code goes, and how far that is wired
today. The Spanish version is [es/arquitectura.md](es/arquitectura.md).

financiero is a legacy PHP application (one file per screen, SQL and HTML
mixed) that is being replaced screen by screen. Nothing is rewritten in one go:
old and new code run side by side, in the same session, against the same
database. What keeps this safe is that **business logic lives in `modules/`**,
split by business domain; everything else is a thin shell around it, shared
technical code, or legacy.

> **Target vs. today.** This guide describes the target standard. What exists
> now, and what still has to be built before the standard is fully usable, is in
> [Adoption status](#adoption-status). Read it before starting a new module.

## The layers

| Layer | Folder | Namespace | Holds | New code? |
|---|---|---|---|---|
| Domain | `modules/<Modulo>/<Funcionalidad>/` | `Modules\<Modulo>\<Funcionalidad>\` | Queries, rules, calculations, value objects, PDF/Excel builders, one folder per business domain (`Tesoreria`, `Contabilidad`, `Almacen`…) | **Yes: all business logic** |
| Shared kernel | `app/` | `App\` | Technical code with no business rules: `Database`, `Query`, `Request`, `Storage`, `Pdf`, `Spreadsheet`… English names | Yes, rarely |
| HTTP shell | `app/Http/Controllers/<Modulo>/` | `App\Http\Controllers\<Modulo>\` | Laravel-style controllers: read the request, check the permission, call `Modules\` classes, answer | Yes, thin |
| AMS bridge | `ams/` | `AMS\` | The AMS client, embed login, module hosting | Yes |
| JSON API | `api/` | — | Endpoints AMS calls (`api/cash-receipt.php`…) | Yes, thin |
| Routes | `routes/<modulo>.php` | — | illuminate/routing route files (`App\Http\Kernel`) | Yes |
| Transitional | `Vistas/`, `assets/js/`, the menu file `Librerias/services/Navegacion/Utiles/Variables.php` | — | Views, Vue files, menu entries of new screens | Yes, for now; presentation only |
| Tests | `tests/` | `Tests\` | PHPUnit tests of everything above | Yes |
| Legacy | the moved controllers in `app/Http/Controllers/` (formatted to PSR-12, bodies unchanged), `Modelos/`, `Models/`, `Helpers/`, `Interfaces/`, `FunctionsAux/`, `Controllers/`, `Librerias/core`, root `*.php` screens, `*.inc`, per-screen folders (`tesoreria/`, `presupuesto_ccpet/`…) | — | The old application | **No**: it may call `modules/` and `app/`, it must not grow |

Two things to keep straight:

- **`Vistas/` is transitional; the moved controllers are legacy.** New screens are
  scripts in `assets/js/` on the [stylebook](stylebook.md); `Vistas/` keeps the others.
  The
  controllers that were in `Controladores/` now live in `app/Http/Controllers/`
  with their bodies unchanged (SQL in the controller, model files in
  `Modelos/`): that is the old pattern and is not extended. A new controller is
  thin and calls `Modules\` classes.
- **`app/` is not the home of business logic any more.** It was, before
  `modules/`. The six domains it held (`App\Accounting`, `App\Treasury`,
  `App\Budget`, `App\Planning`, `App\Contracting`, `App\Inventory`) moved to
  `modules/`; see [Former `App\<Modulo>` code](#former-appmodulo-code).
  `App\Home`, `App\Identity`, `App\Audit`… stay as the kernel.

## Request flow of a new screen (target)

```
browser ── GET /tesoreria/informes/recaudos-por-clasificar
   │        routes/tesoreria.php  registers the URL for
   │        App\Http\Controllers\Tesoreria\ReporteRecaudosPorClasificarController::reporte
   ▼
Router ── App\Http\Kernel (illuminate/routing) instantiates the controller, calls reporte()
   │        checkPermiso('r', '<menu option>'), builds $data, renders the view
   ▼
Vistas/Templates/stylebook.php ── the page of every new screen: the data as JSON, and the library (stylebook.md)
   │        $data['js'] points at assets/js/Tesoreria/…/reporte_recaudos_por_clasificar.js
   ▼
Vue 3 ── fetch POST <route of getReporte>
   ▼
Controller::getReporte() ── Modules\Tesoreria\RecaudoPorClasificar\ReporteRepository(…)->rows(ReporteFilters::fromInput($_POST))
   ▼
JSON {status, data, total}  (or {status: false, msg: "…"} shown with Swal)
```

- **Routes:** registered in `routes/<modulo>.php` with the verb and named
  parameters: `Route::get('<url>', [XController::class, 'index'])`,
  `Route::post('<url>/ver/{consecutivo}', …)`, or `Route::resource()` for a CRUD
  (`make:controller --route=` / `--resource` writes it). Every endpoint,
  including the ones Vue posts to, gets its own explicit route. See
  [Routing](#routing).
- **Controller:** thin, in `App\Http\Controllers\<Modulo>\`, named
  `<Pantalla>Controller`. Its dependencies (repositories, recorders) are
  injected into the constructor or the action; its constructor declares the
  **menu option** the screen hangs from (`$this->middleware('menu:<option>')`)
  and the actions still check it (`checkPermiso('r', self::OPTION)`). It
  validates the request (`$this->validate()`), calls `modules/` and responds.
  No SQL, no business rules.
- **View `$data` keys:** `titulo_pagina`, `nombre_tipo_pagina`, `tipo_pagina`,
  `modulo` (`teso`, `cont`, …), `botones` (toolbar), `vue` (`true`), `js` (path
  under `assets/js/`). Rendered with `getView(..., manual: true)` so the view
  path does not depend on the controller's file location.
- **Vue:** Vue 3 and SweetAlert (`Swal`) are global; mount on `#myapp`; post
  `FormData` with `fetch`. Dates display day/month/year; amounts with two
  decimals and comma thousands.
- **Responses:** JSON uses `JSON_UNESCAPED_UNICODE`; a domain `Invalid…`
  exception carries a Spanish message that is shown to the user as it is.

Pages that stay in the root as thin views (they read the request, call
`modules/` classes, render HTML) are fine; they are the legacy pattern only if
they grow logic.

## Who may open a page

Every address asks for a login; the session always holds the entity, so
`empty($_SESSION)` proves nothing.

- **A page opened by its own address** skips the router, so its first line is
  `App\Http\LoginRequired::check()`, after the autoload. Without a user, a page
  goes to the login and a script gets a 401.
- **A controller** declares its menu option (`$this->middleware('menu:…')`),
  which also loads its permissions, or calls `LoginRequired::check()`.

`LoginRequiredTest` and `ControllersAskForLoginTest` fail when one does not; the
few open addresses are listed there. This is only the login: what the user may
do is still the menu option or `checkPermisoLegacy()`.

## Routing

financiero runs a small Laravel-style application around the standalone
Illuminate components. `index.php` hands the `?url=` value (set by the rewrites
in `.htaccess` and `docker/Caddyfile`) to `App\Http\Kernel::handleLegacyUrl()`:

- **Container.** `App\Foundation\Application` is the service container and
  the global instance (`app()`, facades). It registers and boots the providers
  of `app/Providers/`: `RouteServiceProvider` (router, URL generator, every
  `routes/*.php` file inside the `web` middleware group, then the fallback),
  `DatabaseServiceProvider` (see [Framework components](#framework-components))
  and `ValidationServiceProvider` (Spanish messages in `lang/es/validation.php`).
  `artisan` uses the same container.
- **Kernel.** `App\Http\Kernel` runs the global middleware and the router.
  Groups and aliases are in its constants: `web` = `SubstituteBindings` (route
  model binding), `menu` = `App\Http\Middleware\MenuOption`. It turns
  exceptions into responses: a `ValidationException` answers 422
  `{status: false, msg, errors}` (the shape the Vue code shows with Swal); a
  missing model or a 404 redirects to `principal/inicio`, or answers 404 for a
  static asset; another `abort()` answers its status and message.
- **Routes.** Named routes in `routes/<modulo>.php`. Fixed segments match in
  any letter case (`App\Http\Routing\Route`: menu options stored in every
  tenant and old links write the same URL in different cases); parameter
  values keep theirs. `.php` at the end of a segment is dropped. A trailing
  slash is ignored. Values reach the action as named parameters
  (`ver/{consecutivo?}` → `ver(string $consecutivo = '')`). Legacy routes use
  `Route::any`; new ones use their verb, and `Route::resource` for a CRUD.
- **Dependency injection.** Illuminate's `ControllerDispatcher` builds the
  controller through the container (constructor injection) and resolves the
  action's class-typed parameters (method injection, e.g. `Request`).
- **Route model binding.** A parameter typed with an Eloquent model
  (`show(Bodega $bodega)` for `{bodega}`) is looked up by key; a missing row
  redirects home. `Route::bind()` and `Route::model()` work in the route files.
- **Menu option.** Each controller names the option whose permissions its
  actions run under: `$this->middleware('menu:<option>')`, with `only()` when it
  serves several. `MenuOption` leaves that option in `$_SESSION['permisos']`,
  which `checkPermiso()` without a route, the audit log and the signed-PDF token
  read. It applies to the controller's named routes and its automatic URLs.
  Without a logged-in user it stops the request: a page goes to the login, and a
  script gets a 401 `{status: false, msg}` saying the session ended.
- **Fallback.** A URL no route matches is resolved segment by segment under
  `app/Http/Controllers/`: the first `<Segment>Controller.php` is the
  controller, the next segment the method, each further segment one argument
  in order (class-typed parameters injected). This keeps the automatic
  `/<Folder>/<Class>/<method>/<arg>` URLs of the Vue and JS files working. Only
  public, non-static methods the concrete controller declares are callable; the
  controller's middleware runs. Nothing found: home (404 for an asset).
- **Base controller.** `App\Http\Controllers\Controller` extends Illuminate's.
  For the moved legacy controllers it keeps `$this->view` and `$this->model`,
  set by load() from the old path (`Controladores/A/B/X.php` → `Vistas/A/B`,
  `Modelos/A/B/XModel.php`) when the constructor calls `parent::__construct()`.
  An action may return a response, an array or a model (JSON); one that echoes
  and dies returns nothing, and its `LegacyOutputResponse` sends nothing more.
- **Helpers.** `app()`, `base_path()`, `route()`, `url()` and `abort()` are
  defined in `app/Helpers.php`. `view()`, `validator()` and `redirect()` are
  not: legacy files define functions with those names.

`tests/Unit/Http/Routing/RoutingTest.php` checks every URL recorded from the
old router (`tests/fixtures/routing/legacy-resolution.php`: named routes, every
controller method, the menu options and the URLs in `assets/js`). Where a URL
reached an action before and does now, the controller, method, arguments and
menu option must match. Every other difference must be one of the quirks the
new router fixed on purpose (listed in the test); anything else fails it.

The moved controllers were formatted to PSR-12 with Pint, like the rest of
`app/` (a token-by-token comparison showed only equivalent forms changed:
`else if` to `elseif`, braces, the closing `?>`, `NULL`/`TRUE` case and unused
imports), so `composer lint` keeps them in shape. Their bodies stay legacy.

## JSON endpoints for AMS (`api/`)

One script per endpoint. It loads `vendor/autoload.php` and hands a closure to
`App\Http\AmsEndpoint::get()` or `::post()`; the closure gets an `AmsRequest`
(body or query, the tenant's connection) and returns an `AmsAnswer`. The script
holds only what its endpoint does: validate the input, call `modules/` classes,
say what happened. Endpoints that write vouchers require `user_document`, but
for electronic payments and ICA postings (see [es/contabilidad/comprobantes.md](es/contabilidad/comprobantes.md)).
Property tax and AMS integration: [property-tax.md](property-tax.md),
[ams-modules.md](ams-modules.md).

`AmsEndpoint` does the rest, in this order: hides PHP errors from the body,
resolves the tenant, checks the token and the method, reads the request, runs
the closure with `mysqli_report(ERROR | STRICT)`, turns whatever it threw into
an answer, rolls back a transaction left open and logs the message with its
`X-Correlation-Id`.

### The answer

This is version 1 of the bridge contract (`App\Http\AmsContract`); its example
files are in `tests/Fixtures/AmsBridge/v1/`, the same ones AMS has.

```json
{"ok": true, "outcome": "booked", "code": null, "retryable": false, "message": "Contabilizado."}
{"ok": false, "outcome": null, "code": "data.period_closed", "retryable": false, "message": "…", "error": "…"}
```

The keys AMS read before the contract (`id_recibos`, `numerotipo`,
`already_processed`, `already_reversed`, `error`…) stay beside these. `message`
is shown to staff: Spanish, never SQL or an exception's text. The reads older
than the contract (terceros, processes, pending lookups…) keep their body on
success and take the envelope only when they fail.

The prefix of `code` says what AMS does with it:

| Code | Status | When |
|---|---|---|
| `config.token_missing` / `config.token_invalid` | 401 / 403 | the bearer is not the entity's |
| `config.tenant_unknown` / `config.endpoint_missing` | 404 | no tenant for the host, no script for the path (`index.php`) |
| `config.accounts_missing` | 422 | `MissingAccounts`: a concept or account is not set up, named in `missing` |
| `data.payload_invalid` | 422 | a missing or wrong field, or a rule that refuses the write |
| `data.amount_mismatch` | 422 | `AmountMismatch`: the parts do not add up |
| `data.payer_missing` / `data.user_missing` | 422 | no property owner; no such user |
| `data.period_closed` | 422 | `ClosedPeriod`, thrown by `WriteGuard` |
| `data.document_missing` | 404 | what AMS names is not there |
| `data.booking_reversed` | 409 | the reversal of that booking was already received, or staff annulled its voucher |
| `data.document_number_taken` | 409 | the copy of that number is of another AMS document |
| `data.idempotency_conflict` | 409 | the same `Idempotency-Key` came before with another content |
| `data.installment_not_open` | 409 | the ICA installment is not the one due |
| `data.conflict` | 409 | the third party or process is not as AMS read it |
| `temporary.internal` | 500 | anything else; the text goes only to the log |
| `temporary.database_unavailable` | 503 | the database cannot be reached |

### The money

Money is compared and added in whole cents (`App\Money\Cents`), never as
floats. `Cents::fromString()` is exact and refuses a fraction of a cent;
`Cents::nearest()` is for DOUBLE columns and the numbers of an AMS older than
the contract. What is saved is `Cents::toString()` (`665000`, `12.50`).

From contract 1 on, an amount of property tax is a string of whole pesos
without a sign (`$request->cents()`); ICA lines may have cents, since only line
38 of the form rounds. Before a voucher is written, whatever the contract:

- in each detail, `net + interest - discount = total`, and the discount is not
  above the interest;
- the details, and the charge, add up to the document's amount;
- each concept with an amount has its accounts, the receipt fee (35) included,
  or the answer is `config.accounts_missing` with what is missing;
- debits equal credits, and what enters the bank equals the receipt, to the cent;
- the last payment of an agreement leaves it paid and settled for its total
  (`SaldoAcuerdo`; from contract 1 on, as earlier ones do not say);
- in ICA, `lines + rounding_adjustment = total - favor_balance`.

### What was booked for AMS

`Modules\Tesoreria\PuenteAms\RegistroContable` keeps every document booked for
AMS in `ams_registro_contable`, one row per document and booking cycle
(`DocumentoContable`): the message's key and content hash, what was written
(`referencia`), its value and date, and its reversal. The five voucher families
and the payroll audit go through it, which is what makes a repeated, late or
crossed message safe:

- **The document is looked for before anything else is checked.** Period,
  person, accounts and amounts are checked inside the closure that builds the
  voucher (`AsientoContable`), so a `data.*` answer, but for
  `idempotency_conflict`, or `config.accounts_missing` proves it is not booked.
- **A repeat** answers what was booked, with `replayed: true`. The hash
  (`AmsContract::hash()`) leaves out `user_document`: another person may retry it.
- **A reversal that finds nothing leaves a mark**: the booking, if it arrives
  late, gets `data.booking_reversed`.
- **A voucher staff annulled in financiero ends its cycle.** Only a higher
  `booking_cycle` books the document again; its reversal is accepted.
- **Two requests at once**: the one that loses the race rolls back and answers
  what the other did, also when what stopped it was that booking (the number
  taken, the ICA installment paid).

With `X-Bridge-Dry-Run: 1`, an endpoint registered with `takesDryRun: true`
answers `would_book` with the `entries` before any insert, so it takes no
number. The others refuse it.

The registries from before (`ams_electronic_payment_vouchers`,
`ams_ica_payment_vouchers`, `ams_agreement_payment_vouchers`,
`ams_settlement_vouchers`, `ams_ica_tax_postings`) are written too for one
release, in the same transaction, and win where the two differ
(`RegistroAnterior`): a rollback to the earlier release, or both running at
once, does not book twice. They do not hold the marks, so the earlier release
would book a document whose reversal arrived first.

### What AMS is told

What this side tells AMS (the property tax cash receipts, those of the agreement
payments, their annulments and that of an invoice it asked for) goes through the outbox, `ams_salidas`
(`Modules\Tesoreria\PuenteAms\SalidasRepository`). The message is written in the
transaction of what it tells and sent after the commit by `SalidasSender`, with
`AMS\BridgeClient`:

- **Never call AMS to tell it something inside a transaction or a screen's own
  code**: its answer can be lost. `OutboxIsTheOnlyMessengerTest` lists the only
  exceptions, with their reason.
- **When something has to be asked for first** (the invoice of the years an
  agreement payment settles), queue what undoes it before asking
  (`SalidasRepository::arm()`), and close it in the transaction that saves the
  rest (`disarm()`). If that never happens, it leaves by itself.
- **Each message has a fixed key** (`fin:receipt:501:0`, plus `:reversal`), so
  sending it again does nothing in AMS.
- **The messages of one document keep their order**, and one request at a time
  sends each.
- **No answer** means another attempt later, at growing intervals up to an hour.
  Nothing runs by itself here: AMS calls `api/ams-outbox-flush.php` every minute.
  A `data.*` refusal is not repeated and waits for staff (`revisar`).
- **What is undone before any attempt** is never sent (`resuelto`).

### What AMS is asked

Screens read AMS through `AMS\PropertyTax`, `AMS\Payroll` and `AMS\Content`, over
`AMS\Client`. An answer is a 2xx with JSON. Nothing at all, an empty body, a
redirect (never followed), a page, any other status or a missing setting is an
`ApiException`:

- **A screen never shows an empty list for it**: it shows
  `ApiException::forStaff()`, which says "AMS no responde…", or AMS's own words
  when it refused for something staff can look into.
- **Only AMS can say there is nothing**: a 404 counts as that with a `data.*` code
  (`ApiException::isMissing()`). Any other 404 is a wrong address or an older AMS.

### What AMS reads

Besides the older reads, AMS asks for:

| `GET api/` | Answers |
|---|---|
| `open-years.php` | `years`: the ones not locked in `admbloqueoanio`, newest first |
| `payroll-approvals.php?fiscal_year&month` | `approved` and `payrolls`: the payrolls of the month with an approval that stands |
| `bridge-records.php?kind&after&limit&since` | `items` and `next_after`: what this side holds of the bridge, by pages (`RegistrosPuente`) |

A read that fails is an error, never an empty list.

`bridge-records.php` is for AMS's daily comparison and corrects nothing. A page
has up to `limit` records (500, the most) after the number in `after`, and the
next one starts at `next_after`; `since` is the date of the document.

- `invoices`: the copies, with their `revision` and `synced_at`.
- `bookings`: every row of the registry. `debit` and `credit` are read from the
  vouchers that stand: of a receipt, what came into its bank or cash account and
  what the other accounts took for it; of any other, the totals of its voucher.
  `active` is false when AMS reversed it or staff annulled all its vouchers here,
  which leaves `reversed_at` empty.
- `receipts`: the cash receipts, annulled ones too. `received` is the money and
  `amount` what it paid of the document. One from before `origen_tipo` says what
  its type and number say, or nothing when it was booked for AMS. That of a payment
  to an agreement of this side says the authorized invoice it collected, which is what
  AMS knows of it: `agreement_payment` is only of the agreements of AMS.

### Health

`GET api/health.php` answers `contract`, `capabilities`, `database`,
`accounts.missing`, `period.open_today` (open for at least one user) and
`outbox`. Missing accounts, those of the write-offs (concepts 01 to 09)
included, only warn there, and an unreachable database is still a 200 with
`database: false`.

## Tenancy and connections

`App\Database` is the single source of connections: the tenant comes from the
request host when `TENANCY_ENABLED=true`, else `DB_*`, else the legacy `zxy`
files. `conectar_v7()` delegates to it. Domain classes receive the connection (or
a repository) in their constructor; they never open their own and never read
`$_SESSION`, `$_POST` or `$_GET`.

With tenancy on, `DB_*` point at the central registry (`App\CentralDatabase`):
`php central-migrate` runs the migrations of `Database/Central/` and
`php register-tenant` adds a tenant. The registry row also holds the settings
that are per tenant rather than per installation, read through
`Tenancy::setting()`:

- **AMS bridge tokens.** `ams_token` (financiero -> AMS, `ams_service_token()`)
  and `ams_inbound_token` (AMS -> financiero, `ams_inbound_token_refusal()`).
  A replaced inbound token is accepted for 24 hours more
  (`ams_inbound_token_previous`, `_until` in UTC, written by
  `App\TenantAmsTokens`; run `php central-migrate` for the columns).
  While a tenant's column is empty, and always with tenancy off, the
  installation's `AMS_TOKEN` / `AMS_INBOUND_TOKEN` from `.env` are used, as
  before. `AMS_SCHEME`, `AMS_HOST` and `AMS_PORT` stay in `.env`, shared by
  every tenant: the tenant's subdomain is prefixed to `AMS_HOST` at runtime.
  Set a tenant's tokens with `php ams-configure --tenant=<domain>
  --token=<token> [--inbound-token=<value>]` (`--tenant` is required with
  tenancy on; an inbound token is generated when the tenant has none and kept
  on re-runs; `.env` is not written), or on the "Puente AMS" screen
  (`administracion/sistema/ams-bridge/estado`), which edits the current
  tenant's tokens, shows them masked until "Mostrar tokens" is pressed, and can
  regenerate the inbound one. With tenancy off, `ams-configure` and that
  screen write `.env` as they always did.
- **SSO client.** `identity_client_id`, `identity_client_secret`,
  `identity_redirect_uri` and `identity_entity_id`, the tenant's sign-in
  client against the AMS issuer, read by `App\Identity\Oidc\OidcClientConfig`.
  Each falls back to its `IDENTITY_CLIENT_ID` / `_SECRET` / `_REDIRECT_URI` /
  `_ENTITY_ID` in `.env` while the column is empty, and always with tenancy
  off. `identity_mode` is the tenant's own sign-in mode, `IDENTITY_MODE` while it
  is empty; `IDENTITY_ISSUER` stays in `.env`, shared by every tenant. Set them with `php identity-configure --tenant=<domain>
  --client-id=<id> --client-secret=<secret> --redirect-uri=<url>
  --entity-id=<ulid>` (all required with tenancy on; `.env` is not written),
  or in the "Cliente SSO" part of the "Puente AMS" screen. See
  [identity.md](identity.md#one-client-per-tenant).

Like `db_password`, these columns are stored in plain text.

## Framework components

The hand-rolled framework code (router, models, pagination, migrations) is to be
replaced by Illuminate packages, **one component at a time**. The router,
the container and validation are replaced; the database component is
installed and wired, and queries move to it, module by module, with the
persistence rules of ADR 0001.

| Hand-rolled today | Illuminate component | Status |
|---|---|---|
| `Librerias/core/Mysql.php`, `Conexion.php`, `Migrator.php`, `Migration.php`, `app/CentralMigrator.php`; `App\Query` in new modules | `illuminate/database` (query builder, Eloquent, migrations) with `support`, `collections` | **Installed and wired** (`DatabaseServiceProvider`: `tenant` default and `central` connections, opened on first use, legacy PDO options). Eloquent for simple CRUD and route model binding (`make:model`); query migration is under way (about 160 of the ~880 files in `modules/` already use `illuminate/database`; the rest is still on `App\Query`/mysqli) |
| `Librerias/core/Paginacion.php`, `App\Pagination` | `illuminate/pagination` | Decided together with the database component |
| `Librerias/core/Router.php`, `Controllers.php`, `Rutas/` (removed) | `illuminate/routing`, `http`, `container`, `events` | **Done** (see [Routing](#routing)) |
| `Librerias/core/Views.php` | `illuminate/view` (Blade) | Later, not decided |
| ad-hoc validation | `illuminate/validation`, `translation` | **Installed** for new code: `Controller::validate()`, 422 with Spanish messages |
| native `$_SESSION` | `illuminate/session` | **No**: about 2,300 legacy files read `$_SESSION`; it stays native |

Constraints that shape the rollout:

- **mysqli vs PDO.** `App\Database::mysqli()`, `App\Query` and the root screens
  use mysqli; the legacy MVC models (`Conexion`) and Illuminate use PDO. A
  mysqli transaction and a PDO one cannot be shared. `ComprobanteStore` joins the
  caller's transaction on the same mysqli connection, so a write that touches
  vouchers stays on mysqli until `ComprobanteStore` has a PDO counterpart. One write
  never mixes both drivers.
- **Tenancy.** The PDO connection of a module is built from
  `App\Database::configFor()`; tenant resolution stays in `App\Database`.
- **Controllers that echo and die.** The legacy controllers write output and
  call `die()`; Illuminate's router expects response objects. The base
  `App\Http\Controllers\Controller` returns a `LegacyOutputResponse` whose
  send() does nothing, so the headers, status and body the action wrote are
  left as they are.
- **Global helpers.** `illuminate/support` defines global functions (`env`,
  `collect`, `value`, `tap`, `with`…). financiero no longer defines `env`:
  `app/Helpers.php` loads `.env` into Illuminate's `Env` repository and
  everything reads Illuminate's `env()`. It also defines `app()`, `base_path()`,
  `route()`, `url()` and `abort()`, but not `view()` (`comun.inc`), `validator()`
  (`Librerias/core/Helpers.php`) or `redirect()` (a nested function in
  `cont-buscacomprobantes.php`), which legacy code already defines.
- **Lockstep versions.** Every `illuminate/*` package stays on the same major
  (`^13.0`).

## Former `App\<Modulo>` code

`App\Accounting`, `App\Treasury`, `App\Budget`, `App\Planning`,
`App\Contracting` and `App\Inventory` were the business logic written when
`app/` was the home of the domain layer. As
[ADR 0001](adr/0001-module-structure.md) decided, they moved to
`Modules\<Modulo>` in December 2026, with the Spanish names of the
[glossary](naming-and-language.md):

- each module moved in two commits of its own: `php artisan modules:move
  <Modulo>` (the `git mv` and the namespace change), then `modules:move
  <Modulo> --names` (the class names); `modules:verify` proved that each
  changed nothing but names (every PHP file compared as tokens with class
  references resolved) and that no class name in the repository points at a
  missing file;
- order: Contratacion, Almacen, Planeacion, Presupuesto, Contabilidad,
  Tesoreria; Contabilidad moved whole rather than in batches, since the
  verifier covered it in one step;
- `Audit`, `Home`, `Help`, `Users`, `Navigation` and the technical
  folders stay in `app/` as the kernel, in English;
- older commits, ADRs and reviews use the English names;
  `app/Console/Rename/Glossary.php` maps each old class to its new one.

## Retiring legacy

Since December 2026 replaced pages are deleted with the backends only they
used; git history keeps what they did. The root pages retired earlier
(`RETIRED`) were deleted on 2026-12-20, except the guarded property tax
screens the menu still opens read-only. The full
procedure is in [migrating-a-screen.md](migrating-a-screen.md).

## Adoption status

The standard is a target. This is what is true today, so nobody assumes the rest
is wired:

| Piece | State |
|---|---|
| `app/` kernel, `ams/`, `api/` | Exist and work |
| `App\<Modulo>` domain code (English) | **Gone**: moved to `modules/` in December 2026 |
| Moved controllers + `Vistas/` + Vue | Exist and are how recent screens were built; now legacy (controllers, bodies unchanged) / transitional (views) |
| `modules/` folder and `"Modules\\": "modules/"` PSR-4 entry | **Done.** In `composer.json`, `lint`, `lint:check` and `rector.php`; it holds the six business domains |
| Router, container and controllers | **Done.** `App\Foundation\Application` with providers, `App\Http\Kernel` with middleware, illuminate/routing with named parameters, dependency injection, route model binding and `Route::resource`; the 216 `Controladores/` classes are in `app/Http/Controllers/` (next to the new controllers), each naming its menu option in a middleware; the automatic `/<Folder>/<Class>/<method>` URLs work through the fallback. `tests/Unit/Http/Routing/RoutingTest.php` holds every known URL to the old router or to a deliberate fix |
| `illuminate/database`, `validation` | **Installed and wired**; queries move to `illuminate/database` module by module, and those not moved yet still use mysqli/`App\Query` |
| `artisan` (`App\Console`) | **Done.** `./sail php artisan list`; generators for the `modules/` layout, replacing the removed `tools/scaffold` ([ADR 0001](adr/0001-module-structure.md)). `make:controller --route=` registers the route, `--resource [--model=]` a `Route::resource`; `make:model` writes an Eloquent model in a feature folder |
| Move of `App\<Modulo>` → `Modules\<Modulo>` | **Done** (December 2026) with `modules:map`, `modules:move` and `modules:verify`; see [Former `App\<Modulo>` code](#former-appmodulo-code) |

Order: the module moves are done (the autoload entry, `modules/`, `artisan`, the
router and `illuminate/database` are in too); what is next is moving the queries
still on mysqli/`App\Query` to the query builder with the persistence rules of
ADR 0001. Until that is finished, fix existing features in place and ask before
starting a new module.
