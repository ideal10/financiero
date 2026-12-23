# Buscar CDP

Esta guía describe la pantalla **Presupuesto › CDP › Buscar**: qué hace, dónde
vive su código, cómo se verificó contra la página legacy que reemplaza
(`ccp-cdp-buscar.php`) y qué comportamientos de esa página se conservan a
propósito.

## Qué hace

Ruta: `/presupuesto/procesos/cdp/buscar`.

- **Lista** los CDP de creación (201) de todas las vigencias, del número más
  alto al más bajo, con su valor, su saldo, solicitante, objeto, fecha y estado.
  Por defecto muestra los del 1 de enero del año a hoy, 25 por página.
- **Filtros:** texto (número o solicitante exactos, o parte del objeto), parte
  del número, rango de fechas (aplica solo con las dos), estado (activo,
  completo, reversado, anulado o todos) y filas por página (o todas). El texto
  y el número buscan mientras se escribe.
- **Diseño en paneles:** arriba los filtros, con el estado en botones; abajo los
  CDP. Bajo el saldo, una barra muestra qué parte del valor queda sin usar; los
  anulados van en gris y sin barra.
- **Clic en el número** o **doble clic** en una fila abre el CDP en `/presupuesto/procesos/cdp/ver/<número>?vigencia=<año>`.
- **Anular** se hace desde el ver del CDP (ver [cdp-ver.md](cdp-ver.md)).
- **Exportar Excel:** el servidor arma el Excel con **todos** los CDP que
  encuentran los filtros, no solo los de la página: vigencia, número, fecha,
  solicitante, objeto, valor, saldo y estado, con los anulados en gris y los
  totales de valor y saldo. Bajo el título dice los filtros usados.
- **Exportar PDF:** el servidor arma el PDF con las mismas filas, columnas y
  totales del Excel, en hojas horizontales. Arriba dice las fechas, el estado y
  cuántos CDP salieron, y en recuadros el texto y el número buscados.
- **Permisos:** la opción es `ccp-gestioncdp`. Para buscar y exportar se
  necesita `r`.

## Reglas

- **Saldo del CDP:** suma de sus líneas 201, menos sus líneas 4xx, menos lo que
  usan sus RP. De cada RP 201 de la misma vigencia que apunta al CDP se toman sus
  líneas 201 menos sus 4xx. No se filtra por fecha ni por estado.
