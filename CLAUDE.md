# financiero

Legacy PHP application for municipal financial administration (accounting,
budget, treasury, payroll, planning…), being modernized screen by screen
alongside AMS. It is **not** the Laravel app: its `artisan` is only a small
`illuminate/console` generator app (see below), and the
Laravel/Sail rules of the parent `ams/CLAUDE.md` do not apply here.

The method: business logic lives in `modules/`, one folder per business domain
(`Modules\Tesoreria\…`), tested without the screen; a thin Laravel-style
controller calls it; the old page is deleted. Read
[docs/README.md](docs/README.md) before your first change. Branch, commit and
deployment conventions are in [CONTRIBUTING.md](CONTRIBUTING.md).

> **Status.** The standard below is the target, and most of it is in place: the
> container, router, `Modules\` autoload, `modules/` (the six business domains)
> and `illuminate/database` already exist. What is still under way is moving the
> queries that remain on mysqli/`App\Query` to the query builder: see "Adoption
> status" in [docs/architecture.md](docs/architecture.md). Until that is
> finished, fix existing features where they are and ask before starting a new
> module.

## Where does it go?

| I need to… | Put it in | Guide |
|---|---|---|
| Add or change business logic, queries, calculations, PDF/Excel builders | `modules/<Modulo>/<Funcionalidad>/` (`Modules\`, PSR-4) | [new-code-guide](docs/new-code-guide.md) |
| Add shared technical code (connections, storage, PDF base, env) | `app/` (`App\`, PSR-4), English, no business rules | [architecture](docs/architecture.md) |
| Add a controller | `app/Http/Controllers/<Modulo>/` (`App\Http\Controllers\`), Laravel-style: injected dependencies, `$this->middleware('menu:<option>')`, `$this->validate()` | [architecture](docs/architecture.md) |
| Register a route | `routes/<modulo>.php` (illuminate/routing), named parameters (`ver/{consecutivo}`), `Route::resource` for a CRUD | [architecture](docs/architecture.md) |
| Add an Eloquent model (simple CRUD, route model binding) | `modules/<Modulo>/<Funcionalidad>/` (`make:model`); never for vouchers | [architecture](docs/architecture.md) |
| Add a service provider or middleware | `app/Providers/`, `app/Http/Middleware/` (registered in `App\Foundation\Application` / `App\Http\Kernel`) | [architecture](docs/architecture.md) |
| Write a screen | `assets/js/<Modulo>/`, always on the Ideal 10 stylebook ([see below](#every-new-screen-uses-the-stylebook)) | [stylebook](docs/stylebook.md) |
| Replace a legacy screen | All of the above, then delete the old page | [migrating-a-screen](docs/migrating-a-screen.md) |
| Add a JSON endpoint AMS calls | `api/` (thin script) + `modules/` logic | [architecture](docs/architecture.md) |
| Talk to AMS | `ams/` (`AMS\`, PSR-4) | [ams-modules](docs/ams-modules.md) |
| Name a module, class or concept | Spanish domain, English roles | [naming-and-language](docs/naming-and-language.md) |
| Test any of it | `tests/`, mirroring the namespace | [testing](docs/testing.md) |

### Transitional

`assets/js/` hosts the scripts of new screens, which need no view of their own
(`Vistas/Templates/stylebook.php` is the page of all of them); `Vistas/` keeps the
views of the screens still on the old style. Both hold presentation only: no SQL,
no business rules. How they must look: ["Look of the views"](#look-of-the-views). Routes are in `routes/<modulo>.php`,
read by illuminate/routing (`App\Http\Kernel`).

### Legacy: do not grow

Everything else is legacy. It may call into `modules/` and `app/`, but must not
get new logic:

- the controllers moved from `Controladores/` to `app/Http/Controllers/` with
  their bodies unchanged (only formatted to PSR-12 by Pint, like the rest of
  `app/`);
- `Modelos/`, `Models/`, `Helpers/`, `Interfaces/`,
  `FunctionsAux/`, `Controllers/`, `Librerias/core` (and the rest of
  `Librerias/`, except the menu file `Librerias/services/Navegacion/Utiles/Variables.php`,
  where menu entries are added);
- root screens (`teso-*.php`, `plan-*.php`, `cont-*.php`, …) and their
  per-screen traits and AJAX files under `<module>/<feature>/<action>/`;
- `comun.inc`, `funciones.inc` and the other `*.inc` helpers.

A legacy screen that needs new behavior gets it from a `modules/` class. Do not
move a legacy pattern into a new place: a `Helpers/` class, a model method or a
page-local function is still the legacy pattern. A kept root page is a thin
view: it reads the request, calls the classes, renders HTML.

A replaced page is deleted (since December 2026), together with its
backends, models and scripts that nothing else uses: git history is the record
of what it did, and the screen's guide in `docs/es/` says what was kept. The
menu entry points at the new route. The root pages retired earlier
(`RETIRED`: forwarding, answering 410 or dead) were deleted on 2026-12-20,
and migration `…000081_retire_redirected_menu_options` hides the key-less menu
options that still opened them (`App\Navigation\RetiredOptions`, grants moved
to the replacing option). Only the guarded property tax screens the menu still
opens read-only keep their `RETIRED` docblock. Pages whose only
database access was the removed `conectar_bd()` were deleted in December 2026;
a page that still calls `conectar_bd()` or `mysql_*` in one branch but
otherwise works through `conectar_v7()` stays as it is.

### Former `App\<Modulo>` code

The six business domains that lived in `app/` (`Accounting`, `Treasury`,
`Budget`, `Planning`, `Contracting`, `Inventory`) moved to `Modules\<Modulo>`
in December 2026, with the Spanish names of the glossary
([ADR 0001](docs/adr/0001-module-structure.md)), through
`php artisan modules:move` and `modules:verify`. Older commits, ADRs and
reviews use the English names; `app/Console/Rename/Glossary.php` maps each
old class to its new one.

## Commands

Run everything through the `./sail` wrapper (it runs in the `app` container,
PHP 8.5, as www-data). The `justfile` has the stack recipes (`up`, `down`,
`logs`, `shell`, `db-shell`) and `just commitlint`, which lints the commits
not on `origin/main` as CI does; run it on the host before pushing (git does
not work in the container: the repo is a submodule of ams).

```
./sail vendor/bin/phpunit tests/Unit/Storage/DiskTest.php   # one file
./sail vendor/bin/phpunit --filter test_name                # one test
./sail composer test                                        # whole suite, parallel
./sail composer lint                                        # format the autoloaded code
./sail php artisan list                                     # generators: make:feature, make:controller…
./sail php -l path/to/file.php                              # syntax check
```

Never run Pint on the whole repo: legacy screens must not be reformatted.
`composer lint:check` only reports.

## Code style (new code in `modules/`, `app/`, `api/`, `ams/`, `tests/`)

- PSR-4 autoloading, PSR-12 formatting via Pint's `psr12` preset (`pint.json`),
  Laravel's vocabulary for the HTTP shell (`Http\Controllers`).
- `declare(strict_types=1);`, `final` classes, typed properties, parameters,
  return types and constants, constructor promotion, `readonly` value objects.
- One class per file, named after the class, under the PSR-4 path of its namespace.
- PHPDoc on public methods, with array shapes (`array{total: int}`, `list<Event>`).
  Document *why* and which legacy quirk is kept, not what the code says.

## One job, one piece of code

- Before writing new code, search for code that already does the same job
  (`git grep` the table, column or rule) and reuse or extend it. For example,
  staff users are read through `App\Identity\Identity::users()` and a third
  party's fields and name through `Modules\Tesoreria\Tercero\TerceroRecord`.
- Two code paths that do the same thing share one abstraction. A copy drifts:
  one copy gets a fix and the other keeps the bug. When you find copies that
  already disagree, merge them into one, keep the correct behavior and say in
  the commit which one won and why.
- KISS: write the simplest thing that works. No abstraction for a case that
  does not exist yet.
- DRY: one source of truth for each rule, format or list (a name, a status
  code, a column list), referenced everywhere it is needed.
- Single responsibility: each class and function has one reason to change.

## Language and naming

- **Spanish domain, English roles.** Business concepts are Spanish (modules
  `Tesoreria`, `Almacen`, `Contabilidad`; features `RecaudoPorClasificar`;
  `$recaudo`, `$tercero`); technical roles are English (`Repository`, `Recorder`,
  `Pdf`, `Spreadsheet`, `Filters`, `Invalid…`, `Controller`). Verbs and generic
  words are English. No accents in identifiers. Glossary and the open items:
  [docs/naming-and-language.md](docs/naming-and-language.md).
- Shared technical code in `app/` is English.
- Legacy table and column names (`comprobante_cab`, `tesoreciboscaja`…) appear only in
  SQL and at the one boundary adapter that reads them (a `fromRow()` named
  constructor). Map rows to value objects right away; never pass around arrays
  shaped like legacy columns.
- Text shown to financiero staff (UI labels, validation messages) and
  accounting data (voucher line descriptions) is **Spanish**, and so are the
  per-screen guides in `docs/es/`. Comments, docblocks, commit messages and the
  developer guides in `docs/` are English.
- A URL or form contract legacy pages depend on (e.g. `?modo=ver&fecha=`) stays
  as it is. Fields only the new code reads use English names.

## Look of the views

### Every new screen uses the stylebook

**Every new, redesigned or migrated screen is built on the Ideal 10 stylebook**
(`@ideal10/stylebook`), whoever writes it and whatever the module. It is not
optional: do not ask which style to use, and do not start one on the old classes.

- Follow [docs/stylebook.md](docs/stylebook.md) and the library's documentation
  (<https://ideal10.github.io/stylebook/>, the same as
  `node_modules/@ideal10/stylebook/site/`). Read them before writing the screen.
- Only its components and `ui-…` classes: **no new CSS**, no `style=""`, no
  SweetAlert, and never `css/style.css`, the old button bar or `headerAdmin()`.
  Scripts import only from `assets/js/stylebook/index.js`.
- If the library lacks something, look for how another stylebook screen solved it;
  if none did, say so and ask. What is missing goes to the library, not to the screen.
- Copy from Presupuesto > Solicitud de CDP
  (`assets/js/Presupuesto/Procesos/SolicitudCdp/`) or Almacén > Plan anual de
  adquisiciones (`assets/js/Almacen/Movimientos/{PlanAdquisiciones,SolicitudPaa}/`).
- A small fix to a screen still on the old style stays in that style: never mix
  both in one screen. When the request is to redesign it, write it again on the stylebook.

Already on it: Presupuesto > Solicitud de CDP, Certificados de contratos por
tercero and Revisión recaudo vs presupuesto; Contabilidad > Comprobantes, Radicar
destino de compra, the three Cierres, Balance de prueba, Nivel de cuentas, Informe
conciliación, the menu of Reflejar documentos (not its screens), and the menus of
Auxiliares, Estado de comprobantes, Estados financieros and Libros oficiales with all
their screens; Almacén > Plan anual de adquisiciones (Catálogo, Cargue masivo,
Solicitudes and Aprobar solicitudes); Administración > Recursos (Firmas pdf, Iniciar
año, Bloqueo año and Vigencias usuarios); Parametrización > Nómina (its eight options) and
Contabilidad (all its options);
Gestión Humana > Contratos laborales; Contratación > Tablero, Seguimiento de contratos and
Reportes; Informes > Información exógena, with its seven screens, Saldos y movimientos CHIP, with
its eleven, Informes Contraloría Departamental, with its three, and Formatos exógena Tesorería,
with all its screens. Add each new one here.

### Screens still on the old style

**The rest of this section is only for maintaining the screens not yet on the
stylebook.** Of it, a new screen only takes how a search behaves and its server side
([Search screens](#search-screens)).

They combine the panels of the Presupuesto screens with one scroll rule, from the
classes of `css/style.css` (sections "Formularios de las pantallas nuevas" and
"PANTALLAS EN PANELES"). To see how one of them solves something:

| Screen | Copy from |
|---|---|
| Create / view in panels | `Vistas/Mipg/Procesos/AtencionCiudadano/{crear,ver}.php` |
| Form in guided steps | `Vistas/Presupuesto/Procesos/RegistroContrato/_formulario.php` |
| Several tables, in tabs | `Vistas/GestionHumana/Procesos/Nomina/Preliquidacion/preliquidacion-ver.php` |
| Search (the standard, see [below](#search-screens)) | `Vistas/Tesoreria/Recaudos/RecaudoIngresosInternos/buscar.php` |
| Search or report with foldable filters | `Vistas/Presupuesto/Reportes/Otros/saldos-rp.php` |
| Panel contents (summary, editable lines, badges) | `Vistas/Presupuesto/Procesos/Cdp/ver.php` (its look, not its scroll) |

### Scroll: the page stays still, its content scrolls

The toolbar, the title, the help note and the document's number and status stay
in view. The CSS does it from the structure, so **the block that scrolls must be
a direct child of the page box** (what is printed between `headerAdmin()` and
`footerAdmin()`). For a condition around it use `<template v-if>`, never a
wrapper `<div>`. Pick one:

- **Panels** (create, view): everything below the note goes in
  `<div class="page-scroll-body"><div class="pantalla-paneles">…`. What must
  stay in view goes before `page-scroll-body`.
- **A main table** (search, report, voucher detail): `<div class="table-responsive">`
  is the **last block**, followed at most by `.list-pagination-container`. It
  stretches to the height left. Nothing goes below it, and modals go above.
- **A list and what is open from it** (only the task inbox,
  `Vistas/Mipg/Procesos/Tareas/buscar.php`, and the project certificate,
  `Vistas/Planeacion/Procesos/CertificadoProyecto/crear.php`): `.tareas-bandeja`, the last block,
  whose two zones scroll on their own. An exception to a single scroll;
  ask before using it in another screen.
- **Pick from one list to build another** (only the budget classifiers,
  `Vistas/Presupuesto/Herramientas/Clasificadores/_rubros.php`): `.doble-lista`,
  the last block, two `.panel-formulario` that scroll on their own. The other
  exception; ask too.
- **Several main tables**: `nav-tabs` / `nav-tabs-content`, each tab ending in
  its table; never stacked.

The `thead` is already sticky; totals go in
`<tfoot class="position-sticky" style="bottom: 0; z-index: 2;">`. When the header
or filters above a table take much height, fold them with `.filters-edge`
(`isCabeceraOculta` / `isFiltrosOcultos`), and unfold them if a field inside has
an error.

Do not add `max-height: …vh` boxes or scroll containers for one screen. Several
Presupuesto searches and reports still scroll the whole page around a 65–70vh
table (`cdp-buscar__contenedor`, `ejecucion-gastos__contenedor`): do not copy that
part. A small table inside a panel only gets `overflow-auto`, for its width.

### Panels and fields

- First line: `.barra-estado` with a `.nota-ayuda` saying what can be done here,
  and `<estado-formulario>` at the right when the form is editable.
- `.panel-formulario` is a white card: `__encabezado` (an `h2`, plus a
  `__contador`, `__etiqueta`, badge or button at the right), then its content,
  then an optional `__pie`. `.paneles-formulario` puts two side by side: the form
  at the left, the summary or guide at the right. Numbered steps use
  `.panel-formulario__paso`.
- Fields go in `.panel-formulario__rejilla` (three columns; `campo-doble`,
  `campo-ancho`); a row of filters outside a panel, in `.formulario-fila`
  (`campo-xs` … `campo-xl`, `campo-accion` for the button). Each is a
  `.form-control` with a `label.form-label` tied by `for`/`id`; required ones
  carry `<span class="text-danger">*</span>`.
- A few options: `.segmentado`, or `.opciones-tarjeta` for the choice that changes
  the form. A value picked from a catalog: `.selector-catalogo`. A third party:
  `<selector-tercero>` (`assets/js/Components/selector_tercero.js`), field and
  search window in one. A bank account of the entity: always the window
  `Vistas/Tesoreria/_documento/modal_cuentas.php` with the mixin `ventanaCuentas`
  (`assets/js/Tesoreria/cuentas_bancarias.js`); a legacy page opens it in its
  iframe through `tesoreria/cuentas-bancarias/ventana`. The date of a document: `<elegir-fecha>`
  (`assets/js/Components/elegir_fecha.js`), with yesterday, today and, only where
  the server checks it (Tesorería), whether the period is open. Any other date: a plain
  `<input type="date">`, with `:min` / `:max` if it has limits; the shared calendar
  (`assets/js/Components/calendario/`) takes it over by itself. Read-only data:
  `<dl class="datos-rubro">`, not disabled inputs.
- A money input formats itself **while the user types** (thousands commas, up to
  two decimals), never only on blur or save: `type="text"`, `inputmode="decimal"`,
  `class="text-right"` and `@input` through `enMiles()`, which keeps the caret in
  place; `parseNumber()` gives the plain number to calculate with and send. Both are in
  `assets/js/utils/numeros.js`: import
  them, do not write another formatter. A value loaded from the server shows
  formatted from the start.
- These screens open with the card `Vistas/Templates/identidad.php`
  instead of the title strip, and it stays in view:
  - **Buscar and Crear**: only the name of the form and the action. `headerAdmin()`
    prints it: `headerAdmin(['seccion' => true] + $data)`. **Do not write the menu
    path** (`'Tesorería › Recaudo'`): the top bar already shows it and
    the card no longer does. `seccion` only asks for the card; the older screens that
    still pass the path are not an example to copy.
  - **Ver**: also the number between its arrows and, in columns, the status, the date
    and what identifies that document. Fill `$identidad`, without `seccion`, and require the
    card (Tesorería documents use `Vistas/Tesoreria/_documento/identidad.php`, which still
    reads `$seccion`: set it to `''`), pass `headerAdmin()` an
    empty title and put the rest in `page-scroll-body`. Its top line takes the color of
    the status, from the `badge-…` class of the screen. Copy from
    `Vistas/Presupuesto/Procesos/Cdp/ver.php`.

### Search screens

Every Buscar uses the shared search; do not write its filters, paging or state
again. On the stylebook, the browser side is `useSearch` with `<ui-search-page>`; the
server side and the behavior below are the same. On the old style:

- **View**: fill `$busqueda` and require `Vistas/Templates/Buscar/filtros.php`, then
  the title with the totals, the table and `Vistas/Templates/Buscar/paginacion.php`.
- **Vue**: the mixin `buscador()` of `assets/js/utils/buscador.js` (Tesorería
  documents get it through `documentoComun()`).
- **Server**: a `…Search` class that reads the input with `App\Search\SearchInput`
  and names its filters with `App\Search\FilterLabel` for the Excel; the repository
  has `search()` and `statusTotals()`.

It works the same everywhere: the **exact number** finds only that document and
ignores the other filters; the **text** and the exact number of a **related
document** (obligation, settlement, collection…) ignore the dates; the **exact
value** adds to the rest; the **statuses** are buttons with how many there are in
each; Limpiar goes back to the first filters. Before finishing one, look at the
real data and add the filters that screen needs (its related document, the bank
account…), through `filtros`. A document waiting for its next step says so
("Pendiente de recaudo", not "Activa") in `badge-warning`, a finished one is
`badge-success` and an annulled one `badge-danger` (on the stylebook, the tones
`warning`, `success` and `danger`).

### Tables, states and buttons

- `table fw-normal` (`table-hover` when rows open, with a double click). Money is
  right-aligned, `text-nowrap`, through `$formatNumber`; short columns get
  `width: 1%`; a name goes under its code in `.celda-secundaria`.
- Always show the loading and the empty state: a full-width row, or
  `.panel-formulario__vacio` in a panel.
- Leave out toolbar buttons that have no action; do not render them disabled.
- New CSS is the last resort, only for what no shared class can do: in a
  commented section of `css/style.css` with the screen's prefix
  (`radicacion-…`) and the `var(--color-…)` variables, never in a `<style>` or
  `style=""` with a look of its own in the view. Say in the commit body why the
  existing classes were not enough.

## PDF header panel

Every new or redesigned PDF shows the data that identify it (number, date,
fiscal year…) at the top right in the shared panel: **no background fill**, a dark
green outline and a rule between rows, so it is still clear when printed in
black and white. `App\Pdf\HeaderPanel` draws it:

- Extend `App\Pdf\DocumentPdf` (or use `ListingPdf` for a listing) and return the
  data, up to three, from `headerFields()`: the panel comes with the header.
- A PDF that cannot extend it calls `HeaderPanel::print()` from its `Header()`, as
  `CertificadoTrasladoPdf` does. Never draw another panel or give it a fill.

## PDF signatures

Whenever you create or redesign a PDF, check whether the document is in the
"Firmas pdf" catalog (Administración > Recursos, `adm_firma`; its signers, by
date range, are in `adm_firma_det`):

- **It is there**: the controller calls `setFirmaPdf()` and then `getFirmaPdf()`
  with the same `['firma' => <adm_firma.id>, 'consecutivo' => …, 'fecha' => 'Y-m-d']`
  (the document's date, not today's), maps the rows with
  `App\Pdf\Signatory::fromSignedDocumentRow()` and passes them to the builder,
  which prints them with `DocumentPdf::signatures()`. Keep the id in a named
  constant. Copy from `Vistas/Almacen/Movimientos/CertificadoPaa/certificado-paa-pdf.php`
  and `CertificadoPaaPdf`.
- **It is not there and must be signed from it** (every Tesorería PDF): register it
  in a migration under a key (`adm_firma.llave`), never a fixed id: staff create
  documents there, so new ids differ per entity. Add the key to the module's enum
  (`Modules\Tesoreria\DocumentoFirmado`) and read the signers with
  `App\Pdf\DocumentSigners::of()`. Copy from `…000115_add_llave_adm_firma` and
  `ConsignacionesController::pdf()`.
- **It is not there, or nobody signs on that date**: leave the signature blank.
  `signatures([])` prints the empty card to sign by hand; never invent a signer
  or fall back to the logged-in user.

A migrated PDF that already takes its signers from another table (`pptofirmas`,
`firmaspdf_det`) keeps it: changing the source changes who signs, so ask first.
Say in the screen's guide where the signers come from.

## Database

- Existing code: `App\Database::mysqli()` (legacy `conectar_v7()` delegates to it)
  and `App\Query`, with prepared statements always; never interpolate request
  values into SQL. Escape every value written into HTML
  (`htmlspecialchars($v, ENT_QUOTES, 'UTF-8')`).
- New `modules/` code: `illuminate/database` (query builder, Eloquent for
  simple CRUD) through `App\Providers\DatabaseServiceProvider`: `tenant`
  (default, from `App\Database::configFor()`) and `central` connections, opened
  on first use. A mysqli transaction and a PDO one cannot be shared, so one
  write never mixes both.
- Queries live in repository or service classes, scoped by the caller's inputs
  (user, tenant, fiscal year), never read from globals inside the class. The
  controller or page passes `$_SESSION` / `$_POST` values in.
- Write `comprobante_cab` / `comprobante_det` **only** through
  `Modules\Contabilidad\Comprobante\ComprobanteStore` (legacy screens: `setComprobanteCab()` /
  `setComprobanteDet()` then `guardarComprobante()`). A test fails if anything
  else writes them. See [docs/es/contabilidad/comprobantes.md](docs/es/contabilidad/comprobantes.md).
- Every action that saves or changes something for a user (create, edit,
  annul, reverse, delete, restore) writes its audit entry with a **detail**
  (`auditoria.detalle`, built with `App\Audit\AuditDetail`): what was saved
  on a create; on an edit only what changed, as "before → after", with the
  lines added and removed (`AuditDetail::changes()` over two
  `App\Audit\AuditSnapshot`s taken in the same transaction, before and after
  the write); the state change on an annulment. Never an empty detail. Test it.

## Behavior when migrating

Port what the legacy screen did, quirks included, so accountants see the same
rows, order, totals and vouchers. Each kept quirk gets its own test and a line in
the screen's guide, so fixing it is a deliberate decision. Deliberate
differences are listed in the commit body and the guide. Never "improve" results
silently.

## Tests

- Every change to autoloaded code gets a PHPUnit test in `tests/`, mirroring
  the namespace (`App\Storage\Disk` → `tests/Unit/Storage/DiskTest.php`;
  `Modules\Tesoreria\X` → `tests/Unit/Modules/Tesoreria/XTest.php`).
- Keep domain logic in plain classes tested without a database. Tests that need
  one use `Tests\Unit\ThrowawayDatabase` and skip themselves when the
  `PROPERTY_TAX_TEST_DB_*` variables are not set.
- Controllers, views and Vue are verified in the browser; say so in the pull
  request instead of claiming they were tested.

## Docs

A migrated screen ships its Spanish guide in
`docs/es/<module>/<screen>.md` (what it does, rules, where the code lives,
endpoints, old links, how parity was verified) in the same pull request.
Developer guides in `docs/*.md` are English and each has a Spanish twin in the
root of `docs/es/`.

`docs/es/` is organized by module. `<module>` is the lowercase, unaccented
name of the menu/route module the screen lives under (`contabilidad`,
`presupuesto`, `tesoreria`, …; a screen under Parametrización goes with the
module it configures). Only the developer guides, `README.md` and `adr/` stay
in the root. A new module gets its folder when its first screen guide
arrives, and a new guide is listed in the module's section of
`docs/es/README.md` in the same pull request. Links between guides are
relative (`../tesoreria/recibo-caja.md`); code comments cite the full path
(`docs/es/tesoreria/recibo-caja.md`). When a guide moves, update every
reference in the same commit.

When a new pattern becomes the standard, update the guide and this file.

## Commits

Atomic Conventional Commits in English, one logical change each; branch
`<type>/<topic>` (`feature/`, not `feat/`). Commitlint rejects Spanish headers
and any AI `Co-Authored-By` trailer. No AI attribution lines in commits or pull
requests.
