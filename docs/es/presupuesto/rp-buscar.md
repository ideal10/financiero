# Buscar RP

Esta guía describe la pantalla **Presupuesto › Registro presupuestal ›
Buscar**: qué hace, dónde vive su código, cómo se verificó contra la página
legacy que reemplaza (`ccp-rrp-buscar.php`) y qué comportamientos de esa página
se conservan a propósito.

## Qué hace

Ruta: `/presupuesto/procesos/registro-presupuestal/buscar`.

- **Lista** los RP de creación (201) de todas las vigencias, del número más
  alto al más bajo, con su CDP, objeto, tercero, valor, fecha y estado (los
  anulados, en gris). Por
  defecto muestra los del 1 de enero del año a hoy, 25 por página.
- **Filtros:**
  - texto: parte del número del CDP o del objeto;
  - parte del número del RP;
  - tercero: parte de su documento o de su nombre;
  - rango de fechas, que aplica solo con las dos;
  - estado, en botones: activo, reversado, anulado o todos;
  - filas por página, o todas.

  El texto, el número y el tercero buscan mientras se escribe.
- **Un clic** en el número, o doble clic en la fila, abre el RP en
  `/presupuesto/procesos/registro-presupuestal/ver/<número>?vigencia=<año>`.
- **Anular** se hace desde el ver del RP (ver [rp-ver.md](rp-ver.md#anular)).
- **Exportar Excel:** el servidor arma el Excel con **todos** los RP que
  encuentran los filtros, no solo los de la página: vigencia, número, CDP,
  fecha, documento y nombre del tercero, objeto, valor y estado, con los
  anulados en gris y el total del valor. Bajo el título dice los filtros usados.
- **Exportar PDF:** el servidor arma el PDF con las mismas filas, columnas y
  total del Excel, en hojas horizontales. Arriba dice las fechas, el estado y
  cuántos RP salieron, y en recuadros el texto, el número y el tercero buscados.
- **Permisos:** la opción es `presupuesto/procesos/registro-presupuestal/menu`,
  la misma del RP básico y del ver RP. Para buscar y exportar se necesita `r`.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Presupuesto/Rp/`: `BusquedaRpFilters` (los filtros), `BusquedaRpQuery` (la lista), `RpEncontrado` (una fila), `BusquedaRpSpreadsheet` (el Excel), `BusquedaRpPdf` (el PDF) |
| Controlador | `app/Http/Controllers/Presupuesto/Procesos/RegistroPresupuestal/RpController.php` |
| Rutas | `routes/presupuesto.php`: `presupuesto/procesos/registro-presupuestal/buscar`, `…/busqueda`, `…/excel`, `…/pdf` |
| Vista | `Vistas/Presupuesto/Procesos/RegistroPresupuestal/buscar.php` |
| Vue | `assets/js/Presupuesto/Procesos/RegistroPresupuestal/rp_buscar.js` |
| Pruebas | `tests/Unit/Modules/Presupuesto/Rp/BusquedaRpFiltersTest.php`, `BusquedaRpQueryTest.php`, `BusquedaRpSpreadsheetTest.php`, `BusquedaRpPdfTest.php` |

## Endpoints

`POST` a `/presupuesto/procesos/registro-presupuestal/<ruta>`:

| Ruta | Recibe | Responde |
|---|---|---|
| `busqueda` (permiso `r`) | `text`, `number`, `third_party`, `date_from`, `date_to` (Y-m-d), `status`, `per_page` (vacío = todas), `page` | las filas, el total y el número de páginas |
| `excel` (permiso `r`) | los mismos filtros de `busqueda`, sin página | el archivo `registros_presupuestales.xlsx` |
| `pdf` (permiso `r`) | los mismos filtros de `busqueda`, sin página | el archivo `registros_presupuestales.pdf` |

## Enlaces viejos

- `ccp-rrp-buscar.php` redirigía a la pantalla nueva y se eliminó el 2026-12-20.
- El backend de la búsqueda (`presupuesto_ccpet/controllers/RegistroPresupuestalController.php`,
  que respondía 410, y su modelo), el de la exportación
  (`RegistroPresupuestalExportController.php`) y
  `presupuesto_ccpet/js/functions_registro_presupuestal.js` se eliminaron el
  2026-12-20.
- Los botones Buscar y Atrás de RP básico, Ver RP y RP de nómina apuntan a la
  pantalla nueva.

## Cómo se verificó contra la página legacy

Las pruebas arman una base descartable con el esquema real de las tablas.

**Búsqueda.** Sobre la base de Cubarral se ejecutó la consulta de la página
legacy (`selectSearch()`), copiada tal cual con el texto entre paréntesis, y
`BusquedaRpQuery`. Se compararon 11 combinaciones de filtros:

- todos los RP;
- la vigencia 2026;
- cada estado;
- un número;
- dos textos;
- tres terceros.

En cada RP se compararon la vigencia, el número, el CDP, la fecha, el tercero y
su nombre, el valor, el estado y el objeto. Coinciden todos. La única
diferencia son 5 RP cuyo tercero no existe en `terceros`, que la página legacy
no mostraba (2024/213, 2024/344, 2025/31, 2025/575 y 2025/64).

**Excel.** Se generó por HTTP con los filtros de 2026 y el tercero "murillo":
58 RP con su total, los mismos que muestra la pantalla.

**HTTP y navegador.** Se probaron:

- la redirección de los enlaces viejos y el 410 del backend viejo;
- la búsqueda por tercero;
- el PDF y el Excel;
- en Firefox: la lista, los filtros y el doble clic.

## Comportamientos conservados

1. **Se buscan todas las vigencias,** del número más alto al más bajo
   (`test_it_lists_the_201_rps_of_every_year_newest_number_first`). Entre RP
   con el mismo número va primero la vigencia más reciente; antes ese orden no
   estaba definido.
2. **El texto busca parte del número del CDP o del objeto.** El número busca
   cualquier parte: "4" encuentra 4, 14, 40…
   (`test_the_text_matches_part_of_the_cdp_or_the_purpose_within_the_other_filters`,
   `test_the_number_matches_any_part_and_the_total_counts_every_filtered_row`).
3. **El nombre del tercero** es su razón social, y si no tiene, sus cuatro
   nombres separados por un espacio, también los vacíos ("JUAN  PEREZ ").

## Diferencias deliberadas

1. **El texto ya no se salta los demás filtros.** El legacy armaba
   `AND idcdp LIKE … OR detalle LIKE …` sin paréntesis, así que el objeto
   encontraba filas de cualquier fecha, estado, tercero y tipo de movimiento. En
   Cubarral, buscar "PRESTACION" en 2025 daba 1.402 filas; ahora da 272.
2. **El tercero se busca con sus nombres separados por espacios.** El legacy
   pegaba documento y nombres sin espacios, así que "juan perez" no encontraba
   a nadie
   (`test_the_third_party_matches_its_document_or_its_names_joined_by_spaces`).
3. **Se muestran los RP cuyo tercero no está creado,** con el nombre vacío. El
   legacy los escondía: en Cubarral son 5
   (`test_an_rp_whose_third_party_is_not_registered_is_listed_without_a_name`).
4. **"Resultados" muestra el total.** El legacy mostraba las filas de la
   página.
5. **Anular se pasó al ver del RP,** con sus reglas (ver
   [rp-ver.md](rp-ver.md#anular)). La búsqueda ya no tiene la columna de
   anular.
6. **El filtro de estado** ofrece activo, reversado y anulado. El legacy
   ofrecía también "Pagado" (P), un estado que ningún RP tiene.
7. **El Excel lo arma el servidor con todos los RP que encuentran los
   filtros.** El legacy escribía las filas de la página que mandaba el
   navegador, con los valores como texto, el tercero sin su documento y R como
   "Reservado". Ahora los valores son números con formato, las fechas son
   fechas, cada estado tiene su nombre y hay total (`BusquedaRpSpreadsheetTest`).
8. **El PDF lo arma el servidor con todos los RP que encuentran los
   filtros,** igual que el Excel. El legacy imprimía las filas de la página
   que mandaba el navegador, el tercero sin su documento, sin total y R como
   "Reservado". Ahora tiene el documento del tercero, los anulados en gris, el
   nombre de cada estado y el total (`BusquedaRpPdfTest`). Falta probarlo en
   el navegador.
