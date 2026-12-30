# Comprobantes incompletos y completos

Esta guía describe las pantallas **Comprobantes incompletos**
(`/contabilidad/herramientas/estado-comprobantes/comprobantes-incompletos`) y
**Comprobantes completos**
(`/contabilidad/herramientas/estado-comprobantes/comprobantes-completos`), que
reemplazan a `cont-compincompleto.php` y `cont-compcompleto.php`. Siguen el
mismo camino que los comprobantes descuadrados y los comprobantes sin
contabilización (ver `comprobantes-descuadrados.md` y
`comprobantes-sin-contabilizacion.md`).

La regla de esta migración fue **no cambiar el resultado**. El cálculo nuevo
usa las mismas consultas que las páginas legacy, errores incluidos. Los
errores quedan listados abajo para decidir con contabilidad cuáles corregir, y
cada uno tiene su propio test, así que corregirlo es un cambio deliberado. La
única corrección es el filtro por tipo de comprobante, con el que las dos
páginas legacy fallaban (ver "Qué cambió").

## Qué hacen

Las dos revisan los comprobantes activos del periodo y comparan cada uno con
la suma de sus líneas:

- **Incompletos** lista los comprobantes cuyos totales guardados (débito y
  crédito del encabezado) no coinciden con la suma de **todas** sus líneas, y
  que tienen al menos una línea. Muestra los totales del encabezado y las
  sumas de las líneas ("Débito detalle", "Crédito detalle"). Las sumas salen
  **en rojo** cuando un total del encabezado es menor que su suma y el débito
  del encabezado no es cero, como en la página legacy.
- **Completos** lista los comprobantes cuyas **líneas activas** suman lo mismo
  en débito que en crédito, sin mirar los totales del encabezado. Muestra
  esas sumas.

Las dos tienen fila de total y pintan las filas de 200 en 200 a medida que se
baja.

**Filtros:** fecha inicial y final (por defecto el 1 de enero del año actual y
hoy) y tipo de comprobante (los activos; Incompletos los ordena por nombre y
Completos por código, como sus páginas legacy) o todos. Se pueden ocultar con
la pestaña de la línea que los separa de la tabla.

**Doble clic** sobre una fila: abre el comprobante en otra pestaña
(`/contabilidad/procesos/comprobantes/buscar/{categoría}/{tipo}/{consecutivo}`).

**Reflejar:** abre en otra pestaña la página legacy que vuelve a reflejar el
documento según su tipo, con `?consecutivo={número}`.

La URL queda con los filtros (`?fecha=&fecha2=&tipocomprobante=`) y, abierta
así, busca de una vez.

**Exportar Excel:** descarga un `.xlsx` en la paleta de la interfaz con la
entidad, el título, los filtros y **todas** las filas de la búsqueda (no solo
las que la tabla ya pintó), con las columnas de la tabla y los totales. Se
recalcula en el servidor con los filtros del último **Generar**; sin buscar,
avisa.

## Las páginas legacy

| Página | Ahora |
|---|---|
| `cont-compincompleto.php` | Redirige a la pantalla nueva. Solo se recibía a sí misma por POST. |
| `cont-compcompleto.php` | Redirige a la pantalla nueva. `cont-razsalfin.php` todavía le envía sus fechas (dd/mm/aaaa) y su tipo por POST: la redirección los pasa a la URL nueva (aaaa-mm-dd), que busca de una vez. |
| Menú Estructura (`/contabilidad/herramientas/estado-comprobantes/estructura`) | Sus opciones "Comprobantes incompletos" y "Comprobantes completos" apuntan a las pantallas nuevas, y el botón Atrás vuelve a él. |

El permiso es el de la opción de menú **Estado comprobantes** (`w` en
`cont-estadocomprobantes`), de la que cuelgan las pantallas. Las páginas
legacy no revisaban permisos.

## Cómo calcula

Lo calcula `Modules\Contabilidad\TotalesComprobantes\ComprobanteTotalsCalculator`
(`incomplete()` y `complete()`), con las consultas legacy:

- comprobantes activos (`estado = '1'`) con fecha entre las dos del filtro,
  ordenados **solo por tipo**;
- para cada uno, la suma de débitos y créditos de sus líneas, una consulta
  por comprobante como en la página legacy, para que las sumas (y las
  comparaciones con ellas) den igual hasta el último decimal;
- Incompletos suma todas las líneas; Completos solo las de `estado = '1'`;
- Completos deja por fuera los tipos 1, 2, 3, 4, 5, 10 y 11.

El nombre del tipo, y la categoría y el código con que se abre el
comprobante, salen de la primera fila de `tipo_comprobante` cuyo código es el
tipo como número (Completos toma la primera por código, como su página
legacy).

## Errores de la lógica legacy que se conservaron

Se dejaron tal cual para que los resultados sean los mismos. Conviene
revisarlos con contabilidad:

1. **Dentro de un tipo no hay orden.** Las consultas ordenan solo por tipo, así
   que los comprobantes de un mismo tipo salen en el orden en que MariaDB los
   lee. La pantalla nueva usa la misma consulta y da el mismo orden.
2. **Incompletos suma las líneas anuladas.** La suma no mira el estado de la
   línea, así que una línea anulada puede hacer que un comprobante cuadrado
   salga como incompleto, o al revés.
3. **Completos no mira los totales del encabezado.** "Completo" solo quiere
   decir que las líneas activas cuadran entre sí; un comprobante cuyo
   encabezado no coincide con sus líneas sale igual.
4. **Un comprobante sin líneas activas sale como completo,** con débito y
   crédito en $0.00 (las dos sumas son vacías y la página legacy las tomaba
   como iguales).
