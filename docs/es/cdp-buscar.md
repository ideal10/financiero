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
- **Doble clic** en una fila abre el CDP en `/presupuesto/procesos/cdp/ver/<número>?vigencia=<año>`.
- **Anular:** solo aparece en un CDP activo cuyo saldo sea igual a su valor (sin
  RP ni reversiones), y solo para quien tiene el permiso `d`.
- **Exportar PDF o Excel:** exporta las filas de la página, con
  `presupuesto_ccpet/controllers/CertificadoDisponiblePresupuestalExportController.php`,
  igual que antes.
- **Permisos:** la opción es `ccp-gestioncdp`. Para buscar se necesita `r`; para
  anular, `d`.

## Reglas

- **Saldo del CDP:** suma de sus líneas 201, menos sus líneas 4xx, menos lo que
  usan sus RP. De cada RP 201 de la misma vigencia que apunta al CDP se toman sus
  líneas 201 menos sus 4xx. No se filtra por fecha ni por estado.
- **Al buscar, los CDP activos de la página con saldo exactamente 0 pasan a
  completo (C).** Lo hacía la página legacy y otras pantallas dependen de eso:
  un CDP completo ya no se ofrece para RP ni para reversiones.
- **Anular** pone el estado N en todas las filas del CDP y deja en 0 el valor de
  sus líneas (el saldo de la línea no cambia). También quita el CDP de la nómina
  (`hum_nom_cdp_rp.cdp` = 0), escribe la auditoría "Anular" y, si el CDP salió de
  una solicitud, devuelve esa solicitud a activa (S).

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Presupuesto/Cdp/`: `BusquedaCdpFilters` (los filtros), `BusquedaCdpQuery` (la lista y el saldo), `CdpEncontrado` (una fila), `CdpCompletoRecorder` (marcar completo), `AnulacionCdpRecorder` (anular), `AuditoriaCdpLog` (las dos auditorías, compartida con CDP básico) |
| Controlador | `app/Http/Controllers/Presupuesto/Procesos/Cdp/CdpController.php` |
| Rutas | `routes/presupuesto.php`: `presupuesto/procesos/cdp/buscar`, `presupuesto/procesos/cdp/busqueda`, `presupuesto/procesos/cdp/anular` |
| Vista | `Vistas/Presupuesto/Procesos/Cdp/buscar.php` |
| Vue | `assets/js/Presupuesto/Procesos/Cdp/cdp_buscar.js` |
| Pruebas | `tests/Unit/Modules/Presupuesto/Cdp/BusquedaCdpFiltersTest.php`, `BusquedaCdpQueryTest.php`, `CdpCompletoRecorderTest.php`, `AnulacionCdpRecorderTest.php` |

## Endpoints

| Ruta | Recibe | Responde |
|---|---|---|
| `POST busqueda` (permiso `r`) | `text`, `number`, `date_from`, `date_to` (Y-m-d), `status`, `per_page` (vacío = todas), `page` | las filas, el total y el número de páginas |
| `POST anular` (permiso `d`) | `fiscal_year`, `cdp` | mensaje |

## Enlaces viejos

- `ccp-cdp-buscar.php` (RETIRED) redirige a la pantalla nueva.
- `presupuesto_ccpet/controllers/CertificadoDisponiblePresupuestalController.php`
  (RETIRED), el backend de la búsqueda, responde 410: ya nadie le envía datos.
- `presupuesto_ccpet/js/functions_certificado_presupuestal.js` (RETIRED) ya no
  se carga.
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
   sin redondear es exactamente 0. Cambian todas sus filas activas, y la lista
   muestra el estado que tenían al leerla
   (`test_only_the_listed_active_cdps_with_nothing_left_become_complete_in_every_row`,
   `test_a_cdp_is_spent_only_when_its_balance_is_exactly_zero`).
5. **Anular deja el saldo de las líneas como estaba** y solo pone su valor en 0
   (`test_it_annuls_every_row_zeroes_the_line_values_unlinks_payroll_and_reopens_the_request`).
6. **Se exportan solo las filas de la página,** como antes.

## Diferencias deliberadas

1. **El texto ya no se salta los demás filtros.** El legacy armaba
   `AND consvigencia = … OR objeto LIKE … OR solicita = …` sin paréntesis, así que
   el objeto y el solicitante encontraban filas de cualquier fecha, estado y tipo
   de movimiento. En Cubarral, buscar "GOBIERNO" en 2026 daba 204 filas: 156 de
   otras vigencias y 13 de reversiones. Ahora da 41.
2. **El total y las páginas cuentan todos los filtros.** El legacy no contaba el
   número ni el estado, así que mostraba páginas vacías. "Resultados" mostraba
   las filas de la página; ahora muestra el total.
3. **El servidor revisa que el CDP se pueda anular** (activo y con todo su saldo).
   El legacy confiaba en el navegador
   (`test_only_an_active_cdp_with_its_whole_value_left_is_annulled`).
4. **Se quitó la segunda actualización de la solicitud.** El controlador legacy
   también ponía en S la solicitud cuyo *consecutivo* era igual al *id* de la
   solicitud del CDP, es decir, reabría otra solicitud. En Cubarral eso coincide
   en 1 de 377 solicitudes
   (`test_the_second_request_update_of_the_legacy_controller_is_not_made`).
5. **Anular se hace en una transacción** y responde un error claro si falta el
   permiso `d`. El legacy no respondía nada y la pantalla se quedaba cargando.
6. **El filtro de estado** ofrece activo, completo, reversado y anulado. El
   legacy ofrecía "Reservado" (para R), "Pagado" (P, que no existe) y no tenía
   completo.
