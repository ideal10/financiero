# Retenciones pagos

Tesorería › Recursos › Retenciones Pagos. Parametriza las retenciones que se
aplican en los pagos: el encabezado (`tesoretenciones`) y su detalle, una línea
por concepto contable, cuenta presupuestal de ingresos, fuente y porcentaje
(`tesoretenciones_det` y `tesoretenciones_det_presu`). No genera comprobante.
Reemplaza `teso-retencionesPagoBuscar.php`, `teso-retencionesPagoCrear.php`,
`teso-retencionesPagoEditar.php` y `tesoreria/retenciones_pagos/`, que se
eliminaron.

Ver también [migrar una pantalla](../migrar-una-pantalla.md).

## Qué hace

- **Buscar** (entrada del menú): lista todas las retenciones en orden numérico
  de código, con su valor, si son propias o de terceros, sus cuentas
  presupuestales y lo que está mal en su parametrización. Se filtra y se exporta
  a Excel como en [Recaudo Impuestos](ingresos-otros-tributos.md#anomalías-en-buscar).
  La columna **Estado** dice si está activa o inactiva. En **Acciones**, Editar
  (o Consultar, con solo lectura; también con doble clic) y, con permiso de
  escritura, Activar o Desactivar. Activar no sale mientras la retención
  tenga un error de parametrización: dice que hay que corregirla.
- **Editar** se abre directamente desde Buscar y al guardar (no hay una página
  Ver aparte). Arriba dice lo que está mal parametrizado, y tiene
  navegación a la anterior y la siguiente y el PDF, que imprime lo guardado.
- **Crear / Editar** va en tres pasos: identificación (nombre, valor, IVA,
  nómina), si es propia o de terceros, y las líneas. Cada línea lleva concepto
  de ingreso (RI), porcentaje y destino. Si es propia lleva además concepto de
  causación (RE), cuenta presupuestal, cuenta clasificadora (CUIN, bienes o
  servicios, según la cuenta), fuente y sección presupuestal, y concepto SGR
  (SR), opcional, solo en una entidad de regalías. Lo que no aplica no se
  muestra. La cuenta, la fuente y la sección
  se llenan al elegir un [rubro de ingresos](ingresos-otros-tributos.md#rubro-de-ingresos);
  la clasificadora se busca con un clic en su tarjeta. A la derecha, el resumen marca lo que
  falta para guardar. Una línea agregada se puede corregir o eliminar.
- Permisos: la opción del menú (`tesoreria/recursos/retenciones-pagos/buscar`,
  antes `teso-retencionesPagoBuscar`): lectura para Buscar, PDF y Excel;
  escritura para Crear, guardar y cambiar el estado. Con solo lectura, Editar
  abre los mismos datos en modo de consulta.

## Reglas

| Regla | Comportamiento |
|---|---|
| Código nuevo | El mayor código numérico más uno, tomado al guardar. |
| Nombre | Se guarda como lo limpiaba el legacy: `replaceChar(strClean(strtoupper()))`. "Retención" queda "RETENCIoN" (strtoupper no cambia letras con tilde). |
| Nombre repetido | Se rechaza ("El nombre ya existe…") al crear y al cambiar el nombre por el de otra. |
| Valor | Un número de 0 a 100. |
| ¿Es de terceros? | Hay que definirlo. Propia: es ingreso de la entidad y afecta su presupuesto. De terceros: se le debe a otra entidad. |
| Al crear | Tipo C (compuesto), estado S, destino del encabezado vacío, participación N. |
| Líneas | Al menos una; porcentajes mayores que 0 que **sumen 100**. Siempre concepto de ingreso; si es propia, también concepto de causación, cuenta presupuestal de detalle y seleccionada, su clasificadora si la cuenta la pide, y fuente. Una de terceros solo guarda el concepto de ingreso: ni causación, ni SGR, ni datos de presupuesto. |
| Concepto SGR | Solo si el tipo de entidad es Regalías (`configbasica.tipo_entidad` = `RG`, en Parametrización › MIPG › Entidad). En las demás no se pide ni se guarda. |
| Conceptos guardados de más | Las retenciones viejas siguen contabilizando igual hasta que se abran y se guarden: ahí se quita lo que no aplica, y la pantalla lo avisa antes. |
| Códigos | El servidor revisa que cada concepto, cuenta, clasificadora, fuente y sección exista (`RetencionPagoValidator`). |
| Después de guardar | Avisa si un concepto no tiene todavía cuenta contable activa: queda guardada, pero no se puede usar. |
| Concepto vacío | Se guarda -1. |
| Al guardar | Se borran y se escriben de nuevo las líneas, sus cuentas y `tesoretenciones_det_fuentes` (que nada lee; la pantalla nunca envió fuentes). |
| Cambiar estado | Compara el código como número (1 coincide con "01"). No activa una mal parametrizada. |
| Auditoría | `teso_auditoria` (función 2, "Crear"/"Editar") y `auditoria` con la opción del menú y el detalle: lo creado, o cada dato y línea que cambió. |

## Cuentas de los conceptos

Al escoger un concepto contable se ven sus cuentas y se puede ir a crearlo o
modificarlo: ver [Recaudo Impuestos](ingresos-otros-tributos.md#cuentas-de-los-conceptos).

## Cuándo está mal parametrizada

`RetencionParametrizacion` la revisa en Buscar, Editar y cada proceso que la usa.

**Errores** (no se puede usar): no tiene detalle; los porcentajes no suman 100;
no dice si es de terceros; una línea sin concepto de ingreso; una propia sin
concepto de causación; un concepto sin cuenta contable activa; una propia sin
cuenta presupuestal, con una no seleccionada, sin la clasificadora que pide o
sin fuente.

**Avisos** (se puede usar): propia sin sección; fuente que ya no existe; de
terceros con cuenta presupuestal, que no se usa, o con concepto de causación o
SGR, que no lleva; valor fuera de 0 a 100.

En `financiero` tienen error la 15 (sin detalle), 24, 33 y 42 a 46 (no dicen si
son de terceros) y 30 (sin concepto de ingreso); aviso, la 16, la 21 y la 37.

## Cómo la usa cada proceso

Todos leen la parametrización con `RetencionDefiniciones`, reparten con `Reparto`
(en pesos; la última parte recibe lo que falta, así que nunca sobra ni se pierde
un peso) y toman la cuenta **vigente en la fecha del documento** en su centro de
costo (`CuentasConcepto`). Si algo falta, el documento no se guarda y el mensaje
dice qué retención es y qué corregir.

| Proceso | Qué hace con la retención |
|---|---|
| [Radicar destino de compra](../contabilidad/radicar-destino-compra.md) | Rechaza una inactiva o mal parametrizada. |
| Obligación (`RetencionContable`) | La reparte entre los rubros y las líneas. Con situación de fondos: crédito al concepto de ingreso, débito a la cuenta por pagar de cada rubro y, si es propia o compuesta con causación, crédito y débito a la cuenta de causación. Sin situación de fondos: débito a la causación y crédito al concepto SGR. No pueden sumar más que la orden. |
| [Egreso](egresos.md) | Resta a cada rubro la misma parte que descontó la obligación y, si es propia, afecta el presupuesto de ingresos (`pptoretencionpago`) según los porcentajes. |
| [Egreso no presupuestal](egreso-no-presupuestal.md) | La que se practica al pagar se descuenta de cada concepto según su valor y, si es propia, afecta el presupuesto de ingresos (`pptoretencionotrosegresos`) según los porcentajes, al centavo. |
| [Pago recaudo a terceros](pago-recaudo-terceros.md) | Propone pagar lo mismo que causó la obligación, en las mismas cuentas; de una compuesta, solo las líneas del destino que se paga. |
| Aprobar nómina | Acredita el concepto de ingreso de cada línea según su porcentaje. |
| [Liquidación](liquidacion-bienes-servicios.md) e [ingreso de bienes y servicios](ingreso-bienes-servicios.md) | La reparte entre las líneas del documento. |
| [Recaudo transferencia SGR](recaudo-transferencia-sgr.md) | Usa las líneas del destino del recaudo, con sus conceptos de causación y SGR. |

Antes, la obligación contabilizaba el valor completo **por cada línea** de la
parametrización (con un solo centro de costo), la nómina y los recaudos usaban
solo la primera línea, y nadie miraba la fecha de la cuenta: se tomaba la más
nueva, o la más vieja, aunque no rigiera. En `financiero` todas las retenciones
tienen una sola línea al 100 %, así que esos errores no alcanzaron a dañar
comprobantes. Se comparó la causación nueva con los comprobantes de 1.745
órdenes desde 2025: 1.171 iguales; 571 difieren solo porque la retención 01 o la
23 se parametrizó distinto después (la última, del 30 de septiembre de 2025); 3
usan la 24, que está mal parametrizada.

Siguen con su propia contabilización, sin cambios, las páginas viejas que
reflejan comprobantes (`cont-*reflejar*.php`) y los reportes de pago a terceros
(`teso-pagotercerosdetalle*.php`, `teso-pagotercerosbancos*.php`).

## Dónde vive el código

- Dominio: `modules/Tesoreria/RetencionPago/` (`RetencionPago`,
  `RetencionPagoLinea`, `RetencionPagoCatalog`, `RetencionPagoRepository`,
  `RetencionPagoRecorder`, `RetencionPagoPdf`,
  `RetencionPagoSpreadsheet`, `RetencionPagoValidator`) y, para los procesos,
  `RetencionDefiniciones`, `RetencionParametrizacion`,
  `RetencionParametrizacionCheck`, `CuentasConcepto`, `Reparto` y
  `RetencionContable`.
- Limpieza de texto legacy: `app/LegacyText.php`.
- Controlador: `app/Http/Controllers/Tesoreria/Recursos/RetencionesPagoController.php`.
- Rutas: `routes/tesoreria.php` (`tesoreria/recursos/retenciones-pagos/…`).
- Vistas: `Vistas/Tesoreria/Recursos/RetencionesPago/`.
- Vue: `assets/js/Tesoreria/Recursos/retenciones_pago.js`; el rubro
  y las ventanas de búsqueda son los de [Menú de ingresos](menu-ingresos.md) (`ingreso_comun.js`).
- Pruebas: `tests/Unit/Modules/Tesoreria/RetencionPago/`, `tests/Unit/LegacyTextTest.php`.

## Endpoints

| Método | Ruta | Entrada | Salida |
|---|---|---|---|
| GET | `buscar`, `crear`, `editar/{codigo}` | | Pantallas (`ver/{codigo}` lleva a `editar`) |
| POST | `busqueda` | | Todas las retenciones, cada una con sus `anomalies` (`type`, `message`, `error`) |
| POST | `estado` | `codigo`, `estado` (S/N) | `status`, `msg` |
| POST | `datos-iniciales` | | Conceptos, secciones, clasificadores y `regalias` (si la entidad usa SGR) |
| POST | `concepto` | `tipo`, `codigo` | `concepto`: `name`, `current` y `others` (cuentas), o null; `datos-iniciales` trae en `programacion` dónde se crea y modifica |
| POST | `rubros` | `texto`, filtros, `page` | Rubros de ingresos con su saldo |
| POST | `cuenta` / `fuente` | `codigo` | La cuenta y su clasificador / la fuente |
| POST | `clasificadoras` | `clasificador` y `buscar` o `codigo` | Cuentas clasificadoras / la cuenta |
| POST | `guardar` / `actualizar` | Formulario (+`codigo`) | `codigo`, `advertencias` (`errores`, `avisos`) |
| POST | `datos` | `codigo` | Retención, vecinas y `advertencias` |
| POST | `pdf` / `excel` | `codigo` / `texto`, `situacion`, `anomalia` | Archivo |

## Enlaces viejos

Se eliminaron las tres páginas y `tesoreria/retenciones_pagos/`
(`ControllerRetenciones.php`, `ModelRetenciones.php`, `teso-retencionesPagos.js`).
La entrada del menú apunta a `buscar`. Radicar destino de compra
(`assets/js/Contabilidad/Procesos/RadicarDestino/pestana_retenciones.js`) abría
`teso-retencionesPagoEditar.php?id=`; ahora abre `editar/{codigo}`. No hace falta
migración: las tablas no cambian y el menú se actualiza con la sincronización de
`Variables.php`.

## Equivalencia y rarezas conservadas

Se comparó el listado y el detalle de cada retención contra las consultas del
legacy en tres copias locales (`cubarral_alcal` 47 retenciones,
`financiero` 21, `aguas_castillo` 32): listado idéntico (orden, nombres, tipo,
cuentas); detalle idéntico salvo las retenciones 31 y 32 de `aguas_castillo`
(ver diferencias). Rarezas conservadas, cada una con su prueba:

- Nombre limpiado como el legacy (`RetencionPagoTest`).
- Las cuentas de ingresos son las seleccionadas de la última versión;
  las fuentes son las de la versión 1; los
  servicios usan la última versión de la tabla de bienes (`RetencionPagoCatalogTest`).
- Un concepto de otro tipo, una fuente fuera de la versión 1 o una sección
  inactiva se muestran vacíos en Editar, como en el legacy, y hay que volver a
  elegirlos si son obligatorios (`RetencionPagoRepositoryTest`). Editar avisa
  arriba cuál era el código; en modo de consulta se ve en el detalle.
- El estado se cambia comparando el código como número
  (`RetencionPagoRecorderTest`).

## Diferencias con la pantalla legacy

Errores del legacy corregidos a propósito, cada uno con su prueba:

- **Guardaba antes de confirmar**: enviaba los datos y después preguntaba
  "¿Estás segur@ de guardar?"; cancelar no cancelaba. Ahora pregunta primero.
- **Editar reactivaba**: escribía estado S, tipo C y participación N. Ahora
  conserva estado, tipo, participación y destino.
- **Líneas de una retención nueva bajo el `id`**: el legacy las guardaba bajo
  `tesoretenciones.id` en vez del código; donde ambos difieren (`cubarral_alcal`)
  la retención nueva no mostraba detalle hasta editarla. Ahora se guardan bajo
  el código.
- **`cod_presu` repetido**: se calculaba con el máximo de texto ("99" > "100"),
  así que varias líneas compartían uno y el detalle las cruzaba (3 líneas se
  veían como 9 en las retenciones 31 y 32 de `aguas_castillo`). Ahora se usa el
  máximo numérico, y cada línea se une a su propia cuenta (`id_retencion`).
- **Se podía guardar incompleta**: con porcentajes que no sumaban 100, sin
  conceptos o sin fuente, o con códigos que no existían. Ahora no.
- **Cuenta auxiliar**: Editar no la encontraba y la guardaba vacía. Ahora la
  conserva.
- **Duplicados**: el legacy solo rechazaba una línea repetida si la cuenta tenía
  clasificador; ahora siempre.
- Nuevo: PDF, Excel, filtro por situación y anomalía, auditoría también en `auditoria`.
  La cuenta, la fuente y la sección salen de un rubro de ingresos del año; el
  legacy las buscaba por separado.
- **Aviso de cambios sin guardar**: una etiqueta junto a la nota de campos
  obligatorios dice "En creación" o "En edición" y se vuelve ámbar ("cambios sin
  guardar") cuando se escribe algo que se perdería (en Editar, cuando el formulario
  difiere de lo cargado). Mientras tanto, el navegador pide confirmar antes de salir
  de la página. El legacy no avisaba.

Las pantallas no se probaron en el navegador.
