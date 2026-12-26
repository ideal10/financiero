# CDP desde solicitud

Esta guía describe la pantalla **Presupuesto › Gestión CDP › Certificado de
disponibilidad presupuestal**: qué hace, dónde vive su código, cómo se verificó
contra la página legacy que reemplaza (`ccp-solicitudcdp.php` y su
`presupuesto_ccpet/solicitudcdp/ccp-solicitudcdp.js`) y qué comportamientos de
esa página se conservan a propósito.

Un CDP hecho aquí deja en `ccpetcdp` y `ccpetcdp_detalle` las mismas líneas que
dejaba el legacy, salvo el nombre del tipo de gasto, que se corrige (ver
[Diferencias deliberadas](#diferencias-deliberadas)). Cada rareza que se
conserva tiene su propia prueba, para que corregirla sea una decisión explícita
de presupuesto.

## Qué hace

Ruta: `/presupuesto/procesos/cdp/solicitud/crear`. El tipo de movimiento se
escoge en tarjetas y elige el formulario; los tres movimientos se ofrecen a todo usuario con el permiso de
la opción del menú (ver [Reglas](#reglas)).

**La fecha** tiene **Ayer** y **Hoy** a un clic, y al lado se lee en palabras con los
límites que la pantalla conoce (`assets/js/Components/elegir_fecha.js`), también en
Ver cuando se puede editar. Presupuesto no revisa el periodo cerrado del usuario, así
que no dice si está abierto. **Se admite fecha desde…** muestra la del último
CDP del año no anulado, o de la solicitud si es posterior: es la misma
regla del guardado (`FechaMinimaCdp`).

- **201 · Crear documento movimiento.** Con un clic en **Solicitud de CDP** se
  escoge una solicitud de CDP pendiente (de cualquier vigencia, la más reciente
  primero; el cuadro filtra por número u objeto). La pantalla muestra la fecha
  de la solicitud, el vencimiento, el área solicitante y sus cuentas, con
  sector, programa, subprograma, producto, indicador, proyecto, cuenta, fuente,
  CPC, medio de pago, vigencia del gasto y valor. Las cuentas **no se
  editan**: se certifican tal como se solicitaron. Se escriben la fecha del
  CDP, quién solicita (por defecto, el área) y el objeto (por defecto, el de la
  solicitud).
- **401 · Reversar documento total** y **402 · Reversar documento parcial.** Se
  escoge la fecha de reversión y el CDP: se escribe su número, o el botón
  **Buscar** muestra los CDP del año que tienen saldo. La pantalla muestra cada línea con su saldo y el valor
  a reversar, que por defecto es todo el saldo de la línea y se puede editar en
  los dos casos. Es la misma reversión del [CDP básico](cdp-basico.md).
- **Resumen.** A la derecha, y siempre a la vista en pantallas anchas, muestra
  el valor del CDP (o lo que se reversa y lo que queda) y marca lo que ya está
  y lo que falta de lo que exige guardar. Solo se desplaza el cuerpo: el título
  y la nota de ayuda no se mueven.
- Al guardar se abre el CDP en `/presupuesto/procesos/cdp/ver/<cdp>?vigencia=<año>`
  (ver [cdp-ver.md](cdp-ver.md)).
- **Permisos:** la opción del menú es `ccp-gestioncdp`, la misma que revisaba
  la página legacy. Para abrir la pantalla y consultar se necesita `r`; para
  guardar o reversar, `w` y el tipo de movimiento permitido.

## Reglas

**Tipos de movimiento:** 201, 401 y 402 para todos, como en el CDP básico y el
RP básico. Abrir la pantalla pide el permiso `r` de la opción `ccp-gestioncdp`;
guardar y reversar, el `w`. No se lee `permisos_movimientos`.

**Crear** (`CdpDesdeSolicitudRecorder`):

- la solicitud tiene que seguir pendiente (estado `S`). Se lee bloqueada al
  guardar, y sus líneas se leen de la base en ese momento, no del navegador;
- la fecha no puede ser anterior a la de la solicitud;
- la fecha no puede ser anterior a la del último CDP 201 del año que no esté
  anulado (cualquier estado menos `N`), diga lo que diga
  `configbasica.restriccion_fechas`;
- cada línea no puede pasar del saldo de su rubro menos lo que ya tomaron las
  líneas anteriores del mismo rubro (el saldo es el de `SaldoRubroQuery`, el
  mismo del CDP básico);
- el tipo de gasto de cada línea sale del prefijo de su cuenta
  (`ccpettipo_gasto.inicio_cuenta`); una cuenta sin tipo de gasto se rechaza;
- el número es el mayor `consvigencia` 201 del año + 1 (`ConsecutivoCdp`). Se
  toma con las filas bloqueadas como **primer paso** de la transacción: si dos
  usuarios guardan a la vez, el segundo espera a que termine el primero y
  después lee su CDP, para el número, la fecha y los saldos.

Al guardar se escriben, en una sola transacción:

| Tabla | Qué |
|---|---|
| `ccpetcdp` | la cabecera 201, estado `S`, con valor y saldo igual al total |
| `ccpetcdp_detalle` | una línea por cada línea de la solicitud, en su orden (ver abajo) |
| `plan_solicitud_cdp` | la solicitud pasa a estado `A` |
| `ccpet_solicitud_cdp` | el vínculo: **id** de la solicitud (no su número), vigencia y número del CDP |
| `ccpet_auditoria`, `auditoria` | "Crear" del CDP |

Cada línea guarda: cuenta, CPC (`productoservicio`), fuente, indicador
(`indicador_producto`), código del proyecto (`bpim`, vacío si no tiene),
sección, medio de pago, vigencia del gasto, el nombre del tipo de gasto cortado
a 15 caracteres, el **área solicitante** (`area`), el **detalle sectorial** y la
**meta** de la solicitud, DIVIPOLA vacío y CHIP `1`.

**Reversar:** la del CDP básico (`CdpBasicoRecorder::reverse()`): el CDP tiene
que tener saldo, y cada valor tiene que estar entre 0 y el saldo de su línea.
Cada línea de la reversión copia el detalle sectorial, el área y la meta de la
línea que reversa.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Presupuesto/Cdp/`: `SolicitudCdpPendienteQuery`, `SolicitudCdpPendiente` y `LineaSolicitudCdp` (solicitudes pendientes y sus líneas), `CdpDesdeSolicitud` (lo que llega del formulario), `CdpDesdeSolicitudRecorder` (crear), `ConsecutivoCdp` (el número), `InvalidCdpDesdeSolicitud`; la reversión es `CdpBasicoRecorder` |
| Controlador | `app/Http/Controllers/Presupuesto/Procesos/Cdp/CdpSolicitudController.php` |
| Rutas | `routes/presupuesto.php`, bajo `presupuesto/procesos/cdp/solicitud/` |
| Vista | `Vistas/Presupuesto/Procesos/Cdp/Solicitud/crear.php` |
| Vue | `assets/js/Presupuesto/Procesos/Cdp/cdp_solicitud.js` |
| Pruebas | `tests/Unit/Modules/Presupuesto/Cdp/` (`SolicitudCdpPendienteQueryTest`, `CdpDesdeSolicitudRecorderTest`, `CdpDesdeSolicitudTest`, `ConsecutivoCdpTest`, y en `CdpBasicoRecorderTest` la copia del detalle sectorial en la reversión) |

## Endpoints

`POST` a `/presupuesto/procesos/cdp/solicitud/<ruta>`. Guardar y reversar piden
el permiso `w` y el tipo de movimiento; el resto pide `r`.

| Ruta | Recibe | Responde |
|---|---|---|
| `datos-iniciales` | — | tipos de movimiento (201, 401, 402) |
| `solicitudes` | — | solicitudes pendientes con su área |
| `solicitud` | `request_id` | la solicitud (si sigue pendiente) y sus líneas con los nombres |
| `guardar` | `request_id`, `date` (d/m/Y), `requested_by`, `purpose` | número del CDP |
| `reversar` | `movement_type` (401/402), `date`, `cdp`, `description`, `values` (JSON `{id_cdpdetalle: valor}`) | número del CDP |

Para reversar, la pantalla lee los CDP con saldo y el detalle del CDP en
`/presupuesto/procesos/cdp/basico/cdps-reversibles` y `…/basico/cdp` (ver
[cdp-basico.md](cdp-basico.md#endpoints)).

## Enlaces viejos

- `ccp-solicitudcdp.php` redirigía a la pantalla nueva y se eliminó el 2026-12-20. El
  menú de CDP (`/presupuesto/procesos/cdp/menu`) enlaza a la nueva.
- `presupuesto_ccpet/solicitudcdp/ccp-solicitudcdp.js` (RETIRED) ya no lo carga
  nadie.
- `presupuesto_ccpet/solicitudcdp/ccp-solicitudcdp.php` (RETIRED) responde
  410: su último cliente, el RP básico, ya lee el clasificador CPC por su cuenta
  (ver [rp-basico.md](rp-basico.md)).

## Cómo se verificó contra la página legacy

Las pruebas arman una base descartable con el esquema real de las tablas y modo
SQL no estricto, como producción.

Sobre la copia de Cubarral:

- **Escrituras:** con `SolicitudCdpPendienteQuery` se reconstruyeron las líneas
  de los **348 CDP** que se hicieron desde una solicitud (`ccpet_solicitud_cdp`)
  y se compararon con las líneas 201 guardadas, columna por columna (cuenta,
  CPC, fuente, valor, indicador, medio de pago, vigencia del gasto, proyecto,
  sección, DIVIPOLA, CHIP, área, detalle sectorial y meta). **330 quedaron
  idénticos.** Los otros 18 se explican: 17 están anulados (la anulación pone
  en 0 el valor de las líneas) y en uno (CDP 125) la solicitud tiene hoy un
  proyecto en una línea de funcionamiento que el CDP guardó sin proyecto; todo
  indica que la solicitud se editó después. El tipo de gasto se comparó aparte
  (ver [Diferencias deliberadas](#diferencias-deliberadas)).
- **Endpoints:** se consultaron por HTTP los tipos de movimiento, las dos
  solicitudes pendientes (366 y 376) con sus líneas y nombres, una solicitud
  anulada (rechazada) y los rechazos de guardar por saldo, por fecha anterior a
  la solicitud, por solicitud no pendiente y por tipo de movimiento no
  permitido. También se guardó un CDP desde la solicitud 376 y se hizo una
  reversión 402; las filas quedaron como se describe arriba y después se
  borraron de la copia.

Falta probar la pantalla en el navegador: escoger una solicitud, guardar su
CDP, intentar guardar una sin saldo y hacer una reversión parcial y después una
total.

## Comportamientos conservados

Vienen del legacy y **siguen igual**. Se listan para que presupuesto decida
cuáles corregir.

1. **Se listan las solicitudes pendientes de todas las vigencias,** la de número
   más alto primero
   (`test_it_lists_the_pending_requests_of_every_year_newest_number_first`).
2. **El área sale solo de las áreas activas;** si el área de la solicitud está
   inactiva, aparece vacía
   (`test_the_area_name_comes_from_the_active_areas_only`).
3. **La fecha no puede ser anterior al último CDP del año no anulado,** sin
   mirar `restriccion_fechas` (el CDP básico sí la mira)
   (`test_the_date_may_not_predate_the_latest_cdp_of_the_year_not_annulled_whatever_the_date_restriction`).
4. **Cada línea guarda CHIP `1` y DIVIPOLA vacío,** además del área, el detalle
   sectorial y la meta
   (`test_every_line_stores_the_area_sectoral_detail_goal_no_divipola_and_chip_one`).
5. **El vínculo guarda el id de la solicitud, no su número**
   (`test_it_approves_the_request_and_links_its_id_to_the_cdp`).
6. **Las líneas conservan el orden en que se guardaron,** y el proyecto es el
   código del id de proyecto de la solicitud, vacío si no tiene
   (`test_the_lines_keep_their_stored_order_with_the_project_code`).

## Diferencias deliberadas

1. **El servidor revisa el saldo de cada rubro.** El legacy no lo revisaba en
   ningún lado: certificaba lo que dijera la solicitud aunque el rubro no
   tuviera saldo. Hoy, en Cubarral, la solicitud 366 pide 55.000.000 sobre
   rubros con saldo 0 (su CDP 419 se anuló y otro CDP tomó el saldo); el legacy
   la habría certificado y ahora se rechaza
   (`test_a_line_may_not_exceed_its_balance_less_the_lines_before_it_and_nothing_is_written`).
2. **El tipo de gasto de la línea sale de la cuenta.** El legacy traducía el
   `tipo_presupuesto` de la solicitud (1 funcionamiento, 2 inversión,
   4 deuda) como si fuera el id del tipo de gasto (2 deuda, 3 inversión). Por
   eso 378 líneas de inversión de Cubarral quedaron con `tipo_gasto` "Servicios
   de la" y 8 de deuda con "null". Ahora se guarda el nombre del tipo de gasto
   de la cuenta cortado a 15 caracteres, como el CDP básico: "Inversion",
   "Funcionamiento", "Servicio de la "
   (`test_the_expense_type_comes_from_the_account_not_the_request_budget_type`).
   La columna solo se muestra (vista del CDP, consolidado de CDP); ningún
   cálculo la usa.
3. **La solicitud tiene que seguir pendiente.** El legacy no lo revisaba en el
   servidor y dos usuarios podían hacer dos CDP de la misma solicitud (pasó con
   la solicitud 279, CDP 321 y 324)
   (`test_a_request_no_longer_pending_is_refused`).
4. **La fecha no puede ser anterior a la de la solicitud,** también en el
   servidor; antes solo lo revisaba el navegador
   (`test_the_date_may_not_predate_the_request`). Se quitó la otra revisión del
   navegador, que comparaba con el último CDP en estado `S` de **cualquier**
   vigencia y movimiento: la del servidor (último CDP 201 del año no anulado)
   ya la cubre dentro del año.
5. **Las líneas se leen de la base al guardar,** no del navegador; el
   formulario solo envía la solicitud, la fecha, quién solicita y el objeto.
6. **Se escriben las dos auditorías,** como en las demás pantallas de CDP
   (`test_it_writes_both_audit_logs`). Desde octubre de 2026 el legacy solo
   escribía `auditoria`, así que el certificado no podía decir quién elaboró el
   CDP.
7. **La reversión funciona.** Desde el 16 de octubre de 2026 la reversión del
   legacy fallaba siempre (enviaba tres valores a una consulta de dos
   parámetros) y respondía "No se pudo guardar". Ahora reversa como el CDP
   básico y copia el detalle sectorial, el área y la meta de cada línea, como
   hacía esta pantalla antes de dañarse
   (`test_a_reversal_line_copies_the_sectoral_detail_area_and_goal_of_the_line_it_reverses`).
8. **Los tipos de movimiento no salen de `permisos_movimientos`.** El legacy
   ofrecía solo los movimientos del usuario en esa tabla (en Cubarral, los 26
   usuarios con fila `T` tenían los tres). Ahora se ofrecen los tres a todos y
   el permiso lo da la opción del menú, como en el CDP básico y el RP básico.
9. **El número se toma antes de leer nada** (`ConsecutivoCdpTest`,
   `test_the_number_is_reserved_before_anything_is_read_so_a_save_waiting_on_it_sees_the_cdp_saved_before`).
   Dos usuarios que guardan a la vez no reciben el mismo número, y el segundo
   valida saldos y fecha con el CDP del primero ya guardado.
10. **Subprograma:** se muestra como "código - nombre" del subprograma (1603 -
   Arte y cultura). El legacy lo pegaba al código del programa ("33011603").
11. **Aviso de cambios sin guardar.** Una etiqueta junto a la nota de
    ayuda dice "En creación" y se vuelve ámbar ("cambios sin guardar") en
    cuanto se escribe algo que se perdería. Mientras tanto, el navegador pide
    confirmar antes de salir de la página (cerrar, recargar, el menú o los
    botones Nuevo, Buscar y Atrás). El legacy no avisaba.
12. **Pantalla en paneles.** Desde diciembre de 2026 usa el diseño del RP básico:
    pasos numerados, resumen y rubros en su panel. Sector, programa,
    subprograma, producto e indicador van juntos en la columna
    **Programático**, que solo aparece si algún rubro la usa, y se agregó la
    dependencia de cada rubro. La solicitud y el CDP se escogen con un clic en
    vez de doble clic. Los endpoints, las reglas y lo que se guarda no cambiaron.

## Pendiente: datos ya guardados

Las reversiones hechas desde el CDP básico a CDP de solicitud quedaron sin
detalle sectorial. Como el saldo de cada línea compara también el detalle
sectorial, esas reversiones no bajan el saldo **por línea** de su CDP (sí el
del CDP completo). En Cubarral son, por ejemplo, las del CDP 109 (402 del 11 de
noviembre, líneas `19.01.17` contra reversión vacía), 17, 232 y 341. Corregirlas
es un cambio de datos que presupuesto debe decidir; esta migración no lo hace.
