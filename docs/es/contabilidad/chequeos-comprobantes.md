# Chequeos de comprobantes: cuentas no auxiliares, cuentas no existentes, cabeceras repetidas y comprobantes negativos

Esta guía describe cuatro pantallas de Estado comprobantes > Estructura que
reemplazan a cuatro páginas legacy:

| Pantalla | Ruta | Reemplaza a |
|---|---|---|
| Cuentas no auxiliares | `/contabilidad/herramientas/estado-comprobantes/cuentas-no-auxiliares` | `cont-cuentasdiferentesvig.php` |
| Cuentas no existentes en el catálogo | `/contabilidad/herramientas/estado-comprobantes/cuentas-no-existentes` | `cont-cuentasnoexistentes.php` |
| Cabeceras repetidas | `/contabilidad/herramientas/estado-comprobantes/cabeceras-repetidas` | `cont-cabecerarepetida.php` |
| Comprobantes negativos | `/contabilidad/herramientas/estado-comprobantes/comprobantes-negativos` | `cont-comprobantesnegativos.php` |

Siguen el mismo camino que las demás pantallas de Estado comprobantes (ver
`comprobantes-incompletos-completos.md`). La regla fue **no cambiar el
resultado**: el cálculo usa las mismas consultas que las páginas legacy,
errores incluidos, y cada error tiene su propio test.

## Qué hacen

Las cuatro revisan los comprobantes activos (`estado = '1'`) con fecha en el
periodo:

- **Cuentas no auxiliares:** comprobantes con líneas cuya cuenta no tiene el
  largo de una cuenta auxiliar (la suma de los dígitos de todos los niveles de
  `nivelesctas`). Una fila por comprobante, con **una** de esas cuentas y la
  suma del débito y el crédito de esas líneas, y fila de total. Sin el tipo
  101.
- **Cuentas no existentes en el catálogo:** una fila por cuenta y comprobante
  con líneas cuya cuenta no es una cuenta **auxiliar** de `cuentasnicsp`.
- **Cabeceras repetidas:** los tipos y números que tienen más de un
  comprobante activo en el periodo, con la fecha y el objeto (concepto) del
  primero por fecha y concepto. Solo doble clic, sin reflejar.
- **Comprobantes negativos:** una fila por cuenta y comprobante con líneas de
  débito o crédito negativo.

**Filtros:** fecha inicial y final (por defecto el 1 de enero del año actual y
hoy). **Doble clic** abre el comprobante; **Reflejar** abre la página legacy
del tipo. La URL queda con los filtros (`?fecha=&fecha2=`) y, abierta así,
busca de una vez.

**Exportar Excel:** descarga un `.xlsx` en la paleta de la interfaz con la
entidad, el título, los filtros y **todas** las filas de la búsqueda (no solo
las que la tabla ya pintó), con las columnas de la tabla, la fila de total
donde la tabla la tiene (Cuentas no auxiliares) y el conteo de filas en las
demás. Se recalcula en el servidor con los filtros del último **Generar**; sin
buscar, avisa.

El permiso es el de la opción de menú **Estado comprobantes** (`w` en
`cont-estadocomprobantes`); las páginas legacy no revisaban permisos. Las
cuatro páginas legacy redirigen a las pantallas nuevas (solo se recibían a sí
mismas por POST), y el menú Estructura apunta a ellas.

## Cómo calcula

Lo calcula `Modules\Contabilidad\IntegridadComprobantes\IntegridadComprobantesCalculator`
(`nonAuxiliaryAccounts()`, `unknownAccounts()`, `repeatedHeaders()` y
`negativeLines()`). Las consultas conservan las columnas, el agrupamiento y el
orden legacy, para que MariaDB escoja las mismas filas y las devuelva en el
mismo orden. El nombre del tipo, y la categoría y el código con que se abre el
comprobante, salen de la primera fila de `tipo_comprobante` cuyo código es el
tipo como número.

## Errores de la lógica legacy que se conservaron

1. **Cuentas no auxiliares suma los dígitos de todos los niveles,** activos o
   no. Un nivel inactivo cambia el largo esperado. Sin niveles, la consulta
   legacy fallaba y no listaba nada; la pantalla nueva tampoco lista nada.
