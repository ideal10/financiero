# Handoff: the stylebook pilot

Date: 2026-12-29. Branch: `feature/stylebook-pilot` (pull request #60, open, base `main`). Everything
of the pilot is pushed. This file is only for continuing the work: delete it before the merge.
How the screens are built is in [stylebook.md](stylebook.md) and is not repeated here.

## Where it stands

| Repository | Branch | State |
|---|---|---|
| `ideal10/financiero` | `feature/stylebook-pilot` | Uses the library `v0.6.0`, pinned in `package.json` |
| `ideal10/stylebook` | `main` | `v0.6.0`, the version the pilot uses |

Screens on the stylebook:

| Screen | Its own files |
|---|---|
| Presupuesto > Solicitud de CDP: Crear, Buscar, Ver | `assets/js/Presupuesto/Procesos/SolicitudCdp/` |
| Contabilidad > Catálogo de cuentas: Crear, Buscar, Ver | `assets/js/Contabilidad/Recursos/catalogo_cuentas*.js` |
| Contabilidad > Nivel de cuentas | `assets/js/Contabilidad/Herramientas/nivel_cuentas.js` |
| Contabilidad > Reflejar documentos: only the menu | `assets/js/Contabilidad/Herramientas/Reflejar/menu_reflejar.js` |
| Contabilidad > Informe conciliación | `assets/js/Contabilidad/Reportes/informe_conciliacion.js` |
| Contabilidad > Estados financieros: menu and both statements | `assets/js/Contabilidad/Reportes/EstadosFinancieros/` |
| Contabilidad > Libros oficiales: menu, Mayor and Diario | `assets/js/Contabilidad/Reportes/LibrosOficiales/` |
| Tesorería > Códigos de notas bancarias: Crear, Buscar, Editar, Ver | `assets/js/Tesoreria/Recursos/CodigosNotasBancarias/` |
| Planeación > POAI, summary and detail | `assets/js/Planeacion/Reportes/poai/` |

Last done: in Catálogo de cuentas, 200 rows that grow as one scrolls, lower rows (`dense`) and the
Mayor accounts in bold; in every table, stripes, and a scroll bar that opens when the mouse reaches it.

## Start on another computer

Needs Docker, git and Node 22 (for the library).

```
git clone https://github.com/ideal10/financiero.git && cd financiero
git switch feature/stylebook-pilot
cp .env.example .env      # fill in DB_DATABASE, DB_USERNAME, DB_PASSWORD; APP_PORT=8010 if 80 is taken
./sail up -d
./sail composer install
./sail npm install
./sail vendor/bin/phpunit tests/Unit/Stylebook
```

- `just setup` is the guided setup. A database with data and a user are not in git: ask the team.
- `npm install` in the container can rename the project in line 2 of `package-lock.json` to `html`.
  Put `financiero` back before a commit.
- To have it beside another checkout, give it its own `COMPOSE_PROJECT_NAME`, `APP_PORT` and
  `FORWARD_DB_PORT` in `.env`.

The library, to change it:

```
git clone https://github.com/ideal10/stylebook.git && cd stylebook
npm install && npm run build && npm test && npm run test:types
```

## How we work

- **What a screen lacks goes to the library**, not to a screen. The app has no style sheet of its own for them.
- To change the version, follow **Actualizar de versión** in the guides of the library's site, and look at the screens.
- **The library goes straight to `main`, with no branch or pull request**: version in `package.json`
  and `package-lock.json`, `CHANGELOG.md`, the version in both READMEs and `docs/HANDOFF.md`, `npm run build` with
  `dist/` and `examples/` committed, an annotated tag, and
  `git push --atomic origin HEAD:main vX.Y.Z`.
- Then here: `./sail npm install "@ideal10/stylebook@https://github.com/ideal10/stylebook/archive/refs/tags/vX.Y.Z.tar.gz"`.
- To try the library before a release, copy its `dist/` over `node_modules/@ideal10/stylebook/dist/`.
- Both repositories are public: only made-up data in examples, captures and texts.
- No AI attribution in commits or pull requests; Conventional Commits in English.

Asked for by the user, so not to be undone:

- A screen stays close to its original (separators, font sizes, order), with the new style.
- A status is a colored box as large as its text, centered in its cell. It does not fill the cell.
- The density `normal` is the default. There is no `comfortable`.
- The text of the side menu looks as large as in Financiero's `main`, corrected for each font.
- The side menu follows the one of Financiero's `main`, and the calendar the one Financiero and AMS have.
- Ayer and Hoy are at the foot of the calendar, only in a field with `quick`; today, only Fecha de la solicitud.
- The title and the data of the document are two cards, and the data can be folded.
- Two or more formats to export go in a single menu, `->menu('export', [...])`; a single format is a button.
- Catálogo de cuentas has no pages. Its original had no bold rows; the Mayor accounts are bold by request.
- Some greens and the weekend of the calendar have low contrast, as in Financiero. It is known and kept.

## What is left

1. **Try the screens in the real application, signed in.** They were seen only with made-up data:
   saving, PDF and Excel were not tried. In Firefox, the scroll bar was not tried with a mouse.
2. Check in Buscar Solicitud de CDP that the row of the request just seen is in bold, as in the
   original (`strMarcado`); today it is only passed as `:current`.
3. Of the whole suite, 3684 of 7009 tests are skipped for lack of a test database; the rest passed on 2026-12-29,
   after merging `main` and adding to the Rubros step the split of a line into several accounts and CPC.
4. Keep the choices of Apariencia in the settings of the user before more screens move (now they are in the browser).
5. Choose between the current and the proposed colors, and between the two fonts, once they are tried in Apariencia.

In AMS, apart from this branch: its office update to the stylebook should name the tag `v0.6.0`, and the
empty "Actividades" bar of ICA is in its own `IcaActivityPicker.vue`, not in the library.

## See a screen without the database

The pages used for the captures were not kept in git. To make one again, serve a folder over HTTP that has a link to the
repository and an HTML page with, in this order: `stylebook.min.css`, `<body class="ui-root">`, `<div id="app">`,
a `<script type="application/json" id="page">` with what `Vistas/Templates/stylebook.php` prints
(`url`, `actions`, `options`, `frame`, `screen`), `assets/js/stylebook/frame_state.js`, a script that replaces `fetch` with made-up answers for each
route, `vue3/dist/vue.global.prod.js`, `stylebook.global.js`, and the script of the screen as a module.

Chrome without a window says that there is no mouse, so the scroll bar stays in sight. To test it, add
`--blink-settings=primaryHoverType=2,availableHoverTypes=2,primaryPointerType=4,availablePointerTypes=4`.
