# PHP 8.5 upgrade inventory

What is left to do on `chore/upgrade-php-8.5` before financiero can run in
production on PHP 8.5. Numbers (except where a section is marked done) come from Rector 2.7 (`rector.php`), PHPStan 2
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
| `build(composer): remove unused…` | Dropped `illuminate/database`, `geekcom/phpjasper`, `nesbot/carbon`, `picqer/php-barcode-generator`, the two `conexion.php` Eloquent bootstraps (hardcoded DB credentials) and the orphan `inve-gestioninventarioentrada1.php` that required one. |
| `fix(comun): keep PHP 7.4 mysqli error reporting…` | `mysqli_report(MYSQLI_REPORT_OFF)` in `comun.inc` (blocker 3). |
| `build(rector): add a rule that quotes…`, `fix: quote bare-word array keys…` | Blocker 2. |
| `refactor: …`, `fix: replace removed ereg()…`, `build(rector): skip…` | Blocker 4. |
| `refactor: drop the array_any()/array_every() fallbacks` | Calls use the PHP 8.4 built-ins `array_any()`/`array_all()`; `ForeachToArrayAnyRector` runs on every file again. |
| `fix(planeacion): make plan-indicadores.php compile…` | The page had never compiled (`$rv[]` read at line 153); it now reads `tipo` and uses `conectar_v7()`/`mysqli_*`. |
| `fix(tesoreria): drop the require of the removed Librerias/vendor/autoload.php` | 4 pages (blocker 5); each already loads the root `vendor/autoload.php`. |
| `fix(docker): log PHP warnings in production…` | Deploy `php.ini`: `display_errors=Off`, logs `E_ALL & ~E_DEPRECATED`. |
| `build(docker): install Node.js 24 LTS…` | Dev image off the end-of-life Node.js 20. |
| `chore: remove the committed archivosfacsp/composer.phar` | 1.9 MB Composer binary. |
| `fix: replace the deprecated strftime()…` | The live files now use `mesletras()`/`date()`, which also fixes English month names in Spanish text. |
| `build(docker): install the intl extension…` | `NumberFormatter` in `Librerias/core/Helpers.php` works in both images. |
| `chore: remove the unused teso-ams-pdf_factura_masivas.php` | Unreferenced dead page. |
| `build(rector): add PHPExcel to PhpSpreadsheet migration rules…`, `refactor(<module>): migrate the Excel exports…` | Blocker 1: the 265 live PHPExcel files, one commit per module (see [PHPSPREADSHEET-MIGRATION.md](PHPSPREADSHEET-MIGRATION.md)). |
| `feat(app): add App\Database…`, `refactor(db): route the legacy connection helpers…`, `chore(docker): stop generating zxy.inc.php…` | One connection point (`app/Database.php`): `DB_*` from `.env` or the environment, else `zxy.inc.php`. `conectar_v7()` now uses the configured host instead of `p:localhost`, which needed a local MySQL socket and broke the Docker deploy. PHPUnit 13 added (`composer test`). |
| `fix: treat an empty $_SERVER['HTTPS']…`, `build(docker): serve with FrankenPHP…` | Both images run FrankenPHP 1.13 (Caddy, PHP 8.5 ZTS) as `www-data` instead of Apache+mod_php. `docker/Caddyfile` mirrors `.htaccess`, which stays for Apache servers. It also returns 404 for dotfiles, `*.inc` and `logs/`. Both servers stay supported: `App\Env` gives one env precedence (process env, then `.env`), `get_client_ip()` reads `$_SERVER`, and the images define an `es_ES` (UTF-8) locale for the `setlocale()` pages. `.dockerignore` keeps secrets and host `vendor/` out of local builds; `phpinfo.php` is gone. |
| `chore: remove the unused javaScript/funciones.js` | Its only function, `cambiarEntradaAlmacen()`, was called only by the removed `inve-gestioninventarioentrada1.php`; dropped the `<script>` tag from the 5 pages that still loaded it. |

## Blockers

These break at runtime on PHP 8.5 and must be fixed before deploying.

### 1. PHPExcel → PhpSpreadsheet: done

`phpoffice/phpexcel` cannot install or run on PHP 8. The 265 live files that
used it now use PhpSpreadsheet 5, migrated module by module with the local
Rector rules in `app/Console/Rector/PhpSpreadsheet/` (`rector/rector-phpoffice`,
the upstream set, was abandoned in 2022 and does not run on Rector 2). The
checklist, the rules and the per-module review notes are in
[PHPSPREADSHEET-MIGRATION.md](PHPSPREADSHEET-MIGRATION.md).

