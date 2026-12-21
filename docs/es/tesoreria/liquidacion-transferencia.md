# Liquidación Recaudo Transferencia

Tesorería › Liquidaciones › Liquidación Recaudo Transferencia. Registra lo que
una entidad va a recibir por transferencia: guarda la liquidación
(`tesorecaudotransferencialiquidar`, movimiento 101), una línea por cada ingreso
(`tesorecaudotransferencialiquidar_det`) y, si requiere causación, el comprobante
contable tipo 28 con el número de la liquidación. La liquidación es la que el
[recaudo transferencia](recaudo-transferencia.md) cobra después. Reemplaza
`teso-recaudotransferencialiquidar.php`, `teso-buscarecaudotransferencialiquidar.php`,
`teso-editarecaudotransferencialiquidar.php`, `teso-liquidarrecaudotransferenciaexcel.php`,
`teso-pdfliquidarecaudostrans.php`, `teso-liquidacionRecaudoTransferenciaBuscar.php`,
`teso-liquidacionRecaudoTransferenciaVer.php`, `teso-liquidacionRecaudoTransferencia.php`
y `cont-recaudotransferencialiquidar-reflejar.php`, que se eliminaron.

La lógica vive en `modules/Tesoreria/LiquidacionTransferencia/` y la pantalla en
`LiquidacionTransferenciaController`, hecha como la de
[Recaudo Transferencia](recaudo-transferencia.md). Antes compartía
`LiquidacionesController`, `LiquidacionesModel` y `liquidaciones.js` con "Liquidación
ingresos internos" (según `tipo_liquidacion`); esa pantalla se quedó con ellos y no
cambió. Ver también [comprobantes](../contabilidad/comprobantes.md),
[reversión de liquidaciones](reversion-liquidaciones.md) y
[migrar una pantalla](../migrar-una-pantalla.md).

## Qué hace

| Pantalla | URL | Permiso |
|---|---|---|
| Crear | `tesoreria/liquidaciones/transferencia/crear` | `w` |
| Buscar | `tesoreria/liquidaciones/transferencia/buscar` | `r` |
| Ver (y editar) | `tesoreria/liquidaciones/transferencia/ver/{id}` | `r` (Guardar: `u`; Anular: `d`) |
| Reflejar: buscar y ver | `contabilidad/herramientas/liquidacion-transferencia/buscar`, `…/ver/{id}` | `r` de la opción de reflejar (reflejar: `w` o `u`) |

El permiso es el de la opción de menú `tesoreria/liquidaciones/transferencia/crear`
("Liquidación Recaudo Transferencia", llave `opciones.legacy.108`). El menú abre
Crear, como antes. El `{id}` de Ver es el `id_recaudo` de las páginas viejas; sin
`{id}` abre la última liquidación.

- **Crear**: fecha, causación contable (Sí o No), medio de pago (CSF o SSF),
  tercero (doble clic para buscarlo por documento o nombre) y concepto; el detalle
  se arma eligiendo el ingreso (doble clic), la fuente si el ingreso la pide y el
  valor. Un ingreso compuesto agrega una línea por cada una de las suyas, sin
  pedir fuente. Avisa si se sale con cambios sin guardar. Al guardar abre Ver.
- **Buscar**: fechas (se llenan las dos o ninguna), código, CC/NIT y texto
  (concepto o código); de 25 en 25 hasta todo. Una liquidación se abre solo con
  doble clic. **Excel**, en la barra, exporta todas las liquidaciones que encuentra
  el último filtro (no solo la página) con el total de las vivas.
- **Ver**: flechas a la anterior y a la siguiente; dos filas: código, fecha,
  causación, medio de pago y estado; tercero y, si la cobra un recaudo, el número
  del recaudo transferencia, que se abre con doble clic ("Doble clic para ver el
  recaudo"). Detalle de ingresos, PDF y botón atrás a Buscar. **Guardar** (fecha,
  tercero, causación, medio de pago y líneas; el concepto no cambia) y **Anular**
  salen solo si la liquidación está activa (estado S), ningún recaudo activo la
  cobra, el período está abierto y el usuario tiene el permiso (`u` y `d`); si no,
  el botón no se muestra y la ficha dice "solo consulta".
