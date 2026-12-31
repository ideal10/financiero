# Ingresos otros tributos (buscar, crear y editar)

Esta guía describe las pantallas **Tesorería › Recursos › Menú de Ingresos ›
Recaudo Impuestos** (`/tesoreria/ingresos/otros-tributos/buscar`, `crear` y
`editar/{codigo}`), que reemplazan `teso-ingresosOtrosTributosBuscar.php`,
`teso-ingresosOtrosTributosCrear.php` y `teso-ingresosOtrosTributosEditar.php`.

## Qué hace

Administra los códigos de ingreso de otros tributos (`tesoingresos`) y su
detalle contable (`tesoingresos_det`): con qué concepto contable, porcentaje,
cuenta presupuestal, cuenta clasificadora, fuente y sección presupuestal se
contabiliza cada código, además de su precio de venta
(`tesoingresos_precios`) y, en los simples, sus fuentes
(`tesoingresos_fuentes`).

- **Buscar** muestra todos los códigos con sus conceptos, sus cuentas y lo que
  está mal en su parametrización (ver [Anomalías en Buscar](#anomalías-en-buscar)),
  y los exporta a Excel. Doble clic abre editar; al volver, el código queda
  resaltado (`?idcta=`) y se conservan los filtros.
- **Crear** guarda un código compuesto nuevo con sus líneas. Todo está en una
  página y los detalles se escriben en la misma tabla: concepto, rubro de
  ingresos (o sección, si no afecta presupuesto) y porcentaje. Cada fila nueva
  trae lo que falta para el 100 %, y abajo dice qué falta para guardar.
- **Editar** se abre directamente desde Buscar y al guardar (no hay una página
  Ver aparte). Muestra los problemas de parametrización y cambia la cabecera,
  el precio, las líneas y, en un código simple, sus fuentes; las flechas van al
  código anterior o siguiente.
  En «Destino y presupuesto» cada pregunta se responde con un clic; en el
  detalle, el rubro y su cuenta clasificadora se buscan con un clic, y los
  botones y lo que falta por repartir quedan juntos al pie.

Permisos: buscar y exportar piden lectura de la opción `tesoreria/ingresos/menu`
(Menu de Ingresos, la única que abre estas pantallas); crear y guardar piden
escritura. Con solo lectura, editar abre los mismos datos en modo de consulta.

### Relación con la contabilidad

Los recibos de caja de otros recaudos (`ContabilizacionOtrosRecaudos`), la
identificación de recaudos por clasificar (`RecaudoRecorder`,
`IdentificacionRecorder`) y las liquidaciones (también la
[de otros tributos](liquidacion-otros-tributos.md)) contabilizan con las líneas de la
**última vigencia** del código en `tesoingresos_det`. Como la página legacy,
guardar **borra todas las líneas del código, de todas las vigencias**, y
escribe las del formulario con vigencia vacía. Por eso lo que se guarda es lo
que se contabiliza desde ese momento, y las copias por vigencia que hizo la
apertura de año (`adm-iniciage.php`) desaparecen.

## Alertas de mala parametrización

`IngresoParametrizacion` (con `IngresoParametrizacionCheck`, que lee las
tablas) decide si un código se puede contabilizar completo. Se usa en cuatro
sitios:

- **Buscar**: cuenta y agrupa las anomalías, y dice el motivo en cada fila (ver
  [Anomalías en Buscar](#anomalías-en-buscar)).
- **Guardar/actualizar un código**: se guarda igual, pero la respuesta trae
  `advertencias` y la pantalla las muestra antes de abrir editar.
- **Editar** las muestra encima del formulario.
- **Los procesos que contabilizan con el ingreso**: se **rechazan** si el
  ingreso tiene errores (recibo de caja de otros recaudos, recaudo por
  clasificar, identificar recaudo y recaudo por transferencia), con un mensaje
  que nombra el ingreso y lo que falta.

Errores (el proceso quedaría incompleto):

| Error | Cuándo |
|---|---|
| Sin líneas | el código no tiene líneas en su última vigencia |
| Línea sin concepto / concepto sin cuenta | el concepto está vacío, no existe, o no tiene cuenta contable activa (módulo 4, tipo C, tipo de cuenta N, con cuenta) de la marca que usa el proceso, en la fecha (`debito = 'S'`: recibos y transferencias; `'N'`: por clasificar e identificar; cualquiera en Buscar y al guardar el código) |
| Porcentajes | no suman 100 |
| Línea presupuestal sin cuenta | el código es propio y afecta presupuesto (`is_tercero` 2 e `is_cuenta` 2) y una línea no tiene cuenta presupuestal |
| Cuenta no seleccionada | la cuenta presupuestal no está en `cuentasingresosccpetseleccionadas` |
| Sin clasificadora | la cuenta tiene clasificador (`ccpetprogramarclasificadores`) y la línea no tiene cuenta clasificadora |
| Sin fuente | la línea no tiene fuente ni el ingreso tiene fuentes activas (no aplica al recaudo por transferencia, que toma la fuente de la liquidación) |

Los errores presupuestales se revisan para toda línea con cuenta
presupuestal, esté o no el código marcado como propio y presupuestal, porque
los procesos afectan el presupuesto cuando la línea tiene cuenta. El recaudo
por clasificar y su identificación no afectan presupuesto: no los revisan.

Avisos (no cambian lo que se contabiliza): falta definir «Terceros» o «Afecta
presupuesto» (10 códigos en `cubarral_alcal`), y una línea con cuenta
presupuestal en un código que no está marcado como propio y presupuestal.

Estado de los tenants de prueba el 2026-12-21 (errores con la marca más
estricta): `cubarral_alcal`, 4 códigos sin líneas (01, 02 y 03 son predial e
ICA, que contabilizan con sus propias tablas; 20, recaudo para terceros, no
tiene ninguna) y 2 con concepto sin cuenta de débito (10, que no se usa desde
2019, y P64, que contabiliza con la marca N en recaudo por clasificar);
`aguas_castillo`, 2 conceptos sin cuenta de débito (23 y P64);
`cubarral_servicios`, el código 11 con concepto `-1` (no existe) y P64. Ninguno
tiene porcentajes distintos de 100, cuenta no seleccionada, sin fuente ni sin
clasificadora. El recibo de otros recaudos **no revisa P64** (ingreso por clasificar): su
concepto solo tiene cuenta con `debito = 'N'`, el recibo no contabiliza nada
para él, como antes, y se guarda igual (en `cubarral_alcal` hay 8 líneas de
liquidación con P64 y recibos de 2025 con P64 hechos por la página vieja;
`test_an_income_to_classify_p64_is_saved_even_though_its_concept_has_no_debit_account`).

Pruebas: `IngresoParametrizacionTest`, `IngresoParametrizacionCheckTest`,
`IngresoRepositoryTest`, `IngresoSpreadsheetTest` y las del recibo de caja, el
recaudo por clasificar, su identificación y el recaudo por transferencia.

## Anomalías en Buscar

Recaudo Impuestos, Venta de bienes y servicios y Retenciones Pagos usan el
mismo Buscar:

- **Situación**: cada fila está en una sola, con su cantidad: Con error, Por
  revisar (solo avisos), Completos e Inactivos. Un clic filtra. Un inactivo no
  cuenta como error, porque ningún proceso lo usa.
- **Tipos de anomalía**: debajo, las que hay («Sin detalle contable · 4»),
  primero los errores. Un clic deja solo esas filas; otro lo quita.
- **En la fila**: el tipo y el mensaje completo. Las completas van sin color.
- **Texto**: parte del código o del nombre, sin importar mayúsculas ni tildes.
- Al volver de editar se conservan los filtros, para seguir corrigiendo la misma
  lista. El Excel lleva lo que se ve, con las columnas Situación y Observación.

El código común está en `modules/Tesoreria/Parametrizacion/` (`Anomalia`,
`Situacion`, `FiltroListado`), `Vistas/Tesoreria/_listado_*.php` y
`assets/js/Tesoreria/listado_parametrizacion.js`.

## Reglas

| Regla | Detalle |
|---|---|
| Filas de buscar | Solo las de `estado` no vacío, ordenadas por el código como número (`CAST(codigo AS INT)`): los que tienen letras (`P07`, `P64`) valen 0 y salen primero. Una fila por código. |
| Líneas que lee buscar | Las de la última vigencia del código, de cualquier módulo: las mismas que revisa el diagnóstico. |
| Columnas | Conceptos y cuentas presupuestales de todas sus líneas, sin repetir. Bajo el nombre: tipo, tipo de ingreso, si es propio o de terceros («Sin definir» si `is_tercero` no es 1 ni 2) y destino. |
| Código nuevo | El mayor código numérico (los que empiezan por letra no cuentan) más uno, sin cero a la izquierda. Se asigna al guardar. |
| Tipo | Crear solo guarda compuestos, el único tipo que ofrecía la legacy. Editar deja convertir un simple en compuesto, no al revés. |
| Presupuesto | Un código «presupuestal» es propio (Terceros = No) y afecta presupuesto. Solo entonces sus líneas guardan cuenta, cuenta clasificadora y fuente; si no, se guardan vacías. «¿Afecta presupuesto?» se pide solo si Terceros = No, y elegir «No» pide confirmación. |
| Simple | Una línea: concepto, porcentaje (mayor que 0 y hasta 100) y, si es presupuestal, cuenta presupuestal (obligatoria), cuenta clasificadora (obligatoria si la cuenta tiene clasificador) y al menos una fuente. |
| Compuesto | Una o más líneas: concepto, porcentaje (mayor que 0), sección presupuestal y, si es presupuestal, cuenta (obligatoria), cuenta clasificadora (obligatoria si la cuenta tiene clasificador) y fuente (opcional). Los porcentajes suman a lo sumo 100. |
| Catálogos | Conceptos tipo C del módulo 4; rubros de ingresos del año (ver abajo) con cuenta de detalle (tipo C) en `cuentasingresosccpetseleccionadas`; clasificador de `ccpetprogramarclasificadores` (CUIN, bienes, servicios); fuentes de la versión 1 de `ccpet_fuentes_cuipo`; secciones activas. |
| Lo que carga editar | La cabecera, el precio activo, las fuentes activas y las líneas de la última vigencia del código (un simple, la primera). `is_cuenta` vacío o 0 se muestra como «Si». |
| Lo que guarda | Crear: el código con estado S, su precio y sus líneas. Editar: la cabecera (sin tocar el estado), borra todas las líneas del código y escribe las nuevas con vigencia vacía; el precio y las fuentes solo si cambiaron (los anteriores pasan a estado N). Todo en una transacción. |
| Auditoría | Crear guarda lo creado con sus líneas; editar guarda los campos que cambiaron («antes → después») y las líneas agregadas y eliminadas. |

### Rubro de ingresos

La cuenta presupuestal, la fuente y la sección se escogen juntas, eligiendo un
rubro de ingresos como en la
[modificación a la programación presupuestal](../presupuesto/modificacion-presupuestal.md).
Lo comparten Venta de bienes y servicios y Retenciones pagos
(`BusquedaRubroIngreso`, `_rubro.php`, `_buscador.php`, `ingreso_comun.js`):

- Salen los rubros con presupuesto inicial o modificaciones en el año actual, con
  su saldo; se filtran por texto (nombre, fuente o rubro, completo o en parte:
  `1.2.03.02-1.3.1.1.03-16-1-CSF`), dependencia, vigencia del gasto y medio de
  pago. «Crear rubro» abre Creación de rubros
  en otra pestaña.
- En una línea se llenan la cuenta, la fuente y la sección (la dependencia del
  rubro). En un ingreso con lista de fuentes (un simple, o una venta) la fuente
  se agrega a la lista; «Agregar fuente» busca entre los rubros de la misma
  cuenta, y cambiar la cuenta pide confirmar que se quitan las fuentes de la
  anterior.
- La vigencia del gasto y el medio de pago del rubro no se guardan: las tablas
  no tienen esas columnas.
- Un rubro cuya cuenta no está seleccionada o cuya fuente no está en el catálogo
  no se puede elegir; la pantalla dice por qué.
- Lo ya guardado se conserva aunque no tenga presupuesto en el año.

## Dónde vive el código

- Dominio: `modules/Tesoreria/OtrosTributos/` (`Ingreso`, `IngresoRepository`, `IngresoDetalle`, `IngresoForm`, `IngresoLinea`,
  `IngresoCatalog`, `IngresoRecorder`, `IngresoSpreadsheet`,
  `InvalidIngreso`). El catálogo reutiliza las búsquedas de secciones,
  clasificadores y fuentes de `Modules\Tesoreria\RetencionPago\RetencionPagoCatalog`.
- Controlador: `app/Http/Controllers/Tesoreria/Ingresos/IngresosOtrosTributosController.php`.
- Rutas: `routes/tesoreria.php`.
- Vistas: `Vistas/Tesoreria/Ingresos/OtrosTributos/` (`buscar.php`,
  `crear.php`, `editar.php` y su `_formulario.php`) y
  las partes compartidas con Venta de bienes y servicios
  (`Vistas/Tesoreria/Ingresos/_*.php`).
- Vue: `assets/js/Tesoreria/Ingresos/ingresos_otros_tributos.js` e `ingreso_comun.js`.
- Pruebas: `tests/Unit/Modules/Tesoreria/OtrosTributos/`.

## Cuentas de los conceptos

Al escoger un concepto contable, el panel **Cuentas de los conceptos** muestra
lo que tiene parametrizado: las cuentas que rigen hoy, al débito y al crédito,
con su nombre, centro de costo y fecha, y en "Otras fechas" las anteriores y las
que empiezan después. Avisa si no tiene cuentas vigentes o si una no está en el
plan de cuentas. También muestra los conceptos de los detalles ya agregados.

Con permiso de escritura en [Programación contable](../contabilidad/programacion-contable.md), los botones **Modificar** y
**Crear** abren el concepto en otra pestaña; al volver, el panel y la lista de
conceptos se actualizan sin perder lo escrito. Sin ese permiso, el aviso dice a
quién pedirlo.

Es informativo: no cambia cómo contabiliza cada proceso. Lo lee
`ConceptoContable` (`modules/Tesoreria/Parametrizacion/`), que es también el
único sitio con las direcciones de esas páginas, y lo muestra
`assets/js/Tesoreria/conceptos_contables.js`.

## Endpoints

| Método | Ruta | Entrada | Salida |
|---|---|---|---|
| GET | `tesoreria/ingresos/otros-tributos/buscar` | `idcta`, `filtro` (opcionales) | Buscar |
| GET | `tesoreria/ingresos/otros-tributos/crear` | | Crear |
| GET | `tesoreria/ingresos/otros-tributos/editar/{codigo}` | | Editar |
| POST | `…/busqueda` | | `{status, data: [{code, name, active, type_label, income_type, owner, destination, affects_budget, concepts, accounts, anomalies: [{type, message, error}]}]}` |
| POST | `…/excel` | `texto`, `situacion`, `anomalia` | `ingresos_otros_tributos.xlsx` |
| POST | `…/datos-iniciales` | | `{status, conceptos, secciones, clasificadores, destinos, tipos_ingreso, siguiente}` |
| POST | `…/concepto` | `tipo`, `codigo` | `concepto`: `name`, `current` y `others` (cuentas), o null; `datos-iniciales` trae en `programacion` dónde se crea y modifica |
| POST | `…/rubros` | `texto`, `dependencia`, `vigencia_gasto`, `medio_pago`, `page`, `con_filtros` | `{status, data, total, paginas, filtros}` |
| POST | `…/cuenta` | `codigo` | `{status, cuenta, clasificador}` |
| POST | `…/clasificadoras` | `clasificador`, `buscar` o `codigo` | `{status, data}` o `{status, cuenta}` |
| POST | `…/fuente` | `codigo` | `{status, fuente}` |
| POST | `…/datos` | `codigo` | `{status, ingreso: {code, name, type, status, third_party, destination, income_type, accounted, affects_budget, price, lines, sources}, vecinos, advertencias}` |
| POST | `…/guardar` | `nombre`, `tipo`, `tercero`, `destino`, `tipo_ingreso`, `contabilizar`, `presupuesto`, `precio`, `lineas` (JSON), `fuentes` (JSON) | `{status, msg, codigo}` |
| POST | `…/actualizar` | `codigo` y lo mismo que guardar | `{status, msg, codigo}` |

## Enlaces viejos

- `teso-ingresosOtrosTributosBuscar.php`, `teso-ingresosOtrosTributosCrear.php`,
  `teso-ingresosOtrosTributosEditar.php`, `teso-IngresosOtrosTributosExcel.php`
  y su backend `tesoreria/otros_tributos/` se eliminaron. Ninguna opción del
  menú los abría: la entrada **Recaudo Impuestos** del menú de ingresos abre
  ahora `tesoreria/ingresos/otros-tributos/buscar`.
- El doble clic sobre un ingreso en ver recibo de caja (otros recaudos),
  `teso-ingresosLiquidacionIngresosEditar.php`,
  `teso-liquidacionRecaudoTransferenciaVer.php` (eliminado), `teso-ingresoInternoEditar.php`
  y `trans-ingreso-interno-editar.php` abre `tesoreria/ingresos/otros-tributos/editar/{codigo}`.
- `teso-buscaingresos.php`, `teso-ingresos.php` y `teso-editaingresos.php`
  (pantalla vieja «Otros tributos», sobre las mismas tablas) no se tocaron.

## Cómo se verificó la paridad

En tres copias de tenant (cubarral_alcal, san_juan_alcal, santa_rosalia_alcal):

- **Buscar** (la versión anterior al rediseño de diciembre de 2026): la consulta
  legacy (con sus colores) y
  `IngresoRepository::search()` con 20 filtros por tenant (vacío, `1`, `2`,
  `10`, `0`, `imp`, `IMP`, `a`, `p`, `P0`, `sobre`, `esta`, espacio, `%`,
  `_`, `Á`, `z`, `9`, `conv`, `tasa`): 60 combinaciones, mismos códigos,
  orden, columnas y colores, 0 diferencias (contando como iguales los simples
  sin línea, que la legacy pintaba de rojo y ahora salen como «sin asignar»).
- **Editar**: la carga legacy y `find()` en los 269 códigos (cabecera,
  precio, fuentes y líneas): 265 iguales. Los 4 distintos (`57`, `77`, `79`,
  `104` de cubarral) son simples con líneas por vigencia, donde la legacy
  cargaba la primera línea guardada (de 2013 o 2025, una con concepto `-1`)
  y no la que se contabiliza; ver diferencias.
- El código siguiente de crear coincide en los tres tenants.

Peculiaridades que se mantienen a propósito, cada una con su prueba:

- El filtro busca por el comienzo y no escapa comodines
  (`test_quirk_the_filter_matches_the_start_of_the_name_or_the_code_with_its_wildcards`).
- Módulo `'4'` como texto; la última vigencia cuenta cualquier módulo
  (`test_quirk_only_lines_of_module_4_as_text_count_but_the_latest_year_counts_any_module`).
- Destino desconocido y `is_cuenta` vacío
  (`test_quirk_an_unknown_destination_shows_only_the_third_party_label`,
  `test_quirk_affects_budget_is_blank_when_is_cuenta_is_null_or_zero`).
- Concepto «-» o «código-» sin nombre
  (`test_quirk_a_simple_code_without_lines_shows_a_dash_and_an_unknown_concept_shows_its_code_and_a_dash`).
- Guardar borra las líneas de todas las vigencias y escribe con vigencia
  vacía (`test_editar_deletes_every_line_of_the_code_of_every_year_and_what_is_saved_is_what_gets_posted`).

Las pantallas (controlador, vistas y Vue) no se probaron en el navegador.

## Diferencias con las páginas legacy

- **Lo que carga editar**: las líneas de la última vigencia, las que se
  contabilizan. La legacy cargaba la primera línea guardada de un simple (de
  cualquier vigencia) y las líneas distintas de todas las vigencias de un
  compuesto, y al guardar las volvía a escribir: en los 4 códigos de cubarral
  con líneas por vigencia, guardar sin cambiar nada cambiaba lo que se
  contabiliza (`test_editar_loads_the_latest_line_of_a_simple_code_not_the_first_stored_one`).
- **Estado**: editar ya no pone `estado = 'S'`; lo deja como está
  (`test_editar_keeps_the_state_of_the_code`).
- **Precio y fuentes**: se escriben solo cuando cambian; la legacy escribía
  un precio y las fuentes en cada guardado (y la fecha del precio con reloj de
  12 horas). Las fuentes de un compuesto no se tocan; la legacy las volvía a
  escribir iguales.
- **Transacción**: todo se guarda o nada; la legacy borraba las líneas antes
  de insertar las nuevas y podía quedar a medias.
- **Validación en el servidor**: nombre, tipo, terceros, destino, tipo de
  ingreso, contabilizar, afecta presupuesto, precio, concepto tipo C,
  porcentajes, sección activa, cuenta seleccionada de detalle, cuenta
  clasificadora del clasificador de la cuenta, fuentes existentes. La legacy
  no validaba nada en el servidor. Un código guardado con un destino que no
  es '', D, M o N, o con una cuenta no habilitada, pide corregirlo al guardar.
- **Cuenta en compuestos que no afectan presupuesto**: ya no se exige; la
  legacy pedía una cuenta presupuestal al agregar la línea aunque el campo
  estuviera oculto.
- **Porcentajes**: cada línea debe ser mayor que 0 y la suma de un compuesto
  a lo sumo 100 también con una sola línea (la legacy solo sumaba si ya había
  líneas).
- **Cuenta, fuente y sección**: se escogen con el rubro de ingresos; la legacy
  las buscaba por separado en sus catálogos, sin mirar el presupuesto.
- **Colores de la lista**: en vez del amarillo y el rojo de la legacy, cada fila
  dice qué tiene mal. También se revisan las cuentas de los compuestos.
- **Filtro**: busca en cualquier parte del código o del nombre; la legacy, solo
  al comienzo y con `%` y `_` como comodines.
- **Lista**: una fila por código (la legacy repetía un compuesto por cada
  línea), sin paginación (el total de la legacy contaba las líneas del primer
  código y casi siempre decía 1) y los códigos con el mismo número en orden de
  texto.
- **Excel**: exporta los códigos encontrados con las columnas de la lista y
  una columna Observación. El botón legacy abría
  `teso-ingresosOtrosTributosExcel.php`, que no existía en el servidor (el
  archivo era `teso-IngresosOtrosTributosExcel.php`).
- **Auditoría**: crear y editar quedan en `auditoria` con su detalle; la
  legacy escribía «Crear» / «Editar» en `teso_auditoria`.
- **Después de guardar**: crear y editar abren editar del código guardado.
- **Código que no existe**: editar lo dice; la legacy saltaba al último
  código.
- **Diseño**: el de las pantallas de Presupuesto, en paneles y sin pestañas.
