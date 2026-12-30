# Registro de contratos

Presupuesto > Procesos > Ciclo de ejecución presupuestal > Registro de
contratos: crear, buscar, anular y editar los registros de contratos y/o
resoluciones (`ccp_registro_contrato`), con sus items o artículos de
almacén, sus anexos por etapa, sus adiciones, el PDF, la minuta y el acta de
inicio. Reemplaza tres páginas legacy y su backend:

| Pantalla | Página legacy | Ruta nueva |
|---|---|---|
| Crear | `ccp-registroContratoCrear.php` | `/presupuesto/procesos/registro-contrato/crear` |
| Buscar | `ccp-registroContratoBuscar.php` | `/presupuesto/procesos/registro-contrato/buscar` |
| Editar | `ccp-registroContratoEditar.php?id=` | `/presupuesto/procesos/registro-contrato/editar/{id}` |

Las tres usan los permisos de la opción de menú (`opciones.legacy.339`,
antes `ccp-registroContratoCrear`, ahora la ruta de Crear; mientras el menú
de una base no se sincronice, se leen bajo el nombre viejo): `r` para
buscar y editar, `w` para abrir Crear y para guardar (crear y editar, como
antes), `d` para anular.

## Qué hace

**Diseño.** Crear y Editar comparten el formulario, en cinco pasos como la
solicitud de CDP (`assets/js/utils/pasos_formulario.js`): un paso a la vista,
los pasos arriba con lo que lleva cada uno y, abajo, el valor, los items, la
fecha de terminación y los botones. Al crear se avanza en orden: si falta algo
obligatorio dice qué. Un registro guardado abre en **Revisar** y se recorre
libremente, aunque le falte un dato. En Editar, antes va la ficha del documento
(`Vistas/Templates/identidad.php`), que no se mueve al bajar: el consecutivo con
sus flechas, el estado, la fecha, la vigencia, el CDP, el contrato y el valor.

1. **Contrato**: CDP (clic: buscador de CDP; en Editar no cambia), fecha de
   registro (define la vigencia; en Editar no sale de ella), ¿es adición? con su
   registro principal, ¿es reserva?; contrato (tipo y número) o acto (número y
   fecha), objeto y clase para gobernación (con el aviso de que solo aplica para
   las entidades del departamento del Meta); SECOP: tipo de contratación, código y
   enlace.
2. **Contratista y pago**: contratista (un clic abre el buscador: palabras en
   cualquier orden, por persona natural o jurídica; Enter escoge el del documento
   exacto) con su cuenta bancaria y el botón Editar; supervisor con su cargo (se
   muestra como "Área") y cesión de contrato, que se pueden dejar vacíos con
   "Quitar el elegido"; valor, garantías, fecha de inicio, duración en meses y
   días y forma de pago.
