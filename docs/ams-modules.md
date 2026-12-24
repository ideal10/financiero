# AMS modules in financiero

AMS (the Office subapp) pages run inside financiero in an iframe, but the pair
behaves as one page. Each AMS module is hosted by one financiero page, reached
from one menu link, instead of one wrapper page per AMS route.

| AMS module | financiero host | Menu link |
|---|---|---|
| `treasury` | `/ams-treasury` (`ams-treasury.php`) | Tesorería › Predial |
| `administration` | `/ams-administration` (`ams-administration.php`) | Administración › AMS › Administración AMS |
| `mipg` | `/ams-mipg` (`ams-mipg.php`) | Herramientas MIPG › Gestión Documental AMS, one option per screen, MECI for the internal audit, Procesos › Documentos de Calidad, and Reportes › Mapa Procesos and Historial de Cambios; Parametrización › MIPG › Gestión Documental AMS and Tipo de Documento for their settings, and Procesos once they are handed over |

Gestión humana still uses the older per-page wrapper
(`hum-ams-raw_planillas.php` calling `Embed::create()`), until it is migrated.

## URLs

`/ams-{module}/<sub-path>` mirrors the AMS URL: `/ams-treasury/properties/12`
shows AMS `/office/treasury/properties/12`. With no sub-path the module opens
its landing page (`AMS\Modules`). The query string is forwarded. A sub-path that
is not a plain AMS path (`..`, encoded slashes, empty segments, a scheme) is a
404.

The web server rewrites those URLs to the module's root page and the page reads
the sub-path from the original request URI: `docker/Caddyfile`
(`@amsmodules`) and `.htaccess`, which must stay in sync.

The iframe's address is `AMS_SCHEME` and the tenant's name on `AMS_HOST`, on the
default port: `AMS_PORT` is only for the calls between servers. Set the optional
`AMS_EMBED_PORT` when the browser needs another one.

`mipg` holds `processes`, the entity's processes: AMS owns them once they are handed
over, and `calprocesos` stays as the copy the quality documents read
([procesos.md](es/mipg/procesos.md)). It also holds `document_management`, the archive kept in AMS. It replaced the
Gestión Documental screens of this application, deleted on 2026-12-24 with their `gd_*` tables. `internal_audit` is the internal audit of the MECI, only in AMS; its
options show for every entity, and AMS answers 404 until its feature is on. So do
`process_map` and `quality_documents`, which AMS copies from the ones here
([documentos-calidad.md](es/mipg/documentos-calidad.md)).
Its options are in two modules, so `codes` in `AMS\Modules` says which screens
show the sidebar of Parametrización, and AMS leaves its own navigation bar out.

## How the page and the iframe stay in step

`AMS\Embed::module()` renders the financiero layout (sidebar, header) with an
iframe pointing at AMS through the embed login (`/office/embed/login`, token
from `AMS\Auth::issueEmbedToken`). It passes financiero's own origin in
`?embedded=<origin>`; `ams/embed-host.js` is the host side and AMS's
`resources/js/shared/embed/bridge.ts` the other side. Messages carry
`channel: "ams-embed"` and are only sent to, and accepted from, those two
origins, and only from the iframe window.

| Direction | Message | Effect |
|---|---|---|
| AMS → financiero | `navigated {url, title}` | address bar (`pushState`, `replaceState` for the first report), tab title; the loading panel goes away |
| AMS → financiero | `open {url, target}` | opens the URL; an AMS URL of a hosted module opens as its host page |
| AMS → financiero | `new-window` | opens the module's blank host page (`/ams-{module}`), or with `opensCover` the cover of the financiero module |
| AMS → financiero | `duplicate-window` | opens the current address again |
| AMS → financiero | `session-expired` | reloads the page, minting a new embed token (also done when AMS lands on `/office/login`) |
| financiero → AMS | `visit {url}` | browser back/forward: the iframe goes to the AMS URL of the address |

Reloading, bookmarking or sharing a host URL lands on the same AMS page.

## Adding an AMS module (for example ICA Tax)

New AMS modules, ICA Tax included, follow this pattern when they are
implemented. Do not add `Embed::create()` pages.

1. Add the module to `AMS\Modules` (key = AMS module key, the financiero module
   code whose sidebar shows, title, landing path) and a test in
   `tests/Unit/ModulesTest.php`.
2. Create `ams-{module}.php` calling `AMS\Embed::module('{module}')`.
3. Add the module key to the rewrite in `docker/Caddyfile` and `.htaccess`.
4. Add the menu option in `Librerias/services/Navegacion/Utiles/Variables.php`
   with `ruta` `ams-{module}`. A menu with a single visible option renders as a
   plain link in the sidebar, so a module with one option is a top-level link.
   Retire old entries with `estado => 0`; the sync never deletes rows.
5. Inside the iframe, AMS's own route permissions decide what the user sees.