- **Reflejar** (Contabilidad › Herramientas › Reflejar documentos ›
  Liquidación recaudo transferencia): la misma pantalla en modo reflejar. Buscar
  tiene el botón Reflejar en cada fila (y abre Ver con doble clic); Ver tiene el
  botón Reflejar, salvo en una anulada. Reflejar vuelve a escribir el comprobante.
  Los informes de comprobantes (descuadrados, sin contabilización, tipo 28)
  enlazan aquí con `?consecutivo=`.

## Reglas

| Regla | Origen |
|---|---|
| Fecha, tercero, concepto y al menos una línea con ingreso y valor son obligatorios; el concepto no pasa de lo que cabe en la columna; el ingreso debe existir y estar bien parametrizado (ver Diferencias con la página vieja) | `NuevaLiquidacionTransferencia`, `LiquidacionTransferenciaInput` |
| La fecha no puede estar bloqueada (período cerrado), para guardar, editar, anular y reflejar | `WriteGuard`, `PeriodoCerrado` |
| Número de la liquidación: el `id_recaudo` que da el insert; es el del comprobante 28 y el de las líneas | `LiquidacionTransferenciaRecorder` |
| Cabecera: `idcomp` = id de la cabecera del comprobante (0 si no hay), `vigencia` = año de la fecha, `estado` = S, `medio_pago` 1 (CSF) o 2 (SSF), `tipo_mov` = 101 y `banco`, `ncuentaban` y `cc` vacíos (se escriben explícitos: la tabla los exige) | `LiquidacionTransferenciaRecorder::create` |
| El total es la suma de las líneas, calculada en el servidor | `LiquidacionTransferenciaRecorder` |
| Línea: ingreso, valor, estado S, fuente y `cc` = código de la sección presupuestal | `LiquidacionTransferenciaRecorder` |
| Concepto: se limpia (`strClean`, `replaceChar`) y se pasa a mayúsculas (`strtoupper`); con causación No se le antepone "ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE - " una sola vez, y la causación de una liquidación guardada se lee de ese prefijo | `LiquidacionTransferenciaInput`, `LiquidacionTransferencia::isAccounted` |
| El comprobante 28 solo existe con causación Sí: por cada línea, por cada línea de la **última vigencia** del ingreso con `gravado = 'S'`, por cada cuenta del concepto contable (módulo 4, tipo C) hay una línea de comprobante; débito si la fila es `debito = 'S'`, crédito si no; valor × porcentaje / 100 sin redondear; tercero de la liquidación; centro de costo de la sección del ingreso ("01" si no hay); detalle "Causacion CODIGO NOMBRE" | `LiquidacionTransferenciaAsiento`, `LiquidacionTransferenciaCatalog` |
| Sin líneas contables no queda comprobante; al editar o reflejar se borra el que había | `LiquidacionTransferenciaRecorder` |
| Editar (solo activas que ningún recaudo activo cobra): se cambian fecha, tercero, causación, medio de pago y líneas; se borran y vuelven a escribir las líneas y el comprobante; causación No borra el comprobante. Se verifica la fecha guardada y la nueva | `LiquidacionTransferenciaRecorder::update` |
| Anular (solo activas que ningún recaudo activo cobra): estado N y el comprobante anulado (cabecera y líneas, conservando valores); las líneas de la liquidación se conservan. Pide el permiso `d` y verifica la fecha guardada | `LiquidacionTransferenciaRecorder::annul` |
| "Cobrada por un recaudo activo": existe un `tesorecaudotransferencia` en estado S, `tipo_mov` 101 y `idcomp` = número | `LiquidacionTransferenciaRepository` |
| Reflejar: una anulada (N) no se refleja; una pagada (P) o reversada (R) sí. Reescribe el comprobante y `idcomp`, no las líneas | `LiquidacionTransferenciaRecorder::reflect` |
| Todos los accesos a la liquidación son por `tipo_mov = '101'` (la tabla guarda también la fila de reversión) | `LiquidacionTransferenciaRepository`, `Recorder` |
| Crear, editar, anular y reflejar escriben auditoría con detalle (qué se guardó, o antes → después, tomado en la misma transacción). Crear, editar y anular van con la opción de esta pantalla ("Liquidación Recaudo Transferencia"); reflejar, con "Liquidacion transferencia" | `AuditDetail`, `AuditSnapshot` |
| Buscar: solo `tipo_mov = '101'`, con `LIKE 'texto%'` en el concepto o el código; código y documento comparan como número; el nombre del tercero sale por prefijo; la liquidación muestra el recaudo activo que la cobra y el estado Activo, Pagado, Anulado o Reversado | `LiquidacionTransferenciaRepository::search` |
| Una liquidación sin causación no tiene comprobante que revertir; la reversión de las demás arma su 2028 desde el 28 | [reversión](reversion-liquidaciones.md) |
| Una liquidación nueva aparece en el recaudo transferencia pendiente de cobrar; una anulada no | `RecaudoTransferenciaRepository::pending` |

