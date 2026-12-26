# Guide to new code

The standard for every class added to `modules/`, `app/`, `api/` and `ams/`. The
Spanish version is [es/guia-codigo-nuevo.md](es/guia-codigo-nuevo.md). The layers
are in [architecture.md](architecture.md), the names in
[naming-and-language.md](naming-and-language.md); this guide is about what a good
class looks like.

> **Status.** `modules/` and the namespaced controllers are the target and are not
> wired yet ([Adoption status](architecture.md#adoption-status)). The reference
> implementation of the *shape* is `Modules\Tesoreria\RecaudoPorClasificar\` and its
> tests; it will move to `Modules\Tesoreria\RecaudoPorClasificar\`. The code
> samples below are illustrative: those `Modules\` classes do not exist yet.

## Layout

`modules/<Modulo>/<Funcionalidad>/`: a Spanish business module, then one folder
per screen family, both PascalCase without accents:
`modules/Tesoreria/RecaudoPorClasificar/`, `modules/Contabilidad/BalanceDePrueba/`.
Shared technical blocks (`App\Database`, `App\Query`, `App\Pdf\*`,
`App\Spreadsheet\ListingSpreadsheet`, `App\Storage\*`) stay in `app/`; check them
before writing a new one. A feature folder holds only what the feature needs,
from this set:

| Role | Name pattern | What it is |
|---|---|---|
| Input / filters | `RecaudoSearch`, `ReporteFilters` | A `final readonly` value object with a `fromInput(array $input)` named constructor that trims, types and drops invalid values (a bad date becomes empty). The only place that knows the form field names. |
| Entity / value | `Recaudo`, `RecaudoLine`, `ReporteRow` | `final readonly`, Spanish business properties, `toArray()` for JSON. Built from a database row by a `fromRow()` named constructor, the one boundary that sees legacy column names. |
| Reader | `…Repository`, `…Detail`, `…Catalog` | Read-only queries, scoped by arguments. A catalog holds lookups (accounts, banks, third parties). |
| Writer | `…Recorder`, `…Annulment` | Mutations in **one transaction**; check the period lock and the user first. Voucher writes go through `ComprobanteStore`. |
| Report | `…Report` | A query plus the shaping of its rows; `static total(array $rows)` for totals. |
| Outputs | `…Pdf`, `…Spreadsheet` | Build the PDF (`App\Pdf\*`) or Excel (`ListingSpreadsheet`) from data they are given; they never query or send headers. The controller streams them. |
| Error | `InvalidRecaudo` | `final class … extends DomainException`. The message is Spanish and shown to the user as it is. |

The controller is **not** in this folder: it is `App\Http\Controllers\<Modulo>\<Pantalla>Controller`.

Do not create classes for their own sake: a small screen may be just a filters
object, a report and its test.

## Rules

1. **`declare(strict_types=1);`**, `final` (`final readonly` for classes with only
   constructor-promoted `private` dependencies), typed everything, typed
   constants (`public const string PENDIENTE = 'S';`). PSR-4: the class name is
   the file name, the namespace is the path under `modules/` (or `app/`).
2. **Dependencies come in through the constructor**: a connection, another
   service. Never call `Database::mysqli()`, read `$_SESSION`/`$_POST`, use
   `header()`, `echo` or `die()` inside `modules/`. The controller or page does
   that and passes values in (`$userName`, `$vigencia`, a `WriteGuard`).
3. **Spanish domain, English roles** ([naming](naming-and-language.md)). Table
   and column names appear in SQL and in `fromRow()` only. Spanish text is for what
   staff read: error messages, PDF/Excel labels, voucher line descriptions.
4. **SQL**: prepared statements always.
   - Today: `App\Query` (`select`, `execute`) over `App\Database::mysqli()`, or
     `prepare()` + `bind_param`.
   - Planned for new modules: `illuminate/database`'s query builder over PDO,
     built from `App\Database::configFor()` (not installed yet, see
     [Framework components](architecture.md#framework-components)). Until it is,
     use `App\Query`.
   - Never mix a mysqli transaction and a PDO one in one write.
   - Cast numeric columns in SQL or in `fromRow()`; never compare mysqli strings
     loosely. One query per method with a name that says what it returns.
     Production runs without strict mode and legacy data is untidy: normalize at
     the boundary, then work with clean types.
5. **Money and dates**: amounts as `float` rounded the way legacy did
   (`App\LegacyRound`; `App\LegacyNumber` reads form values as PHP 7.4 did);
   dates as `Y-m-d` strings or `DateTimeImmutable` validated in the filters object.
   Time zone `America/Bogota` for anything printed.
6. **Errors**: throw the feature's `Invalid…` exception for anything the user can
   fix; let `RuntimeException`/driver errors bubble for the rest. Do not catch
   `Throwable` to hide a failure; to roll back, rethrow.
7. **Writes**: one transaction per operation; if the caller already opened one on
   the same connection, join it. `comprobante_cab`/`comprobante_det` only through
   `Modules\Contabilidad\Comprobante\ComprobanteStore` (see [es/comprobantes.md](es/contabilidad/comprobantes.md)).
8. **Documentation in the class docblock** says what legacy page it reproduces and
   lists the legacy quirks it keeps on purpose, each with a test. PHPDoc on public
   methods with array shapes (`list<ReporteRow>`, `array{total: int}`); `@throws`
   for the domain exceptions.
8b. **Audit with detail**: every action that saves or changes something for a
   user writes its audit entry with `auditoria.detalle` filled through
   `App\Audit\AuditDetail`: a create shows what was saved (fields and lines);
   an edit only what changed, as "before → after", and the lines added or
   removed, via `AuditDetail::changes()` over an `App\Audit\AuditSnapshot` taken
   before and one after the write, inside the same transaction; an annulment its
   state change. See `Modules\Presupuesto\Cdp\AuditoriaCdpDetalle` for a record
   with several movements. A test reads the detail back.
9. **No new top-level helpers**: no new global functions, no static state, no
   `Helpers/` class. A function several features need becomes a small class in the
   namespace it belongs to.
10. **Reuse before writing**: `App\Pdf\Issuer`, `ListingPdf`, `ListingSpreadsheet`,
    `App\Storage\Branding`, `Modules\Contabilidad\LegacyNames`, `App\Pagination`,
    `App\Html`, `App\Request`. `ls app/` and grep first. A third party's name
    always comes from `Modules\Tesoreria\Tercero\TerceroRecord` (`name()` in PHP,
    `nameSql()` in SQL); never concatenate `nombre1`…`razonsocial` yourself. The
    rule is in [es/tesoreria/terceros.md](es/tesoreria/terceros.md#nombre-de-un-tercero).
11. **Staff users come from `App\Identity\Identity::users()`**, never from a
    query on `usuarios` (the guard test fails if a file gains one; see the
    [inventory](user-table-inventory.md)). For a "Hecho por" line use
    `byDocument($document)?->displayName ?? ''`; for many rows,
    `manyByDocuments()` once, not a subquery per row; to keep only employees with
    an active user, `App\Identity\ActiveUsers`. Behaviour this fixes on purpose:
    - When several users share one document, the active one with the lowest id
      wins (old queries took the first row, often an inactive user).
    - Documents compare as text: `052001` no longer matches `52001`.
    - Names are shown as stored, not trimmed or reformatted; a document with no
      user gives `''` (or the document itself where a list showed it before).

## A class, end to end (illustrative)

```php
<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar;

use App\Query;
use mysqli;

/**
 * The Reporte de recaudos por clasificar (teso-reporteidentificados.php):
 * newest number first, as the legacy report listed them.
 */
final readonly class ReporteRepository
{
    public function __construct(private mysqli $connection)
    {
    }

    /**
     * @return list<ReporteRow>
     */
    public function rows(ReporteFilters $filters): array
    {
        $conditions = ["tipo_mov = '201'"];
        $parameters = [];
        // …conditions built from the filters, values always bound…

        $recaudos = Query::select(
            $this->connection,
            'SELECT … FROM tesosinidentificar WHERE '.implode(' AND ', $conditions).' ORDER BY id_recaudo DESC',
            $parameters,
        );

        // The one place that sees the legacy columns: map them to the row at once.
        return array_map(ReporteRow::fromRow(...), $recaudos);
    }
}
```

The controller (`App\Http\Controllers\Tesoreria\ReporteRecaudosPorClasificarController`)
reads `$_POST` into the filters, calls `rows()`, maps with `toArray()` and answers
JSON. Nothing else is in the controller.

## `api/` and `ams/`

`api/*.php` scripts are thin and follow the same rules (see
[architecture.md](architecture.md)); logic goes in `modules/`. `ams/` holds the AMS
client and hosting only; do not put domain logic there.

## Before you push

- `./sail composer lint` (formats only the autoloaded folders) and a syntax check of
  any legacy page you touched.
- Tests written and passing ([testing.md](testing.md)).
- Docblock names the legacy page and its kept quirks.
- Nothing in `modules/` reads a superglobal or emits output.
