# Liquidación Recaudo Transferencia

Tesorería › Liquidaciones › Liquidación Recaudo Transferencia. Registra lo que
una entidad va a recibir por transferencia: guarda la liquidación
(`tesorecaudotransferencialiquidar`, movimiento 101), una línea por cada ingreso
(`tesorecaudotransferencialiquidar_det`) y, si lleva causación, el comprobante
contable tipo **28** con el número de la liquidación. Después la cobra el
[recaudo transferencia](recaudo-transferencia.md).

Es el mismo proceso de la
[liquidación de ingresos internos](liquidacion-ingresos-internos.md): desde el
2026-12-23 comparten pantallas, reglas y código, y solo cambian las tablas, el tipo
de comprobante y los nombres, que están en `OrigenIngreso`. **Un cambio en una se ve
en la otra.** Lo que hacen Crear, Buscar, Ver y Reflejar, los avisos de la causación,
los buscadores de ingresos y terceros y la detección de cambios en los parámetros
está en esa guía; aquí va lo propio de la transferencia.

Reemplaza `teso-recaudotransferencialiquidar.php`, `teso-buscarecaudotransferencialiquidar.php`,
`teso-editarecaudotransferencialiquidar.php`, `teso-liquidarrecaudotransferenciaexcel.php`,
`teso-pdfliquidarecaudostrans.php`, `teso-liquidacionRecaudoTransferenciaBuscar.php`,
`teso-liquidacionRecaudoTransferenciaVer.php`, `teso-liquidacionRecaudoTransferencia.php`
y `cont-recaudotransferencialiquidar-reflejar.php`, que se eliminaron. Ver también
[comprobantes](../contabilidad/comprobantes.md) y
[reversión de liquidaciones](reversion-liquidaciones.md).

## Pantallas

| Pantalla | URL | Permiso |
|---|---|---|
| Crear | `tesoreria/liquidaciones/transferencia/crear` | `w` |
| Buscar | `tesoreria/liquidaciones/transferencia/buscar` | `r` |
| Ver (y editar) | `tesoreria/liquidaciones/transferencia/ver/{id}` | `r` (Guardar: `u`; Anular: `d`) |
| Reflejar: buscar y ver | `contabilidad/herramientas/liquidacion-transferencia/buscar`, `…/ver/{id}` | `r` de la opción de reflejar (reflejar: `w` o `u`) |

El permiso es el de la opción de menú `tesoreria/liquidaciones/transferencia/crear`
("Liquidación Recaudo Transferencia", llave `opciones.legacy.108`). Sin `{id}`, Ver
abre la última liquidación.

## Reglas propias

Las demás son las de ingresos internos (`LiquidacionForm`, `LiquidacionRecorder`).

| Regla | Dónde |
|---|---|
| Tablas, columna del comprobante (`idcomp`), tipo 28 y nombres de la auditoría | `OrigenIngreso` |
| `banco`, `ncuentaban` y `cc` de la cabecera se escriben vacíos: la tabla los exige | `OrigenIngreso::settlementBlankColumns` |
| El concepto tiene máximo 200 caracteres con causación y 152 sin ella, porque el aviso "ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE - " ocupa el resto de la columna | `OrigenIngreso::settlementConceptLength` |
| Todos los accesos van con `tipo_mov = '101'`: la tabla guarda también la fila de la reversión | `LiquidacionRepository`, `LiquidacionRecorder` |
| "Recaudada" es que un `tesorecaudotransferencia` activo, de movimiento 101, tenga su número en `idcomp` | `LiquidacionRepository` |
| La reversión de una liquidación arma su comprobante 2028 desde el 28; sin causación no hay nada que revertir | [reversión](reversion-liquidaciones.md) |
| Con `configbasica.restriccion_fechas` en 'S', la fecha sigue el orden de las liquidaciones de transferencia del mismo año | `OrdenCronologico` |

### Particularidades que se mantienen

Cada una tiene prueba en `LiquidacionTransferenciaRecorderTest`, `…RepositoryTest` o
`…CatalogTest`:

- Las cuentas del concepto contable son las **más nuevas** de cada lado, sin mirar la
  fecha. El recaudo transferencia, en cambio, usa las vigentes en su fecha.
