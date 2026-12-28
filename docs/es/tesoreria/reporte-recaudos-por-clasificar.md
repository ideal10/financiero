# Reporte de recaudos por clasificar

Esta guía describe el informe **Tesorería › Informes › Reporte de recaudos por
Clasificar**: qué muestra, dónde vive su código, cómo se verificó contra las
páginas legacy que reemplaza (`teso-reporteidentificados.php` y
`teso-reporteidentificadosexcel.php`) y qué comportamientos de esas páginas se
conservan a propósito.

El informe es de solo lectura. La migración **no cambia qué filas salen, en qué
orden ni qué dice el estado**: el resultado es el mismo que el del legacy, con
sus rarezas. Cada una tiene su propia prueba, para que corregirla sea una
decisión explícita de tesorería.

## Qué hace

Lista los recaudos por clasificar (`tesosinidentificar`, movimiento `201`, ver
[recaudo por clasificar](recaudo-por-clasificar.md)) del más nuevo al más viejo
y dice si ya se identificaron (ver [identificar recaudo](identificar-recaudo.md)).

- **Filtros** (`/tesoreria/informes/recaudos-por-clasificar`): fecha inicial,
  fecha final y estado (Todos, Identificado, Por identificar). Se abre en blanco
  y se presiona **Buscar**, como en el legacy: sin fechas lista todos los
  recaudos.
- **Columnas:** No Comprobante (enlace al recaudo), Concepto, Tercero
  (`documento - nombre`), Cuenta bancaria, Fecha, Valor y Estado. Arriba de la
  tabla se ve el número de recaudos y el total del valor.
- **Estado:** `POR IDENTIFICAR` (rojo) o `IDENTIFICADO: <número>` (verde), con el
  número enlazado al ingreso identificado.
- **Excel:** el botón repite la última búsqueda en el servidor y exporta **todas**
  las filas, con las columnas de la pantalla, los filtros en el encabezado y el
  total del valor al final (hoja de listados común, `App\Spreadsheet\ListingSpreadsheet`).
  El legacy exportaba lo que la pantalla había dejado en campos ocultos del
  formulario, sin total.
- **Permiso:** `r` de la opción `tesoreria/informes/tesoreria` ([Informes de Tesorería](informes-tesoreria.md)).
  La página legacy no era una opción del menú sino un enlace de esa pantalla, y
  no revisaba permisos; quien puede abrir Informes Tesorería puede abrir el
  reporte.

## Reglas del informe

Los filtros son los del legacy:

| Fechas dadas | Condición |
|---|---|
| Ninguna | sin condición de fecha |
| Inicial y final | `fecha BETWEEN inicial AND final` |
| Solo inicial | `fecha >= inicial` |
| Solo final | `fecha <= final` |

y el estado, si se elige, `estado = '<estado>'`. Siempre `tipo_mov = '201'` y
`ORDER BY id_recaudo DESC`.

El texto del estado:

