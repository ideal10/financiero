# Comprobantes descuadrados por centros de costo

Esta guía describe la pantalla **Comprobantes descuadrados por centros de
costo**
(`/contabilidad/herramientas/estado-comprobantes/comprobantes-descuadrados-centro-costo`),
que reemplaza a `cont-compdescuadradoscc.php`. Sigue el mismo camino que
**Comprobantes descuadrados** (ver `comprobantes-descuadrados.md`), con la que
comparte filtros.

La regla de esta migración fue **no cambiar el resultado**. El cálculo nuevo
usa las mismas consultas que la página legacy, con todas sus rarezas, incluido
el error de la fecha final. Quedan listadas abajo para decidir con
contabilidad cuáles corregir, y cada una tiene su propio test, así que
corregirla es un cambio deliberado.

## Qué hace

Revisa los comprobantes activos del periodo, agrupando sus líneas por centro
de costo, y lista cada grupo que:

- tiene débitos y créditos distintos, redondeados a centavos, o
- tiene un centro de costo que no mide dos caracteres (vacío incluido).

Cada fila muestra el tipo de comprobante, el número, la fecha, el concepto, el
centro de costo y el débito y crédito de ese centro de costo. Al final va el
total de débitos y créditos de las filas. La tabla pinta las filas de 100 en
100 a medida que se baja.

La página legacy tenía además otras dos revisiones, una para comprobantes con
una línea de cuenta vacía ("CUENTA NO EXISTE ''") y otra para comprobantes sin
líneas ("EL COMPROBANTE NO TIENE MOVIMIENTOS"). **Nunca mostraban nada**, por
el error 1 de abajo, y la pantalla nueva las conserva igual.

**Filtros:** fecha inicial y final (por defecto el 1 de enero del año actual y
hoy, como la página legacy) y tipo de comprobante (los activos, por nombre), o
todos.

**Doble clic** sobre una fila: abre el comprobante en otra pestaña
(`/contabilidad/procesos/comprobantes/buscar/{categoría}/{tipo}/{consecutivo}`).

**Reflejar**: abre en otra pestaña la página legacy que vuelve a reflejar el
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
| `cont-compdescuadradoscc.php` | Redirige a la pantalla nueva. Solo se recibía a sí misma por POST. |
| Menú Estructura (`/contabilidad/herramientas/estado-comprobantes/estructura`) | Su opción "Comprobantes descuadrados por centros de costo" apunta a la pantalla nueva, y a él vuelve el botón Atrás. |

El permiso es el de la opción de menú **Estado comprobantes** (`w` en
`cont-estadocomprobantes`), de la que cuelga la pantalla. La página legacy no
revisaba permisos.

## Cómo calcula

Lo calcula
`Modules\Contabilidad\ComprobantesDescuadradosCentroCosto\ComprobantesDescuadradosCentroCostoCalculator`,
con las tres consultas legacy tal cual, sobre `comprobante_cab` y
`comprobante_det`:

- comprobantes activos (`estado = '1'`) con fecha entre las dos del filtro
  (en la segunda y la tercera consulta, la fecha final va como `dd/mm/aaaa`;
  ver el error 1);
- el encabezado se une con las líneas solo por tipo y número;
- la primera consulta agrupa por comprobante y centro de costo;
- con tipo escogido, se compara con `LIKE` contra el tipo del comprobante;
- orden: tipo de comprobante y número, en cada una de las tres listas. Los
  centros de costo de un mismo comprobante salen en el orden que dé la base
  de datos.

Los totales suman las filas de las dos primeras listas.

## Errores de la lógica legacy que se conservaron

Se dejaron tal cual para que los resultados sean los mismos. Conviene
revisarlos con contabilidad:

1. **Las revisiones de cuenta vacía y de comprobantes sin líneas nunca
   encuentran nada.** Después de la primera consulta, la página legacy
   reemplazaba la fecha final por la del formulario (`$fechaf2 =
   $_POST['fecha2']`, en `dd/mm/aaaa`). La segunda y la tercera consulta
   comparan `fecha BETWEEN 'aaaa-mm-dd' AND 'dd/mm/aaaa'`; MariaDB no puede
   leer `dd/mm/aaaa` como fecha y la comparación nunca se cumple. Es el mismo
   error de Comprobantes descuadrados, que también se conserva. Los errores 2
   a 4 solo se verían si se corrige este.
2. **Las filas de cuenta vacía y sin líneas salían corridas una columna.**
   No tenían celda de centro de costo, así que el débito caía bajo "CC" y el
   crédito bajo "Débito". La pantalla nueva las pondría en su columna.
3. **La fila de cuenta vacía lleva los montos de una sola línea**, la que
   escoja la base de datos, y los suma a los totales. Un comprobante con una
   línea de cuenta vacía y un centro de costo descuadrado saldría dos veces y
   sumaría dos veces.
4. **La fila sin líneas muestra $0.00** porque leía una columna que la
   consulta no trae.
5. **Los totales no miden el descuadre.** Suman todas las filas listadas,
   también las que salen solo por el centro de costo (cuadradas), así que
   mezclan montos de grupos cuadrados con los de grupos descuadrados.
6. **Un comprobante cuadrado con sus partidas en centros de costo distintos
   sale una vez por centro de costo** (por ejemplo, débito en 01 y crédito en
   02). Es lo que el reporte busca si cada centro de costo debe cuadrar por sí
   solo; si no, son falsos positivos.
7. **La revisión del centro de costo solo mira el largo.** Un código de dos
   caracteres que no existe en el catálogo de centros de costo pasa; el largo
   se mide en bytes.
