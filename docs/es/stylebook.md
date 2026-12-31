# Pantallas con el stylebook de Ideal 10

*[In English](../stylebook.md)*

El stylebook (`@ideal10/stylebook`) es la librería con el estilo único de
Financiero y AMS. Una pantalla que lo usa se **escribe de nuevo desde cero**: no
comparte hojas de estilo, barra de botones ni componentes con las demás. Lo que se
decidió sobre el aspecto, y por qué, está en `docs/DECISIONS.md` de la librería.

**Toda pantalla nueva, rediseñada o migrada lo usa**, en cualquier módulo. La referencia es
Presupuesto > Solicitud de CDP.

## Las partes

| Parte | Dónde | Qué hace |
|---|---|---|
| La página | `Vistas/Templates/stylebook.php` | Reemplaza a `headerAdmin()` y `footerAdmin()`. Escribe en JSON lo que la página necesita saber y carga la librería |
| El menú y la barra superior | `app/Stylebook/{FrameFactory,Frame,ModuleMenu}.php` | Pasan la sesión y los permisos a datos |
| Lo que recuerdan | `assets/js/stylebook/frame_state.js` | La opción marcada, si el menú está plegado y su desplazamiento |
| El buscador de la barra de botones | `app/Stylebook/SearchOptions.php` | Las opciones que el usuario puede abrir, con las favoritas, en una pantalla del stylebook |
| La barra de botones | `app/Stylebook/Toolbar.php` | Los botones que el usuario puede usar |
| Lo compartido en el navegador | `assets/js/stylebook/index.js` | **El único archivo del que importa una pantalla** |
| Los componentes | la librería | Cada campo, tabla, ventana y página |
| La pantalla | `assets/js/<Módulo>/…` | Solo lo suyo |

**La aplicación no tiene una hoja de estilos propia para estas pantallas**: lo que le falte a una
va a la librería. La página no tiene margen por `<body class="ui-root">`, y los avisos de la
agenda (`assets/js/utils/avisos_agenda.js`), que se dibujan fuera de Vue, usan sus clases.

## El menú y la barra superior de todas las páginas

Son los mismos en las páginas del estilo anterior, así que no cambian al pasar de un tipo de
página al otro. `UiAppFrame`, de la librería, los dibuja con los datos de
`App\Stylebook\Frame`:

- En una **pantalla del stylebook**, dentro de `<app-frame>`.
- En una **página del estilo anterior**, `Vistas/Templates/Components/appFrame.php` escribe
  `<ui-frame>` y `stylebook.frame.js`, con su propio Vue y sus estilos en un shadow root. Ni la
  página ni el marco se afectan entre sí. Lo usan `headerAdmin.php` y `legacySidebar.php`, así
  que no se cambia ninguna página por separado. El resto de la página sigue con el estilo anterior.

`frame_state.js` decide lo que muestran, en las dos. No es un módulo, porque esos corren después
de que la página se pinta. Deja `window.FrameState`:

| Función | Qué hace |
|---|---|
| `prepare(frame)` | El marco con su opción marcada, y si el menú está plegado |
| `attach(menu, setBadge)` | Deja el menú donde estaba, y guarda el desplazamiento y la opción en la que se hace clic |
| `fold(value)` | Guarda si está plegado, para las páginas de ese módulo |
| `readHelp()` | La ayuda del módulo, para el «?» |
| `badge(route, count)` | Cambia el número de una opción, como hacen las tareas al responder una |

Una página que no está en el menú marca, en este orden, la opción de su dirección, la que
declara (`menu_option`) y la que recuerda esta pestaña: la que tuvo esa misma página, la que se
escogió en la página desde la que se abrió, o la de esa página. Cada regla está en
`tests/js/frame_state.test.mjs`.

## Una pantalla nueva

1. **El controlador** entrega datos, no HTML:

   ```php
   $this->view->getView($this, 'Templates/stylebook', [
       'titulo_pagina' => 'Crear Solicitud de CDP',
       'js' => 'Presupuesto/Procesos/SolicitudCdp/solicitud_cdp.js',
       'acciones' => (new Toolbar(URL.self::BASE_URL))->link('new', 'crear')->action('save', $canSave)->toArray(),
       'pantalla' => ['certificado' => 0],
   ], true);
   ```

   `Toolbar` arma los botones de la barra: `link()` abre una página y `action()` le
   llega a la pantalla. **Los que el usuario no puede usar no se envían**:
   `can("save")` en el navegador lee esa misma lista. `custom()` es una acción con
   su propio texto e icono, para una que la librería no nombra.

   Una página que cuelga de la opción de menú de otra dirección (los auxiliares, de
   `contabilidad/reportes/auxiliares/menu`) la envía en `menu_option`, para que el
   menú y la ruta de arriba marquen esa opción.

2. **El script** es un componente dentro del marco:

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

## Qué hay en `assets/js/stylebook/`