### Particularidades que se mantienen

Cada una tiene prueba, para que cambiarla sea una decisión:

- La cuenta del concepto es la **versión más reciente** de cada lado, sin mirar la
  fecha de la liquidación (el recaudo transferencia, en cambio, usa la vigente en
  la fecha: `ConceptoCuentaQuery`). `test_legacy_quirk_the_concept_accounts_are_the_newest_version_whatever_the_date_of_the_settlement`.
- Reflejar fuerza la causación Sí: una liquidación "NO REQUIERE CAUSACION" queda
  con comprobante 28 al reflejarla (en `cubarral_alcal`, 516 liquidaciones sin
  causación y 500 con comprobante 28 activo). `test_legacy_quirk_reflecting_forces_accounting_on_for_a_settlement_that_does_not_require_it`.
- Reflejar sirve para todos los estados menos anulada, también pagada o reversada.
  `test_legacy_quirk_every_state_but_annulled_can_be_reflected`.
- El valor de cada línea del comprobante es valor × porcentaje sin redondear a
  centavos. `test_legacy_quirk_the_amounts_are_value_times_percentage_not_rounded_to_cents`.
- El concepto se pasa a mayúsculas con `strtoupper` y el código del ingreso va en
  mayúsculas en el detalle del comprobante, pero el nombre no.
  `test_legacy_quirk_the_code_of_the_income_is_uppercased_in_the_voucher_detail_and_the_name_is_not`.
- El tercero se guarda como se elige, sin buscarlo de nuevo
  (`test_legacy_quirk_the_contributor_is_saved_as_typed_without_looking_it_up`) y el
  nombre en las listas sale por prefijo del documento
  (`test_the_contributor_is_named_by_prefix_but_a_blank_one_is_not_named_in_the_list`).
- Buscar: si hay texto, código o documento, las fechas no se aplican; sin fecha
  inicial lista hasta la final y sin final no lista nada; código y documento
  comparan como número. `test_legacy_quirk_the_dates_are_not_applied_when_the_text_the_number_or_the_document_is_set`,
  `test_legacy_quirk_a_missing_start_lists_up_to_the_end_and_a_missing_end_lists_nothing`.
- Una línea cuyo ingreso ya no existe no se muestra en Ver
  (`test_legacy_quirk_a_line_whose_income_no_longer_exists_is_not_shown`); una cuya
  sección o fuente no tiene nombre se muestra con el nombre en blanco.
- Una sección sin centro de costo contabiliza en "01"
  (`test_legacy_quirk_a_section_without_a_cost_center_books_on_01`).

## Dónde vive el código

- Controladores: `app/Http/Controllers/Tesoreria/Recaudos/LiquidacionTransferenciaController.php`
  y `app/Http/Controllers/Contabilidad/Herramientas/Reflejar/ReflejarLiquidacionTransferenciaController.php`.