3. **Items**: se escoge si lo contratado ingresa al almacén.
   - **No ingresa**: items libres (descripción, unidad, cantidad, valor unitario;
     subtotal y total).
   - **Ingresa**: artículos del almacén (clic: buscador de artículos, con "Crear
     artículo"), o carga por plantilla de Excel ("Descargar plantilla" / "Cargar
     plantilla"), que reemplaza la lista.
   Una línea escrita y sin agregar no deja avanzar: se perdería.
4. **Anexos**: los documentos, una etapa a la vez, con cuántos tienen archivo.
5. **Revisar**: lo que falta para guardar (con enlace al paso), lo que está sin
   llenar y el sistema no exige (cuenta, supervisor, valor, duración, forma de pago,
   datos del acto, items), el registro completo, y, ya guardado, la minuta, el acta
   de inicio y las adiciones con el valor del contrato sumándolas. El valor y el
   total de los items son independientes: no se exige que coincidan.

Un registro anulado, o sin permiso para guardar, muestra solo la ficha: el mismo
contenido de Revisar y los anexos con su historial, sin campos.

**Al escoger el CDP** toma su objeto y valor, y de su solicitud: tipo de
documento y de contrato, número y fecha del acto, código del PAA y
modalidad ("NO APLICA" si no tiene) y la duración estimada del PAA en
meses.

**Al escoger el consecutivo principal** (registros de la vigencia de la
fecha, no anulados ni adiciones; pide escoger antes el CDP) copia: tipo de
contrato de gobernación, tipo de documento y de contrato, número de
contrato, tercero, cuenta, supervisor, código SECOP, forma de pago y tipo
SECOP.

**Anexos** (etapas Precontractual, Contractual y Postcontractual): un PDF
por documento; se guardan al guardar el registro. En Editar se ve el último
archivo de cada documento ("Ver archivo"). "Otro" (precontractual y
contractual) e "Informes" (postcontractual) admiten varios archivos, cada
uno con un nombre: se escribe el nombre, se escoge el PDF y se pulsa
"Agregar archivo" (quedan "Sin guardar" hasta guardar el registro); en
Editar se listan todos con su nombre. Los que se cargaron antes sin nombre
se muestran con el nombre del documento.

**Historial y eliminación recuperable.** Cada carga agrega una versión;
nada se reemplaza. Cada documento con archivos tiene **Historial (n)**: todas
las versiones, de la más nueva a la más vieja, con quién la subió y cuándo
(los archivos de la pantalla legacy solo tienen el día y no el usuario),
su estado (Actual / Activo, Anterior o Eliminado, con quién y cuándo) y
**Ver**, **Eliminar** o **Restaurar**. Eliminar (también desde la fila del
documento) solo marca el archivo: el PDF se conserva y se puede restaurar.
En un documento de un solo archivo se muestra el último activo, así que
eliminar el actual vuelve a mostrar el anterior, y restaurar uno más nuevo
lo vuelve actual. Eliminar y restaurar piden el permiso `w` y un registro
no anulado, y tienen efecto inmediato (no al guardar). Subir, eliminar y
restaurar dejan una entrada en `auditoria` ("Registro de contratos", el
consecutivo del registro, y en el detalle la acción, el documento, el nombre
y el archivo). El nombre se guarda en
`ccp_registro_contrato_documentos.nombre` (migración
`2026_12_19_000078_alter_ccp_registro_contrato_documentos_nombre.php`); quién
subió, el estado y quién eliminó, en `subido_por`, `subido_en`, `estado`,
`eliminado_por` y `eliminado_en` (migración
`2026_12_19_000079_alter_ccp_registro_contrato_documentos_historial.php`).
Las migraciones corren al iniciar sesión; mientras no corran, la pantalla
lista los anexos pero no guarda archivos con nombre ni elimina o restaura.

**Editar** añade: consecutivo con flechas anterior/siguiente (por id, de todas
las vigencias), el PDF, la **minuta** y el **acta de inicio** (con las plantillas
Word que la entidad carga en Parametrización > Presupuesto > Plantillas de
contratos), las **adiciones** (doble clic abre una) y **Anular**. El formulario
avisa si hay cambios sin guardar; el PDF, la minuta y el acta usan lo guardado.

**Buscar** usa la búsqueda estándar (`Vistas/Templates/Buscar/`): el consecutivo
exacto busca solo ese registro (uno por vigencia, porque empieza en 1 cada año); el
texto busca en el contratista (documento o nombre), el contrato, el código SECOP y
el objeto; el texto, el CDP y el RP buscan en todas las fechas; además, valor
exacto, fechas (del 1 de enero a hoy), adiciones y los estados con cuántos hay en
cada uno: **Pendiente de RP** (`S`), **Con RP** (`A`) y **Anulado** (`N`). La
columna RP trae los RP de su CDP que no están anulados ni reversados. El Excel trae
todos los que encuentran los filtros y el total sin los anulados. Al volver de un
registro se repite la búsqueda y ese registro sale resaltado.

## Reglas al guardar

| Regla | Mensaje |
|---|---|
| Adición sin consecutivo principal | Debe seleccionar el consecutivo principal. |
| Contrato (no acto) que no es reserva, sin número | El número de contrato no puede quedar vacío. |
| Ídem, sin código SECOP | El código SECOP no puede quedar vacío. |
| Número de contrato o código SECOP de otro registro de la vigencia no anulado ni adición (no aplica a una adición, ni a actos o reservas) | El número de contrato / código SECOP ya se encuentra registrado en la vigencia actual. |
| Sin tipo de gobernación o de SECOP | Debe seleccionar el tipo de … |
| Sin fecha, CDP, objeto o tercero | Todos los campos con (*) son obligatorios. |
| Con PAA, duración y garantías vacías | La duración y las garantias son obligatorias llenarlas. |
| CDP con otro registro no anulado de la vigencia (crear) | El CDP n ya tiene el registro de contrato m en la vigencia a. |
| Principal de otra vigencia, anulado o adición | El consecutivo principal no existe en la vigencia, está anulado o es una adición. |
| Editar con fecha de otra vigencia | La fecha debe estar en la vigencia del registro (a). |
| Item sin datos o subtotal en 0 | Todos los campos de los items son obligatorios. / El subtotal del item … debe ser mayor a 0. |
| Anexo que no es PDF | El archivo de "…" debe ser un PDF. (el registro se guarda; el aviso lo dice) |
| Archivo de "Otro" o "Informes" sin nombre | Cada archivo de "…" necesita un nombre. (ídem) |

Crear toma el consecutivo máximo de la vigencia más uno, con estado `S`
(pendiente). Editar actualiza por id, reemplaza los items del registro y
escribe en la solicitud del CDP (`plan_solicitud_cdp`) el tipo de documento,
el tipo de contrato y el número y fecha del acto (el registro no guarda el
acto). Una adición queda enlazada en `ccp_registro_contrato_adiciones`; al
desmarcarla, el enlace pasa a `N`. Cada acción escribe la auditoría en
`auditoria` ("Registro de contratos") y en `ccpet_auditoria` (función
"Registro Contrato").

**Anular** (desde el registro, permiso `d`): solo un registro pendiente; uno
con RP queda aprobado (`A`) y no se anula. Anula también su enlace de
adición.

## Dónde vive el código

- Dominio: `modules/Contratacion/RegistroContrato/` —
  `RegistroContratoForm` (lo que se publica y sus reglas), `ItemContrato`,
  `PlazoContrato` (fecha de terminación), `RegistroContratoRecorder`
  (crear, editar, anular), `RegistroContratoCatalog` (listas y
  buscadores), `RegistroContratoSearch` (los filtros de Buscar),
  `BusquedaRegistroContratoQuery` / `…Spreadsheet` / `RegistroContratoEncontrado`, `RegistroContratoQuery` (Editar, flechas,
  datos del PDF y de la minuta), `DocumentoContrato` /
  `DocumentoContratoStore` (anexos), `PlantillaContratoFields` (minuta y
  acta), `PlantillaInventarioSpreadsheet` / `PlantillaInventarioReader`,
  `TipoContrato`. El PDF sigue en `RegistroContratoPdf` /
  `RegistroContratoRepository`.
- Controlador:
  `app/Http/Controllers/Presupuesto/Procesos/RegistroContrato/RegistroContratoController.php`.
- Rutas: `routes/presupuesto.php`.
- Vistas: `Vistas/Presupuesto/Procesos/RegistroContrato/` (`buscar.php`,
  `crear.php`, `editar.php`, `_formulario.php` con los pasos, y sus partes:
  `_items.php`, `_lista_items.php`, `_anexos.php`, `_historial.php`,
  `_resumen.php` y `_ventanas.php`).
- Vue: `assets/js/Presupuesto/Procesos/RegistroContrato/`
  (`registro_contrato_buscar.js`, `registro_contrato_formulario.js` y sus partes
  `registro_contrato_ventanas.js`, `registro_contrato_items.js` y
  `registro_contrato_anexos.js`, y `registro_contrato_comun.js`).
- Pruebas: `tests/Unit/Modules/Contratacion/RegistroContrato/`.

## Endpoints

Todos `POST` bajo `/presupuesto/procesos/registro-contrato/`; responden
JSON `{status, msg, …}` salvo los archivos.

| Ruta | Entrada | Salida |
|---|---|---|
| `datos-iniciales` | — | tipos de gobernación, SECOP y contrato, áreas, documentos, fecha de hoy |
| `cdps` | `date_from`, `date_to`, `area`, `number`, `text`, `per_page`, `page` | CDP sin registro, paginados |
| `solicitud` | `cdp`, `fiscal_year` | tipo de documento y contrato, acto, PAA, modalidad, meses |
| `terceros` / `tercero` | `keyword`, `person` / `document` | terceros activos y el total / nombre, cuentas y cargo |
| `principales` | `fiscal_year`, `text`, `per_page`, `page` | registros que una adición puede extender |
| `articulos` | `text`, `unspsc`, `per_page`, `page` | artículos activos |
| `plantilla-inventario` | — | Excel de la plantilla |
| `cargar-inventario` | `file` (.xlsx) | artículos, o errores por fila |
| `guardar` / `actualizar` | el formulario (ver `RegistroContratoForm::fromInput()`), `id` al actualizar, y los PDF bajo las claves de `DocumentoContrato` | `id` al crear; `avisos` de anexos no guardados |
| `busqueda` | filtros (ver `RegistroContratoSearch::fromInput()`) | filas, total, páginas y cuántos hay en cada estado |
| `excel` | los mismos filtros | Excel de todas las filas |
| `anular` | `id` | — |
| `datos` | `id` | el registro, sus anexos activos, su historial, vecinos y si puede guardar |
| `eliminar-archivo` / `restaurar-archivo` | `id`, `file` (nombre guardado del archivo) | los anexos activos y el historial |
| `pdf` / `minuta` / `acta-inicio` | `id` | PDF / Word (404 con mensaje si falta la plantilla) |

## Enlaces viejos

Borrados: `ccp-registroContratoCrear.php`, `ccp-registroContratoBuscar.php`,
`ccp-registroContratoEditar.php`, todo `presupuesto_ccpet/registroContrato/`
(controladores, modelo, JS, exportación PDF, minuta, acta de inicio,
plantilla de inventario y un `resultado.docx` suelto),
`Vistas/Templates/Modal/modalCdp.php`, `Vistas/Templates/Modal/modalSupervisor.php`
y `getPaginacionCdpContratos()` de `Librerias/core/Paginacion.php`. El menú
apunta a Crear; el botón "Ver registro" de Radicar destino de compra abre
Editar. En `teso-imprimeOtrosEgresos.php` se quitó el doble clic que abría
un registro de contrato con el id del egreso.

## Cómo se verificó contra la página legacy

En la base local (360 registros de 2026, 11 anulados, 13 adiciones), con
las consultas legacy copiadas del código borrado:

- **Búsqueda sin filtros**: 359 filas legacy, 360 nuevas, mismo orden y
  mismos datos fila por fila (número, CDP, contrato, valor, estado, código
  SECOP, principal, beneficiario, acto). La fila de más es el registro 69,
  cuyo tercero (19262005) no está en `terceros`: la legacy lo ocultaba.
- **Editar**: los 360 registros, sin diferencias en tipo de documento y de
  contrato, acto, PAA, modalidad, tercero, supervisor, items, artículos y
  adiciones.
- **Buscador de CDP** (1 de enero a hoy): los mismos 84 CDP en el mismo
  orden.
- **Abrir y guardar sin cambios** los 349 no anulados, en una transacción
  revertida: 174 se guardan (85 idénticos; el resto cambia solo en lo
  esperado: `garantias` vacía → `N`, `fecha_terminacion` recalculada,
  `objeto` sin espacios al final y `tipo_contrato` tomado de la solicitud,
  como hacía la legacy). 175 se rechazan con las mismas reglas que la
  legacy: 81 tienen un número de contrato repetido en otro registro que no
  es adición, 67 no tienen código SECOP, 23 no tienen número de contrato y
  4 repiten código SECOP. Son datos a corregir, no un cambio de la
  pantalla.

Pruebas: 126 en `tests/Unit/Modules/Contratacion/` (bases desechables en
modo estricto). El controlador, las vistas y el Vue se verifican en el
navegador.

**Rediseño por pasos (diciembre de 2026).** En el navegador, con datos inventados,
el formulario anterior y el nuevo envían los mismos campos con los mismos valores al
crear un contrato con items y anexos, al crear una adición con artículos y al
editar. No se probó con una sesión real.

## Comportamientos conservados

Cada uno con su prueba:

- El consecutivo es por vigencia; la búsqueda lista todas las vigencias,
  del id más nuevo al más viejo (`BusquedaRegistroContratoQueryTest`).
- Los items se enlazan por el consecutivo y la vigencia (`codigo` y
  `vigencia` de `ccp_registro_contrato_det`), y Editar reemplaza todos los
  de ese registro, sin tocar los del mismo consecutivo de otro año
  (`RegistroContratoRecorderTest`, `RegistroContratoQueryTest`).
- El código de artículo va a una columna entera: "0100001" queda 100001.
- Tipo de documento y de contrato salen de la solicitud del CDP si la hay;
  el acto solo de la solicitud; un PAA 0 o inexistente es "NO APLICA".
- Una línea guardada por la legacy conserva los centavos de su total
  (la legacy truncaba el valor unitario a pesos) (`RegistroContratoFormTest`).
- Descripción, unidad y forma de pago se guardan como se escribieron.
- Fecha de terminación: meses enteros (un día que no existe pasa al mes
  siguiente), la fracción como round(fracción × 30,44) días, y termina el
  día anterior (`PlazoContratoTest`).
- Minuta y acta: los mismos campos y textos de la legacy, "N meses y D
  días" aun con 0 días, valor con comas y los decimales que tenga, "$"
  solo en la minuta, PRO o GES según el tipo de contrato, actividades de los
  items libres, `FORMA_PAGO` vacío en el acta, el primer RP del CDP no
  anulado ni reversado (`PlantillaContratoFieldsTest`).
- Plantilla de inventario: mismas hojas, listas y fórmulas; números con
  coma decimal; máximo dos decimales; un error rechaza toda la hoja
  (`PlantillaInventarioReaderTest`).
- Anexos con los mismos `nombre_tipo`, `tipo` y nombres de archivo, en
  `informacion/proyectos/temp/` (`DocumentoContratoTest`, `DocumentoContratoStoreTest`).

## Diferencias deliberadas

Cada una con su prueba:

- **Guardar sin cambios funciona y Editar no cambia la vigencia.** La legacy
  actualizaba por consecutivo y año de la fecha: si no cambiaba nada, o la
  fecha pasaba a otro año, respondía "Error en guardado!" y no guardaba
  items ni anexos. Ahora actualiza por id y rechaza una fecha de otra
  vigencia con mensaje.
- **Un principal con adiciones se puede guardar.** La unicidad del número de
  contrato y del código SECOP ignora las adiciones, que copian los del
  principal (la legacy contaba la adición y nunca dejaba volver a guardar
  el principal).
- **Crear no borra items de otra vigencia.** La legacy borraba los items del
  consecutivo antes de insertar, aunque fueran de otro año.
- **El servidor valida** lo que antes solo validaba el navegador, rechaza un
  CDP que ya tiene registro no anulado en la vigencia, lee el consecutivo
  con bloqueo, no edita un registro anulado y solo anula uno pendiente.
- **Solo se guarda la lista visible** (items o artículos), no la oculta.
- **Valor unitario con decimales** en items nuevos (la legacy lo truncaba a
  pesos y guardaba el subtotal con centavos).
- **Garantías sin escoger se guardan `N`** (la legacy dejaba un valor vacío,
  inválido en el enum `N`/`S`).
- **Fecha de terminación calculada en el servidor** y sin el desfase de zona
  horaria: en Colombia, un inicio el día 1 terminaba días antes (1 de marzo
  + 1 mes daba 28 de marzo; ahora 31).
- **El tercero se busca por documento exacto** (la legacy tomaba el primero
  que empezara así) y el buscador de terceros muestra solo los activos,
  como los demás buscadores nuevos. El documento ya no se digita en el campo
  sino en el buscador, así que no se puede escoger un tercero inactivo; el que
  un registro ya tenga se conserva.
- **Búsqueda**: lista registros cuyo tercero no está en `terceros`; el
  contratista se busca con los nombres separados por espacios; el consecutivo es
  exacto (antes, el inicio del número) y un solo texto busca cualquier parte del
  contratista, el contrato, el código SECOP y el objeto.
- **Nombres de los estados**: "Pendiente de RP" y "Con RP" (antes "Pendiente
  respuesta" y "Aprobado"), que dicen qué paso sigue.
- **Se anula desde el registro**, no desde la lista, para verlo antes.
- **Guardar sin cambios** ya no envía nada desde la pantalla: avisa que no los hay.
- **Valor unitario** con comas mientras se escribe y hasta dos decimales.
- **Buscadores**: el de CDP separa dos CDP del mismo número en vigencias
  distintas; el de principales busca nombres con un solo espacio; el de
  artículos no muestra inactivos al buscar por nombre y el UNSPSC busca por
  el inicio.
- **Minuta y acta usan lo guardado** (no la pantalla), el valor en letras
  va en mayúsculas con tildes ("MILLÓN"), los datos del contratista salen
  aunque le falte cuenta, municipio o tipo de documento (antes quedaban
  todos vacíos) y el banco y tipo de cuenta son los de la cuenta del
  registro (antes, los de la primera cuenta del tercero).
- **Plantilla de inventario**: un código que no existe es un error (antes
  cargaba el artículo sin nombre ni unidad).
- **Anexos**: solo PDF, con su extensión real (antes tomaba lo que seguía
  al primer punto del nombre); cada fila recibe el siguiente `id`.
- **PDF** del registro guardado, no de la pantalla.

## La vigencia de los items

El consecutivo empieza en 1 cada año y `ccp_registro_contrato_det` no guardaba
la vigencia: el registro 1 de 2027 y el 1 de 2026 habrían compartido items. La
migración `…000147_add_vigencia_registro_contrato_det` la agrega y la llena con
la del registro de cada consecutivo; si ya hay registros de varios años con ese
consecutivo, con la del más reciente. Por eso debe correr antes de crear el
primer registro de una vigencia nueva. La usan el registro, su PDF y las dos
entradas de almacén que cargan los bienes del contrato (por compra y no
contable). Un item sin registro queda con la vigencia vacía.
