# PHP 8.5 upgrade inventory

What is left to do on `chore/upgrade-php-8.5` before financiero can run in
production on PHP 8.5. Numbers come from Rector 2.7 (`rector.php`), PHPStan 2
level 0 and a token-based scan (strings and comments excluded) of the 5,000
tracked `*.php`/`*.inc` files, taken on 2026-10-24 after the commits listed in
[Done](#done).

**Live vs. likely dead.** 1,118 files call `conectar_bd()` (defined nowhere,
1,094 files) or the `mysql_*` API removed in PHP 7.0 (1,014 files). Those calls
already end in a fatal error on today's PHP 7.4, so these pages are dead or
never reach those lines. The tables below split each problem into *live* files
(the ones that need fixing) and files in that dead generation (better deleted
than fixed, see [Already broken on PHP 7.4](#already-broken-on-php-74)).

## Done

| Commit | Change |
|---|---|
| `chore: remove five legacy pages…` | Deleted 5 files that have not parsed since 2019. |
| `build(docker): …PHP 8.5` | `php:8.5-apache` / `php:8.5-cli-alpine`, Xdebug 3.5.3. Both images build. |
| `build(composer): …` | PHP `^8.5`; PHPExcel → PhpSpreadsheet ^5.10, cossou/jasperphp → geekcom/phpjasper ^3.4; illuminate/database ^13, phpdotenv ^5, Carbon ^3, Guzzle ^8, barcode ^3. `ams/Helpers.php` ported to phpdotenv 5. |
| `build(rector): …` | `rector.php` for PHP 8.5 (parallel, first-party allowlist, 3 unsafe rules skipped). |
| `style: …` | 17 style-only Rector rules, 2,041 files (listed in `.git-blame-ignore-revs`). |
| `fix(ams): …` | `AMS\Client` reads error responses from Guzzle 8's `ResponseException`. |

## Blockers

These break at runtime on PHP 8.5 and must be fixed before deploying.

### 1. PHPExcel → PhpSpreadsheet (265 live files)

`phpoffice/phpexcel` is no longer installed (it cannot install on PHP 8 and
would not run there either), so every page that uses it fails with
`Class "PHPExcel" not found`.

| | Live | Dead gen. |
|---|---:|---:|
| Files using `PHPExcel*` classes (6,488 references) | 265 | 62 |
| …of which also `require` `PHPExcel/Classes/PHPExcel.php` by path | 8 | |
| Files using `*ByColumnAndRow()` (removed in PhpSpreadsheet 2) | 46 (476 calls) | |

Mapping for the common calls:

| PHPExcel | PhpSpreadsheet 5 |
|---|---|
| `new PHPExcel()` | `new \PhpOffice\PhpSpreadsheet\Spreadsheet()` |
| `PHPExcel_IOFactory::createWriter($x, 'Excel2007')` / `'Excel5'` | `IOFactory::createWriter($x, 'Xlsx')` / `'Xls'` |
| `PHPExcel_Style_*`, `PHPExcel_Cell_DataType`, … | `\PhpOffice\PhpSpreadsheet\Style\*`, `Cell\DataType`, … |
| `setCellValueByColumnAndRow($col, $row, $v)` (column 0-based) | `setCellValue([$col + 1, $row], $v)` (column 1-based) |
| `getStyleByColumnAndRow()`, `getCellByColumnAndRow()` | `getStyle([$c, $r])`, `getCell([$c, $r])` |
| `PHPExcel_Cell::stringFromColumnIndex($i)` (0-based) | `Coordinate::stringFromColumnIndex($i + 1)` |

The 11 files already on PhpSpreadsheet/PHPWord pass PHPStan level 0 against
PhpSpreadsheet 5 and PHPWord 1.4.

There is no maintained automated migration: `rector/rector-phpoffice`
(`PHPOfficeSetList::PHPEXCEL_TO_PHPSPREADSHEET`, commented out in
upstream/php82's config) was abandoned in 2022 and does not support Rector 2.
Options: port its rules into a local Rector rule set, or migrate by hand,
module by module. Watch the 0-based → 1-based column index change; it is the
easiest to get wrong.

### 2. Bare-word array keys (96 live files, 948 occurrences)

`$_POST[codpag]` relied on PHP < 8 treating an undefined constant as the string
`'codpag'`. PHP 8 throws `Error: Undefined constant`. Fix: quote the key,
`$_POST['codpag']` (inside double-quoted strings, `"$a[key]"` is valid and
must be left alone).

| | Live | Dead gen. |
|---|---:|---:|
| Files | 96 | 849 |
| Occurrences | 948 | ~42,100 |

Worst live files: `inve-ajusteentrada.php` (133), `ccp-cdpnomina.php` (123),
`lotespdf.php` (79), `serv-conceCrearPrescripcion.php` (79),
`serv-pdffactura.php` (65), `hum-liquidarnominaexcel-anterior.php` (39).

Do **not** use Rector's `SensitiveConstantNameRector` for this (it is skipped
in `rector.php`): it rewrites `$_GET[codpag]` to `$_GET[\CODPAG]`, which is
still an undefined constant. A small custom Rector rule that turns
`ArrayDimFetch` with an undefined `ConstFetch` key into a `String_` key would
fix all of them in one reviewable pass.

### 3. mysqli throws exceptions by default (1,685 live files)

Since PHP 8.1 the default `mysqli_report()` mode is
`MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT`: a failing query throws
`mysqli_sql_exception` instead of returning `false`. Legacy code is written
around `false` (`if (!$res)`, `or die(...)`, or no check at all), so any query
that used to fail quietly becomes an uncaught exception. 18,666
`mysqli_query()` calls in 1,739 files (1,685 live).

Only the 8 `api/*.php` endpoints set the mode explicitly (they want strict).
Suggested transition: call `mysqli_report(MYSQLI_REPORT_OFF)` in the shared
connection helpers in `comun.inc` (`conectar_v7()`, `db_v8()`,
`conectar_Multi()`) to keep PHP 7.4 behavior, then opt modules into strict
mode as they get proper error handling. Note `conectar_v7()`'s
`if (!$conexion) die(...)` also stops working under strict mode, because
`mysqli_connect()` throws first.

### 4. Remaining Rector rules (484 files)

`vendor/bin/rector process --dry-run` with `rector.php` still reports these
behavior-changing rules. Apply them in their own commit after reviewing the
risky ones:

| Rule | Files | Notes |
|---|---:|---|
| `EregToPregMatchRector` | 164 | `ereg*()` was removed in PHP 7.0; 257 of the 272 `ereg` files are dead generation. Check the generated regex delimiters/escaping. |
| `Utf8DecodeEncodeToMbConvertEncodingRector` | 154 | `utf8_encode/decode` deprecated in 8.2. Equivalent conversion. |
| `StrStartsWithRector` / `StrContainsRector` / `StrEndsWithRector` | 69 / 28 / 7 | Differs only for an empty needle (`str_contains($h, '')` is `true`, `strpos` was `false`). |
| `ArrayFirstLastRector` | 64 | `reset()`/`end()` → `array_first()`/`array_last()` (8.5). Unsafe where code relies on the moved internal pointer (`current()`, `next()`, `each()` afterwards). |
| `RoundingModeEnumRector` | 26 | `PHP_ROUND_*` → `RoundingMode::*` (8.4). Equivalent. |
| `RandomFunctionRector` | 25 | `rand()` → `random_int()`, `mt_*` renames. Only cache-busting/IDs seen. |
| `AddEscapeArgumentRector` | 16 | Explicit `escape` for `fgetcsv`/`fputcsv` (8.4 deprecation). Equivalent. |
| `FunctionFirstClassCallableRector` | 15 | `'fn'` string callables → `fn(...)`. Breaks code that inspects the callable as a string. |
| `ReturnNeverTypeRector` | 11 | Adds `: never`. Throws if the function can actually return. |
| 16 smaller rules | 1–7 each | `BinaryOpBetweenNumberAndString`, `OptionalParametersAfterRequired`, `Php4Constructor`, … |

Three rules are permanently skipped in `rector.php` because they break this
codebase (see the comments there): `SensitiveConstantNameRector`,
`RemoveExtraParametersRector`, `ChangeSwitchToMatchRector`.

### 5. Loaders pointing at paths that no longer exist

- `Librerias/vendor/autoload.php` (removed by the Composer consolidation):
  `teso-exogena1476.php`, `teso-exogena1476excel.php`,
  `tesoreria/historico_predial/buscar/teso-historicoBuscar.php`,
  `tesoreria/reconocimiento_predial/buscar/teso-reconocimientoPredial.php`.
  Replace with the root `vendor/autoload.php`.
- `PHPExcel/Classes/PHPExcel.php`: the 8 files in blocker 1.

## Unused dependencies

These are in `composer.json` (bumped to their latest majors) but nothing live
calls them. Recommend removing them rather than maintaining them:

| Package | Usage found |
|---|---|
| `illuminate/database` ^13 | Only `conexion.php` and `archivosfacsp/conexion.php` (Eloquent Capsule setup, required by nothing, **with hardcoded DB host/user/password committed**), four `use Illuminate\Support\Arr;` imports that are never called, and commented-out Eloquent code in `Models/`. |
| `geekcom/phpjasper` ^3.4 | None (its predecessor cossou/jasperphp had none either). |
| `nesbot/carbon` ^3.15 | None directly (pulled in by illuminate/database). |
| `picqer/php-barcode-generator` ^3.3 | None. |

Also unused: `archivosfacsp/composer.phar` (a committed Composer binary).

## Already broken on PHP 7.4

Not regressions of this upgrade, but they inflate every count above and
should be pruned rather than migrated:

- **1,118 likely-dead pages** calling the undefined `conectar_bd()` and/or
  `mysql_*`. Menus are stored in the database, so cross-check each page
  against the menu/options tables before bulk-deleting.
- `split()`/`spliti()` (removed in 7.0): 29 files, 28 dead generation.
- 11 tracked copies of other pages (`principal - copia.php`,
  `adm-alertascopia.php`, …).
- Links left dangling by the deleted unparseable pages:
  `teso-planosbusca.php` → `teso-planosmasivo.php`;
  `teso-estadocuenta-masivo.php`, `teso-reportecobropredial_masivo.php`,
  `teso-reportexpredio.php` → `xlscobropredial_masivo.php`.

## Runtime-only changes to test

Static tools cannot find these; they need the app exercised on PHP 8.5:

- String/number comparison: `0 == 'abc'` is now `false`; `'1e3' == '1000'`
  still `true`. Affects `switch`/`==` on mysqli string results.
- Arithmetic/bitwise on non-numeric strings or arrays throws `TypeError`.
- `count()`, `implode()`, etc. on `null`/scalars throw `TypeError`
  (Omar's `fix(tesoreria)` commits cover part of tesorería).
- Passing `null` to non-nullable internal parameters (`strlen(null)`,
  `str_replace(..., null)`) is deprecated since 8.1.
- Dynamic properties on plain classes are deprecated since 8.2.
- `strftime()`/`gmstrftime()` deprecated since 8.1: 31 files, 6 live (mostly
  `hum-liquidarnomina*`). Replace with `IntlDateFormatter` or `date()`.
- Undefined variables/array keys are now warnings, not notices.

## Configuration

- `docker/deploy/php.ini` (production) has `display_errors=On` and hides
  `E_WARNING`. On PHP 8 most legacy mistakes are warnings, so the deploy image
  will hide them from logs while still risking error output to users. Suggest
  `display_errors=Off` and logging `E_ALL & ~E_DEPRECATED`.
- The deploy workflow now publishes `ghcr.io/ideal10/financiero:main`; staging
  must pull that tag instead of `feat-ams-api`.
- The dev image installs Node.js 20 (end of life since 2026-04-30); move
  `setup_20.x` to a current LTS.
- financiero has no automated tests. Before deploying, smoke-test at least
  login, one page per module, the Excel/PDF exports and the `api/*.php`
  endpoints AMS calls.

## Re-running the numbers

```sh
vendor/bin/rector process --dry-run                 # remaining Rector changes
vendor/bin/rector process --dry-run --output-format=json | jq .totals
git grep -lE '\bPHPExcel(_[A-Za-z_]+)?\b' -- '*.php' | wc -l
git grep -lE '\bconectar_bd\s*\(' -- '*.php' '*.inc' | wc -l
```
