# Comparar valor banco - egreso neto

Esta guía describe la pantalla **Comparar valor banco - egreso neto**
(`/contabilidad/herramientas/estado-comprobantes/comparar-banco-egreso`),
que reemplaza a `cont-comparabancoegreso.php`. Sigue el mismo camino que las
demás pantallas de Estado comprobantes (ver
`comprobantes-sin-contabilizacion.md`).

La regla de esta migración fue **no cambiar el resultado**. El cálculo nuevo
usa las mismas consultas que la página legacy, errores incluidos. Los errores
quedan listados abajo para decidir con contabilidad cuáles corregir, y cada
uno tiene su propio test, así que corregirlo es un cambio deliberado.

## Qué hace

Lista los egresos de tesorería (`tesoegresos`, movimiento 201) con fecha en el
periodo y, para cada uno, compara el **valor de pago** de tesorería con la
**suma de los créditos a bancos** (cuentas que empiezan por 11) de su
comprobante contable tipo 6.

Cada fila muestra el id del egreso, la fecha, el medio de pago (SSF o CSF), el
concepto, el valor de tesorería, el de contabilidad y la diferencia, con el
formato de la página legacy (`$1.234,56`). La tabla pinta las filas de 100 en
100 a medida que se baja. No hay totales, como en la página legacy.

**Convenciones** (color de la fila; si aplican varias, gana la última). La
leyenda va a la derecha del título de la tabla, con un punto de color por
estado, y cada fila marcada lleva un fondo pastel y una franja del color en su
borde izquierdo:

1. **Diferencias:** los dos valores, redondeados a dos decimales, no son
   iguales.
2. **Reversado:** el egreso está reversado (`R`) y su comprobante está activo.
3. **Anulado:** el egreso está anulado (`N`), o el comprobante no está activo
   o no existe.
4. **SSF:** la orden de pago es sin situación de fondos (`medio_pago = 2`).

**Filtros:** fecha inicial y final, por defecto el 1 de enero del año actual y
hoy, como la página legacy. Se pueden ocultar con la pestaña de la línea que
los separa de la tabla.

**Doble clic** sobre una fila: abre el comprobante en otra pestaña
(`/contabilidad/procesos/comprobantes/buscar/{categoría}/{tipo}/{consecutivo}`).

La URL queda con los filtros (`?fecha=&fecha2=`) y, abierta así, compara de
una vez.

## Las páginas legacy

| Página | Ahora |
|---|---|
| `cont-comparabancoegreso.php` | Redirige a la pantalla nueva. Solo se recibía a sí misma por POST. |
| Menú Comparación (`/contabilidad/herramientas/estado-comprobantes/comparacion`) | Su opción "Comparar valor banco - egreso neto" apunta a la pantalla nueva, y el botón Atrás vuelve a él. |

El permiso es el de la opción de menú **Estado comprobantes** (`w` en
`cont-estadocomprobantes`), de la que cuelga la pantalla. La página legacy no
revisaba permisos.

## Cómo calcula

Lo calcula
`Modules\Contabilidad\ComparacionBancoEgreso\ComparacionBancoEgresoCalculator`, con
las consultas legacy tal cual:

- egresos con `tipo_mov = '201'` y fecha entre las dos del filtro, en el orden
  en que la base los lee (la consulta no tiene `ORDER BY`; en la práctica, por
  id de egreso);
- medio de pago: la primera fila de `tesoordenpago` de la orden del egreso, de
  cualquier movimiento; SSF si es 2, CSF en otro caso;
- contabilidad: `SUM(valcredito)` de las líneas tipo 6 con el número del
  egreso y cuenta que empieza por 11, unidas al encabezado por tipo y número;
- el comprobante se abre con la primera fila de `tipo_comprobante` cuyo código
  es 6 como número.

## Errores de la lógica legacy que se conservaron

1. **La suma no tiene `GROUP BY`.** Siempre devuelve una fila: sin líneas de
   banco la suma queda en cero y el estado del comprobante vacío, así que el
   egreso sale **Anulado** aunque el comprobante exista (por ejemplo, si no
   tiene línea de banco).
2. **Encabezados repetidos multiplican el valor.** Si el comprobante tiene dos
   encabezados con el mismo tipo y número, cada línea se cuenta dos veces. El
   estado leído es el del encabezado que la base une primero.
