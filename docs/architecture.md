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
| Shared kernel | `app/` | `App\` | Technical code with no business rules: `Database`, `Query`, `Env`, `Request`, `Storage`, `Pdf`, `Spreadsheet`… English names | Yes, rarely |
| HTTP shell | `app/Http/Controllers/<Modulo>/` | `App\Http\Controllers\<Modulo>\` | Laravel-style controllers: read the request, check the permission, call `Modules\` classes, answer | Yes, thin |
| AMS bridge | `ams/` | `AMS\` | The AMS client, embed login, module hosting | Yes |
| JSON API | `api/` | — | Endpoints AMS calls (`api/cash-receipt.php`…) | Yes, thin |
| Routes | `routes/<modulo>.php` | — | illuminate/routing route files (`App\Http\Kernel`) | Yes |
| Transitional | `Vistas/`, `assets/js/`, the menu file `Librerias/services/Navegacion/Utiles/Variables.php` | — | Views, Vue files, menu entries of new screens | Yes, for now; presentation only |
| Tests | `tests/` | `Tests\` | PHPUnit tests of everything above | Yes |
| Legacy | the moved controllers in `app/Http/Controllers/` (formatted to PSR-12, bodies unchanged), `Modelos/`, `Models/`, `Helpers/`, `Interfaces/`, `FunctionsAux/`, `Controllers/`, `Librerias/core`, root `*.php` screens, `*.inc`, per-screen folders (`tesoreria/`, `presupuesto_ccpet/`…) | — | The old application | **No**: it may call `modules/` and `app/`, it must not grow |

Two things to keep straight:

- **`Vistas/` is transitional; the moved controllers are legacy.** Views of new
  screens still live in `Vistas/` until `resources/views` replaces it. The
  controllers that were in `Controladores/` now live in `app/Http/Controllers/`
  with their bodies unchanged (SQL in the controller, model files in
  `Modelos/`): that is the old pattern and is not extended. A new controller is
  thin and calls `Modules\` classes.
- **`app/` is not the home of business logic any more.** It was, before
  `modules/`. The existing `App\Accounting`, `App\Treasury`, `App\Budget`,
  `App\Planning`, `App\Contracting`, `App\Inventory`, `App\Home`… folders hold
  business logic with English module names; see
  [Existing `App\<Modulo>` code](#existing-appmodulo-code).

## Request flow of a new screen (target)

```
browser ── GET /tesoreria/informes/recaudos-por-clasificar
   │        routes/tesoreria.php  registers the URL for
   │        App\Http\Controllers\Tesoreria\ReporteRecaudosPorClasificarController::reporte
   ▼
Router ── App\Http\Kernel (illuminate/routing) instantiates the controller, calls reporte()
   │        checkPermiso('r', '<menu option>'), builds $data, renders the view
   ▼
Vistas/Tesoreria/…/reporte.php ── headerAdmin($data) … HTML + Vue directives … footerAdmin($data)
   │        $data['js'] points at assets/js/Tesoreria/…/reporte_recaudos_por_clasificar.js
   ▼
Vue 3 ── fetch POST <route of getReporte>
   ▼
Controller::getReporte() ── Modules\Tesoreria\RecaudoPorClasificar\ReporteRepository(…)->rows(ReporteFilters::fromInput($_POST))
   ▼
