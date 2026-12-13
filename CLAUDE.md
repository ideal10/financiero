# financiero

Legacy PHP application for municipal financial administration (accounting,
budget, treasury, payroll, planning…), being modernized alongside AMS. Branch,
commit and deployment conventions are in [CONTRIBUTING.md](CONTRIBUTING.md).

## Where new code goes

New code goes only in the composer-autoloaded folders. Everything else is
legacy: it may call into the autoloaded code, but it must not grow.

| Folder | Namespace | Holds |
|---|---|---|
| `app/` | `App\` (PSR-4) | Shared and domain code, grouped by module (e.g. `App\Storage`, `App\Treasury\PropertyTax`) |
| `api/` | — | JSON endpoints AMS calls |
| `ams/` | `AMS\` (PSR-4) | The AMS bridge client and its helpers |
| `tests/Unit` | `Tests\` | PHPUnit tests for the autoloaded code |

Legacy, do not add to:

- the quasi-MVC folders `Controladores/`, `Modelos/`, `Vistas/`, `Rutas/`,
  `Librerias/core`, and the `Controllers/`, `Models/`, `Helpers/`,
  `Interfaces/`, `FunctionsAux/` folders;
- per-screen traits and AJAX files under `<module>/<feature>/<action>/`;
- `comun.inc`, `funciones.inc` and the other `*.inc` helpers;
- the logic inside root screens (`teso-*.php`, `plan-*.php`, `cont-*.php`, …).

When a legacy screen or controller needs new behavior, put the behavior in an
`app/` class and have the screen call it. A root page that is kept should be a
thin view: it reads the request, calls `App\` classes, and renders HTML. Do not
move a legacy pattern into a new place: a `Helpers/` class, a model method or
a page-local function is still the legacy pattern.

AMS (Office) modules are hosted one page per module, at `/ams-{module}`, never
one `Embed::create()` page per AMS route. ICA Tax and any future AMS module
follow the same pattern: see [docs/ams-modules.md](docs/ams-modules.md).

Pages whose only database access was the removed `conectar_bd()` were
deleted in December 2026. A page that still calls `conectar_bd()` or
`mysql_*` in one branch but otherwise works through `conectar_v7()` is kept
as it is: that branch used `mysql_connect()` and already failed on PHP 7. Other dead or duplicated code is flagged with
a `RETIRED` file docblock giving the reason, not deleted.

## Code style

- PSR-12, formatted with Pint's `psr12` preset (`pint.json`). `composer lint`
  formats `app api ams tests` and `composer lint:check` only reports. Never
  run Pint on the whole repo, so legacy screens are not reformatted.
- `declare(strict_types=1);`, `final` classes, typed properties, parameters,
  return types and constants, constructor promotion, `readonly` value objects.
- One class per file, named after the class, under the PSR-4 path of its
  namespace.
- PHPDoc on public methods, with array shapes (`array{total: int}`,
  `list<Event>`) for arrays.

## Language and naming

- Identifiers, comments, docblocks and commit messages are in English, using
  AMS's nomenclature (fiscal_year, property, settlement, receipt…), not the
  legacy Spanish names.
- Legacy table and column names (`agenda.horainicial`, `comprobante_cab`,
  `tesoreciboscaja`…) appear only in SQL and at the one boundary adapter that
  reads them (e.g. a `fromRow()` named constructor). Do not pass around
  intermediate arrays shaped like legacy columns; map rows to English value
  objects or arrays right away.
- Text shown to financiero staff (UI labels, validation messages) and
  accounting data (voucher line descriptions) stays in Spanish.
- A URL or form contract that legacy pages depend on (e.g. `?modo=ver&fecha=`)
  stays as it is. Fields only the new code reads use English names.

## Database access

- Get a connection with `App\Database::mysqli()` (legacy code uses
  `conectar_v7()`, which delegates to it).
- Use prepared statements (mysqli `prepare()` with bound parameters), never
  request values interpolated into SQL. Escape every value written into HTML
  (`htmlspecialchars($value, ENT_QUOTES, 'UTF-8')`).
- Keep queries in repository or service classes under `app/`, scoped by the
  caller's inputs (user, tenant, fiscal year), not read from globals inside
  the class. Pass `$_SESSION` / `$_POST` values in from the page.
- Write `comprobante_cab` / `comprobante_det` only through
  `App\Accounting\Voucher\VoucherStore` (legacy screens: `setComprobanteCab()`
  / `setComprobanteDet()` then `guardarComprobante()`). It enforces the
  closed period, balance, unique active number and complete lines; see
  [docs/es/comprobantes.md](docs/es/comprobantes.md).

## Tests

- Every change to autoloaded code gets a PHPUnit test in `tests/Unit`,
  mirroring the namespace (`App\Storage\Disk` →
  `tests/Unit/Storage/DiskTest.php`).
- Keep domain logic (validation, calculations, layout) in plain classes that
  are tested without a database. Tests that need one create a throwaway
  database on the server given by environment variables and skip themselves
  when those are not set.
- Run one file or `--filter` with `vendor/bin/phpunit`. Run the full suite
  in parallel with `composer test` (`vendor/bin/paratest`, one process per
  core); serially it needs more than PHP's default 128M:
  `php -d memory_limit=-1 vendor/bin/phpunit`.

## Commits

Atomic Conventional Commits in English (see CONTRIBUTING.md), one logical
change each. No `Co-Authored-By` or other AI attribution lines in commits or
pull requests.
