# Bienes transportables y servicios (CPC)

Esta guía describe las pantallas **Presupuesto › Herramientas › Clasificadores
presupuestales › Bienes transportables**
(`/presupuesto/herramientas/bienes-transportables/buscar`) y **Servicios**
(`/presupuesto/herramientas/servicios/buscar`), que reemplazan
`ccp-bienestransportables.php` y `ccp-servicios.php`. Son la misma pantalla con
otro catálogo y se abren desde el [menú de clasificadores](menu-clasificadores.md).

## Qué hace

Consulta el catálogo de bienes transportables (secciones 0 a 4 del CPC) o el de
servicios (secciones 5 a 9), sin cambiarlo. Abre con las secciones; un clic en una fila muestra lo que
contiene: sección, división, grupo, clase, subclase y producto. Arriba de la
tabla, en negrilla, queda el camino hasta el nivel abierto, y un clic en él devuelve
a ese nivel.

## Reglas

- Se lee siempre la última versión de `ccpetbienestransportables` o de
  `ccpetservicios`.
- El texto se busca seguido en "código nombre", como en la legacy, en todos los
  niveles por debajo del que está abierto.
- Un clic en un resultado lo abre; si no tiene detalle, se muestra entre los
  de su nivel con la etiqueta "Encontrado".
- La unidad solo la tienen los productos de bienes; CIIU, Sistema Armonizado y
  CPC, las subclases y los productos. Los servicios no traen unidad ni Sistema
  Armonizado, y no muestran esas columnas.
- En servicios, los códigos de siete dígitos cuelgan de la clase, no de la
  subclase: salen junto a las subclases, por orden de código.
- Verla pide el permiso de lectura de la opción Clasificadores presupuestales.

## Dónde vive el código

- Consultas: `Modules\Presupuesto\ClasificadorCpc` (`ClasificadorCpcQuery`,
  `RenglonCpc`); `CatalogoCpc` dice la tabla y el título de cada catálogo.
- Controlador: `app/Http/Controllers/Presupuesto/Herramientas/ClasificadorCpcController.php`.
- Vista: `Vistas/Presupuesto/Herramientas/ClasificadorCpc/buscar.php`.
- Vue: `assets/js/Presupuesto/Herramientas/clasificador_cpc.js`, sobre la
  búsqueda compartida (`assets/js/utils/buscador.js`).

| Ruta (POST) | Recibe | Responde |
|---|---|---|
| `busqueda` | `codigo` (el nivel abierto), `texto`, `pagina`, `por_pagina` | `data`, `total`, `paginas`, `ruta` (el camino) |

## Qué cambió respecto a la página legacy

- Una sola tabla en lugar de cinco, una debajo de otra, y, en bienes, de la
  ventana con los productos de la subclase.
- La búsqueda general solo encontraba productos (en servicios, también
  subclases): ahora encuentra todos los niveles, entre ellos las subclases de
  bienes que no tienen productos. Reemplaza
  además los buscadores de cada nivel.
- Los resultados salen por páginas, ordenados por código.
- Los servicios de siete dígitos salían en verde; ahora cada fila dice su nivel.
- El contenido de un nivel también sale solo de la última versión; la legacy no
  la miraba al abrirlo. Hoy cada catálogo tiene una sola.
- Los bienes 2642001 y 2642002 cuelgan de una subclase que no está en el
  catálogo (26420): siguen saliendo solo en la búsqueda.

## Enlaces viejos

`ccp-bienestransportables.php`, `ccp-servicios.php` y sus scripts
(`vue/ccp-bienestransportables.js`, `vue/ccp-servicios.js`) se eliminaron.
`vue/ccp-bienestransportables.php` y `vue/ccp-servicios.php` se quedan: los usan
otras pantallas que eligen un CPC.

## Cómo se verificó

`ClasificadorCpcQueryTest` cubre los niveles, la búsqueda, las páginas, el
camino y lo propio de servicios. Sobre una base real se compararon con las
consultas legacy el contenido de cada nivel y los resultados de varias búsquedas:
iguales.
