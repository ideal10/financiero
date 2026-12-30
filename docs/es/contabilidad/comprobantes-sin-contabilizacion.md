# Comprobantes sin contabilización

Esta guía describe la pantalla **Comprobantes sin contabilización**
(`/contabilidad/herramientas/estado-comprobantes/comprobantes-sin-contabilizacion`),
que reemplaza a `cont-comprobantessincontabilizacion.php`. Sigue el mismo
camino que el balance de prueba, los auxiliares y los comprobantes
descuadrados (ver `balance-prueba.md` y `comprobantes-descuadrados.md`).

La regla de esta migración fue **no cambiar el resultado**. El cálculo nuevo
usa las mismas consultas que la página legacy, errores incluidos. Los errores
quedan listados abajo para decidir con contabilidad cuáles corregir, y cada
uno tiene su propio test, así que corregirlo es un cambio deliberado.

## Qué hace

Revisa los comprobantes activos del periodo, menos los que tienen un concepto
que empieza por "ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE", y lista:

- **por defecto**, los comprobantes **sin ninguna línea** en
  `comprobante_det`;
- con **Comprobantes en cero**, un comprobante con una línea de débito y
  crédito en cero (ver el error 1: es uno solo).

Cada fila muestra el tipo de comprobante, el número, la fecha y el concepto.
Las columnas Débito y Crédito y el total muestran siempre $0.00, como en la
página legacy. La tabla pinta las filas de 200 en 200 a medida que se baja.

**Filtros:** fecha inicial y final (por defecto el 1 de enero del año actual y
hoy, como la página legacy), tipo de comprobante (los activos, por nombre) o
todos, y Comprobantes en cero. Se pueden ocultar con la pestaña de la línea
que los separa de la tabla, como en el balance de prueba.

**Doble clic** sobre una fila: abre el comprobante en otra pestaña
(`/contabilidad/procesos/comprobantes/buscar/{categoría}/{tipo}/{consecutivo}`).

**Reflejar:** abre en otra pestaña la página legacy que vuelve a reflejar el
documento según su tipo, con `?consecutivo={número}`.

La URL queda con los filtros (`?fecha=&fecha2=&tipocomprobante=&compcero=`) y,
abierta así, busca de una vez.

**Exportar Excel:** descarga un `.xlsx` en la paleta de la interfaz con la
entidad, el título, los filtros y **todas** las filas de la búsqueda (no solo
las que la tabla ya pintó), con las columnas de la tabla y el conteo de
comprobantes; el filtro "Comprobantes en cero" se anota en los filtros. Se
recalcula en el servidor con los filtros del último **Generar**; sin buscar,
avisa.

## Las páginas legacy

| Página | Ahora |
|---|---|
| `cont-comprobantessincontabilizacion.php` | Redirige a la pantalla nueva. Solo se recibía a sí misma por POST. |
| `presu-compsincontabilizacion.php` | Sin cambios. Enviaba su formulario a la página legacy, pero falla en PHP 8 (`conectar_bd()`, `mysql_*`) y ningún menú la abre. |
| Menú Estructura (`/contabilidad/herramientas/estado-comprobantes/estructura`) | Su opción "Comprobantes sin contabilización" apunta a la pantalla nueva, y el botón Atrás vuelve a él. |

El permiso es el de la opción de menú **Estado comprobantes** (`w` en
`cont-estadocomprobantes`), de la que cuelga la pantalla. La página legacy no
revisaba permisos.

## Cómo calcula

Lo calcula `Modules\Contabilidad\ComprobantesSinContabilizacion\ComprobantesSinContabilizacionCalculator`, con
las dos consultas legacy tal cual, sobre `comprobante_cab` y
`comprobante_det`:

- comprobantes activos (`estado = '1'`) con fecha entre las dos del filtro;
- el encabezado se une con las líneas solo por tipo y número;
- con tipo escogido, se compara como número con el tipo del comprobante;
- sin los de concepto "ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE…";
- orden: tipo de comprobante y número.

El nombre del tipo, y la categoría y el código con que se abre el
comprobante, salen de la primera fila de `tipo_comprobante` cuyo código es el
tipo como número.

## Errores de la lógica legacy que se conservaron

Se dejaron tal cual para que los resultados sean los mismos. Conviene
revisarlos con contabilidad:

1. **"Comprobantes en cero" muestra un solo comprobante.** La consulta suma
   las líneas (`SUM(...)`) sin `GROUP BY`, así que MariaDB devuelve una sola
   fila: la del primer comprobante que lee, que no es necesariamente el de
   menor tipo y número (el `ORDER BY` no influye). En el historial completo
   salió 1-6 en cubarral (de 37.848 líneas en cero), 16-2 en san_juan (4.632),
   18-1 en santa_rosalia (3.278) y 30-12 en aguas_castillo (19.055). Con
   `ONLY_FULL_GROUP_BY` en el `sql_mode` la consulta fallaría; hoy el servidor
   no lo usa.
2. **"Comprobantes en cero" busca una línea en cero, no un comprobante en
   cero.** Basta una línea con débito y crédito en cero, aunque las demás
   tengan valores; un comprobante sin líneas no sale.
3. **La exclusión de santa_rosalia saca de más.** Si la red de la entidad
   incluye la base `u657666394_alcaldiarosa`, la consulta agrega
   `tipo_comp != 5 AND numerotipo != 916`: quita **todos** los recibos de caja
   (tipo 5) y **todos** los comprobantes número 916 de cualquier tipo, cuando
   la intención parece ser quitar solo el recibo 916. Aplica a todas las
   entidades de esa red (concejo, personería, regalías), no solo a la
   alcaldía.