- Dominio: `modules/Tesoreria/LiquidacionTransferencia/`: lectura
  (`LiquidacionTransferenciaRepository`, `LiquidacionTransferenciaCatalog`,
  `LiquidacionTransferencia`, `LiquidacionTransferenciaLine`,
  `LiquidacionTransferenciaSearch`, `LiquidacionTransferenciaFilters`,
  `LiquidacionTransferenciaListed`), escritura (`LiquidacionTransferenciaRecorder`,
  `NuevaLiquidacionTransferencia`, `CambioLiquidacionTransferencia`,
  `LiquidacionTransferenciaInput`, `LiquidacionTransferenciaLineInput`,
  `LiquidacionTransferenciaAsiento`, `InvalidLiquidacionTransferencia`) y el
  Excel (`LiquidacionTransferenciaSpreadsheet`). El PDF es el de la liquidación de
  ingresos internos (`Modules\Tesoreria\IngresosInternos\LiquidacionPdf`), con los
  datos de `LiquidacionTransferencia::toPdfDetail()`.
- Rutas: `routes/tesoreria.php` y `routes/contabilidad.php`.
- Vistas: `Vistas/Tesoreria/Recaudos/LiquidacionTransferencia/{_detalle,_modales,buscar,crear,ver}.php`.
- Vue: `assets/js/Tesoreria/Recaudos/liquidacion_transferencia.js` (en modo
  reflejar usa las URL de Contabilidad).
- Pruebas: `tests/Unit/Modules/Tesoreria/LiquidacionTransferencia/` y
  `tests/Unit/Http/Controllers/LiquidacionesControllerTest.php`.

## Endpoints

| Ruta | Método | Salida |
|---|---|---|
| `tesoreria/liquidaciones/transferencia/buscar`, `crear`, `ver/{id?}` | GET | la pantalla |
| `tesoreria/liquidaciones/transferencia/pdf/{id?}` | GET | el PDF |
| `tesoreria/liquidaciones/transferencia/excel` | POST (`fecha_inicial`, `fecha_final`, `buscar`, `codigo`, `documento`) | el Excel |
| `tesoreria/liquidaciones/transferencia/busqueda`, `datos-iniciales`, `terceros`, `datos` | POST | JSON |
| `tesoreria/liquidaciones/transferencia/guardar`, `actualizar`, `anular` | POST | JSON |
| `contabilidad/herramientas/liquidacion-transferencia/buscar`, `ver/{id?}`, `pdf/{id?}` | GET | pantalla y PDF del reflejar |
| `contabilidad/herramientas/liquidacion-transferencia/busqueda`, `datos`, `reflejar` | POST | JSON |

Las URL automáticas `Tesoreria/Recaudos/Liquidaciones/…Transferencia` ya no
existen: `LiquidacionesController` queda solo para ingresos internos y sus
endpoints (`guardar`, `reflejar`, `getBuscar`, `getDatos`, `delDatos` y `pdf`)
rechazan cualquier `tipo_liquidacion` distinto de `liquidacion_ingresos`. La ruta
del PDF de la liquidación de transferencia sigue aceptando el segundo segmento
`{tipo}` por los enlaces antiguos, pero no lo usa.

## Enlaces viejos

La opción de menú **Liquidar Recaudo Transferencia** (llave `opciones.legacy.132`,
oculta) y las otras dos que la nombran abren
`tesoreria/liquidaciones/transferencia/crear`. El recaudo transferencia abre su
liquidación en `tesoreria/liquidaciones/transferencia/ver/N`, y desde Reflejar en
`contabilidad/herramientas/liquidacion-transferencia/ver/N` (antes apuntaba a
`…/reconocimiento-transferencia/ver/N`, una ruta que no existe).
`TipoComprobanteCatalog` y los tres informes de comprobantes que tienen su
propia tabla de páginas apuntan el tipo 28 a la nueva pantalla de reflejar; la
página `cont-recaudotransferencialiquidar-reflejar.php` se eliminó.
`teso-liquidacionRecaudoTransferenciaBuscar.php`, `…Ver.php` y
`teso-liquidacionRecaudoTransferencia.php` estaban muertas (su carpeta de
JavaScript no está en el repositorio) y nada llegaba a ellas. No hace falta
migración: las tablas no cambian.

