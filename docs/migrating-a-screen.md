# Migrating a legacy screen to the new interface

The procedure we follow to replace a legacy page (`teso-*.php`, `cont-*.php`…)
with a new-interface screen. The Spanish version is
[es/migrar-una-pantalla.md](es/migrar-una-pantalla.md). It is how the
unclassified collections, the accounting comparisons and the official books were
moved; their commits (`feat(<module>): move … to the new interface`) are the
examples to read.

> **Status.** The target layout is partly wired: `modules/` and the router are
> in, `App\<Modulo>` has not moved yet ([Adoption status](architecture.md#adoption-status)). The screens named above
> were built in the previous layout (`App\<Modulo>` + a thin controller, then in `Controladores/`);
> they are examples of the *method*, and they will be moved to the standard. Do not
> copy their folder layout.

The principle: **same results, better structure, one pull request per screen
family**. Accountants must see the same rows, order, totals and vouchers
after the move; what changes is who owns the code and how it is tested.

## 1. Understand the legacy page

- Read the page and its includes and AJAX files. List: the tables it reads and
  writes, its filters, its permission (menu option), its outputs (screen, PDF,
  Excel), and who links to it (`grep -rn "page-name.php"`, menu entries).
- Note every oddity: ordering without `ORDER BY`, a semaphore that lies,
  hidden-field exports, branches that are unreachable. Decide for each: **keep**
  (default), **fix** (deliberate, written down) or **drop** (unreachable).
- Check `docs/es/` for an existing guide of the area and read
  [es/comprobantes.md](es/comprobantes.md) if it writes vouchers.

## 2. Write the domain code in `modules/`

Follow [new-code-guide.md](new-code-guide.md) and [naming-and-language.md](naming-and-language.md): filters, rows, reader/recorder,
PDF and Excel builders, an `Invalid…` exception. Reproduce the legacy queries
and rules including the quirks you decided to keep. Write each quirk down in the
class docblock.

Voucher writes go through `ComprobanteStore`; if the legacy screen wrote vouchers
differently (no period lock, unbalanced), the rule is *correct on write*, and
the difference goes in the guide.

## 3. Test

Tests mirroring the namespace (`tests/Unit/Modules/<Modulo>/<Funcionalidad>/`) ([testing.md](testing.md)): value
objects and calculations without a database; readers and recorders against a
throwaway database with production-shaped columns. Each kept quirk and each
deliberate difference has a test named after it.

## 4. Prove parity

Before the controller exists, compare old and new on real data:

- Run the legacy query and the new class on **tenant copies** (the commit that
  moved the unclassified collections report compared 600 filter combinations on
  five copies) and diff rows, order and totals.
- For writers, rebuild the stored documents (e.g. the voucher of every stored
  collection) with the new code and compare lines. Differences must be
  explained: later edits by the legacy screen, missing parametrization, etc.
- Put the result in the commit body, in plain numbers.

## 5. Build the shell

Only registration and presentation; the logic is already in `modules/`.

- **Controller**: `app/Http/Controllers/<Modulo>/<Pantalla>Controller.php`
  (`App\Http\Controllers\<Modulo>\…`), Laravel-style: session check and
  `$this->middleware('menu:<menu option>')` in the constructor,
  `requirePermission()` on every method (`checkPermiso('r', '<menu option>')`; the
  JSON variant answers `{status: false, msg}`), dependencies injected,
  `$this->validate()` on input, `Modules\` class → respond. No SQL. Do **not**
  create a `Modelos/` file: it is legacy.
- **Route**: `routes/<modulo>.php`, kebab-case URL that mirrors the menu path, one
  route per page **and per endpoint Vue posts to**
  (`Route::get('<url>', [XController::class, 'index'])`, `Route::post('<url>/ver/{consecutivo}', …)`;
  values are named parameters the action receives by name).
- **View**: `Vistas/<Modulo>/…` (transitional): `headerAdmin($data)` …
  `footerAdmin($data)`, Vue directives, Spanish labels. Empty and loading states are
  mandatory. Render with `getView(..., manual: true)`.
- **Vue**: `assets/js/<Modulo>/…` (transitional): post to the route, show errors with
  `Swal`, keep the filters of the last search for the Excel.

PDF and Excel: the controller sets headers and writes `php://output`; the builder in
`modules/` only returns the object.

`./sail php artisan make:feature` and `make:controller` generate the classes of steps 2
and 5 ([ADR 0001](adr/0001-module-structure.md)); `make:controller --route=<url>`
also registers the route in `routes/<modulo>.php`.

## 6. Wire the menu and retire the legacy page

1. Point the menu entry at the new route in
   `Librerias/services/Navegacion/Utiles/Variables.php` (and any legacy page that
   links to the old one, e.g. the `teso-informes*.php` index). Keep the same
   permission key so roles keep working. Retire an obsolete entry with
   `estado => 0`; the sync never deletes rows.
2. Mark every replaced page with a `RETIRED` docblock **at the top**, saying
   where the screen lives now, and forward old links and bookmarks:

   ```php
   <?php
   /**
    * RETIRED: the report of unclassified collections now lives at
    * tesoreria/informes/recaudos-por-clasificar
    * (App\Http\Controllers\Tesoreria\ReporteRecaudosPorClasificarController,
    * Modules\Tesoreria\RecaudoPorClasificar\ReporteRepository). This page only
    * forwards old links there; the code below is kept only as a record.
    */
   header('Location: tesoreria/informes/recaudos-por-clasificar');
   exit;
   ?>
   <?php
   // …old code, untouched…
   ```

   Keep query parameters other pages pass (`?idrecaudo=`). Backends nothing
   posts to any more (Excel, PDF, AJAX) answer `http_response_code(410); exit;`.
3. Do not delete the old code and do not edit it beyond the header: it stays
   as the record of what the legacy screen did.

## 7. Document

Add `docs/es/<screen>.md` in Spanish, in the same pull request. Use
[es/reporte-recaudos-por-clasificar.md](es/reporte-recaudos-por-clasificar.md) as the
template. It contains:

1. What it does (filters, columns, outputs, permission).
2. The rules, as a table where useful.
3. Where the code lives (domain, controller, route, view, Vue, tests).
4. Endpoints (method, input, output).
5. Old links (what the retired pages do).
6. How parity was verified and the quirks kept on purpose, each with its test.
7. Differences from the legacy screen, if any, with the reason.

Cross-link the related guides, and update the guides of neighboring screens if
a link changed.

## 8. Commit and review

- Atomic Conventional Commits in English: the domain code with its tests, then
  the shell and menu, then the retirement and the guide, or one commit per
  screen when small: `feat(treasury): move the unclassified collections report to the new interface`.
- The body says what moved, what stayed identical, how parity was verified and
  what differs on purpose.
- The pull request lists what was verified in the browser. Controllers, views
  and Vue are not covered by the PHPUnit suite; do not say they were tested.

## Checklist

- [ ] Legacy oddities listed; each kept / fixed / dropped
- [ ] Logic only in `modules/`; nothing in `modules/` reads superglobals or sends output
- [ ] Prepared statements; HTML escaped; permission on every controller method
- [ ] Voucher writes through `ComprobanteStore`
- [ ] Tests per class and per kept quirk; suite green
- [ ] Parity checked on tenant copies and written in the commit
- [ ] Menu points to the new route; old pages `RETIRED`, forwarding or 410
- [ ] `docs/es/<screen>.md` added; related guides linked
- [ ] Pint run on the autoloaded folders only (`composer lint`); conventional commit, English, no AI trailer
