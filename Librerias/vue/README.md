# `Librerias/vue/` — legacy directory, no longer contains Vue itself

Despite the directory name, this no longer contains any Vue 2 file — `vue.min.js`
was migrated out (see below). The only Vue-named file left, `vue3.js`, is an
unrelated Vue 3 install (see its own section) — don't assume it's in scope
just because it shares the directory.

### History (Vue and Axios migrations complete, jsPDF resolved by deletion — kept for context)

`vue.min.js` (Vue 2.5.16) used to live here. It has already been **migrated
to the npm-managed `vue` package** (`node_modules/vue`, see `package.json`)
and deleted from this directory as part of commit `8e022bb09` on
`refactor/docker`. Do not confuse this directory with the unrelated,
still-undocumented second Vue 2 copy at the repo-root `vue/` — see
`../../vue/README.md` (i.e. `vue/README.md` at repo root) for that situation.

`axios.min.js` (Axios 1.15.0) also used to live here. It has been **migrated
to the npm-managed `axios` package** (`node_modules/axios`, see
`package.json`, pinned exactly at `1.15.0` — same version as the vendored
file, verified byte-identical modulo trailing newline) and deleted from this
directory, following the same pattern used for Vue. All ~648 referencing PHP
files were swept from `Librerias/vue/axios.min.js` (and the
`<?=URL?>/Librerias/vue/axios.min.js` variant in
`Vistas/Templates/footerAdmin.php`) to `node_modules/axios/dist/axios.min.js`.

`mipg-infoEntidad.php` was a separate case, not part of the vendored-file
sweep above: it loaded axios from a public CDN
(`https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js`, unpinned — silently
tracked jsDelivr's "latest axios" forever). This has since been switched to
`node_modules/axios/dist/axios.min.js` too, matching the rest of the app —
no more unpinned/external axios sources remain.

Only `vue3.js` remains in this directory now; everything else described below
is resolved history kept for context.

## `jspdf.es.min.js` — confirmed dead code, deleted

jsPDF v2.1.1 used to live here. Unlike Vue and Axios, this was **not**
migrated to an npm package — it was **deleted outright**, since nothing in
the codebase depended on it. Migrating a package with zero actual usage to
npm would have been pointless.

This was investigated independently three times (once during the Vue
migration, once during the Axios migration, once as a final confirmation
pass before deletion) and each time found **zero references** anywhere in
the codebase — no `<script src>` tag under any literal string, no
`new jsPDF(...)` call, no `jsPDF.API`/`window.jspdf` usage, no dynamic
`glob()`/`scandir()` loading of the directory. PDF generation in this app is
done entirely server-side via PHP (FPDF/TCPDF, confirmed by ~343 files
referencing those). Deleted on 2026-07-23 with the repo owner's explicit
confirmation, following the same pattern used for other confirmed-dead
vendored code in this cleanup effort (e.g. `PhpWord1/`,
`JQuery/Chart.js-master/` in the sibling `alcaldia` checkout).

Re-verify (should return nothing, confirming the file and all references are
gone), from the repo root:

```bash
grep -rli "jspdf" . --exclude-dir=node_modules --exclude-dir=.git
```

## `vue3.js` — separate, actively-used dependency (Vue 3.5.17)

This is **not** part of the Vue 2 migration/cleanup story above. It's Vue 3
(version 3.5.17, per the file's own header comment), loaded conditionally
from `Vistas/Templates/footerAdmin.php` when `$data['vue']==1` is set by a
controller, as an alternative to the default `node_modules/vue` (Vue 2)
load:

```php
<?php if($data['vue']==1){?>
        <script src="<?=URL?>/Librerias/vue/vue3.js"></script>
<?php } else{?>
        <script src="<?=URL?>/node_modules/vue/dist/vue.min.js"></script>
<?php } ?>
```

It is currently **unversioned in `package.json`** (only `"vue": "2.5.16"` —
the Vue 2 package — is listed there). It needs its own tracking/versioning
decision independent of the Vue 2 work; do not touch, delete, or bundle it
into any Vue 2 cleanup.

Reproduce the list of controllers that opt into Vue 3, from the repo root:

```bash
grep -rl "\$data\['vue'\]" --include="*.php" .
```

As of 2026-07-23 this returns 72 files (controllers that reference the flag,
including the template that consumes it).