| Se importa | Para |
|---|---|
| `mountScreen` | Poner la pantalla en la página con la librería y `<app-frame>` |
| `page`, `can` | Lo que escribió el servidor, y si una acción está permitida |
| `server(ruta)` | `post(ruta, datos)`, que siempre responde `{status, msg, …}`, y `urlOf(ruta)`. El cargando sale solo |
| `openDocument` | Un PDF o un Excel en otra pestaña |
| `read` | El JSON de una ruta, por GET: `await read("ruta")` |
| `useSearch` | La búsqueda estándar de Buscar, para `<ui-search-page>`; `start` da los filtros que empiezan con un valor, como la vigencia del usuario |
| `useToolbar` | Dejar en la barra solo lo que se puede hacer ahora con el documento abierto |
| `PagedLookup` | Un `<ui-lookup>` cuyas filas da el servidor por páginas |
| `useRowBlocks` | Una lista larga que ya llegó, pintada por bloques a medida que se baja |
| `useSteps` | Un formulario por pasos, para `<ui-step-form>` |
| `useUnsavedChanges` | El aviso en el título y las preguntas antes de perder cambios |
| `round2`, `sumOf` | Sumas de dinero con el redondeo del servidor |
| `<period-field>` | Desde y hasta en un solo campo, sobre `<ui-date-range>`: `v-model:from` y `v-model:to`. No se importa |
| `dateRange` | «desde el … hasta el …» |
| `alert`, `confirm`, `toast`, `formatMoney`… | Los de la librería |

Cada módulo hace una sola cosa. Cuando una segunda pantalla necesita algo de la
primera, se trae aquí; no se copia.

## Cómo carga la página

Pasar a otra pantalla carga la página completa; dos cosas la hacen rápida:

- `App\Stylebook\ModuleGraph` busca lo que importa el script y la página lo anuncia con
  `modulepreload`: el navegador pide todos los archivos a la vez. No hay una lista que mantener.
- Un script o una hoja de estilos con `?v=<fecha de modificación>` (`Html::assetVersion()`) se guarda
  un año en el navegador. Un `import` no lleva versión, así que la página le da a cada archivo la suya
  con un `importmap`: se importa como siempre, sin `?v=`. Un archivo que se carga después con `import()`
  no está en el mapa y se revisa cada vez.
  La regla está en `docker/Caddyfile` y `.htaccess`.

## Reglas

Las buenas prácticas están en el sitio de la librería, en **Guías › Buenas prácticas**. Las que más se ven aquí:

- **El título dice qué hace la pantalla**: «Crear …», «Editar …», «Ver …», «Buscar …».
- **El `icon` del título** dice qué es la pantalla; sin él, sale el recibo de un documento.
- **Desde y hasta son un solo campo** (`<period-field>`), y `quick` es solo para una fecha que casi siempre es ayer u hoy.
- **El botón que confirma dice lo que hace**: «Anular la solicitud», nunca «Aceptar» ni «Sí».
- **Las filas se abren con doble clic**, nunca con un lápiz.
- **Un enlace a otro documento abre otra pestaña** (`target="_blank"`), para no perder lo que se está escribiendo.
- **Quitar una fila con valor pregunta primero**; una sin valor se quita de una vez.
- **Buscar ofrece 25, 50, 100, 250, 500, 1000 y Todos** por página (`PAGE_SIZES`).
- **Rojo** para lo que impide guardar, **ámbar** para lo que deja seguir y para cómo funciona la página. No hay notas azules.
  La nota ámbar de cómo funciona la página lleva `hint`, que la pone en cursiva (la `note` de `ui-form-page` ya lo trae); lo que hay que revisar no lo lleva. En un informe, `:hint="!isDesactualizado"`.
- **Exportar es un solo menú** cuando hay dos o más formatos: `->menu('export', ['pdf', 'excel'])`. La pantalla recibe la acción escogida (`pdf`), no `export`.
- **Una respuesta que llega tarde se descarta** si el usuario ya pidió otra cosa.
- **El dominio aparte de la pantalla**: las reglas en funciones simples
  (`formulario/linea.js`, `formulario/requisitos.js`), lo que llena el usuario en un
  solo objeto (`formulario/formulario.js`) y componentes que solo lo dibujan.
- Sin `style=""`, sin clases que no sean `ui-…` y sin SweetAlert.
- `tests/Unit/Stylebook/` revisa las importaciones y el orden en que carga la página.

## Apariencia

**Apariencia**, en el menú del usuario, cambia la página de una vez: el tipo de letra (Noto
Sans o Inter), los colores (los actuales o los propuestos), el tamaño y la densidad.
No hay modo oscuro. La lista está en `UiAppearance`, de la librería;
cada elección es un atributo `data-ui-*` de `<html>` que la librería conoce.
Quedan en el navegador (`localStorage`), así que no siguen al usuario a otro equipo.
En una página del estilo anterior solo cambia el menú y la barra superior.
Es solo para el piloto: antes de pasar más pantallas, irá en los datos del usuario.

## La versión de la librería

`package.json` la fija, por su etiqueta. Antes de cambiarla, siga **Actualizar de versión**, en las guías del sitio de la librería
(`dist/site/index.html#/guide/updates`): dice qué cambiar en las páginas ya escritas. Al lado están
**Migrar una pantalla** y **Buenas prácticas**. Después de instalar, devuelva
`financiero` a la línea 2 de `package-lock.json`, que `npm install` cambia por `html`. La entrada `overrides` existe porque aquí el paquete `vue` es
Vue 2 y la librería pide Vue 3, que está como `vue3`.

npm 12 rechaza los paquetes que vienen de una URL, y así se instala este. La línea
`allow-remote=root` de `.npmrc` los permite solo para lo que está en `package.json`.
