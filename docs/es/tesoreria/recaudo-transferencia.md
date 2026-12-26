# Recaudo Transferencias

Tesorería › Recaudo › Recaudo Transferencias. Registra lo que llegó por una
[liquidación de transferencia](liquidacion-transferencia.md): guarda el recaudo
(`tesorecaudotransferencia`, movimiento 101), sus ingresos
(`tesorecaudotransferencia_det`), los rubros que afecta (`pptoingtranppto`) y el
comprobante contable tipo **14** con el número del recaudo. La liquidación pasa a
pagada.

Es el mismo proceso del [recaudo de ingresos internos](recaudo-ingresos-internos.md):
desde el 2026-12-23 comparten pantallas, reglas y código, y solo cambian las tablas,
el tipo de comprobante y los nombres, que están en `OrigenIngreso`. **Un cambio en uno
se ve en el otro.** Lo que hacen Crear, Buscar, Ver y Reflejar está en esa guía; aquí
va lo propio de la transferencia.

Reemplaza `teso-recaudotransferencia.php`, `teso-buscarecaudotransferencia.php`,
`teso-editarecaudotransferencia.php` y `teso-recaudotransferenciaexcel.php`, que se
eliminaron. Ver también [comprobantes](../contabilidad/comprobantes.md) y
[cambio de banco](cambio-banco-recaudos-transferencia.md).

## Pantallas

| Pantalla | URL | Permiso |
|---|---|---|
| Crear | `tesoreria/recaudos/transferencia/crear` | `w` |
| Buscar | `tesoreria/recaudos/transferencia/buscar` | `r` |
| Ver (y editar) | `tesoreria/recaudos/transferencia/ver/{id}` | `r` (Guardar: `u`; Anular: `d`) |
| Reflejar: buscar y ver | `contabilidad/herramientas/comprobante-transferencia/buscar`, `…/ver/{id}` | `r` de la opción de reflejar (reflejar: `w` o `u`) |

El permiso es el de la opción de menú `tesoreria/recaudos/transferencia/crear`
("Recaudo Transferencias", llave `opciones.RecaudoTransferencias`). Sin `{id}`, Ver
abre el último recaudo.

## Reglas propias

Las demás son las de ingresos internos (`NuevoRecaudo`, `RecaudoRecorder`).