JSON {status, data, total}  (or {status: false, msg: "…"} shown with Swal)
```

- **Routes:** registered in `routes/<modulo>.php` as
  `Route::any('<url>/{params?}', [XController::class, 'method'])->where('params', '.*')`
  (`make:controller --route=` writes it). Every endpoint, including the ones Vue
  posts to, gets its own explicit route. See [Routing](#routing) for how a URL
  is matched.
- **Controller:** thin, in `App\Http\Controllers\<Modulo>\`, named
  `<Pantalla>Controller`. Starts nothing of its own: session, permission check
  (`checkPermiso()` of the **menu option** the screen hangs from) and response.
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

## Routing

`index.php` hands the `?url=` value (set by the rewrites in `.htaccess` and
`docker/Caddyfile`) to `App\Http\Kernel::handle()`: illuminate/routing over the
files in `routes/`, plus a fallback route. It reproduces the old
`Librerias/core/Router.php` exactly, quirks included, because menus, Vue files
and bookmarks depend on it:

- **Named routes** (`App\Http\Routing\LegacyRoute`). The URL is lower-cased
  and `.php` is dropped; it must start with the route name. A route with
  `{params?}` passes the rest of the original URL to the action as `$params`,
  joined by commas (`…/crear/15/abc` → `'15,abc'`); a route without it matches
  only its name and passes `[]`. Kept quirks: params with capitals or commas,
  a bare trailing slash (`…/crear/`) and a `$params` that `empty()` rejects
  (`0`) do not match the route and go to the fallback.
- **Fallback** (`App\Http\Routing\LegacyFallback`). Walks the URL segment by
  segment under `app/Http/Controllers/`: the first `<Segment>Controller.php`
  is the controller, the next segment the method, the rest the `$params`. This
  keeps the automatic `/<Folder>/<Class>/<method>` URLs working. Nothing found:
  404 for a static asset, else a redirect to `principal/inicio`.
- **The call** (`App\Http\Controllers\Controller::dispatchLegacy()`). load()
  sets `$this->view` and `$this->model` from the old path
  (`Controladores/A/B/X.php` → `Vistas/A/B`, `Modelos/A/B/XModel.php`). A
  missing method redirects to `<method>.php` when that page exists, else
  getError(3). Otherwise `App\Http\Routing\MenuPermission` leaves the menu
  option in `$_SESSION['permisos']` and the action runs.
- **Output.** Actions echo and die; the returned `LegacyOutputResponse` sends
  nothing more.

`tests/Unit/Http/Routing/LegacyParityTest.php` checks every URL recorded from
the old router (`tests/fixtures/routing/legacy-resolution.php`): named routes,
every controller method, the menu options and the URLs in `assets/js`. It
checks the outcome, controller, method, `$params`, permission route and menu
option. A route change that alters one of them fails it.

The moved controllers were formatted to PSR-12 with Pint, like the rest of
`app/` (a token-by-token comparison showed only equivalent forms changed:
`else if` to `elseif`, braces, the closing `?>`, `NULL`/`TRUE` case and unused
imports), so `composer lint` keeps them in shape. Their bodies stay legacy.

## JSON endpoints for AMS (`api/`)

One script per endpoint: load `vendor/autoload.php` and `comun.inc`, silence
`display_errors` so legacy notices cannot corrupt the body, call
`ams_require_inbound_token()`, validate input (422 on bad input), call
`modules/` classes, answer with `App\Http\JsonResponse::send()`. Endpoints that
write vouchers require `user_document` (see [es/comprobantes.md](es/comprobantes.md)).
Property tax and AMS integration: [property-tax.md](property-tax.md),
[ams-modules.md](ams-modules.md).

## Tenancy and connections

`App\Database` is the single source of connections: the tenant comes from the
request host when `TENANCY_ENABLED=true`, else `DB_*`, else the legacy `zxy`
files. `conectar_v7()` delegates to it. Domain classes receive the connection (or
a repository) in their constructor; they never open their own and never read
`$_SESSION`, `$_POST` or `$_GET`.

## Framework components

The hand-rolled framework code (router, models, pagination, migrations) is to be
replaced by Illuminate packages, **one component at a time**. The router is
replaced; the database component is decided.

| Hand-rolled today | Illuminate component | Status |
|---|---|---|
| `Librerias/core/Mysql.php`, `Conexion.php`, `Migrator.php`, `Migration.php`, `app/CentralMigrator.php`; `App\Query` in new modules | `illuminate/database` (query builder, migrations) with `support`, `collections` | **Decided, not installed.** Eloquent models: open. |
| `Librerias/core/Paginacion.php`, `App\Pagination` | `illuminate/pagination` | Decided together with the database component |
| `Librerias/core/Router.php`, `Controllers.php`, `Rutas/` (removed) | `illuminate/routing`, `http`, `container` | **Done** (see [Routing](#routing)) |
| `Librerias/core/Views.php` | `illuminate/view` (Blade) | Later, not decided |
| ad-hoc validation | `illuminate/validation` | Later, not decided |
| native `$_SESSION` | `illuminate/session` | **No**: 2,447 legacy files read `$_SESSION`; it stays native |

Constraints that shape the rollout:

- **mysqli vs PDO.** `App\Database::mysqli()`, `App\Query` and the root screens
  use mysqli; the legacy MVC models (`Conexion`) and Illuminate use PDO. A
  mysqli transaction and a PDO one cannot be shared. `VoucherStore` joins the
  caller's transaction on the same mysqli connection, so a write that touches
  vouchers stays on mysqli until `VoucherStore` has a PDO counterpart. One write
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
  everything reads Illuminate's `env()`. `view()` in `comun.inc` and `validator()` in
  `Librerias/core/Helpers.php` would only clash with full-framework helpers,
  which the standalone components do not define. Check again when installing.
- **Lockstep versions.** Every `illuminate/*` package stays on the same major
  (`^13.0`).

Packagist metadata says these packages fit PHP `^8.5` and the Symfony 8 already
in `composer.lock`, but no `composer require --dry-run` has been run yet.

## Existing `App\<Modulo>` code

`App\Accounting`, `App\Treasury`, `App\Budget`, … are the business logic that was
written when `app/` was the home of the domain layer. As
[ADR 0001](adr/0001-module-structure.md) decides, they move to
`Modules\<Modulo>` **module by module**, with the Spanish names of the
[glossary](naming-and-language.md):

- each module (or batch of a large one) moves in two commits of its own: first
  the `git mv` and the namespace change, then the class names; neither changes
  anything else, and a token comparison proves it;
- order: Contratacion, Almacen, Planeacion, Presupuesto, Contabilidad (in
  batches, `Comprobante` first), Tesoreria;
- `Audit`, `Home`, `Help`, `Users`, `Navigation`, `Ideal10` and the technical
  folders stay in `app/` as the kernel, in English;
- until a module has moved: new business code goes in `modules/`, a feature
  never straddles `App\<Modulo>` and `Modules\<Modulo>`, and a small fix stays
  where the feature is.

## Retiring legacy

Replaced pages are kept, marked `RETIRED`, and forward or answer 410; the full
procedure is in [migrating-a-screen.md](migrating-a-screen.md). Dead or
duplicated code found elsewhere is flagged the same way and not deleted.

## Adoption status

The standard is a target. This is what is true today, so nobody assumes the rest
is wired:

| Piece | State |
|---|---|
| `app/` kernel, `ams/`, `api/` | Exist and work |
| `App\<Modulo>` domain code (English) | Exists: ≈560 files, imported by ≈1,277 legacy files |
| Moved controllers + `Vistas/` + Vue | Exist and are how recent screens were built; now legacy (controllers, bodies unchanged) / transitional (views) |
| `modules/` folder and `"Modules\\": "modules/"` PSR-4 entry | **Done.** In `composer.json`, `lint`, `lint:check` and `rector.php`; the folder only holds a `.gitkeep` until the first module lands |
| Router and controllers | **Done.** `illuminate/routing` replaced `Librerias/core/Router.php`; the 216 `Controladores/` classes are in `app/Http/Controllers/` (`App\Http\Controllers\…\XController`, bodies unchanged); routes are in `routes/<modulo>.php`; the automatic `/<Folder>/<Class>/<method>` URLs keep working through the fallback route. `tests/Unit/Http/Routing/LegacyParityTest.php` holds every known URL to what the old router did |
| `illuminate/database` and friends | **Not installed**, compatibility unverified |
| `artisan` (`App\Console`) | **Done.** `./sail php artisan list`; generators for the `modules/` layout, replacing the removed `tools/scaffold` ([ADR 0001](adr/0001-module-structure.md)). `make:controller --route=` also registers the route |
| Move of `App\<Modulo>` → `Modules\<Modulo>` | Decided, not started: module by module with artisan commands (glossary map, Rector `RenameClassRector`, token verification), see [Existing `App\<Modulo>` code](#existing-appmodulo-code) |

Order: the module moves next (the autoload entry, `modules/`, `artisan` and
the router are in), then `illuminate/database` with the persistence rules of
ADR 0001. Until a module has moved, fix existing features in place and ask
before starting a new module.