Every migrated file lints on PHP 8.5, PHPStan level 2 reports no
PhpSpreadsheet errors in them, and both Rector configs report nothing left.
What static checks cannot see, and the smoke test should, is the exported
workbooks themselves: column positions (PHPExcel counted from 0,
PhpSpreadsheet from 1), borders and fills (renamed style keys), and numeric
cells (explicitly cast to `float`, as PHPExcel did).

The 62 dead-generation files that also use PHPExcel were not migrated.

### 2. Bare-word array keys: done

`$_POST[codpag]` relied on PHP < 8 treating an undefined constant as the string
`'codpag'`; PHP 8 throws `Error: Undefined constant`. The custom rule
`app/Console/Rector/QuoteBareWordArrayKeyRector.php` (registered in `rector.php`)
quoted 40,245 lines in 949 files (96 live) in `fix: quote bare-word array
keys for PHP 8`, and the token scan finds none left. The rule keeps real
constants: PHP's own, those a file declares itself, and the shared-include
names listed in `rector.php`; add a name there if a new shared include
defines one.

Rector's `SensitiveConstantNameRector` stays skipped: it rewrites
`$_GET[codpag]` to `$_GET[\CODPAG]`, which is still undefined.

### 3. mysqli throws exceptions by default (1,685 live files)

Since PHP 8.1 the default `mysqli_report()` mode is
`MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT`: a failing query throws
`mysqli_sql_exception` instead of returning `false`. Legacy code is written
around `false` (`if (!$res)`, `or die(...)`, or no check at all), so any query
that used to fail quietly becomes an uncaught exception. 18,666
`mysqli_query()` calls in 1,739 files (1,685 live).

**Done (transition):** `comun.inc` calls `mysqli_report(MYSQLI_REPORT_OFF)`
at include time, restoring PHP 7.4 behavior for every page that includes it
(`conectar_v7()` and `conectar_Multi()` die on a failed connection in either
mode, since `App\Database::mysqli()` throws). It is deliberately not inside the
connection helpers: the 8 `api/*.php` endpoints switch to strict mode *after* including
`comun.inc` and *before* calling `conectar_v7()`, and a call inside the helper
would silently undo that. Pages that do not include `comun.inc` still get the
strict default. Next step: opt modules into strict mode as they get proper
error handling.

### 4. Remaining Rector rules: done

`vendor/bin/rector process --dry-run` reports nothing left. Applied in four
reviewed passes, one commit each:

| Commit | Rules | Files |
|---|---|---:|
| `refactor: replace PHP 8.x deprecated calls…` | `utf8_*` → `mb_convert_encoding`, `RoundingMode`, `fgetcsv`/`fputcsv` escape, `ord()`, `imagedestroy()`, `Pdo\Mysql`, optional-before-required params, `AssignArrayToString`, … | 293 |
| `refactor: use str_starts_with/…` | `StrStartsWith` / `StrContains` / `StrEndsWith` | 124 |
| `fix: replace removed ereg()/split()…` | `EregToPregMatch` (only literal date regexes and `/`/`-` splits) | 280 |
| `refactor: apply the remaining PHP 8.x Rector rules` | `BinaryOpBetweenNumberAndString`, `array_first()`, `random_int()`, first-class callables, `<=>`, `array_all/any()`, promotion/readonly | 120 |

Skipped permanently in `rector.php` (see the comments there):
`SensitiveConstantNameRector`, `RemoveExtraParametersRector`,
`ChangeSwitchToMatchRector` and `ReturnNeverTypeRector`.

### 5. Loaders pointing at paths that no longer exist: done

- `Librerias/vendor/autoload.php`: done.
- `PHPExcel/Classes/PHPExcel.php`: removed from the 4 live pages that still
  required it (one loaded nothing else and now loads `vendor/autoload.php`);
  the rest are in the dead generation.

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
- `strftime()`/`gmstrftime()` deprecated since 8.1: the live files are done;
  the rest are in the dead generation.
- Undefined variables/array keys are now warnings, not notices.

## Configuration

- The deploy workflow now publishes `ghcr.io/ideal10/financiero:main`; staging
  must pull that tag instead of `feat-ams-api`.
- Set `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD`
  (all or none) in `.env` or the environment. Servers without them keep
  using their `zxy.inc.php` files.
- The only automated tests cover `App\Database`. Before deploying, smoke-test at least
  login, one page per module, the Excel/PDF exports (open the generated
  workbooks: see blocker 1) and the `api/*.php` endpoints AMS calls.

## Re-running the numbers

```sh
vendor/bin/rector process --dry-run                 # remaining Rector changes
vendor/bin/rector process --dry-run --output-format=json | jq .totals
git grep -lE '\bPHPExcel(_[A-Za-z_]+)?\b' -- '*.php' | wc -l
git grep -lE '\bconectar_bd\s*\(' -- '*.php' '*.inc' | wc -l
```
