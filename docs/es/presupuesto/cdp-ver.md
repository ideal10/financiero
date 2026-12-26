# Ver CDP

Esta guía describe la pantalla **Presupuesto › CDP › Ver**: qué hace, dónde
vive su código, cómo se verificó contra la página legacy que reemplaza
(`ccp-cdpVisualizar.php`) y qué comportamientos de esa página se conservan a
propósito.

La migración **no cambia lo que se ve ni lo que se guarda**: el encabezado, las
líneas con los nombres de sus clasificadores, el total y las vigencias futuras
salen como antes. Las rarezas del legacy tienen su propia prueba, para que
corregirlas sea una decisión explícita de presupuesto.

## Qué hace

Ruta: `/presupuesto/procesos/cdp/ver/<número>?vigencia=<año>`. Sin `vigencia`
toma la del usuario, como antes.

- **Movimiento:** si el CDP tiene reversiones, unas tarjetas pequeñas arriba
  cambian entre los que tiene (201 creación, 401 reversión total, 402 reversión
  parcial). Con uno solo no aparecen, y el resumen dice cuál es.
- **Ficha:** la ficha del documento (`Vistas/Templates/identidad.php`), que no se mueve al bajar:
  número (con flechas para ir al anterior o al siguiente, o escribiendo otro),
  estado, fecha, vigencia y valor.
- **Datos del CDP:** fecha, solicita y objeto.
  Sin permiso `w` los campos se ven pero no se pueden cambiar.
- **Resumen:** el valor del movimiento, el total de las vigencias futuras si
  tiene, el valor en letras, de dónde salió el CDP y el usuario.
- **Rubros:** cuenta (con proyecto y programático debajo), fuente, dependencia,
  vigencia del gasto, medio de pago, CPC y valor, con el total.
- **Vigencias futuras:** número y objeto del acuerdo, y sus líneas (vigencia,
  sector, fuente, proyecto y valor), que se agregan y se quitan en pantalla.
- **Guardar** cambia la fecha, el solicitante y el objeto del movimiento que se
  ve, y reemplaza las vigencias futuras del CDP.
- **PDF:** imprime con `cdpPdf.php` si `configbasica.version` es 2, y si no con
  `ccp-cdpPdf.php`, igual que antes. La pantalla les envía los mismos campos que
  enviaba el formulario legacy, con el CDP guardado: lo que se cambió en
  pantalla y no se guardó no sale en el PDF.