| Regla | Dónde |
|---|---|
| Una liquidación con situación de fondos (CSF) se recauda en una cuenta bancaria, y una sin situación (SSF), en un medio de pago. No hay opción de caja | `CuentaRecaudoCatalog` |
| Se guarda el número de la cuenta en `ncuentaban` y su tercero en `banco`; de un medio de pago, su tercero en los dos | `OrigenIngreso::newCollectionColumns` |
| La cuenta del concepto contable es la vigente en la **fecha del recaudo**: de cada lado, la de `fechainicial` más reciente que no pase la fecha | `ConceptoCuentaQuery` |
| El concepto empieza con el de la liquidación y se puede cambiar (máximo 200 caracteres); la liquidación conserva el suyo | `NuevoRecaudo`, `OrigenIngreso::collectionConceptLength` |
| La fecha no puede ser anterior a la de la liquidación; el mismo día sí. Al editar solo se revisa si se cambia | `RecaudoRecorder` |
| Con `configbasica.restriccion_fechas` en 'S', la fecha sigue el orden de los recaudos de transferencia del mismo año | `OrdenCronologico` |
| Un ingreso mal parametrizado se rechaza antes de guardar, editar o reflejar, y el mensaje dice qué falta | `IngresoParametrizacionCheck` ([guía](ingresos-otros-tributos.md#alertas-de-mala-parametrización)) |
| Todos los accesos van con `tipo_mov = '101'`: la tabla guarda también las filas del cambio de banco (301), con el mismo número | `RecaudoRepository`, `RecaudoRecorder` |

### Recaudos viejos sin medio de pago

Al editar o reflejar un recaudo sin situación de fondos, las versiones anteriores
borraban su medio de pago (`banco` y `ncuentaban`), y unos pocos recaudos guardaron la
cuenta contable en lugar del número. Ver, editar y reflejar toman entonces el medio o
la cuenta que tenga la **cuenta que debitó su comprobante**
(`CuentaRecaudoCatalog::stored`). Si tampoco se encuentra, no se puede reflejar hasta
elegir otra. En la base revisada están así 168 de los 570 activos de
2024 a 2026.

### Particularidades que se mantienen

Cada una tiene prueba:

- Una liquidación vieja con `medio_pago` 0 se muestra SSF, pero se recauda en banco.
- Editar y reflejar escriben con la **parametrización actual** del ingreso y con la
  sección de la liquidación.
- Anular conserva los ingresos y las filas del presupuesto; los informes no las
  cuentan porque miran el estado del recaudo.
- Un recaudo reversado se puede reflejar; uno anulado, no.
- El PDF suma el comprobante por cuenta.

## Diferencias

### Con la primera versión migrada (2026-12-23)

- El recaudo tiene su propio concepto, que se puede cambiar.
- La fecha no puede ser anterior a la de la liquidación y sigue el orden de los
  documentos.
- Editar o reflejar un recaudo SSF ya no borra su medio de pago.
- El recaudo de una liquidación reversada sale una sola vez en Buscar.
- Una liquidación con la fuente o la sección en blanco no afecta el presupuesto en
  blanco: se completa con lo que el recaudo ya tenía o con la parametrización, y si no
  se puede, se rechaza.
- Un ingreso con varias líneas afecta solo la de la fuente de la liquidación, si la
  tiene.
- Buscar es la búsqueda común, con la cuenta donde se recaudó, el valor y el estado.
- El PDF dice CSF o SSF según la liquidación.
- La cuenta guardada sirve para reflejar aunque ya no esté activa.
- Los mensajes y el detalle de la auditoría son los de ingresos internos.

### Con la página vieja

- Los porcentajes del ingreso se aplican: la vieja escribía el valor completo en cada
  fila del presupuesto y contabilizaba todo en el concepto de la primera línea.
- Un ingreso mal parametrizado se rechaza, en vez de guardar el recaudo incompleto.
- Los ingresos, los valores y las secciones salen de la liquidación, no del navegador.
- Al recaudar, la liquidación queda pagada y al anular vuelve a quedar activa.
- Anular exige que el recaudo esté activo, no borra la afectación presupuestal y ya no
  descuenta `pptocuentaspptoinicial.ingresos`, que al crear nunca se sumaba.
- El centro de costo sale de la sección presupuestal; `cc` no se escribe y
  `presupuesto` es siempre 3. Ya no existen "¿Ingresa presupuesto? NO" ni "No
  contabiliza".
- Se pueden cambiar la fecha y la cuenta; la vieja era de solo lectura.
- Solo la última vigencia del ingreso entra a la afectación y al comprobante.
- El número es el que da la tabla, no `MAX + 1`.
- El detalle del comprobante es "Ingreso NOMBRE" (antes "Recaudo TransferenciaNOMBRE").
- "Reversado" se muestra como tal; la vieja decía "Anulado".

## Dónde vive el código

| Qué | Dónde |
|---|---|
| Controladores | `RecaudoTransferenciaController` y `ReflejarRecaudoTransferenciaController`, hijos de `RecaudoIngresoController` y `ReflejarRecaudoIngresoController` |
| Lógica | `modules/Tesoreria/IngresosInternos/` (`Recaudo*`, `NuevoRecaudo`), con `OrigenIngreso::Transferencia` |
| Asiento, afectación, cuentas y PDF | `modules/Tesoreria/RecaudoTransferencia/` |
| Vistas | `Vistas/Tesoreria/Recaudos/RecaudoIngresosInternos/` |
| Vue | `assets/js/Tesoreria/Recaudos/recaudo_ingresos_internos.js`, que reconoce la transferencia por la URL |
| Rutas | `routes/tesoreria.php`, `routes/contabilidad.php` |
| Pruebas | `tests/Unit/Modules/Tesoreria/RecaudoTransferencia/` |

El **PDF** (`RecaudoTransferenciaPdf`) lleva los firmantes de "Firmas pdf" (Administración > Recursos),
documento "Recaudo por transferencia", vigentes en su fecha; si no hay, el espacio
"Recibido y sello" en blanco. También cuando se imprime desde Reflejar.

## Endpoints

Bajo `tesoreria/recaudos/transferencia/`: `crear`, `buscar`, `ver/{id?}`, `pdf/{id?}`
(GET), y por POST `excel`, `busqueda`, `liquidaciones`, `cuentas`, `datos`,
`previsualizar`, `guardar`, `actualizar` y `anular`, con los mismos campos de
[ingresos internos](recaudo-ingresos-internos.md#endpoints). `cuentas` reemplaza a
`cuentas-bancarias` y `medios-pago`.

Bajo `contabilidad/herramientas/comprobante-transferencia/`: `buscar`, `ver/{id?}`,
`pdf/{id?}`, `busqueda`, `datos` y `reflejar`.

## Enlaces viejos

El auxiliar de ingresos (presupuesto), la ejecución de ingresos y las páginas
de reflejar apuntaban a `teso-editarecaudotransferencia.php?idrecaudo=N` y a
`teso-buscarecaudotransferencia.php?id=N`; ahora abren
`tesoreria/recaudos/transferencia/ver/N` y `…/buscar` (el `?id=` solo resaltaba
una fila y no se conservó). `teso-liquidacionrecaudo.php` (la ventana de
liquidaciones de la página de crear) y `teso-recaudoTransferencia(Crear|Buscar|Ver).php`
(sin su carpeta de JavaScript, ya no funcionaban) se eliminaron.
`teso-pdfrecaudostrans.php` se queda: lo usan las páginas de reflejar.
`teso-liquidacionRecaudoTransferenciaVer.php` (la liquidación, ya migrada y
eliminada; ver [liquidación recaudo transferencia](liquidacion-transferencia.md))
enlazaba a `teso-recaudoTransferenciaVer?id=`; ahora el número del recaudo abre
`tesoreria/recaudos/transferencia/ver/N` con doble clic. No hace falta
migración: las tablas no cambian.

## Cómo se verificó

**El código compartido (2026-12-23)**, con una entidad real y en solo lectura: se
armaron el comprobante y la afectación de los recaudos activos y se compararon con los
guardados.

| Año | Recaudos | Idénticos | Otro presupuesto | Otro comprobante | Los dos | Se rechazan |
|---|---|---|---|---|---|---|
| 2026 | 193 | 140 | 50 | 2 | 1 | 0 |
| 2025 | 195 | 186 | 2 | 7 | 0 | 0 |
| 2024 | 182 | 130 | 27 | 16 | 0 | 9 |

- **Presupuesto**: en los de 2026 que se revisaron cambia la sección: el recaudo quedó
  en la 21 y su liquidación dice 16. Editar o reflejar uno de esos lo pasa a la 16, como
  ya hacía la versión anterior.
- **Comprobante**: el concepto contable del ingreso se reconfiguró después.
- **Rechazos**: ingresos que hoy no tienen cuenta débito o líneas de contabilización.

**La primera migración**: contra el código de las páginas eliminadas (en el historial de git) y contra la
copia de `cubarral_alcal`, solo lectura:

- **Buscar**: 69 combinaciones de filtros (7 rangos de fechas por 8 textos,
  códigos, liquidaciones y documentos): mismas filas, orden, nombres y totales.
- **Ver**: los 2594 recaudos de movimiento 101: cabecera, líneas, afectación,
  comprobante por cuenta y banco o medio, idénticos.
- **Liquidaciones pendientes**: 5 textos (48 filas con ninguno): mismas filas,
  nombres y líneas.
- **Escritura**: se rehízo el comprobante, la afectación y las líneas de los 267
  recaudos activos escritos en el formato actual. Líneas: 267 de 267 iguales.
  Comprobante: 257 iguales; los otros 10 solo difieren en la cuenta crédito,
  cuyo concepto se reconfiguró después de guardar. Afectación: 251 iguales; de
  los otros 16, 15 difieren en la sección presupuestal (la vieja guardaba la
  que mandaba el navegador) y 1 en la cuenta presupuestal (ingreso
  reconfigurado). Los 1067 recaudos anteriores los escribieron versiones viejas
  con otros detalles y no son comparables.