4. **Débito, crédito y total siempre en $0.00.** La página legacy escribía
   `number_format(0, 2)` en vez de los valores del comprobante.
5. **Las líneas anuladas cuentan como líneas.** Un comprobante cuyas líneas
   están todas con otro estado no sale como "sin contabilización", porque la
   consulta no mira el estado de la línea.
6. **El filtro del concepto es exacto al inicio.** Un comprobante con
   "ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE" en otra parte del concepto
   sí sale.
7. **Varias páginas de reflejar ignoran el consecutivo.**
   `cont-pagonominaver-reflejar.php` (17), `cont-exentos-reflejar.php` (31),
   `cont-liquidarnomina-regrabar.php` (4), `cont-sinsituacion-reflejar.php`
   (20) y `cont-buscasinsituacionegreso.php` (21, que además es una búsqueda)
   no leen `?consecutivo=`, así que abren sin el documento. Los tipos que no
   están entre los 14 del `switch` legacy no tienen página.
8. **Un tipo sin fila en `tipo_comprobante`** sale con el nombre vacío y su
   doble clic no abre nada (en la página legacy daba un error de JavaScript).
9. **Sin tipo escogido entran todos los tipos**, cierre y saldos iniciales
   incluidos.
10. **Los rótulos "Mes inicial" y "Mes final"** pedían fechas, no meses. La
    pantalla nueva dice "Fecha inicial" y "Fecha final".

## Qué cambió

Las filas, su orden, sus textos y los montos (siempre cero) son los mismos.
Cambió lo siguiente:

- **Consultas:** son preparadas. La página legacy metía el tipo de comprobante
  en el SQL tal cual; el servidor ahora exige un código numérico.
- **Fechas:** se validan (fechas reales aaaa-mm-dd). Vacías toman el valor por
  defecto, como en la página legacy; una fecha mal escrita da un aviso en vez
  de un reporte vacío.
- **Permiso:** se exige el de la opción Estado comprobantes.
- **Textos:** en minúscula con mayúscula inicial, como las demás pantallas
  nuevas, y escapados (la página legacy escribía el concepto como HTML).
- **Reflejar:** el botón solo sale en los tipos que tienen página; en la
  página legacy salía en todos y en los demás no hacía nada.
- **Tipo de comprobante:** cambiarlo ya no da un error de JavaScript (la
  página legacy llamaba a una función `validar()` que no existe).
- **Botones:** **Buscar** pasa a la fila de filtros. **Nueva ventana**,
  **Duplicar pantalla** (el legacy abría una ventana vacía, porque usaba una
  variable que nunca se definía) y **Atrás** siguen. **Agenda** y el enlace
  **Cerrar** no pasan, como en las demás pantallas nuevas.

## Cómo se comprobó

Los tests (`tests/Unit/Modules/Contabilidad/ComprobantesSinContabilizacion/`) cubren cada regla y
cada error sobre una base desechable.

Además, se ejecutó la lógica de la página legacy, con sus consultas tal cual,
en el contenedor de la aplicación, y se comparó fila por fila con la clase
nueva en 6.888 casos (4.970 filas) sobre cubarral, san_juan, santa_rosalia y aguas_castillo:
todo el historial, el año en curso y el año, marzo, el 1 de enero y el 31 de
diciembre de 2018 a 2026, con y sin Comprobantes en cero, con y sin la
exclusión de santa_rosalia, sin tipo, con cada tipo usado y con uno
inexistente. Dio **igual en todos los casos**: filas, orden, nombres, fechas,
conceptos, doble clic y página de reflejar.

## Librería Ideal 10 (29 de diciembre de 2026)

La pantalla usa solo las piezas del [stylebook](../stylebook.md). No cambian
las filas, los valores, los permisos ni el Excel. Lo que se ve distinto, por
encima de lo que digan las secciones anteriores sobre textos, colores y botones:

- el botón **Exportar Excel** sale cuando ya hay un informe generado;
- las dos fechas van juntas en **Periodo**, y cada una limita a la otra;
- el botón de los filtros es **Generar**;
- los valores llevan el signo `$`, y los nombres y conceptos se muestran como
  están guardados, en mayúscula;
- lo que falta para generar se señala en cada campo;
- el tipo de comprobante se puede buscar en la lista;
- Reflejar es el botón de la última columna y abre en otra pestaña;
- un tipo que no está en el catálogo avisa al hacer doble clic que no se puede
  abrir, en vez de no hacer nada.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Cálculo | `modules/Contabilidad/ComprobantesSinContabilizacion/`: `ComprobantesSinContabilizacionCalculator`, `ComprobantesSinContabilizacionCriteria`, `ComprobantesSinContabilizacionEntry` |
| Filtros | `ComprobantesSinContabilizacionRequest` |
| Excel | `modules/Contabilidad/EstadoComprobantes/`: `ComprobanteStatusReport`, `ComprobanteStatusSpreadsheet` |
| Controlador | `app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/ComprobantesSinContabilizacionController.php` |
| Ruta | `routes/contabilidad.php`: `contabilidad/herramientas/estado-comprobantes/comprobantes-sin-contabilizacion` |
| Pantalla (stylebook) | `comprobantes_sin_contabilizacion.js`, en `assets/js/Contabilidad/Herramientas/EstadoComprobantes/` |
| Partes comunes | `assets/js/Contabilidad/Herramientas/EstadoComprobantes/comun/informe.js` y `EstadoComprobantesScreen` (la página de cada controlador) |
| Tests | `tests/Unit/Modules/Contabilidad/ComprobantesSinContabilizacion/` |
