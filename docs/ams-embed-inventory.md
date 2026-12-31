# AMS embed inventory (historical)

> This is the state before AMS modules were hosted one page per module. The
> 14 Tesorería wrappers listed here were removed; see `ams-modules.md` for the
> current design. Only the Gestión humana page still uses `Embed::create()`.

Every financiero page that embeds an AMS (Office subapp) page in an iframe, the
menu entries and links that reach them, and the iframe-to-parent protocol
they use today. Written as the starting point for replacing the per-page
embeds with one link per AMS module.

Scope: `Embed::create()` and everything derived from it (`Embed::get()`,
`Embed::iframe()`, the `#laravel-iframe` markup and the `postMessage`
handler). Searched in `financiero` and in AMS (`resources/js`, `app`). The
AMS side below is read from `main`, which still names the subapp `private`;
the `office` rename exists on the `feature/*` branches.

## 1. How an embed works today

`ams/Embed.php`:

1. `create($path, $modulo, $titulo)` starts the session, redirects to the app
   root if there is no login, then loads `comun.inc` and `funciones.inc`.
2. `get()` mints an embed token (`Auth::issueEmbedToken`, server-to-server
   `POST /embed-tokens`) and builds
   `{AMS_SCHEME}://{tenant host}/office/embed/login?token=…&redirect=/<path>?embedded=1`.
3. `renderPage()` prints a financiero page (legacy sidebar for `$modulo`,
   header, menu search) whose content area is one `<iframe id="laravel-iframe">`.
4. `$modulo` (`teso`, `hum`, `para`) and `$titulo` are fixed by the PHP file at
   page load. They never change while the iframe navigates.
5. The parent listens to `message` events from the iframe. The only actions are:

| `action` | Sent by AMS from | Parent does |
|---|---|---|
| `newWindow` | `Actions.newWindow` (`resources/js/shared/actions_plugin.ts`) | opens `{modulo}-principal` in a new tab |
| `duplicateWindow` | `Actions.duplicateWindow` | opens the parent's own URL in a new tab |
| `open` (`url`, `target`) | `Actions.openUrl` | `window.open(url, target)` |
| `goToModuleIndex` | navigation items with `action: 'goToModuleIndex'` (`PrivateNavigation.php`, the `home` item of each module) | `location.href = {modulo}-principal` |

There is **no route or navigation event** from the iframe to the parent. After
the first Inertia visit inside the iframe, the parent's URL, title, sidebar
highlight and the "duplicate window" target still describe the page that was
first embedded. That is the source of the "embed still pinned to a route" bugs.

AMS side of the contract (`main`):

- `HandleInertiaRequests` shares `isEmbedded = request->has('embedded')`.
- `persistEmbeddedQuery.ts` re-adds `?embedded=1` to every Inertia visit.
- The navbar uses a compact layout when embedded, and hides module switching.
- `postMessage` target origin is `'*'` and the parent does not check
  `e.origin`.

## 2. Embed pages (15 files, 14 distinct AMS paths)

All are three-line wrappers: `require vendor/autoload.php; use AMS\Embed;
Embed::create(<path>, <modulo>, <title>)`. Paths are written as they are in
the repo now (`office/…`, see the last section).

### Tesorería, Predial (`modulo = teso`)

| financiero page | AMS path | Menu entry (`Variables.php`) | State |
|---|---|---|---|
| `teso-ams-propertytax.php` | `office/treasury/property_tax` | `opciones.predial.1` "Predial" (commented out, "linked under another key") | entry point of the module |
| `teso-gestionclasificacionpredial.php` | `office/treasury` | none; opened from 5 legacy buttons (`teso-clasificacion`, `teso-clasificacionpredial`, `teso-editaunidadpredial`, `teso-tipocobropredial`, `teso-tiposunidadpredial`) | module root |
| `teso-ams-facturapredials.php` | `office/treasury/invoices` | `opciones.predial.2` "Facturas Liquidación Predial" (estado 0) | |
| `teso-ams-estadocuentas.php` | `office/treasury/account_statements` | `opciones.predial.5` "Estados de Cuenta Predial" (estado 0) | |
| `teso-paz-y-salvo.php` | `office/treasury/clearance_certificates` | `opciones.predial.6` "Generar Paz y Salvo Predial" (estado 0) | |
| `teso-predial-autorizado.php` | `office/treasury/authorized_invoices` | none; named by 3 retired screens as their replacement | |
| `teso-ams-facturasmasivas.php` | `office/treasury/persuasive_invoice_generations` | `opciones.predial.12` "Facturas Masivas" (estado 0) | |
| `teso-ams-updateigac.php` | `office/treasury/predial_igac_updates` | `opciones.predial.13` "Actualizar Resol. Anual" and `.14` "Actualizar Resol. IGAC" (both estado 0) | two entries, one page |
| `teso-ams-uploadigac.php` | `office/treasury/predial_igac_updates` | `opciones.legacy.174` (Herramientas, estado 0) and `opciones.legacy.501` "Importar Informacion IGAC" (Tesorería, section "Predial", estado 1) | same AMS page as the row above |
| `teso-amd-updateigac.php` | `office/treasury/update_igac` | `opciones.predial.15` "Actualizaciones Resol. IGAC" (estado 0) | AMS route is a redirect to `property_mutations.index` (`routes/private/web/treasury.php:55`). `amd` is likely a typo of `ams` |
| `teso-ams-cartera_predials.php` | `office/treasury/mass_account_statement_generations` | `opciones.predial.16` "Cartera Predial" (estado 0) | |
| `teso-ams-facturaspersuasivas.php` | `office/treasury/persuasive_invoices` | `opciones.predial.19` "Sistema de Facturación" (estado 0) | |
| `teso-ams-prescripcion.php` | `office/treasury/forgiveness` | `opciones.predial.20` "Prescripción Predial" (estado 0) | |

