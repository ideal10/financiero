# Comprobantes descuadrados

Esta guía describe la pantalla **Comprobantes descuadrados**
(`/contabilidad/herramientas/estado-comprobantes/comprobantes-descuadrados`),
que reemplaza a `cont-compdescuadrados.php`. Sigue el mismo camino que el
balance de prueba y los auxiliares (ver `balance-prueba.md` y
`movimientos-periodo.md`).

La regla de esta migración fue **no cambiar el resultado**. El cálculo nuevo
usa las mismas consultas que la página legacy, rarezas incluidas. Las rarezas
quedan listadas abajo para decidir con contabilidad cuáles corregir, y cada una
tiene su propio test, así que corregirla es un cambio deliberado.

## Qué hace

Lista los comprobantes activos del periodo que están **descuadrados**: los
que tienen débitos y créditos distintos, redondeados a centavos.

La página legacy tenía además otras dos revisiones, una para comprobantes con
una línea de cuenta vacía ("CUENTA NO EXISTE ''") y otra para comprobantes sin
líneas ("EL COMPROBANTE NO TIENE MOVIMIENTOS"). **Nunca mostraban nada**, por
el error 1 de abajo, y la pantalla nueva las conserva igual.

Cada fila muestra el tipo de comprobante, el número, la fecha, el concepto, el
débito y el crédito. Al final va el total de débitos y créditos. La tabla pinta
las filas de 200 en 200 a medida que se baja.

**Filtros:** fecha inicial y final (por defecto el 1 de enero del año actual y
hoy, como la página legacy) y tipo de comprobante (los activos, por nombre), o
todos.

**Doble clic** sobre un comprobante descuadrado: lo abre en otra pestaña
(`/contabilidad/procesos/comprobantes/buscar/{categoría}/{tipo}/{consecutivo}`).

**Reflejar**: abre en otra pestaña la página legacy
que vuelve a reflejar el documento según su tipo, con `?consecutivo={número}`.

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
| `cont-compdescuadrados.php` | Redirige a la pantalla nueva. Solo se recibía a sí misma con `?consecutivo=`, que no usaba. |
| `cont-estadoComprobantesEstructura.php` | Redirige al menú Estructura nuevo (`/contabilidad/herramientas/estado-comprobantes/estructura`), cuya opción "Comprobantes descuadrados" apunta a la pantalla nueva y al que vuelve su botón Atrás. |
| `cont-compdescuadradoscc.php` | Es otra pantalla (por centro de costo); ver `comprobantes-descuadrados-centro-costo.md`. |

El permiso es el de la opción de menú **Estado comprobantes** (`w` en
`cont-estadocomprobantes`), de la que cuelga la pantalla. La página legacy no
revisaba permisos.

## Cómo calcula

Lo calcula `Modules\Contabilidad\ComprobantesDescuadrados\ComprobantesDescuadradosCalculator`,
con las tres consultas legacy tal cual, sobre `comprobante_cab` y
`comprobante_det`:

- comprobantes activos (`estado = '1'`) con fecha entre las dos del filtro
  (en la segunda y la tercera consulta, la fecha final va como `dd/mm/aaaa`;
  ver el error 1);
- el encabezado se une con las líneas solo por tipo y número;
- con tipo escogido, se compara con `LIKE` contra el tipo del comprobante;
- orden: tipo de comprobante y número, en cada una de las tres listas.

Los totales suman las filas de las dos primeras listas.

## Errores de la lógica legacy que se conservaron

Se dejaron tal cual para que los resultados sean los mismos. Conviene
revisarlos con contabilidad:

1. **Las revisiones de cuenta vacía y de comprobantes sin líneas nunca
   encuentran nada.** Después de la primera consulta, la página legacy
   reemplazaba la fecha final por la del formulario (`$fechaf2 =
   $_POST['fecha2']`, en `dd/mm/aaaa`). La segunda y la tercera consulta
   comparan `fecha BETWEEN 'aaaa-mm-dd' AND 'dd/mm/aaaa'`, MariaDB no puede
   leer `dd/mm/aaaa` como fecha y la comparación nunca se cumple. Sin el
   error, en todo el historial saldrían 1.225 comprobantes sin líneas en
   cubarral, 109 en san_juan y 291 en santa_rosalia (casi todos
   liquidaciones de recaudo por transferencia, tipo 28), y uno con cuenta
   vacía en cubarral. Los errores 5 a 9 solo se verían si se corrige este.
2. **El botón Reflejar de un tipo sin página abre la del comprobante anterior.**
   La página legacy escogía la página con un `switch` que solo conoce 14 tipos
   (2, 3, 4, 5, 6, 11, 12, 14, 17, 20, 21, 26, 28 y 31) y no la limpiaba entre
   filas. Un comprobante de otro tipo hereda la página del descuadrado
   anterior, y si es el primero no tiene ninguna (abre la misma pantalla
   vacía). En cubarral, los dos comprobantes contables manuales (16)
   descuadrados abren `cont-girarcheques-reflejar.php`, la de egresos.