## Diferencias con la página vieja

Decididas, no accidentales:

- **Guardar y Anular solo salen si la liquidación está activa (S) y ningún recaudo
  activo la cobra** (decisión del 2026-12-21). La vieja dejaba editar o anular una
  liquidación ya cobrada, rompiendo el enlace del recaudo. Prueba:
  `test_only_an_active_settlement_without_an_active_collection_can_be_edited`,
  `test_only_an_active_settlement_without_an_active_collection_can_be_annulled`,
  `test_it_offers_guardar_and_anular_only_for_an_active_settlement_without_collection_in_an_open_period`.
  Una liquidación cuyo único recaudo se anuló se puede editar y anular.
- El número es el que da el insert, no `MAX + 1`.
- La cabecera se escribe con `tipo_mov = '101'` y con `banco`, `ncuentaban` y `cc`
  vacíos explícitos.
- El total es la suma de las líneas calculada en el servidor, no el del navegador.
- Anular pide el permiso `d` (la vieja pedía otro) y verifica la fecha guardada;
  editar verifica la fecha guardada y la nueva.
- La causación de una liquidación guardada se lee del prefijo del concepto, y el
  prefijo no se repite en cada guardado.
- Un ingreso con varias vigencias contabiliza solo la última.
- Reflejar reescribe el comprobante y `idcomp`, no las líneas, y no pierde una
  línea cuyo ingreso ya no existe.
- Ver muestra "Reversado" para el estado R (la vieja lo mostraba como "Anulado").
- Buscar ya no tiene el filtro de comprobante que no usaba; las filas no tienen
  botones de PDF o editar: se abre con doble clic. Los botones que no se pueden
  usar no se muestran.
- Las líneas de Ver salen ordenadas por `id_det` (la vieja no ordenaba: 5
  liquidaciones de `cubarral_alcal` listan las mismas líneas en otro orden).
- Un ingreso compuesto agrega una línea por cada una de las suyas, sin pedir fuente.
- El tercero se elige en una ventana (no se escribe) y el PDF lleva el pie de los
  documentos rediseñados.