- Reflejar escribe el comprobante aunque la liquidación no requiera causación (en
  `cubarral_alcal`, 516 sin causación y 500 con comprobante 28 activo), y sirve para
  cualquier estado menos anulada.
- Los valores del comprobante no se redondean a centavos.
- El código del ingreso va en mayúsculas en el detalle del comprobante; su nombre, no.
- El tercero se guarda como se eligió, sin buscarlo otra vez.
- Una sección sin centro de costo contabiliza en `01`.

## Diferencias

### Con la primera versión migrada (2026-12-23)

- El **concepto se puede cambiar** al editar.
- La fecha sigue el orden de los documentos, si la entidad restringe las fechas.
- Buscar es la búsqueda común: número exacto, tercero o concepto en todas las fechas,
  valor exacto y estado. Una activa sin recaudo dice **Pendiente de recaudo**.
- El tercero se nombra por su documento exacto; antes, por el primero que empezara igual.
- Se ven el rubro presupuestal de cada ingreso y el comprobante antes de guardar.
- Los mensajes y el detalle de la auditoría son los de ingresos internos.

### Con la página vieja

- **Guardar y Anular solo salen si está activa y ningún recaudo activo la cobra.** La
  vieja dejaba cambiar una ya cobrada. Si su único recaudo se anuló, se puede.
- El número es el que da la tabla, no `MAX + 1`; el total lo calcula el servidor.
- Anular pide el permiso `d` y revisa la fecha guardada; editar, la guardada y la nueva.
- La causación de una guardada se lee del aviso del concepto, que ya no se repite.
- Un ingreso con varias vigencias contabiliza solo la última.
- Reflejar no vuelve a escribir los ingresos, y no pierde uno que ya no exista.
- "Reversada" se muestra como tal; la vieja decía "Anulado".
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

## Dónde vive el código

| Qué | Dónde |
|---|---|
| Controladores | `LiquidacionTransferenciaController` y `ReflejarLiquidacionTransferenciaController`, hijos de `LiquidacionIngresoController` y `ReflejarLiquidacionIngresoController` |
| Lógica | `modules/Tesoreria/IngresosInternos/` (`Liquidacion*`), con `OrigenIngreso::Transferencia` |
| Catálogo de ingresos y asiento | `modules/Tesoreria/LiquidacionTransferencia/` |
| Vistas | `Vistas/Tesoreria/Recaudos/LiquidacionIngresosInternos/` |
| Vue | `assets/js/Tesoreria/Recaudos/liquidacion_ingresos_internos.js`, que reconoce la transferencia por la URL |
| Rutas | `routes/tesoreria.php`, `routes/contabilidad.php` |
| Pruebas | `tests/Unit/Modules/Tesoreria/LiquidacionTransferencia/` |

El **PDF** es `LiquidacionPdf`, el mismo de ingresos internos. Sus firmantes salen de
"Firmas pdf" (Administración > Recursos), documento "Liquidación de recaudo por transferencia".

## Endpoints

Bajo `tesoreria/liquidaciones/transferencia/`: `crear`, `buscar`, `ver/{id?}`,
`pdf/{id?}/{tipo?}` (GET; `{tipo}` lo traen enlaces viejos y no se usa), y por POST
`excel`, `busqueda`, `datos-iniciales`, `terceros`, `datos`, `previsualizar`,
`guardar`, `actualizar` y `anular`, con los mismos campos de
[ingresos internos](liquidacion-ingresos-internos.md#endpoints).

Bajo `contabilidad/herramientas/liquidacion-transferencia/`: `buscar`, `ver/{id?}`,
`pdf/{id?}`, `busqueda`, `datos` y `reflejar`.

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

## Cómo se verificó

**El código compartido (2026-12-23)**, con una entidad real y en solo lectura: se armó
el comprobante de las liquidaciones no anuladas con causación y se comparó con el
guardado.

| Año | Liquidaciones | Idénticas | Diferentes |
|---|---|---|---|
| 2026 | 195 | 188 | 7 |
| 2025 | 204 | 190 | 14 |
| 2024 | 178 | 154 | 24 |

En las diferentes que se revisaron, las cuentas del concepto cambiaron después de
guardarlas o el ingreso ya no se contabiliza.

**La primera migración**: contra el código de las páginas eliminadas (en el historial de git) y contra la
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
