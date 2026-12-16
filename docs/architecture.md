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
| Transitional | `Rutas/`, `Vistas/`, `assets/js/`, the menu file `Librerias/services/Navegacion/Utiles/Variables.php` | — | Route registration, views, Vue files, menu entries of new screens | Yes, for now; registration and presentation only |
| Tests | `tests/` | `Tests\` | PHPUnit tests of everything above | Yes |
| Legacy | `Controladores/`, `Modelos/`, `Models/`, `Helpers/`, `Interfaces/`, `FunctionsAux/`, `Controllers/`, `Librerias/core`, root `*.php` screens, `*.inc`, per-screen folders (`tesoreria/`, `presupuesto_ccpet/`…) | — | The old application | **No**: it may call `modules/` and `app/`, it must not grow |

Two things to keep straight:

- **`Rutas/` and `Vistas/` are transitional, `Controladores/` is legacy.**
  Routes and views of new screens still live in `Rutas/` and `Vistas/` for the
  time being, until a Laravel-style `routes/` and `resources/views` replace them.
  `Controladores/` (global classes, SQL in the controller, model files in
  `Modelos/`) is the old pattern and is not extended: new controllers go to
  `app/Http/Controllers/`.
- **`app/` is not the home of business logic any more.** It was, before
  `modules/`. The existing `App\Accounting`, `App\Treasury`, `App\Budget`,
  `App\Planning`, `App\Contracting`, `App\Inventory`, `App\Home`… folders hold
  business logic with English module names; see
  [Existing `App\<Modulo>` code](#existing-appmodulo-code).

## Request flow of a new screen (target)

```
browser ── GET /tesoreria/informes/recaudos-por-clasificar
   │        Rutas/tesoreria.php  registers the URL for
   │        App\Http\Controllers\Tesoreria\ReporteRecaudosPorClasificarController::reporte
   ▼
Router ── instantiates the namespaced controller, calls reporte()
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

- **Routes:** registered in `Rutas/<modulo>.php`. Registering a *namespaced*
  controller needs a router change that does not exist yet (see
  [Adoption status](#adoption-status)); every endpoint, including the ones Vue
  posts to, gets its own explicit route.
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
replaced by Illuminate packages, **one component at a time**. Only the database
component is decided; nothing below is installed yet.

| Hand-rolled today | Illuminate component | Status |
|---|---|---|
| `Librerias/core/Mysql.php`, `Conexion.php`, `Migrator.php`, `Migration.php`, `app/CentralMigrator.php`; `App\Query` in new modules | `illuminate/database` (query builder, migrations) with `support`, `collections` | **Decided, not installed.** Eloquent models: open. |
| `Librerias/core/Paginacion.php`, `App\Pagination` | `illuminate/pagination` | Decided together with the database component |
| `Librerias/core/Router.php` | `illuminate/routing`, `http`, `container` | Later, not decided; for now a minimal change to the hand-rolled router |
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
  call `die()`; Illuminate's router expects response objects. This is one reason
  the router is not replaced yet.
- **Global helpers.** `illuminate/support` defines global functions (`env`,
  `collect`, `value`, `tap`, `with`…). `env` in `app/Helpers.php` is already
  guarded by `function_exists`. `view()` in `comun.inc` and `validator()` in
  `Librerias/core/Helpers.php` would only clash with full-framework helpers,
  which the standalone components do not define. Check again when installing.
- **Lockstep versions.** Every `illuminate/*` package stays on the same major
  (`^13.0`).

Packagist metadata says these packages fit PHP `^8.5` and the Symfony 8 already
in `composer.lock`, but no `composer require --dry-run` has been run yet.

## Existing `App\<Modulo>` code

`App\Accounting`, `App\Treasury`, `App\Budget`, … are the business logic that was
written when `app/` was the home of the domain layer. They keep working and keep
their names (English): they are **not** renamed in bulk. The rule:

- new business code goes in `modules/`;
- a feature never straddles `App\<Modulo>` and `Modules\<Modulo>`;
- a feature that is substantially reworked moves whole to `modules/`, with a
  Spanish name from the [glossary](naming-and-language.md), in a commit of its
  own that contains only the `git mv` and the namespace change;
- a small fix stays where the feature is.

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
| `Controladores/` + `Rutas/` + `Vistas/` + Vue thin controllers | Exist and are how recent screens were built; now legacy (controllers) / transitional (routes, views) |
| `modules/` folder and `"Modules\\": "modules/"` PSR-4 entry | **Done.** In `composer.json`, `lint`, `lint:check` and `rector.php`; the folder only holds a `.gitkeep` until the first module lands |
| Namespaced controllers in `app/Http/Controllers/` | **Not supported by the router.** `Librerias/core/Router.php` requires a file under `Controladores/` and instantiates a global class; it must accept a class name, and `Controllers::load()` must stop deriving the view path |
| Explicit routes for Vue endpoints | Today Vue posts to the automatic `/<Namespace>/<Class>/<method>` URL, which does not exist for namespaced controllers |
| `illuminate/database` and friends | **Not installed**, compatibility unverified |
| `artisan` (`App\Console`) | **Done.** `./sail php artisan list`; generators for the `modules/` layout, replacing the removed `tools/scaffold` ([ADR 0001](adr/0001-module-structure.md)). The generated controller needs the router change |
| Move of `App\<Modulo>` → `Modules\<Modulo>` | Not started; a namespace codemod (Rector is in the repo; its rules are in `app/Console/Rector/`) and a test run per module |

Order: the router change next (the autoload entry, `modules/` and `artisan` are in), then the
database component, then the moves. Until the router accepts
namespaced controllers, fix existing features in place and ask before starting a
new module.
