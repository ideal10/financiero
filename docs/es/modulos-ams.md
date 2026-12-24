# Módulos de AMS en financiero

Las páginas de AMS (la subaplicación Office) se ejecutan dentro de financiero
en un iframe, pero el conjunto se comporta como una sola página. Cada módulo de
AMS lo aloja una página de financiero, a la que se llega desde un enlace del
menú, en lugar de una página envoltorio por cada ruta de AMS.

| Módulo de AMS | Página anfitriona | Enlace del menú |
|---|---|---|
| `treasury` | `/ams-treasury` (`ams-treasury.php`) | Tesorería › Predial |
| `administration` | `/ams-administration` (`ams-administration.php`) | Administración › AMS › Administración AMS |
| `mipg` | `/ams-mipg` (`ams-mipg.php`) | Herramientas MIPG › Gestión Documental AMS, una opción por pantalla, MECI para la auditoría interna, Procesos › Documentos de Calidad, y Reportes › Mapa Procesos e Historial de Cambios; Parametrización › MIPG › Gestión Documental AMS y Tipo de Documento para su configuración, y Procesos cuando ya se entregaron |

Gestión humana sigue usando la página envoltorio anterior
(`hum-ams-raw_planillas.php` con `Embed::create()`) hasta que se migre.

## URL

`/ams-{módulo}/<subruta>` replica la URL de AMS: `/ams-treasury/properties/12`
muestra `/office/treasury/properties/12` de AMS. Sin subruta se abre la página
inicial del módulo (`AMS\Modules`). Se conserva la cadena de consulta. Una
subruta que no sea una ruta simple de AMS (`..`, barras codificadas, segmentos
vacíos, un esquema) responde 404.

El servidor web reescribe esas URL a la página raíz del módulo, que lee la
subruta de la URI original: `docker/Caddyfile` (`@amsmodules`) y `.htaccess`,
que deben mantenerse iguales.

La dirección del iframe es `AMS_SCHEME` y el nombre de la entidad en `AMS_HOST`,
en el puerto por defecto: `AMS_PORT` es solo para las llamadas entre servidores.
Si el navegador necesita otro puerto, se pone en `AMS_EMBED_PORT` (opcional).

`mipg` contiene `processes`, los procesos de la entidad: cuando se entregan, AMS es su
dueño y `calprocesos` queda como la copia que leen los documentos de calidad
([procesos.md](mipg/procesos.md)). También contiene `document_management`, el archivo que se lleva en AMS. Reemplazó las
pantallas de Gestión Documental de esta aplicación, eliminadas el 2026-12-24 con sus tablas `gd_*`. `internal_audit` es la auditoría interna del MECI, que solo está en AMS; sus
opciones se ven en todas las entidades, y AMS responde 404 mientras su función esté apagada.
Lo mismo pasa con `process_map` y `quality_documents`, que AMS copia de los de aquí
([documentos-calidad.md](mipg/documentos-calidad.md)).
Sus opciones están en dos módulos: `codes`, en `AMS\Modules`, dice qué pantallas
muestran la barra de Parametrización, y AMS no pinta su propia barra de navegación.

## Cómo se mantienen sincronizados la página y el iframe

`AMS\Embed::module()` dibuja el diseño de financiero (barra lateral,
encabezado) con un iframe hacia AMS por el inicio de sesión incrustado
(`/office/embed/login`). Pasa el origen de financiero en `?embedded=<origen>`;
`ams/embed-host.js` es el lado de financiero y
`resources/js/shared/embed/bridge.ts` de AMS es el otro lado. Los mensajes
llevan `channel: "ams-embed"` y solo se envían y aceptan entre esos dos
orígenes, y solo desde la ventana del iframe.

| Sentido | Mensaje | Efecto |
|---|---|---|
| AMS → financiero | `navigated {url, title}` | barra de direcciones (`pushState`; `replaceState` en el primer aviso) y título de la pestaña |
| AMS → financiero | `open {url, target}` | abre la URL; una URL de AMS de un módulo alojado se abre como su página anfitriona |
| AMS → financiero | `new-window` | abre la página en blanco del módulo (`/ams-{módulo}`) o, con `opensCover`, la portada del módulo de financiero |
| AMS → financiero | `duplicate-window` | abre de nuevo la dirección actual |
| AMS → financiero | `session-expired` | recarga la página para obtener un nuevo token (también cuando AMS cae en `/office/login`) |
| financiero → AMS | `visit {url}` | atrás/adelante del navegador: el iframe va a la URL de AMS de la dirección |

## Agregar un módulo de AMS (por ejemplo, ICA Tax)

Los módulos nuevos de AMS, ICA Tax incluido, siguen este patrón cuando se
implementen. No se agregan páginas con `Embed::create()`.

1. Agregar el módulo a `AMS\Modules` y su prueba en `tests/Unit/ModulesTest.php`.
2. Crear `ams-{módulo}.php` que llame a `AMS\Embed::module('{módulo}')`.
3. Agregar el módulo a la reescritura de `docker/Caddyfile` y `.htaccess`.
4. Agregar la opción de menú en `Librerias/services/Navegacion/Utiles/Variables.php`
   con `ruta` `ams-{módulo}`. Un menú con una sola opción visible se dibuja
   como enlace directo en la barra lateral. Las entradas retiradas se dejan
   con `estado => 0`: la sincronización nunca borra filas.
5. Dentro del iframe, los permisos de ruta de AMS deciden qué ve el usuario.