- **Un ingreso mal parametrizado se rechaza al guardar y al editar**, igual que el
  recaudo transferencia (decisión del 2026-12-21, revierte la de mantenerlo como
  estaba): así no queda una liquidación que el recaudo rechazaría después. La
  vieja guardaba el ingreso gravado sin cuenta en su concepto sin esas líneas de
  comprobante. Antes de escribir (y antes de abrir la transacción) se corre
  `IngresoParametrizacionCheck` con los mismos argumentos que el recaudo
  (`AccountMark::DebitYes`, con presupuesto, en la fecha del documento, sin
  mirar la fuente: la liquidación la lleva en cada línea) sobre los ingresos
  distintos de las líneas, con causación Sí o No. Rechaza: ingreso sin líneas de
  contabilización, porcentajes que no suman 100, concepto sin cuenta con
  `debito = 'S'` vigente en la fecha, y, solo en los ingresos propios que afectan
  presupuesto, línea sin cuenta presupuestal, con cuenta no seleccionada o sin
  clasificadora donde la cuenta la requiere (un ingreso de terceros o que no
  afecta presupuesto no necesita cuenta presupuestal). Además, **con causación
  Sí**, el comprobante 28 usa los dos lados del concepto de los ingresos
  gravados, así que se corre la misma revisión con `AccountMark::DebitNo` (sin
  presupuesto) sobre ellos, para que el comprobante no quede descuadrado. El
  mensaje es el del recaudo: dice qué falta y dónde corregirlo. Reflejar y
  anular **no** revisan (los documentos ya guardados no se tocan) y nada de lo
  existente se modifica. Pruebas:
  `test_fix_an_income_whose_concept_has_no_debit_account_is_refused_with_and_without_accounting`,
  `test_fix_an_income_without_accounting_lines_is_refused`,
  `test_fix_with_accounting_a_gravado_income_whose_concept_has_no_credit_account_is_refused_and_without_it_is_saved`,
  `test_an_income_that_is_not_gravado_needs_no_credit_account_with_accounting`,
  `test_the_percentages_of_an_income_must_add_up_to_100_with_and_without_accounting`,
  `test_an_income_of_third_parties_or_that_does_not_affect_the_budget_needs_no_budget_account`,
  `test_an_own_budgetary_income_without_a_budget_account_is_refused`,
  `test_the_source_of_the_income_is_not_checked_because_the_settlement_carries_it`,
  `test_the_check_reads_the_concept_accounts_in_force_on_the_date_of_the_settlement`,
  `test_editing_refuses_a_badly_parametrized_income_and_changes_nothing`,
  `test_reflecting_and_annulling_still_work_when_the_income_became_badly_parametrized`;
  con la revisión rechazada no se escribe nada (`assertNothingWritten`).
  Nota: la revisión busca la cuenta vigente en la fecha del documento (como el
  recaudo), aunque el comprobante use la versión más reciente de cada lado (ver
  las particularidades): una liquidación con fecha anterior al inicio de las
  cuentas de su concepto se rechaza al guardarla de nuevo. En `cubarral_alcal`,
  de 1909 liquidaciones activas (movimiento 101) se rechazarían 569, todas con
  fecha de 2014 a 2024 (ninguna de 2025 o 2026): 568 porque el concepto no tiene
  cuenta con `debito = 'S'` en la fecha y 1 porque el ingreso no tiene líneas
  de contabilización (y con causación Sí, 299 de ellas también carecerían de la
  cuenta de crédito, `debito = 'N'`).

## Cómo se verificó la equivalencia

Contra el código de las páginas eliminadas (en el historial de git) y contra la
copia de `cubarral_alcal`, solo lectura:

- **Buscar**: 127 combinaciones de filtros, 37 769 filas, 0 diferentes.
- **Ver**: las 2115 liquidaciones (3259 líneas): cabeceras, nombres y recaudo que
  la cobra sin diferencias; 5 liquidaciones listan las mismas líneas en otro orden.
  Vecinos: 2115 revisados, 0 diferentes. Selector de ingresos: 123 ingresos, mismo
  orden, tipo, si se pueden usar y fuentes.
- **Escritura**: las líneas del comprobante que arman los auxiliares de la página
  vieja (`getCentroCosto`, `getIngresosDet`, `getConceptoDet`) y el código nuevo
  sobre los datos actuales son las mismas para las 2115 liquidaciones (3872 líneas
  por lado). Contra los comprobantes guardados de 2025 y 2026, 254 de 270 rehechos
  son idénticos; los demás se escribieron antes de que cambiara una cuenta o la
  parametrización, o con una página más vieja (detalle "Recaudo Transferencia…").
- Pruebas con base de datos temporal (se omiten sin `PROPERTY_TAX_TEST_DB_*`): el
  repositorio, el catálogo, el escritor, el asiento y la compatibilidad con el
  recaudo transferencia y la reversión. Sin base de datos: valores, filtros, PDF y
  Excel. Las pruebas de `LiquidacionesController` cubren que los endpoints
  rechazan lo que no sea ingresos internos y que el modelo conserva el mapa del
  tipo 26.
- Los controladores, las vistas y el JavaScript no se probaron en navegador: hace
  falta una pasada de crear (con causación Sí y No, ingreso simple y compuesto),
  buscar (filtros, doble clic, Excel), ver (con los permisos `u` y `d`, con período
  abierto y cerrado, con una liquidación cobrada por un recaudo, doble clic al
  recaudo), el PDF con sus marcas de agua y el reflejar (buscar, ver, botón
  reflejar). Y la liquidación de ingresos internos, que comparte el controlador
  recortado: crear, buscar, ver, PDF y reflejar.
