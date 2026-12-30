# Pantallas con el stylebook de Ideal 10

*[In English](../stylebook.md)*

El stylebook (`@ideal10/stylebook`) es la librería con el estilo único de
Financiero y AMS. Una pantalla que lo usa se **escribe de nuevo desde cero**: no
comparte hojas de estilo, barra de botones ni componentes con las demás. Lo que se
decidió sobre el aspecto, y por qué, está en `docs/DECISIONS.md` de la librería.

La referencia es Presupuesto > Solicitud de CDP.

## Las partes

| Parte | Dónde | Qué hace |
|---|---|---|
| La página | `Vistas/Templates/stylebook.php` | Reemplaza a `headerAdmin()` y `footerAdmin()`. Escribe en JSON lo que la página necesita saber y carga la librería |
| El menú y la barra superior | `app/Stylebook/{FrameFactory,Frame,ModuleMenu}.php` | Pasan la sesión y los permisos a datos |
| La barra de botones | `app/Stylebook/Toolbar.php` | Los botones que el usuario puede usar |
| Lo compartido en el navegador | `assets/js/stylebook/index.js` | **El único archivo del que importa una pantalla** |
| Los componentes | la librería | Cada campo, tabla, ventana y página |
| La pantalla | `assets/js/<Módulo>/…` | Solo lo suyo |

`css/stylebook.css` tiene el margen de la página y los avisos de la agenda, que se
dibujan fuera de Vue. **No crece**: lo que le falte a una pantalla va a la librería.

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
   `can("save")` en el navegador lee esa misma lista.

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
| `useSearch` | La búsqueda estándar de Buscar, para `<ui-search-page>` |
| `useSteps` | Un formulario por pasos, para `<ui-step-form>` |
| `useUnsavedChanges` | El aviso en el título y las preguntas antes de perder cambios |
| `round2`, `sumOf` | Sumas de dinero con el redondeo del servidor |
| `dateRange` | «desde el … hasta el …» |
| `alert`, `confirm`, `toast`, `formatMoney`… | Los de la librería |

Cada módulo hace una sola cosa. Cuando una segunda pantalla necesita algo de la
primera, se trae aquí; no se copia.

## Reglas

- **El título dice qué hace la pantalla**: «Crear …», «Editar …», «Ver …», «Buscar …».
- **Las filas se abren con doble clic**, nunca con un lápiz.
- **Un enlace a otro documento abre otra pestaña** (`target="_blank"`), para no perder lo que se está escribiendo.
- **Quitar una fila con valor pregunta primero**; una sin valor se quita de una vez.
- **Buscar ofrece 25, 50, 100, 250, 500, 1000 y Todos** por página (`PAGE_SIZES`).
- **Rojo** para lo que impide guardar, **ámbar** para lo que deja seguir y para cómo funciona la página. No hay notas azules.
- **Exportar es un solo menú** cuando hay dos o más formatos: `->menu('export', ['pdf', 'excel'])`. La pantalla recibe la acción escogida (`pdf`), no `export`.
- **Una respuesta que llega tarde se descarta** si el usuario ya pidió otra cosa.
- **El dominio aparte de la pantalla**: las reglas en funciones simples
  (`formulario/linea.js`, `formulario/requisitos.js`), lo que llena el usuario en un
  solo objeto (`formulario/formulario.js`) y componentes que solo lo dibujan.
- Sin `style=""`, sin clases que no sean `ui-…` y sin SweetAlert.
- `tests/Unit/Stylebook/` revisa las importaciones, el orden en que carga la página y
  que `css/stylebook.css` use variables que la librería tiene.

## Apariencia

**Apariencia**, en el menú del usuario, cambia la página de una vez: el tipo de letra (Noto
Sans o Inter), los colores (los actuales o los propuestos), el tamaño y la densidad.
No hay modo oscuro. La lista está en `assets/js/stylebook/appearance.js`;
cada elección es un atributo `data-ui-*` de `<html>` que la librería conoce.
Quedan en el navegador (`localStorage`), así que no siguen al usuario a otro equipo.
Es solo para el piloto: antes de pasar más pantallas, irá en los datos del usuario.

## La versión de la librería

`package.json` la fija. Antes de cambiarla, siga **Actualizar de versión**, en las guías del sitio de la librería
(`dist/site/index.html#/guide/updates`): dice qué cambiar en las páginas ya escritas. Al lado están
**Migrar una pantalla** y **Buenas prácticas**. La entrada `overrides` existe porque aquí el paquete `vue` es
Vue 2 y la librería pide Vue 3, que está como `vue3`.

npm 12 rechaza los paquetes que vienen de una URL, y así se instala este. La línea
`allow-remote=root` de `.npmrc` los permite solo para lo que está en `package.json`.