### Parametrización (`modulo = para`)

| financiero page | AMS path | Menu entry | State |
|---|---|---|---|
| `teso-ams-estatutos.php` | `office/treasury/property_tax/settings/statutes` | `opciones.legacy.89` (Recursos, estado 0) and `opciones.legacy.503` "Estatutos prediales" (Tesorería, section "Predial", estado 1) | |

### Gestión humana (`modulo = hum`)

| financiero page | AMS path | Reached from |
|---|---|---|
| `hum-ams-raw_planillas.php` | `office/human_resources/payroll_sheets` | `hum-nomina-menu.php:81` and Nómina > Planilla (`…/Nomina/Planillas/comparacion.js`), "Cargar el archivo del operador". No `Variables.php` entry |

### Menu entries with no page

`Variables.php` points at two routes whose files do not exist. They are
dead entries, and the "Predial" settings they stood for now live under
`office/treasury/property_tax/settings/…`:

| Route | Entries |
|---|---|
| `teso-ams-parametros` | `opciones.legacy.90` (estado 0), `opciones.legacy.500` "Parametros predial" (estado 1, command `TPA`) |
| `teso-ams-tasificar` | `opciones.legacy.173` (estado 0), `opciones.legacy.502` "Tasificar predial" (estado 1, command `TPC`) |

`opciones.legacy.500` and `.502` are active menu entries that lead to a 404. A copy of the same four entries (`.496`–`.499`) sits in a commented-out block.

## 3. Derived code that is not an embed

- `app/Http/Controllers/Administracion/Sistema/AmsBridgeController.php`
  (`administracion/sistema/ams-bridge/{estado,comprobar,guardar}`): the
  settings and health page for the AMS connection (only user id 1). Native
  financiero page, no iframe. This is the closest thing to an "Administración"
  AMS entry today.
- `AMS\Client`, `PropertyTax`, `Payroll`: server-to-server API calls, no
  browser involvement. Out of scope for the embed replacement.
- Retired legacy screens that name an AMS page as their replacement
  (`teso-autorizapredial*.php`, `teso-predialcrear.php`,
  `teso-predialactualizar.php`, `teso-prescripciones.php`,
  `teso-buscaprescripciones.php`, `teso-reportecobropredial.php`,
  `teso-reportenotificacionpredial.php`, `teso-actualizaravaluos*.php`) only
  mention the replacement in `RetiredScreen::blockPage()` text and docblocks.
  Their wording should follow whatever the new links are called.

## 4. AMS modules and the proposed top-level links

AMS modules (`PrivateNavigation::modules()`): `treasury`, `human_resources`,
`administration`. Today only treasury and human resources are embedded
(`administration` is not embedded anywhere).

| financiero module | New top-level link | Opens AMS module | Replaces |
|---|---|---|---|
| Administración | "Administración AMS" | `administration` (`office/administration`) | nothing embedded today (`AmsBridge` stays as the connection settings page) |
| Tesorería | "Predial" | `treasury` Predial section | the 13 `teso-*` pages above and their Predial menu entries |
| Parametrización | link into the same Predial module | `treasury` settings (`…/property_tax/settings/…`) | `teso-ams-estatutos` |
| Gestión humana | link into `human_resources` | `human_resources` | `hum-ams-raw_planillas` and the "Cargar el archivo del operador" button of Planilla |

## 5. What the replacement has to cover

Things the current wrappers do that a router link must keep doing:

- Mint the embed token and handle the failure pages (misconfigured AMS, 401/403
  from the service token, AMS down): `Embed::create`'s three error branches.
- The session check and redirect to the app root.
- The `Content-Security-Policy` / `Access-Control-Allow-Origin` headers that
  allow the AMS origin.
- The sidebar and header for the module, plus the `{modulo}-principal` target
  of `goToModuleIndex` and `newWindow`.
- Per-entry permissions: the old `comando` codes (`TFA`, `TFC`, `TFD`, `TFJ`,
  `TFK`, `TFL`, `TFM`, `TPA`, `TPC`, `TPD`) gate which entries a user sees in
  financiero. A single top-level link needs AMS's own route permissions
  (`AuthorizeRoutePermission`) to take over, or those codes collapse into one
  per module.
- Deep links and bookmarks to the 15 `teso-*`/`hum-*` URLs and the 5 legacy
  buttons that point at `teso-gestionclasificacionpredial.php`.

New events the iframe should send so financiero can follow it (none exist
today): the current route name and URL on every Inertia `navigate`, the page
title, the module key, and a "leaving the module" signal. The parent can then
update the address bar and the sidebar highlight, and build the right
"duplicate window" URL. `e.origin` should be validated against
`ams_embed_base_url()` while at it.

## 6. Open points found while inventorying

- `teso-amd-updateigac.php` targets `office/treasury/update_igac`, which AMS
  only redirects to `property_mutations`. Check whether it is still wanted.
- Two entries map to `predial_igac_updates` ("Actualizar Resol. Anual" and
  "Actualizar Resol. IGAC") and two others to the same page from
  Tesorería/Herramientas. One link would cover all of them.
- Almost every old Predial entry (`opciones.predial.*`, Recursos,
  Herramientas) is `estado 0`, so that menu is already hidden. The only
  active entries are the Tesorería "Predial" section, `opciones.legacy.500`
  to `.503` (parámetros, importar IGAC, tasificar, estatutos).
- The embed paths were renamed from `private/` to `office/` in this
  working tree, but AMS `main` still serves `/private/…`. Both sides must land
  together.