3. **Varias páginas de reflejar ignoran el consecutivo.**
   `cont-pagonominaver-reflejar.php` (17), `cont-exentos-reflejar.php` (31),
   `cont-liquidarnomina-regrabar.php` (4), `cont-sinsituacion-reflejar.php`
   (20) y `cont-buscasinsituacionegreso.php` (21, que además es una búsqueda)
   no leen `?consecutivo=`, así que abren sin el documento.
4. **Un comprobante con el encabezado repetido suma doble.** Si
   `comprobante_cab` tiene dos filas activas del mismo comprobante, sus
   débitos y créditos salen al doble. Uno descuadrado sale con la diferencia
   duplicada; uno cuadrado sigue cuadrado. La fecha y el concepto son los de
   una de las dos filas, la que escoja la base de datos.
5. **La fila de cuenta vacía lleva los montos de una sola línea**, la que
   escoja la base de datos, no los del comprobante. Esos montos se suman a los
   totales, así que los totales mezclan diferencias de comprobantes con montos
   sueltos de líneas.
6. **Un comprobante descuadrado con una línea de cuenta vacía sale dos veces**
   (en la primera y en la segunda lista) y suma dos veces en los totales.
7. **"CUENTA NO EXISTE" solo detecta la cuenta vacía.** Una cuenta que no
   está en el catálogo no sale; y entre comillas va siempre la cuenta vacía
   (`''`).
8. **"Estado: ACTIVO" siempre.** La consulta solo trae comprobantes activos,
   así que "PASIVO" nunca sale (y no es un estado de comprobante).
9. **El tipo de comprobante se compara de tres formas.** El filtro usa `LIKE`
   como texto (un código `05` no encontraría el tipo 5); el nombre de los
   descuadrados y de cuenta vacía se busca como número (`05` = 5), y el de los
   sin líneas como texto (`05` ≠ 5, saldría sin nombre). En las tres bases
   locales ningún código tiene ceros a la izquierda, así que hoy no se nota.
10. **Un tipo sin fila en `tipo_comprobante`** sale con el nombre vacío y su
   doble clic no abre nada (en la página legacy daba un error de JavaScript).
11. **Sin tipo escogido entran todos los tipos**, cierre y saldos iniciales
    incluidos.
12. **Los rótulos "Mes inicial" y "Mes final"** pedían fechas, no meses. La
    pantalla nueva dice "Fecha inicial" y "Fecha final".

## Qué cambió

Las filas, el orden, los textos y los montos son los mismos. Cambió lo
siguiente:

- **Consultas:** son preparadas. La página legacy metía el tipo de comprobante
  en el SQL tal cual; el servidor ahora exige un código numérico.
- **Fechas:** se validan (fechas reales aaaa-mm-dd). Vacías toman el valor por
  defecto, como en la página legacy; una fecha mal escrita da un aviso en vez
  de un reporte vacío.
- **Permiso:** se exige el de la opción Estado comprobantes.
- **Textos:** en minúscula con mayúscula inicial, como las demás pantallas
  nuevas (la página legacy los pasaba a mayúsculas).
- **Botones:** **Buscar** pasa a la fila de filtros. **Nueva ventana**,
  **Duplicar pantalla** (el legacy abría una ventana vacía, porque usaba una
  variable que nunca se definía) y **Atrás** siguen.

## Cómo se comprobó

Los tests (`tests/Unit/Modules/Contabilidad/ComprobantesDescuadrados/`) cubren cada regla y
cada rareza sobre una base desechable.

Además se ejecutó la página legacy original, con su HTML, en el contenedor de
la aplicación, y se comparó fila por fila con la clase nueva en 420 casos
sobre cubarral, san_juan y santa_rosalia: todo el historial, el año en curso
y el año, marzo y el 31 de diciembre de seis años, sin tipo, con los tipos
5, 6, 11, 16 y 28 y con uno inexistente. Dio **igual en todos los casos**:
filas, orden, nombres, textos, montos, totales, doble clic y página de
reflejar.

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
| Cálculo | `modules/Contabilidad/ComprobantesDescuadrados/`: `ComprobantesDescuadradosCalculator`, `ComprobantesDescuadradosCriteria`, `ComprobantesDescuadradosEntry`, `DescuadreComprobante`, `ComprobantesDescuadradosResult` |
| Filtros | `ComprobantesDescuadradosRequest` |
| Excel | `modules/Contabilidad/EstadoComprobantes/`: `ComprobanteStatusReport`, `ComprobanteStatusSpreadsheet` |
| Controlador | `app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/ComprobantesDescuadradosController.php` |
| Ruta | `routes/contabilidad.php`: `contabilidad/herramientas/estado-comprobantes/comprobantes-descuadrados` |
| Pantalla (stylebook) | `comprobantes_descuadrados.js`, en `assets/js/Contabilidad/Herramientas/EstadoComprobantes/` |
| Partes comunes | `assets/js/Contabilidad/Herramientas/EstadoComprobantes/comun/informe.js` y `EstadoComprobantesScreen` (la página de cada controlador) |
| Tests | `tests/Unit/Modules/Contabilidad/ComprobantesDescuadrados/` |