8. **El botón Reflejar de un tipo sin página abre la del comprobante
   anterior.** La página legacy escogía la página con un `switch` que solo
   conoce 14 tipos (2, 3, 4, 5, 6, 11, 12, 14, 17, 20, 21, 26, 28 y 31) y no la
   limpiaba entre filas. Si es la primera fila, no tiene ninguna (abre la
   misma pantalla vacía).
9. **Varias páginas de reflejar ignoran el consecutivo.**
   `cont-pagonominaver-reflejar.php` (17), `cont-exentos-reflejar.php` (31),
   `cont-liquidarnomina-regrabar.php` (4), `cont-sinsituacion-reflejar.php`
   (20) y `cont-buscasinsituacionegreso.php` (21) no leen `?consecutivo=`.
10. **Un comprobante con el encabezado repetido suma doble.** Si
    `comprobante_cab` tiene dos filas activas del mismo comprobante, cada
    centro de costo sale con débitos y créditos al doble.
11. **"CUENTA NO EXISTE" solo detecta la cuenta vacía**, y entre comillas va
    siempre `''`.
12. **"Estado: ACTIVO" siempre.** La consulta solo trae comprobantes activos,
    así que "PASIVO" nunca sale.
13. **El tipo de comprobante se compara de tres formas.** El filtro usa `LIKE`
    como texto (`05` no encuentra el tipo 5); el nombre de las filas de centro
    de costo y de cuenta vacía se busca como número, y el de las sin líneas
    como texto.
14. **Un tipo sin fila en `tipo_comprobante`** sale con el nombre vacío y su
    doble clic no abre nada (en la página legacy daba un error de JavaScript).
15. **Sin tipo escogido entran todos los tipos**, cierre y saldos iniciales
    incluidos.
16. **Los rótulos "Mes inicial" y "Mes final"** pedían fechas, no meses. La
    pantalla nueva dice "Fecha inicial" y "Fecha final".

## Qué cambió

Las filas, su orden, sus textos, sus montos y los totales son los mismos.
Cambió lo siguiente:

- **Consultas:** son preparadas. La página legacy metía el tipo de comprobante
  en el SQL tal cual; el servidor ahora exige un código numérico.
- **Fechas:** se validan (fechas reales aaaa-mm-dd). Vacías toman el valor por
  defecto; una fecha mal escrita da un aviso en vez de un reporte vacío.
- **Permiso:** se exige el de la opción Estado comprobantes.
- **Textos:** en minúscula con mayúscula inicial, como las demás pantallas
  nuevas.
- **Restos de la página legacy que no hacían nada:** el `onChange="validar()"`
  del tipo de comprobante (una función que no existía), la consulta de
  `buscacuenta()` sobre una cuenta que el formulario no envía y la de
  `vigencia_usuarios()`, cuyo resultado no se usaba. **Duplicar pantalla**
  abría una ventana vacía (usaba una variable que nunca se definía); ahora
  duplica.
- **Botones:** **Buscar** pasa a la fila de filtros. **Nueva ventana**,
  **Duplicar pantalla** y **Atrás** siguen.

## Cómo se comprobó

Los tests (`tests/Unit/Modules/Contabilidad/ComprobantesDescuadradosCentroCosto/`) cubren
cada regla y cada rareza sobre una base desechable.

Además, se ejecutó la lógica de la página legacy, con su SQL tal cual, y se
comparó fila por fila con la clase nueva en 84 casos sobre las seis bases
locales (financiero, san_juan, cubarral, cubarral_servicios, aguas_castillo y
santa_rosalia): el historial completo (en las cuatro primeras), los dos
últimos años y su marzo, sin tipo y con los tipos 5 y 28. Dio **igual en
todos los casos**: filas, nombres, textos, centros de costo, montos, totales
y página de reflejar, y las revisiones de cuenta vacía y sin líneas no
encontraron nada en ninguno.

## Lentitud

La primera consulta une `comprobante_cab` con `comprobante_det` por tipo y
número. En cubarral_servicios y aguas_castillo un año tarda de 10 a 16
segundos y el historial completo varios minutos, igual que en la página
legacy, que usa la misma consulta. Falta revisar si un índice en
`comprobante_det (tipo_comp, numerotipo)` lo resuelve; sería un cambio de
esquema aparte.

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
| Cálculo | `modules/Contabilidad/ComprobantesDescuadradosCentroCosto/`: `ComprobantesDescuadradosCentroCostoCalculator`, `ComprobantesDescuadradosCentroCostoEntry`, `DescuadreCentroCosto`, `ComprobantesDescuadradosCentroCostoResult` |
| Filtros | `Modules\Contabilidad\ComprobantesDescuadrados\ComprobantesDescuadradosRequest` y `ComprobantesDescuadradosCriteria`, compartidos con Comprobantes descuadrados |
| Excel | `modules/Contabilidad/EstadoComprobantes/`: `ComprobanteStatusReport`, `ComprobanteStatusSpreadsheet` |
| Controlador | `app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/ComprobantesDescuadradosCentroCostoController.php` |
| Ruta | `routes/contabilidad.php`: `contabilidad/herramientas/estado-comprobantes/comprobantes-descuadrados-centro-costo` |
| Pantalla (stylebook) | `comprobantes_descuadrados_centro_costo.js`, en `assets/js/Contabilidad/Herramientas/EstadoComprobantes/` |
| Partes comunes | `assets/js/Contabilidad/Herramientas/EstadoComprobantes/comun/informe.js` y `EstadoComprobantesScreen` (la página de cada controlador) |
| Tests | `tests/Unit/Modules/Contabilidad/ComprobantesDescuadradosCentroCosto/` |