3. **Solo cuentan créditos.** Un débito a bancos en el comprobante no resta.
4. **El medio de pago no mira el movimiento.** Se toma la primera fila de la
   orden de pago, sea la original (201) o la reversión (401).
5. **SSF tapa todo.** Un egreso SSF anulado, reversado o con diferencias sale
   solo como SSF.

## Qué cambió

Las filas, su orden, sus textos, sus montos, sus colores y el doble clic son
los mismos. Cambió lo siguiente:

- **Consultas:** son preparadas.
- **Fechas:** se validan (fechas reales aaaa-mm-dd); una fecha mal escrita da
  un aviso en vez de un reporte vacío.
- **Permiso:** se exige el de la opción Estado comprobantes.
- **Textos:** el concepto va en minúscula con mayúscula inicial, como las
  demás pantallas nuevas, y escapado (la página legacy lo escribía como HTML).
  La columna "Id Recaudo" se llama "Id egreso", que es lo que muestra.
- **Botones:** **Comparar** pasa a la fila de filtros. **Nuevo**, **Nueva
  ventana**, **Duplicar pantalla** y **Atrás** siguen. El enlace **Cerrar**
  (que llevaba a presupuesto) no pasa, como en las demás pantallas nuevas.
  La página legacy no tenía Excel (su función estaba vacía) y la nueva
  tampoco.
- **Colores:** los cuatro estados son los mismos, pero en tonos de la paleta
  de la interfaz (fondo pastel y franja a la izquierda) en vez de los fondos
  saturados de la página legacy, cuya leyenda además usaba un naranja
  (`f96831`) distinto al de la fila (`d96831`).
- **Recarga al cambiar el tamaño de la ventana:** la página legacy se
  recargaba para alinear sus dos tablas; la nueva usa una sola tabla.

## Cómo se comprobó

Los tests (`tests/Unit/Modules/Contabilidad/ComparacionBancoEgreso/`) cubren cada regla
y cada error sobre una base desechable.

Además, se ejecutó la lógica de la página legacy, con sus consultas tal cual,
en el contenedor de la aplicación, y se comparó fila por fila con la clase
nueva en 174 casos (48.536 filas) sobre financiero, san_juan, cubarral
(alcaldía y servicios), aguas_castillo y santa_rosalia: todo el historial, y
el año, marzo y el 31 de diciembre de 2018 a 2026, más un rango invertido.
Dio **igual en todos los casos**: filas, orden, medio de pago, conceptos,
montos formateados, color y doble clic. Salieron filas de todos los colores.

## Librería Ideal 10 (29 de diciembre de 2026)

La pantalla usa solo las piezas del [stylebook](../stylebook.md). No cambian
las filas, los valores, los permisos ni el Excel. Lo que se ve distinto, por
encima de lo que digan las secciones anteriores sobre textos, colores y botones:

- las dos fechas van juntas en **Periodo**, y cada una limita a la otra;
- el botón de los filtros es **Generar**;
- los valores llevan el signo `$`, y los nombres y conceptos se muestran como
  están guardados, en mayúscula;
- lo que falta para generar se señala en cada campo;
- las filas se marcan con los tonos de la librería, y la leyenda va a la
  derecha del título: Diferencias en ámbar, Reversado en azul, SSF en
  verde y Anulado en rojo;
- la tabla tiene una sola fila de encabezados, así que cada columna de valor
  dice de dónde es ("Valor tesorería", "Valor contabilidad");
- esta pantalla sigue sin exportar a Excel.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Cálculo | `modules/Contabilidad/ComparacionBancoEgreso/`: `ComparacionBancoEgresoCalculator`, `ComparacionBancoEgresoCriteria`, `ComparacionBancoEgresoEntry`, `ComparacionBancoEgresoStatus` |
| Filtros | `Modules\Contabilidad\ComprobanteReportRequest::dateRange()` |
| Controlador | `app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/CompararBancoEgresoController.php` |
| Ruta | `routes/contabilidad.php`: `contabilidad/herramientas/estado-comprobantes/comparar-banco-egreso` |
| Pantalla (stylebook) | `comparar_banco_egreso.js`, en `assets/js/Contabilidad/Herramientas/EstadoComprobantes/` |
| Partes comunes | `assets/js/Contabilidad/Herramientas/EstadoComprobantes/comun/informe.js` y `EstadoComprobantesScreen` (la página de cada controlador) |
| Tests | `tests/Unit/Modules/Contabilidad/ComparacionBancoEgreso/` |