- **Al buscar, los CDP activos de la página con saldo exactamente 0 pasan a
  completo (C).** Lo hacía la página legacy y otras pantallas dependen de eso:
  un CDP completo ya no se ofrece para RP ni para reversiones. Como en el
  hotfix de master, solo cambia la fila 201, y un CDP completo de la página que
  vuelve a tener saldo (se reversó un RP suyo) vuelve a activo (S).

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Presupuesto/Cdp/`: `BusquedaCdpFilters` (los filtros), `BusquedaCdpQuery` (la lista y el saldo), `CdpEncontrado` (una fila), `CdpCompletoRecorder` (marcar completo), `BusquedaCdpSpreadsheet` (el Excel), `BusquedaCdpPdf` (el PDF) |
| Controlador | `app/Http/Controllers/Presupuesto/Procesos/Cdp/CdpController.php` |
| Rutas | `routes/presupuesto.php`: `presupuesto/procesos/cdp/buscar`, `presupuesto/procesos/cdp/busqueda`, `presupuesto/procesos/cdp/excel`, `presupuesto/procesos/cdp/pdf` |
| Vista | `Vistas/Presupuesto/Procesos/Cdp/buscar.php` |
| Vue | `assets/js/Presupuesto/Procesos/Cdp/cdp_buscar.js` |
| Pruebas | `tests/Unit/Modules/Presupuesto/Cdp/BusquedaCdpFiltersTest.php`, `BusquedaCdpQueryTest.php`, `CdpCompletoRecorderTest.php`, `BusquedaCdpSpreadsheetTest.php`, `BusquedaCdpPdfTest.php` |

## Endpoints

| Ruta | Recibe | Responde |
|---|---|---|
| `POST busqueda` (permiso `r`) | `text`, `number`, `date_from`, `date_to` (Y-m-d), `status`, `per_page` (vacío = todas), `page` | las filas, el total y el número de páginas |
| `POST excel` (permiso `r`) | los mismos filtros de `busqueda`, sin página | el archivo `certificados_disponibilidad.xlsx` |
| `POST pdf` (permiso `r`) | los mismos filtros de `busqueda`, sin página | el archivo `certificados_disponibilidad.pdf` |

## Enlaces viejos

- `ccp-cdp-buscar.php` redirigía a la pantalla nueva y se eliminó el 2026-12-20.
- El backend de la búsqueda
  (`presupuesto_ccpet/controllers/CertificadoDisponiblePresupuestalController.php`,
  que respondía 410, y su modelo), el de la exportación
  (`CertificadoDisponiblePresupuestalExportController.php`) y
  `presupuesto_ccpet/js/functions_certificado_presupuestal.js` se eliminaron el
  2026-12-20.
- Los botones Buscar y Atrás de CDP básico, Ver CDP y Gestión CDP apuntan a la
  pantalla nueva.

## Cómo se verificó contra la página legacy

Las pruebas arman una base descartable con el esquema real de las tablas.

Sobre la base de Cubarral se ejecutaron las consultas de la página legacy
(`selectSearch()` y `saldoCdp()`), copiadas tal cual, y `BusquedaCdpQuery`.
Se compararon los 2.826 CDP 201 de todas las vigencias: fecha, valor, estado,
solicitante, objeto, saldo de la cabecera, saldo calculado y si el saldo es
exactamente 0. Además se compararon 8 combinaciones de filtros (número, estado,
fechas y texto) con la condición del texto entre paréntesis. Resultado: **0
diferencias**.

Falta probar en el navegador: la pantalla, el doble clic, la exportación y
anular un CDP.

## Comportamientos conservados

1. **Se buscan todas las vigencias,** del número más alto al más bajo
   (`test_it_lists_the_201_cdps_of_every_year_newest_number_first_with_their_balance`).
   Entre CDP con el mismo número va primero la vigencia más reciente; antes ese
   orden no estaba definido.
2. **El texto compara el número y el solicitante exactos, y el objeto en parte.**
   El número busca cualquier parte: "4" encuentra 4, 14, 40…
   (`test_the_text_matches_number_and_requester_exactly_and_purpose_in_part_within_the_other_filters`,
   `test_the_number_filter_matches_any_part_and_the_total_counts_every_filter`).
3. **El saldo descuenta los RP sin filtrar fecha ni estado,** solo los de la misma
   vigencia (`test_the_balance_subtracts_each_201_rp_of_the_same_year_without_date_or_state_filter`).
4. **Solo pasan a completo los CDP que aparecen en la página,** cuando el saldo
   sin redondear es exactamente 0. Cambia solo su fila 201 (hotfix de master), y la lista
   muestra el estado que tenían al leerla
   (`test_only_the_listed_active_cdps_with_nothing_left_become_complete_on_their_201_row`,
   `test_a_cdp_is_spent_only_when_its_balance_is_exactly_zero`).

## Diferencias deliberadas

1. **El texto ya no se salta los demás filtros.** El legacy armaba
   `AND consvigencia = … OR objeto LIKE … OR solicita = …` sin paréntesis, así que
   el objeto y el solicitante encontraban filas de cualquier fecha, estado y tipo
   de movimiento. En Cubarral, buscar "GOBIERNO" en 2026 daba 204 filas: 156 de
   otras vigencias y 13 de reversiones. Ahora da 41.
2. **El total y las páginas cuentan todos los filtros.** El legacy no contaba el
   número ni el estado, así que mostraba páginas vacías. "Resultados" mostraba
   las filas de la página; ahora muestra el total.
3. **Anular se pasó al ver del CDP,** con sus reglas (ver
   [cdp-ver.md](cdp-ver.md#anular)). La búsqueda ya no tiene la columna de
   anular.
4. **El filtro de estado** ofrece activo, completo, reversado y anulado. El
   legacy ofrecía "Reservado" (para R), "Pagado" (P, que no existe) y no tenía
   completo.
5. **El Excel lo arma el servidor con todos los CDP que encuentran los
   filtros.** El legacy escribía las filas de la página que mandaba el
   navegador, con los valores como texto, R como "Reservado" y C como
   "Desconocido". Ahora los valores son números con formato, las fechas son
   fechas, cada estado tiene su nombre y hay totales
   (`BusquedaCdpSpreadsheetTest`).
6. **El PDF lo arma el servidor con todos los CDP que encuentran los
   filtros,** igual que el Excel. El legacy imprimía las filas de la página
   que mandaba el navegador, con el saldo guardado en la cabecera
   (`ccpetcdp.saldo`) en vez del saldo que muestra la pantalla, sin totales, R
   como "Reservado" y C como "Desconocido". Ahora el saldo es el de la
   pantalla, los anulados van en gris, cada estado tiene su nombre y hay
   totales (`BusquedaCdpPdfTest`).