2. **Cuentas no auxiliares muestra una sola cuenta por comprobante** (la de la
   primera línea que lee MariaDB) y agrupa también por el `id_comp` de las
   líneas. Las cuentas vacías cuentan como no auxiliares. Las líneas anuladas
   cuentan.
3. **Cuentas no existentes** busca la cuenta solo entre las auxiliares de
   `cuentasnicsp`, sin mirar su estado: una cuenta de mayor o vacía sale como
   "no existente", y una auxiliar inactiva no sale. No mira el plan viejo
   (`cuentas`). No pide orden: las filas salen por cuenta, como las deja el
   agrupamiento. El tipo 101 sí entra.
4. **Cabeceras repetidas** cuenta solo los comprobantes activos del periodo,
   pero la fecha y el objeto que muestra salen del primero de cualquier
   fecha. No dice cuántas veces se repite.
5. **Comprobantes negativos** no muestra los montos negativos, solo la cuenta.
   Las líneas anuladas cuentan.
6. **Los rótulos "Mes inicial" y "Mes final"** pedían fechas. La pantalla nueva
   dice "Fecha inicial" y "Fecha final".

## Qué cambió

Las filas, su orden, los montos y los totales son los mismos. Cambió lo
siguiente:

- **Títulos:** Cuentas no auxiliares y Cuentas no existentes decían
  "COMPROBANTES DE OTRA VIGENCIA" encima de la tabla; ahora el título es el
  de la pantalla.
- **Consultas preparadas**, fechas validadas (una fecha mal escrita da un aviso
  en vez de un reporte vacío), permiso exigido, textos escapados y en
  minúscula con mayúscula inicial, Reflejar solo en los tipos que tienen
  página, y botones como en las demás pantallas nuevas.
- **Un tipo sin fila en `tipo_comprobante`** sale con el nombre vacío y su
  doble clic no abre nada (en la página legacy daba un error de JavaScript).

## Cómo se comprobó

Los tests (`tests/Unit/Modules/Contabilidad/IntegridadComprobantes/`) cubren cada regla
y cada error sobre una base desechable.

Además, se ejecutó la lógica de las cuatro páginas legacy, con sus consultas
tal cual, y se comparó fila por fila con la clase nueva en las seis bases
locales: cada año con comprobantes, sus trimestres segundo y cuarto y todo el
historial. Los resultados están en "Resultado de la comparación".

## Resultado de la comparación

Cero diferencias en los cuatro chequeos y en las seis bases: 168 casos por
chequeo.

| Chequeo | Filas legacy comparadas | Diferencias |
|---|---:|---:|
| Cuentas no auxiliares (con la fila de total) | 237.176 | 0 |
| Cuentas no existentes | 1.474.977 | 0 |
| Cabeceras repetidas | 42.699 | 0 |
| Comprobantes negativos | 224 | 0 |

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
- Reflejar es el botón de la última columna y abre en otra pestaña;
- un tipo que no está en el catálogo avisa al hacer doble clic que no se puede
  abrir, en vez de no hacer nada.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Cálculo | `modules/Contabilidad/IntegridadComprobantes/`: `IntegridadComprobantesCalculator`, `IntegridadComprobantesEntry`, `IntegridadComprobantesResult` |
| Excel | `modules/Contabilidad/EstadoComprobantes/`: `ComprobanteStatusReport`, `ComprobanteStatusSpreadsheet` |
| Controladores | `app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/CuentasNoAuxiliaresController.php`, `CuentasNoExistentesController.php`, `CabecerasRepetidasController.php`, `ComprobantesNegativosController.php` |
| Rutas | `routes/contabilidad.php` |
| Pantalla (stylebook) | `cuentas_no_auxiliares.js`, `cuentas_no_existentes.js`, `cabeceras_repetidas.js`, `comprobantes_negativos.js`, en `assets/js/Contabilidad/Herramientas/EstadoComprobantes/` |
| Partes comunes | `assets/js/Contabilidad/Herramientas/EstadoComprobantes/comun/informe.js` y `EstadoComprobantesScreen` (la página de cada controlador) |
| Tests | `tests/Unit/Modules/Contabilidad/IntegridadComprobantes/` |