- **Anular:** el botón Anular de la barra (para quien tiene el permiso `d`)
  anula el CDP completo. Si no se puede, dice por qué; si se puede, pide
  confirmar. Ver [Anular](#anular).
- **Permisos:** la opción es `ccp-gestioncdp`. Para abrir la pantalla e imprimir
  se necesita `r`; para guardar, `w`; para anular, `d`.

## Reglas

- La fecha de un 201 no puede ser anterior a la del 201 anterior del año ni
  posterior a la del siguiente. Los CDP anulados (`N`) no cuentan. La fecha de
  una reversión no se revisa. Al lado de la fecha se lee ese rango («Se admite fecha desde el… hasta el…») y, si
  la escogida no cabe, se avisa antes de guardar. Sale de `EdicionCdpRecorder::dateRange()`,
  con la misma regla del guardado.
- Solicita y fecha son obligatorios. Cada vigencia futura necesita sus cinco
  campos. El valor puede traer comas de miles, que se quitan antes de guardar.

## Anular

`AnulacionCdpRecorder` (antes en la búsqueda de CDP, ver
[cdp-buscar.md](cdp-buscar.md)):

- **Se puede anular** un CDP activo (S) cuyo saldo sea igual a su valor: sin RP
  ni reversiones. Al abrir el CDP, `datos` responde si se puede y, si no, el
  motivo; el servidor lo vuelve a revisar, con el CDP bloqueado, antes de
  anular.
- **Anular** pone el estado N en todas las filas del CDP y deja en 0 el valor
  de sus líneas (el saldo de la línea no cambia). También quita el CDP de la
  nómina (`hum_nom_cdp_rp.cdp` = 0), escribe las auditorías "Anular" y, si el
  CDP salió de una solicitud, devuelve esa solicitud a activa (S).

## Vigencias futuras desplegables

Las vigencias futuras (número y objeto del acuerdo, formulario para agregar
y tabla) quedan en un panel cerrado al abrir el CDP: el título muestra
cuántas tiene y el número del acuerdo, y el botón **Ver o agregar vigencias
futuras** lo abre (clase `panel-formulario__plegar` de `css/style.css`).

## Solicitud de origen

El resumen muestra el **Origen**: el número y la vigencia de la
solicitud con la que se creó el CDP (`ccpet_solicitud_cdp`), con enlace a la
solicitud, o *CDP básico* cuando no tiene solicitud.

## Editar rubros

Nuevo (la pantalla legacy no lo permitía). Solo un CDP creado en CDP básico
cambia sus rubros aquí. En uno creado desde una solicitud de CDP la pantalla
muestra, en una nota y con enlace a la solicitud, que sus rubros se cambian en
la solicitud: anular el CDP (la solicitud vuelve a quedar pendiente), editar
los rubros de la solicitud y generar el CDP de nuevo desde ella. En el
movimiento 201 de un CDP básico, quien tiene permiso `w` ve **Editar rubros**: en la tabla del detalle cambia el valor de
cada rubro o lo quita (**Deshacer** lo recupera), y debajo aparece el mismo
formulario de rubro del CDP básico (tipo de gasto, dependencia, vigencia del
gasto, medio de pago, proyecto y programático o cuenta, fuente, CPC,
DIVIPOLA, CHIP, saldo disponible y valor) para agregar rubros nuevos. El
saldo disponible del formulario ya descuenta lo que se va cambiando en
pantalla. **Guardar rubros** pide confirmación con el nuevo valor del CDP;
**Cancelar** descarta los cambios.

Mientras se editan, la tabla muestra en la columna **Saldo disponible** lo
que le queda al rubro presupuestal de cada rubro con los cambios en pantalla.
Ese saldo se lee al pulsar **Editar rubros** (`POST saldos-rubros`) y ya
cuenta el CDP tal como está guardado. Los rubros del mismo rubro presupuestal
comparten el saldo, y quitar o bajar uno lo libera para los demás. Si el valor
que se escribe en un rubro hace que el total del rubro presupuestal suba más
que su saldo, la pantalla avisa "No tiene este saldo disponible…" y deja el
valor en el máximo que puede tomar. El saldo se marca en rojo y
**Guardar rubros** no envía mientras algún rubro presupuestal que sube quede
en negativo. El servidor vuelve a revisarlo al guardar.

| Regla | Mensaje |
|---|---|
| Se creó desde una solicitud de CDP | Este CDP se creó desde la solicitud de CDP Nº n, así que sus rubros se cambian en la solicitud: … |
| El CDP no está activo (`S`) | Los rubros del CDP n no se pueden modificar: no está activo. |
| Tiene reversiones (401/402) | … no se pueden modificar: tiene reversiones. |
| Tiene un RP que no está anulado | … no se pueden modificar: ya tiene el RP m. |
| Queda sin rubros | El CDP debe quedar con al menos un rubro. |
| Un valor en cero | El valor de cada rubro debe ser mayor a cero. |
| Un rubro nuevo sin clasificadores o con CPC equivocado | los mensajes del CDP básico |
| Un rubro nuevo igual a uno que ya tiene | Detalle repetido. … |
| Un rubro presupuestal cuyo total en el CDP sube más que su saldo | No tiene este saldo disponible. El aumento no puede ser mayor al saldo disponible ($…) de la cuenta/el proyecto … |

Bajar un valor o quitar un rubro siempre se permite. El saldo se comprueba
en el servidor después de escribir, dentro de la misma transacción: si un
rubro presupuestal que subió queda con saldo negativo, no se guarda nada. El
valor y el saldo del CDP pasan a ser la suma de sus rubros, y el saldo de cada
rubro conservado sigue a su valor. Queda en la auditoría como "Editar rubros",
con el detalle de los rubros quitados, agregados y cambiados.

Código: `Modules\Presupuesto\Cdp\EdicionRubrosCdp`,
`EdicionRubrosCdpRecorder` (pruebas en `EdicionRubrosCdpRecorderTest`); el
formulario de rubro es compartido con el CDP básico:
`Vistas/Presupuesto/Procesos/Cdp/_rubro.php` y
`assets/js/Presupuesto/Procesos/Cdp/cdp_rubro.js`.

## Auditoría

Guardar los datos del CDP (fecha, solicita, objeto, vigencias futuras) ahora
queda en la auditoría ("Editar"; la legacy no la registraba), y todas las
acciones del CDP (crear, reversar, anular, editar, editar rubros) guardan en
`auditoria.detalle` lo guardado o lo que cambió ("antes → después" y los
rubros agregados o eliminados).

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Presupuesto/Cdp/`: `CdpRepository` (el movimiento con sus nombres, los movimientos del CDP, el último número y la impresión que usa la entidad), `EdicionCdp` y `VigenciaFutura` (lo que llega del formulario), `EdicionCdpRecorder` (guardar), `AnulacionCdpRecorder` (anular), `AuditoriaCdpLog` (las dos auditorías) |
| Controlador | `app/Http/Controllers/Presupuesto/Procesos/Cdp/CdpController.php` |
| Rutas | `routes/presupuesto.php`: `presupuesto/procesos/cdp/ver/{consecutivo}`, `presupuesto/procesos/cdp/datos`, `presupuesto/procesos/cdp/guardar`, `presupuesto/procesos/cdp/anular` |
| Vista | `Vistas/Presupuesto/Procesos/Cdp/ver.php` |
| Vue | `assets/js/Presupuesto/Procesos/Cdp/cdp_ver.js` |
| Pruebas | `tests/Unit/Modules/Presupuesto/Cdp/CdpRepositoryTest.php`, `EdicionCdpRecorderTest.php`, `AnulacionCdpRecorderTest.php` |

## Endpoints

| Ruta | Recibe | Responde |
|---|---|---|
| `POST datos` (permiso `r`) | `fiscal_year`, `cdp`, `movement_type` | el movimiento, los movimientos del CDP, el último número, el total en letras, la página del PDF y, con permiso `d`, `anulacion` (`posible`, `motivo`); con permiso `w` en el 201, `rubros` (`posible`, `motivo`, `solicitud`); `solicitud` de origen (`number`, `fiscalYear`, `url`) o null; y cada línea con su `id` |
| `POST anular` (permiso `d`) | `fiscal_year`, `cdp` | mensaje |
| `POST saldos-rubros` (permiso `w`) | `fiscal_year`, `cdp` | `saldos`: el saldo disponible del rubro presupuestal de cada línea, por su `id` |
| `POST rubros` (permiso `w`) | `fiscal_year`, `cdp`, `lines` (JSON: los rubros que se conservan, `{id, value}`), `new_lines` (JSON, como en el CDP básico) | mensaje |
| `POST guardar` (permiso `w`) | `fiscal_year`, `cdp`, `movement_type`, `date` (d/m/Y), `requested_by`, `purpose`, `agreement_number`, `agreement_purpose`, `future_years` (JSON) | mensaje |

## Enlaces viejos

`ccp-cdpVisualizar.php?is=<número>&vig=<año>` redirigía a la pantalla nueva y
se eliminó el 2026-12-20. Los auxiliares de gastos, la nómina, las ejecuciones y los
demás enlaces abren `presupuesto/procesos/cdp/ver/<número>?vigencia=<año>`.

## Cómo se verificó contra la página legacy

Las pruebas arman una base descartable con el esquema real de las tablas.

Sobre la base de Cubarral se ejecutaron las consultas de la página legacy,
copiadas tal cual, y `CdpRepository::find()` para cada movimiento de cada CDP
de todas las vigencias. Fueron 3.155 movimientos y 7.542 líneas. Se comparó
fecha, estado, solicita, objeto, usuario, total y, por línea, tipo de gasto,
dependencia, medio de pago, vigencia del gasto, proyecto, programático,
cuenta, fuente y CPC con sus nombres, DIVIPOLA, CHIP y valor: **0
diferencias**.

Por HTTP se consultó el CDP 427 y se generó su PDF. Falta probar en el
navegador guardar un cambio y las vigencias futuras.

## Comportamientos conservados

1. **Los nombres salen de cualquier versión de los catálogos** (la primera fila
   que se encuentre). La vigencia del gasto se busca por `codigo`, aunque la
   línea guarda su id. La dependencia se busca por su id tal como está o como
   número. La fuente solo tiene nombre si su código tiene más de 6 caracteres.
   Un CPC que empieza por un dígito menor que 5 es un bien, y cualquier otro un
   servicio
   (`test_the_names_come_from_any_catalog_version_with_the_legacy_lookups`).
2. **Las líneas se ordenan por cuenta**
   (`test_it_reads_a_movement_with_its_lines_ordered_by_account_and_its_total`).
3. **Se puede editar cualquier movimiento,** sea cual sea su estado. Solo se
   cambia el encabezado del movimiento que se ve
   (`test_it_updates_only_the_header_of_the_movement_shown`).
4. **La fecha de una reversión no se revisa**
   (`test_the_date_of_a_reversal_is_not_checked`).
5. **Un acuerdo sin líneas no se guarda:** si se quitan todas las vigencias
   futuras, también desaparecen el número y el objeto del acuerdo
   (`test_an_agreement_without_lines_is_not_kept`).
6. **La flecha "siguiente" se detiene en el último número** del tipo de
   movimiento que se ve, y avanza de uno en uno aunque falten números.

## Diferencias deliberadas

1. **SQL con parámetros y una sola transacción.** El legacy armaba el SQL con
   los valores del formulario: unas comillas en el objeto rompían el `UPDATE`.
2. **Guardar exige el permiso `w`.** La página legacy guardaba con `r`.
3. **Las líneas viejas de vigencias futuras se borran.** El legacy borraba el
   acuerdo antes de leer su id, así que sus líneas quedaban sin acuerdo en
   `ccpetcdp_vigencias_futuras_det`. Nadie las veía
   (`test_the_future_years_are_replaced_and_their_old_lines_removed`).
4. **No se guarda nada sobre un CDP que no existe.** El legacy podía dejar
   vigencias futuras de un número sin CDP
   (`test_a_cdp_that_does_not_exist_is_not_touched`).
5. **Un número que no existe muestra un aviso** en lugar de la pantalla vacía.
   Al cambiar de número se conserva el movimiento si el CDP lo tiene; si no,
   se muestra el 201.
6. **Se anula desde aquí.** En el legacy el botón de anular de esta pantalla
   estaba comentado y se anulaba desde la búsqueda. Ahora el botón Anular dice
   si el CDP se puede anular y por qué no
   (`test_the_screen_is_told_why_a_cdp_cannot_be_annulled_without_changing_anything`).
   Frente al legacy, el servidor revisa que el CDP se pueda anular (el legacy
   confiaba en el navegador,
   `test_only_an_active_cdp_with_its_whole_value_left_is_annulled`); se quitó
   la segunda actualización de la solicitud, que reabría otra solicitud (en
   Cubarral coincide en 1 de 377,
   `test_the_second_request_update_of_the_legacy_controller_is_not_made`); y se
   hace en una transacción, con un error claro si falta el permiso `d`.
7. **El PDF imprime lo guardado,** no lo que hay en pantalla. Si hay cambios
   sin guardar, la pantalla lo avisa antes de imprimir. El legacy imprimía lo que
   se veía en pantalla, y así salía, por ejemplo, una fecha que no se había
   guardado.
8. **Aviso de cambios sin guardar.** Si se puede guardar, una etiqueta dice
   "En edición" y se vuelve ámbar ("cambios sin guardar") cuando lo que hay en
   pantalla difiere de lo guardado. Entonces el navegador pide confirmar antes de
   salir de la página, y la pantalla pide confirmar antes de cambiar de número o
   de movimiento. El legacy no avisaba.
