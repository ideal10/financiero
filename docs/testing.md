# Testing

How new code is tested. The Spanish version is [es/pruebas.md](es/pruebas.md).

## What is tested

Every change to autoloaded code (`modules/`, `app/`, `api/` helpers, `ams/`) gets a
PHPUnit test in `tests/Unit`, mirroring the namespace with the root prefix turned
into a folder only for `Modules`:
`App\Storage\Disk` → `tests/Unit/Storage/DiskTest.php`,
`Modules\Tesoreria\RecaudoPorClasificar\ReporteRepository` →
`tests/Unit/Modules/Tesoreria/RecaudoPorClasificar/ReporteRepositoryTest.php`
(namespace `Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar`). Existing tests of
`App\<Modulo>` code stay where they are until the feature moves; they move with it.
Open: whether the `Modules` segment stays in the test path.

Not covered by the suite: controllers, views, Vue and legacy pages. Check them
in the browser and say in the pull request what you clicked through. JavaScript
that only calculates, without a page, can be tested with Node's own runner, in
`tests/js/<file>.test.mjs` (`fechas.test.mjs` tests the date picker's dates).

## Two kinds of test

1. **Plain tests, no database.** Filters, value objects, calculations,
   spreadsheet and PDF layout. Most of the suite. Keep domain logic in classes
   that can be tested like this.
2. **Database tests.** Readers, recorders, anything with SQL. Use the
   `Tests\Unit\ThrowawayDatabase` trait: it creates a uniquely named database on
   the server given by `PROPERTY_TAX_TEST_DB_HOST`, `_PORT`, `_USER` and
   `_PASSWORD`, drops it after each test, and **skips the test** when the
   variables are not set, so the suite passes on machines without a database.
   CI has none and skips them: run them locally.

Feature test traits build the tables (`CollectionTables` builds the unclassified
collection tables) with the **columns of the production tables**, set
`sql_mode=''` as production runs without strict mode, and seed the minimum data
every test starts from. Put shared table builders in `ThrowawayDatabase` or a
trait next to the feature's tests; do not copy `CREATE TABLE` statements between
test classes.

## Conventions

- `final class …Test extends TestCase`, `declare(strict_types=1);`, namespace
  `Tests\Unit\Modules\<Modulo>\<Funcionalidad>` (or `Tests\Unit\<Module>\<Feature>` for tests of existing `App\` code).
- Method names are `test_<behavior_in_snake_case>`, a sentence that reads as a
  rule: `test_a_start_date_alone_lists_from_that_day_on`.
- One behavior per test; assert whole results (`assertSame([...], $row->toArray())`).
- **Every kept legacy quirk has a test** whose name says it is a quirk, and a
  comment of what the legacy page did. The test is what makes fixing it a
  deliberate decision.
- Test failure paths too: refused writes, closed periods, empty input, invalid
  dates, repeated numbers.
- No network, no `.env`: `tests/bootstrap.php` marks the environment loaded, so
  tests set the variables they need.
- Architecture tests are welcome where a rule must not regress (e.g.
  `ComprobanteStoreIsTheOnlyWriterTest` fails if anything else writes
  `comprobante_*`).

## Generated cases

The money rules of the AMS bridge are also checked on thousands of generated
documents (`Tests\Unit\Modules\Tesoreria\PuenteAms\GeneratesCases`). The seed is
fixed. A failure prints the document and its seed, which runs that case alone:

```
docker compose --profile financiero exec -e GENERATED_CASES=1 -e GENERATED_CASES_SEED=20261245 financiero vendor/bin/phpunit --filter GeneratedReceiptsTest
```

`GENERATED_CASES=50000` runs more of them.

## Running

```
./sail vendor/bin/phpunit tests/Unit/Modules/Tesoreria/RecaudoPorClasificar/IdentificacionReportTest.php
./sail vendor/bin/phpunit --filter test_the_status_filter
./sail composer test            # whole suite, one process per core (paratest)
node --test tests/js/*.test.mjs # the JavaScript tests, on the host
```

Serially, the whole suite needs more than PHP's default 128M:
`./sail php -d memory_limit=-1 vendor/bin/phpunit`. Run the file or filter for
what you changed while developing and the whole suite before opening the pull
request: CI only runs it (`.github/workflows/tests.yml`) for release tags, before
the production deploy.

## Code style and syntax

`./sail composer lint` formats the autoloaded folders (`app api ams modules tests`) with Pint (`psr12` preset);
`./sail composer lint:check` only reports. Never run Pint over the whole repo:
that would reformat legacy screens. For a legacy page you touched, run
`./sail php -l <file>`.
