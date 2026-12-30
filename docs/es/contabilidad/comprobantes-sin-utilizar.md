# Comprobantes sin utilizar

Esta guía describe la pantalla **Comprobantes sin utilizar**
(`/contabilidad/herramientas/estado-comprobantes/comprobantes-sin-utilizar`),
que reemplaza a `cont-compsinutilizar.php`. Sigue el mismo camino que las
demás pantallas de Estado comprobantes (ver
`comprobantes-incompletos-completos.md`).

La regla de esta migración fue **no cambiar el resultado**: los números que
lista son los mismos de la página legacy, con sus reglas y sus errores, y cada
regla tiene su propio test.

## Qué hace

Para cada tipo de comprobante activo (por nombre), o solo para el escogido,
lista los **números enteros entre 1 y el número más alto del tipo** que ningún
comprobante de ese tipo usa. Cada fila es un número sin utilizar con el
nombre de su tipo. No tiene fechas, totales, doble clic ni reflejar.

**Filtro:** tipo de comprobante (los activos, por nombre) o todos. La URL
queda con el filtro (`?tipocomprobante=`) y, abierta así, busca de una vez.

**Exportar Excel:** descarga un `.xlsx` en la paleta de la interfaz con la
entidad, el título, los filtros y **todas** las filas de la búsqueda (no solo
las que la tabla ya pintó), con las columnas de la tabla (tipo y número, un
número por fila) y el conteo de números. Se recalcula en el servidor con los
filtros del último **Generar**; sin buscar, avisa.

## Las páginas legacy

| Página | Ahora |
|---|---|
| `cont-compsinutilizar.php` | Redirige a la pantalla nueva. Solo se recibía a sí misma por POST. |
| Menú Estructura | Su opción "Comprobantes sin utilizar" apunta a la pantalla nueva, y el botón Atrás vuelve a él. |

El permiso es el de la opción de menú **Estado comprobantes** (`w` en
`cont-estadocomprobantes`). La página legacy no revisaba permisos.

## Cómo calcula

Lo calcula `Modules\Contabilidad\ComprobantesSinUtilizar\ComprobantesSinUtilizarCalculator`.

La página legacy preguntaba a la base de datos **una vez por cada número**:
del 1 al más alto de cada tipo. En las entidades grandes eso son cientos de
miles de consultas (unas 650.000 en cubarral_servicios). La clase nueva trae
de una vez los números usados de cada tipo y calcula los huecos en PHP, con el
mismo resultado.

- Un número cuenta como usado si **algún** comprobante del tipo lo tiene, sin
  importar su estado (anulados incluidos) ni su fecha (todos los años).
- El tipo se compara como número con el tipo del comprobante, y su nombre sale
  de la primera fila activa de `tipo_comprobante` con el mismo código.

## Errores de la lógica legacy que se conservaron

1. **Sin fechas ni vigencia:** revisa todo el historial del tipo. Un número
   usado en cualquier año ya no es hueco, y uno que falta en un año viejo
   sigue saliendo.
2. **Los anulados cuentan como usados.**
3. **Solo huecos hasta el más alto:** los números por encima del último usado
   no salen, y un tipo sin comprobantes no lista nada.
4. **Los números con decimales no llenan huecos,** y el más alto se toma por
   su parte entera.
5. **Dos tipos activos con el mismo código** repiten su lista, los dos con el
   nombre del primero.

## Qué cambió

Los números, su orden y los nombres de tipo son los mismos. Cambió lo
siguiente:

- **Velocidad:** una consulta por tipo en vez de una por número.
- **Respuesta:** los números llegan agrupados por tipo y la pantalla arma las
  filas; la tabla las pinta de 200 en 200 a medida que se baja.
- **Consulta preparada**, permiso exigido, textos en minúscula con mayúscula
  inicial y botones como en las demás pantallas nuevas (Buscar en la fila de
  filtros; en la página legacy el Buscar de la barra estaba deshabilitado y
  se buscaba con "Generar").

## Cómo se comprobó

Los tests (`tests/Unit/Modules/Contabilidad/ComprobantesSinUtilizar/`) cubren cada regla sobre
una base desechable.

Además, se ejecutó el ciclo de la página legacy, con sus consultas tal cual, y
se comparó número por número con la clase nueva en las seis bases locales,
sin tipo y con tres tipos escogidos en cada una. Los resultados están en
"Resultado de la comparación".

## Resultado de la comparación

24 casos (cuatro por base) con cero diferencias: 440.455 números sin
utilizar comparados uno por uno. En cubarral_servicios la página legacy hacía
unas 650.000 consultas; la pantalla nueva hace una por tipo.

## Librería Ideal 10 (29 de diciembre de 2026)

La pantalla usa solo las piezas del [stylebook](../stylebook.md). No cambian
las filas, los valores, los permisos ni el Excel. Lo que se ve distinto, por
encima de lo que digan las secciones anteriores sobre textos, colores y botones:

- el botón **Exportar Excel** sale cuando ya hay un informe generado;
- el botón de los filtros es **Generar**;
- los valores llevan el signo `$`, y los nombres y conceptos se muestran como
  están guardados, en mayúscula;
- lo que falta para generar se señala en cada campo;
- el tipo de comprobante se puede buscar en la lista.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Cálculo | `modules/Contabilidad/ComprobantesSinUtilizar/`: `ComprobantesSinUtilizarCalculator`, `ComprobantesSinUtilizar` |
| Excel | `modules/Contabilidad/EstadoComprobantes/`: `ComprobanteStatusReport`, `ComprobanteStatusSpreadsheet` |
| Controlador | `app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/ComprobantesSinUtilizarController.php` |
| Ruta | `routes/contabilidad.php`: `.../comprobantes-sin-utilizar` |
| Pantalla (stylebook) | `comprobantes_sin_utilizar.js`, en `assets/js/Contabilidad/Herramientas/EstadoComprobantes/` |
| Partes comunes | `assets/js/Contabilidad/Herramientas/EstadoComprobantes/comun/informe.js` y `EstadoComprobantesScreen` (la página de cada controlador) |
| Tests | `tests/Unit/Modules/Contabilidad/ComprobantesSinUtilizar/` |
