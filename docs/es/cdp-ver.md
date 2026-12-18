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

- **Encabezado:** número (con flechas para ir al anterior o al siguiente),
  vigencia, movimiento, fecha, estado, solicita y objeto. El movimiento lista
  los que tiene el CDP (201 creación, 401 reversión total, 402 reversión
  parcial) y muestra el que se elija.
- **Detalle:** dependencia, medio de pago, vigencia del gasto, proyecto,
  programático, cuenta, fuente, CPC y valor, con el total y el valor en letras.
- **Vigencias futuras:** número y objeto del acuerdo, y sus líneas (vigencia,
  sector, fuente, proyecto y valor), que se agregan y se quitan en pantalla.
- **Guardar** cambia la fecha, el solicitante y el objeto del movimiento que se
  ve, y reemplaza las vigencias futuras del CDP.
- **PDF:** imprime con `cdpPdf.php` si `configbasica.version` es 2, y si no con
  `ccp-cdpPdf.php`, igual que antes. La pantalla les envía los mismos campos que
  enviaba el formulario legacy, con lo que se ve en pantalla aunque no se haya
  guardado.
- **Permisos:** la opción es `ccp-gestioncdp`. Para abrir la pantalla e imprimir
  se necesita `r`; para guardar, `w`.

## Reglas

- La fecha de un 201 no puede ser anterior a la del 201 anterior del año ni
  posterior a la del siguiente. Los CDP anulados (`N`) no cuentan. La fecha de
  una reversión no se revisa.
- Solicita y fecha son obligatorios. Cada vigencia futura necesita sus cinco
  campos. El valor puede traer comas de miles, que se quitan antes de guardar.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Presupuesto/Cdp/`: `CdpRepository` (el movimiento con sus nombres, los movimientos del CDP, el último número y la impresión que usa la entidad), `EdicionCdp` y `VigenciaFutura` (lo que llega del formulario), `EdicionCdpRecorder` (guardar) |
| Controlador | `app/Http/Controllers/Presupuesto/Procesos/Cdp/CdpController.php` |
| Rutas | `routes/presupuesto.php`: `presupuesto/procesos/cdp/ver/{consecutivo}`, `presupuesto/procesos/cdp/datos`, `presupuesto/procesos/cdp/guardar` |
| Vista | `Vistas/Presupuesto/Procesos/Cdp/ver.php` |
| Vue | `assets/js/Presupuesto/Procesos/Cdp/cdp_ver.js` |
| Pruebas | `tests/Unit/Modules/Presupuesto/Cdp/CdpRepositoryTest.php`, `EdicionCdpRecorderTest.php` |

## Endpoints

| Ruta | Recibe | Responde |
|---|---|---|
| `POST datos` (permiso `r`) | `fiscal_year`, `cdp`, `movement_type` | el movimiento, los movimientos del CDP, el último número, el total en letras y la página del PDF |
| `POST guardar` (permiso `w`) | `fiscal_year`, `cdp`, `movement_type`, `date` (d/m/Y), `requested_by`, `purpose`, `agreement_number`, `agreement_purpose`, `future_years` (JSON) | mensaje |

## Enlaces viejos

`ccp-cdpVisualizar.php?is=<número>&vig=<año>` (RETIRED) redirige a la pantalla
nueva. Sin número va a la búsqueda de CDP
([cdp-buscar.md](cdp-buscar.md)).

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
6. **El PDF imprime lo que se ve en pantalla,** aunque no se haya guardado.
7. **La flecha "siguiente" se detiene en el último número** del tipo de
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
6. **No hay botón de anular.** En el legacy estaba comentado y nadie podía
   usarlo, así que no se migró.
