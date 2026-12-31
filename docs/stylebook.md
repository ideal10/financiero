# Screens on the Ideal 10 stylebook

*[En español](es/stylebook.md)*

The stylebook (`@ideal10/stylebook`) is the library with the one style of
Financiero and AMS. A screen that uses it is **written again from the start**: it
shares no style sheet, button bar or component with the other screens. What was
decided about the look, and why, is in the library's `docs/DECISIONS.md`.

**Every new, redesigned or migrated screen uses it**, in any module. The reference is
Presupuesto > Solicitud de CDP.

## The parts

| Part | Where | What it does |
|---|---|---|
| The page | `Vistas/Templates/stylebook.php` | Replaces `headerAdmin()` and `footerAdmin()`. Prints what the page needs to know, as JSON, and loads the library |
| The menu and the top bar | `app/Stylebook/{FrameFactory,Frame,ModuleMenu}.php` | Turn the session and the permissions into data |
| What they remember | `assets/js/stylebook/frame_state.js` | The option that is marked, the fold and the scroll |
| The search of the button bar | `app/Stylebook/SearchOptions.php` | The options the user may open, with the favorites, on a stylebook screen |
| The button bar | `app/Stylebook/Toolbar.php` | The buttons the user may use |
| Everything shared in the browser | `assets/js/stylebook/index.js` | **The only file a screen imports from** |
| The components | the library | Every field, table, window and page |
| The screen | `assets/js/<Module>/…` | Only what is its own |

**The app has no style sheet of its own for these screens**: what one lacks goes to the
library. The page has no margin because of `<body class="ui-root">`, and the notices of the
agenda (`assets/js/utils/avisos_agenda.js`), which are drawn outside Vue, use its classes.

## The menu and the top bar of every page

They are the same ones on the pages of the old style, so going from one kind of page to the
other does not change them. `UiAppFrame`, of the library, draws them from the data of
`App\Stylebook\Frame`:

- On a **stylebook screen**, inside `<app-frame>`.
- On a **page of the old style**, `Vistas/Templates/Components/appFrame.php` prints
  `<ui-frame>` and `stylebook.frame.js`, with its own Vue and styles in a shadow root. Neither
  the page nor the frame reaches the other. `headerAdmin.php` and `legacySidebar.php` use it,
  so no page is changed by itself. The rest of the page keeps the old style.

`frame_state.js` decides what they show, for both. It is not a module, because those run after
the first paint. It leaves `window.FrameState`:

| Function | What it does |
|---|---|
| `prepare(frame)` | The frame with its option marked, and whether the menu is folded |
| `attach(menu, setBadge)` | Puts the menu where it was, and keeps the scroll and the option that is clicked |
| `fold(value)` | Keeps the fold, for the pages of that module |
| `readHelp()` | The help of the module, for the "?" |
| `badge(route, count)` | Changes the number of an option, as the tasks do when one is answered |

A page that is not in the menu marks, in this order, the option of its address, the one it
declares (`menu_option`), and the one this tab remembers: the one that same page had, the one
clicked in the page it was opened from, or the one of that page. `tests/js/frame_state.test.mjs`
has each rule.

## A new screen

1. **The controller** gives the page its data and no HTML:

   ```php
   $this->view->getView($this, 'Templates/stylebook', [
       'titulo_pagina' => 'Crear Solicitud de CDP',
       'js' => 'Presupuesto/Procesos/SolicitudCdp/solicitud_cdp.js',
       'acciones' => (new Toolbar(URL.self::BASE_URL))->link('new', 'crear')->action('save', $canSave)->toArray(),
       'pantalla' => ['certificado' => 0],
   ], true);
   ```

   `Toolbar` makes the buttons of the bar: `link()` opens a page and `action()`
   reaches the screen. **The ones the user may not use are left out**:
   `can("save")` in the browser reads the same list. `custom()` is an action with
   its own text and icon, for one the library does not name.

   A page that hangs from the menu option of another address (the auxiliares, from
   `contabilidad/reportes/auxiliares/menu`) sends it in `menu_option`, so the menu
   and the trail mark that option.

2. **The script** is a component inside the frame:

   ```js
   import { mountScreen, server } from "../../../stylebook/index.js";

   mountScreen({
       methods: { hacer(accion) { /* "save", "pdf"… */ } },
       template: `
           <app-frame @action="hacer">
               <ui-form-page title="Crear Solicitud de CDP">…</ui-form-page>
           </app-frame>`,
   });
   ```

## What `assets/js/stylebook/` has

