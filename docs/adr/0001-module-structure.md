# ADR 0001: Module structure, persistence and tooling

The Spanish version is [../es/adr/0001-estructura-de-modulos.md](../es/adr/0001-estructura-de-modulos.md).

- **Status:** Accepted (2026-12-17; proposed 2026-12-16). The tooling part (artisan, Rector rules moved) is done. Decided on 2026-12-17: `illuminate/routing` replaces the legacy router completely, every `Controladores/` class moves to `app/Http/Controllers/`, the old automatic URLs keep working through a `Route::fallback`, and `App\<Modulo>` moves module by module. The router replacement is done (2026-12-17). Progress is in [Adoption status](../architecture.md#adoption-status).
- **Deciders:** financiero maintainers.
- **Supersedes:** the open points "Eloquent models: open" and "`tools/scaffold` templates need updating" in [architecture.md](../architecture.md).

## Context

financiero is a legacy PHP application being replaced screen by screen, and it
will eventually be migrated into AMS (a Laravel application whose rule is
English domain names). Three layouts coexist today: the legacy MVC
(`Controladores/`, `Modelos/`, `Vistas/`), about 2,400 root screens, and the
domain code in `App\<Modulo>` (≈560 files) that is to move to
`modules/<Modulo>/`. We had to settle how `modules/` is organized, whether it
uses an ORM, where the HTTP shell lives, and what tooling generates new code.

## Decision

| Topic | Decision |
|---|---|
| Grouping | **By feature**: `modules/<Modulo>/<Funcionalidad>/`. No role folders (`Models/`, `Repositories/`) at module level. |
| Modules | One per legacy file prefix (`teso-` → `Tesoreria`, `cont-` → `Contabilidad`, `plan-` → `Planeacion`…). |
| Language | Spanish domain names, English roles ([naming-and-language.md](../naming-and-language.md)). Names are renamed to English when the code moves into AMS, with the glossary as the codemod's map. |
| Entities | Live in the feature folder, next to the classes that use them. |
| Persistence | **Query builder by default** (repositories, reports). **Eloquent only for a simple CRUD of one table.** Anything that writes vouchers stays on mysqli through `VoucherStore`. One write never mixes mysqli and PDO. |
| Cross-module access | Through the owning module's reader or service. Never another module's tables or models. |
| HTTP shell | `illuminate/routing`; controllers in `app/Http/Controllers/<Modulo>/`; routes in the root `routes/<modulo>.php`. |
| Presentation | `Vistas/` and `assets/js/` stay where they are. |
| Existing `App\<Modulo>` | Moved to `Modules\<Modulo>` module by module, each move in its own `git mv` + namespace commit. |
| Legacy MVC | Frozen. The screens of `Controladores/` + `Modelos/` + `Vistas/` are migrated first, before the root screens. |
| Tooling | `./sail php artisan` (illuminate/console) replaces `tools/scaffold`; `tools/` is removed; the Rector rules live in `app/Console/Rector/`. |

## Layout, by example

The names below are illustrative.

```
modules/Tesoreria/RecaudoPorClasificar/      writes vouchers: mysqli, no Eloquent
  RecaudoSearch.php  Recaudo.php  RecaudoRepository.php
  RecaudoRecorder.php  InvalidRecaudo.php  RecaudoPdf.php
app/Http/Controllers/Tesoreria/RecaudoPorClasificarController.php
routes/tesoreria.php
tests/Unit/Modules/Tesoreria/RecaudoPorClasificar/

modules/Contabilidad/BalanceDePrueba/        read-only report: query builder
  BalanceDePruebaFilters.php  BalanceDePruebaRow.php
  BalanceDePruebaReport.php  BalanceDePruebaSpreadsheet.php
app/Http/Controllers/Contabilidad/BalanceDePruebaController.php

modules/Almacen/Bodega/                      simple CRUD of one table: Eloquent
  Bodega.php (extends Model: $table, $timestamps = false, casts)
  BodegaRequest.php  InvalidBodega.php
app/Http/Controllers/Almacen/BodegaController.php
```

The controller and the route never go inside `modules/`. A feature folder holds
only the roles it needs ([new-code-guide.md](../new-code-guide.md)).

## Why feature folders and not role folders

- The unit of work is a screen migration with a parity test, not an entity: one
  feature folder is one pull request, one `git mv`, one retirement.
- There is no ORM today. Most classes are read-only value objects and queries
  written to reproduce legacy quirks, so a shared `Models/` folder would have
  little to hold and would invite the "one fat model per table" shape of
  `Modelos/` and `Models/`.
- A role folder per module mixes every screen of the module in each folder and
  scatters a screen's files, which makes retiring one error-prone.
- Role is already in the class name (`…Repository`, `…Recorder`), so the folder
  would repeat it.

Cost: it is less familiar than Laravel's `app/Models`. A feature that grows past
about ten files may get role subfolders inside it; that is a local choice, not
a change to this decision.

## Persistence rules

1. Query builder (`illuminate/database`, planned) by default. Until it is
   installed, `App\Query` over mysqli.
2. Eloquent only when a feature is a plain create/read/update/delete of one
   table. Set `$table`, `$primaryKey`, `$timestamps = false` and casts for the
   legacy columns; expose business names through accessors.
3. `comprobante_cab` and `comprobante_det` are written only through
   `App\Accounting\Voucher\VoucherStore`. If they get models, the models are
   read-only (they refuse `save()` and `delete()`).
4. mysqli and PDO transactions cannot be shared: a feature is wholly one or the
   other, and legacy screens writing the same tables stay on mysqli.
5. The PDO connection comes from `App\Database::configFor()` so tenancy keeps
   resolving in one place.

## Tooling: artisan

`./sail php artisan` runs a small `illuminate/console` application
(`App\Console\Kernel`, no framework behind it). Its commands generate the layout
above and nothing else:

| Command | Creates |
|---|---|
| `make:feature <Modulo> <Funcionalidad> <Nombre> [--recorder] [--report]` | entity, filters, repository, exception (and recorder, report) with their tests |
| `make:entity`, `make:filters`, `make:repository`, `make:recorder`, `make:report`, `make:exception` | one class of that role plus its test |
| `make:controller <Modulo> <Pantalla> [--option=<menu option>] [--route=<url>]` | `app/Http/Controllers/<Modulo>/<Pantalla>Controller.php`, and its route in `routes/<modulo>.php` |

Names are PascalCase without accents; nothing is overwritten without `--force`.
Stubs are in `app/Console/stubs/`. The old `tools/scaffold` generated
`Controladores/` + `Modelos/`, the pattern this ADR retires. `tools/` was
removed: the Rector rules moved to `app/Console/Rector/` (`App\Console\Rector`,
configs in `app/Console/Rector/config/`), and the one-off maintenance scripts
and `phpspreadsheet-migrate.sh` were deleted (they stay in git history).

## Consequences

- `illuminate/console` (and its dependencies) is now a production dependency.
  `illuminate/routing` is installed and replaced the legacy router;
  `illuminate/database` is still to be installed and checked with
  `composer require --dry-run`.
- `modules/` holds feature folders; nothing creates a `Models/`, `Repositories/`
  or `Services/` folder at module level.
- The generated controller extends `App\Http\Controllers\Controller`, the base
  of the moved controllers.
- `CLAUDE.md` and the guides still describe the same layout; they get a
  pointer to this ADR and to artisan, and the rest is updated when the first
  screen proves the layout.

## Open points

1. **Models inside feature folders vs "other modules go through a reader".** An
   Eloquent model in `Almacen/Bodega/` can still be imported by another module.
   Enforce it with an architecture test that fails on a cross-module import, or
   it is only a convention.
2. **One model per table.** Under "Eloquent only for simple CRUD" most tables
   get no model. If every table should have one, shared tables (`terceros`,
   `cuentas`, `vigencias`) need an owner, probably a shared `Modules\Comun`.
3. **Two renames.** Spanish names now and English names in AMS mean a codemod
   later; the glossary in `naming-and-language.md` must stay complete.
4. **Controller base class.** Settled: `App\Http\Controllers\Controller`
   (extends `Illuminate\Routing\Controller`) keeps what the legacy
   `Controllers` class did (`$this->view`, `$this->model`, load()) for the
   moved controllers; new ones extend it too.