- si el estado del recaudo es `S`: `POR IDENTIFICAR`;
- si es cualquier otro: `IDENTIFICADO: ` seguido de la primera fila de
  `SELECT id FROM tesoidentificar WHERE idcomp = <recaudo>` (sin `ORDER BY`).

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Tesoreria/RecaudoPorClasificar/`: `IdentificacionReport` (la consulta y el estado), `IdentificacionReportFilters` (fechas y estado), `IdentificacionReportRow` (una fila y su texto de estado), `IdentificacionReportSpreadsheet` (el Excel) |
| Controlador | `app/Http/Controllers/Tesoreria/Informes/ReporteRecaudosPorClasificarController.php` |
| Ruta | `routes/tesoreria.php`: `tesoreria/informes/recaudos-por-clasificar` |
| Vista | `Vistas/Tesoreria/Informes/ReporteRecaudosPorClasificar/reporte.php` |
| Vue | `assets/js/Tesoreria/Informes/reporte_recaudos_por_clasificar.js` |
| Pruebas | `tests/Unit/Modules/Tesoreria/RecaudoPorClasificar/IdentificacionReport*Test.php` |

## Endpoints

`POST` a `/Tesoreria/Informes/ReporteRecaudosPorClasificar/<método>`; todos
piden el permiso `r`.

| Método | Recibe | Responde |
|---|---|---|
| `getReporte` | `fecha_inicial`, `fecha_final` (Y-m-d), `estado` | JSON: `data` (filas) y `total` |
| `excel` | los mismos filtros | el `.xlsx` con todas las filas |

## Enlaces viejos

- `teso-reporteidentificados.php` (redirigía al informe nuevo) y
  `teso-reporteidentificadosexcel.php` (respondía 410) se eliminaron el 2026-12-20; el
  enlace de Informes de Tesorería apunta al informe nuevo y el Excel sale
  de su botón.

## Cómo se verificó contra la página legacy

Las pruebas arman una base descartable con el esquema real de las tablas y modo
SQL no estricto, como producción.

Además, sobre copias locales de cinco bases se ejecutó la lógica legacy (la
consulta, el cálculo del estado y el nombre del tercero, copiados tal cual de
`teso-reporteidentificados.php`) y `IdentificacionReport`, con los mismos
filtros, y se compararon fila por fila: número, concepto, tercero, cuenta
bancaria, fecha, valor, texto del estado y orden. Cada base se probó sin fechas,
con cada año de 2014 a 2026 (1 de enero a 31 de diciembre), con solo fecha
inicial (1 de julio de cada año) y con solo fecha final (30 de junio de cada
año), y cada uno con estado Todos, `I` y `S`: 40 búsquedas por 3 estados.

| Base | Comparaciones | Filas comparadas | Diferencias | Por identificar | Identificado con número | Identificado sin número |
|---|---|---|---|---|---|---|
| aguas_castillo | 120 | 3.675 | 0 | 84 | 31 | 16 |
| san_juan_alcal | 120 | 1.665 | 0 | 40 | 5 | 21 |
| santa_rosalia_alcal | 120 | 5.160 | 0 | 124 | 44 | 10 |
| cubarral_servicios | 120 | 17.745 | 0 | 342 | 219 | 61 |
| cubarral_alcal | 120 | 69.360 | 0 | 1.006 | 1.229 | 163 |

Las tres últimas columnas cuentan los recaudos de la búsqueda sin filtros.
"Identificado sin número" son los de estado distinto de `S` para los que
`tesoidentificar` no tiene ninguna fila y el texto queda `IDENTIFICADO: `
(ver el punto 2 de los comportamientos conservados).

## Comportamientos conservados

Vienen del legacy y **siguen igual**; se listan para que tesorería decida cuáles
corregir. Todos tienen prueba en `IdentificationReportTest` (el texto del
estado también en `IdentificationReportRowTest`).

1. **Todo lo que no es `S` se llama `IDENTIFICADO`**, también los recaudos
   anulados (`N`) y reversados (`R`): en cubarral_alcal, 118 anulados y 54
   reversados salen como identificados. Como el filtro compara el estado tal
   cual, esos recaudos no aparecen filtrando por Identificado ni por Por
   identificar, solo con Todos.
2. **El número es la primera fila encontrada, sea cual sea.** La consulta no
   tiene `ORDER BY` ni mira el estado ni el movimiento de la identificación, así
   que el número puede ser el de una identificación anulada o reversada aunque el
   recaudo tenga otra activa (37 recaudos en cubarral_alcal, 6 en
   cubarral_servicios), y si no hay ninguna fila el texto queda
   `IDENTIFICADO: ` con el número en blanco: los anulados y reversados de arriba
   y algún recaudo en `I` sin identificación (1 en cubarral_alcal).
3. **Un recaudo por identificar no busca su identificación**, aunque tenga una
   (por ejemplo, una anulada): siempre dice `POR IDENTIFICAR`.
4. **Una fecha final sola filtra** (`fecha <= final`), a diferencia de las
   pantallas de Buscar, donde se ignora.
5. **El tercero se muestra `documento - nombre` aunque no tenga nombre**
   (`999 - `), y el nombre sale de `terceros` como en `buscatercero()`.
6. **Solo el movimiento `201`**: las filas de reversión (`401`) no se listan.

## Qué cambió respecto a las páginas legacy

No cambia lo que se lista. Cambia:

- **Seguridad:** el SQL usa sentencias preparadas (antes el estado se escribía en
  la consulta tal cual llegaba por POST) y el concepto ya no se imprime como HTML
  sin escapar.
- **Permisos:** se revisa el permiso `r` de Informes Tesorería.
- **Fechas:** se piden con el selector de fecha (Y-m-d); una fecha que no sea un
  día real se ignora, donde el legacy armaba una fecha rota con ella.
- **Enlaces:** el número del comprobante abre el recaudo y el del ingreso
  identificado abre el ingreso.
- **Total:** la pantalla y el Excel suman el valor de todas las filas listadas
  (el legacy no tenía total; incluye los recaudos anulados y reversados, por el
  punto 1).
- **Excel:** lo arma el servidor con todas las filas y la hoja de listados
  común, con los filtros en el encabezado, en lugar de reconstruirse a partir de
  campos ocultos de la pantalla. Se descarga como `.xlsx`.
- **Estado en pantalla:** rojo y verde se conservan como insignias.