| Import | For |
|---|---|
| `mountScreen` | Puts the screen on the page with the library and `<app-frame>` |
| `page`, `can` | What the server printed, and whether an action is allowed |
| `server(path)` | `post(route, data)`, always answering `{status, msg, …}`, and `urlOf(route)`. The loading shows by itself |
| `openDocument` | A PDF or an Excel in another tab |
| `read` | JSON of a route, by GET: `await read("path")` |
| `useSearch` | The standard search of Buscar, for `<ui-search-page>`; `start` gives the filters that begin with a value, such as the year of the user |
| `useToolbar` | Leaves in the toolbar only what can be done now with the open document |
| `PagedLookup` | A `<ui-lookup>` whose rows the server gives in pages |
| `useRowBlocks` | A long list already here, drawn in blocks as it is scrolled |
| `useSteps` | A form in steps, for `<ui-step-form>` |
| `useUnsavedChanges` | The notice in the title and the questions before losing changes |
| `round2`, `sumOf` | Sums of money as the server rounds them |
| `<period-field>` | From and to in one field, over `<ui-date-range>`: `v-model:from` and `v-model:to`. It needs no import |
| `dateRange` | "desde el … hasta el …" |
| `alert`, `confirm`, `toast`, `formatMoney`… | The ones of the library |

A module does one thing. When a second screen needs something of the first, it
moves here; it is not copied.

## How the page loads

Going to another screen loads the whole page, so two things make it quick:

- `App\Stylebook\ModuleGraph` finds what the script imports and the page announces it
  with `modulepreload`: the browser asks for every file at once. There is no list to keep.
- A script or stylesheet linked with `?v=<modification time>` (`Html::assetVersion()`) stays in
  the browser for a year. An `import` has no version, so the page gives each file its own with an
  `importmap`: import as always, without `?v=`. A file loaded later with `import()` is not in the map
  and is checked every time.
  The rule is in `docker/Caddyfile` and `.htaccess`.

## Rules

The library's site has the best practices, in **Guías › Buenas prácticas**. The ones that are seen most here:

- **Titles say what the screen does**: "Crear …", "Editar …", "Ver …", "Buscar …".
- **`icon` of the title** says what the screen is; without it, the receipt of a document.
- **From and to are one field** (`<period-field>`), and `quick` is only for a date that is almost always yesterday or today.
- **A button that confirms says what it does**: "Anular la solicitud", never "Aceptar" nor "Sí".
- **Rows open with a double click**, never with a pencil.
- **A link to another document opens another tab** (`target="_blank"`), so nothing being written is lost.
- **Taking out a row with a value asks first**; one without a value goes at once.
- **Buscar offers 25, 50, 100, 250, 500, 1000 and Todos** per page (`PAGE_SIZES`).
- **Red** for what prevents saving, **amber** for what lets one go on and for how the page works. No blue notes.
  The amber note on how the page works carries `hint`, which puts it in italics (the `note` of `ui-form-page` has it by itself); what should be looked at does not. In a report, `:hint="!isDesactualizado"`.
- **Exporting is a single menu** when there are two or more formats: `->menu('export', ['pdf', 'excel'])`. The screen gets the action that was chosen (`pdf`), not `export`.
- **An answer that comes late is dropped** when the user has already asked for something else.
- **The domain apart from the screen**: rules in plain functions
  (`formulario/linea.js`, `formulario/requisitos.js`), what the user fills in in
  one object (`formulario/formulario.js`), and components that only draw it.
- No `style=""`, no class that is not `ui-…`, no SweetAlert.
- `tests/Unit/Stylebook/` checks the imports, the order in which the page loads
  things.

## Appearance

**Apariencia**, in the user menu, changes the page at once: the font (Noto Sans or
Inter), the colors (the current ones or the proposed), the size of the text and the density.
There is no dark mode. The list is in
`UiAppearance`, of the library; each choice is a `data-ui-*` attribute of `<html>` that the library knows.
They are kept in the browser (`localStorage`), so they do not follow the user to another computer.
On a page of the old style it only changes the menu and the top bar.
That is only for the pilot: before more screens move, it goes to the settings of the user.

## The version of the library

`package.json` pins it, by its tag. Before changing it, follow **Update the version**, in the guides of the library's site
(`dist/site/index.html#/guide/updates`): it says what to change in the pages already written. Beside it are
**Migrate a screen** and **Best practices**. After installing, put
`financiero` back in line 2 of `package-lock.json`, which `npm install` renames to `html`. The `overrides` entry is there because `vue` is Vue 2 in
this repository and the library asks for Vue 3, which is here as `vue3`.

npm 12 refuses packages that come from a URL, which is how this one is installed. The line
`allow-remote=root` of `.npmrc` allows them only for what `package.json` lists.