5. **Completos deja por fuera el tipo 11.** La página legacy escribía
   `tipo_comp != '11x'`, que MariaDB compara como el número 11.
6. **La comparación es exacta.** Un total que difiere de la suma de las líneas
   en una fracción de centavo (por redondeo de los decimales guardados) cuenta
   como distinto, aunque en pantalla los dos se vean iguales.
7. **Incompletos refleja el tipo 6** con `cont-egresos-multicuenta-reflejarccpet.php`,
   y las demás pantallas con `cont-girarcheques-reflejar.php`. Los tipos que
   no están en el `switch` legacy no tienen página.
8. **Un tipo sin fila en `tipo_comprobante`** sale con el nombre vacío y su
   doble clic no abre nada (en la página legacy daba un error de JavaScript).

## Qué cambió

Las filas, su orden, sus textos, los montos, la marca roja y los totales son
los mismos. Cambió lo siguiente:

- **Filtro por tipo de comprobante:** ahora funciona. En Incompletos, la página
  legacy agregaba `cab.tipo_comp` a una consulta que no tenía ese alias, la
  consulta fallaba en silencio y la tabla salía vacía. En Completos, la página
  legacy unía los textos con `+=` y en PHP 8 se caía a mitad de la página. En
  Completos el tipo se suma a las exclusiones de arriba, así que escoger un
  tipo excluido no lista nada.
- **Consultas:** son preparadas. Las páginas legacy metían el tipo de
  comprobante en el SQL tal cual; el servidor ahora exige un código numérico.
- **Fechas:** se validan (fechas reales aaaa-mm-dd). Vacías toman el valor por
  defecto; una fecha mal escrita da un aviso en vez de un reporte vacío.
- **Permiso:** se exige el de la opción Estado comprobantes.
- **Textos:** en minúscula con mayúscula inicial, como las demás pantallas
  nuevas, y escapados (las páginas legacy escribían el concepto como HTML).
- **Reflejar:** el botón solo sale en los tipos que tienen página.
- **Tipo de comprobante:** cambiarlo ya no da un error de JavaScript (las
  páginas legacy llamaban a una función `validar()` que no existe).
- **Botones:** como en las demás pantallas nuevas: **Buscar** en la fila de
  filtros, **Nueva ventana**, **Duplicar pantalla** y **Atrás**.

## Cómo se comprobó

Los tests (`tests/Unit/Modules/Contabilidad/TotalesComprobantes/`) cubren cada regla y cada
error sobre una base desechable.

Además, se ejecutó la lógica de las páginas legacy, con sus consultas tal
cual, y se comparó fila por fila con la clase nueva en las seis bases
locales (aguas_castillo, cubarral, cubarral_servicios, financiero,
santa_rosalia y san_juan): cada año con comprobantes sin tipo, y el último
año con cada tipo usado (con el filtro de tipo legacy corregido como se
describe arriba). Se compararon filas, orden, nombres, fechas, conceptos,
montos, marca roja, doble clic, página de reflejar y totales. Los resultados
están en "Resultado de la comparación".

## Resultado de la comparación

380 casos por pantalla en las seis bases, con cero diferencias al final:

| Pantalla | Filas legacy comparadas | Diferencias |
|---|---:|---:|
| Incompletos (con la fila de total) | 1.403.824 | 0 |
| Completos (con la fila de total) | 1.656.287 | 0 |

En la primera pasada, 4 casos de Incompletos salieron distintos, y al
repetirlos dieron cero diferencias:

- **1 caso (cubarral, 2026):** la base local está viva y entraron
  comprobantes entre la consulta legacy y la nueva.
- **3 casos (aguas_castillo 2025 y cubarral_servicios 2019):** un comprobante
  cuyo total del encabezado está a una fracción de centavo de la suma de sus
  líneas. MariaDB no siempre suma las líneas en el mismo orden, así que el
  último decimal de la suma puede cambiar de una consulta a otra. Con eso
  cambian el redondeo del centavo y la marca roja, y pasa igual en la página
  legacy de una carga a otra. Las dos versiones usan la misma consulta.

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
- en Incompletos, el detalle que iba en letra roja marca ahora toda la fila en
  rojo ("Detalle por revisar" en la leyenda);
- el tipo de comprobante se puede buscar en la lista;
- Reflejar es el botón de la última columna y abre en otra pestaña;
- un tipo que no está en el catálogo avisa al hacer doble clic que no se puede
  abrir, en vez de no hacer nada.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Cálculo | `modules/Contabilidad/TotalesComprobantes/`: `ComprobanteTotalsCalculator`, `ComprobanteTotalsEntry`, `ComprobanteTotalsResult` |
| Tipos de comprobante | `modules/Contabilidad/TipoComprobanteCatalog.php` |
| Filtros | `modules/Contabilidad/ComprobanteReportRequest.php`, `ComprobanteReportCriteria.php` |
| Excel | `modules/Contabilidad/EstadoComprobantes/`: `ComprobanteStatusReport`, `ComprobanteStatusSpreadsheet` |
| Controladores | `app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/ComprobantesIncompletosController.php`, `ComprobantesCompletosController.php` |
| Rutas | `routes/contabilidad.php`: `.../comprobantes-incompletos` y `.../comprobantes-completos` |
| Pantalla (stylebook) | `comprobantes_incompletos.js`, `comprobantes_completos.js`, en `assets/js/Contabilidad/Herramientas/EstadoComprobantes/` |
| Partes comunes | `assets/js/Contabilidad/Herramientas/EstadoComprobantes/comun/informe.js` y `EstadoComprobantesScreen` (la página de cada controlador) |
| Tests | `tests/Unit/Modules/Contabilidad/TotalesComprobantes/` |
