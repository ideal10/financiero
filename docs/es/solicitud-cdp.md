# Solicitud de CDP

Presupuesto > Solicitud de CDP: crear, buscar y ver las solicitudes de
certificado de disponibilidad presupuestal. Reemplaza tres páginas
legacy:

| Pantalla | Página legacy | Ruta nueva |
|---|---|---|
| Crear | `plan-creaSolicitudCdp.php` | `/presupuesto/procesos/solicitud-cdp/crear` |
| Buscar | `plan-buscaSolicitudCdp.php` | `/presupuesto/procesos/solicitud-cdp/buscar` |
| Ver | `plan-visualizarSolicitudCdp.php?id=` | `/presupuesto/procesos/solicitud-cdp/ver/{consecutivo}?vigencia=` |

Las tres usan los permisos de la opción de menú `plan-creaSolicitudCdp`: `r`
para abrirlas, `w` para crear, `u` para guardar cambios en ver y `d` para
anular.

## Qué hace

**Crear.** Encabezado: fecha de solicitud (el vencimiento se calcula a 120
días, sin pasar del 31 de diciembre del año de la solicitud), área solicitante, código del plan anual de adquisiciones (o "NO
APLICA"), tipo de presupuesto (funcionamiento, inversión, mixto, servicio
a la deuda, gastos de operación), tipo de gasto (en funcionamiento, deuda y
gastos de operación), sector (lo toma del rubro de inversión escogido),
contrato o acto administrativo, objeto y valor de la solicitud. Al
escoger un código del PAA, si el objeto está vacío, toma la descripción del
plan, como la pantalla vieja.

Rubros (pestaña "Vigencia actual"), con el botón **+ Agregar rubro**:

- **Funcionamiento** (y deuda y gastos de operación): dependencia, medio de
  pago, vigencia del gasto, **primero la cuenta CCPET** (las del tipo de
  gasto con presupuesto) y **luego la fuente**, y el CPC. La fuente solo
  ofrece las que tienen saldo en esa cuenta, dependencia, medio de pago y
  vigencia del gasto, con su saldo; cambiar alguno de esos datos borra la
  fuente escogida.
- **Inversión**: doble clic en "Proyecto / indicador / fuente" abre el
  selector de rubros de inversión (BPIN, programa, producto, indicador,
  meta, fuente, dependencia, vigencia del gasto, medio de pago y saldo), con
  búsqueda y filtros por sector, programa y producto. Luego la cuenta
  CCPET, el CPC, el detalle sectorial, el sectorial de gasto y la política
  pública.
- **Mixto**: cada rubro escoge si es de funcionamiento o de inversión; uno
  de funcionamiento escoge además su **tipo de gasto**, que acota las
  cuentas CCPET.

Los valores (valor de la solicitud, valor del rubro, valores de la tabla y
de las vigencias futuras) se escriben con **separador de miles** mientras se
digitan, con hasta dos decimales.

El formulario muestra el **saldo disponible** del rubro: el del servidor
menos lo que los otros rubros de la tabla ya toman del mismo rubro
presupuestal. Vigencias futuras (pestaña "Vigencias futuras"): número y
objeto del acuerdo y las vigencias (año, sector, fuente, proyecto, valor).

**Buscar.** Lista las solicitudes de la vigencia del usuario, de la más
nueva a la más vieja, con filtros por objeto, número, rango de fechas y
estado (pendiente, aprobado, anulado), y paginación. Cada fila trae su
valor (la suma de sus rubros) y, si tiene, el número de su CDP con enlace a
`/presupuesto/procesos/cdp/ver/{cdp}`. Doble clic abre la solicitud. El
botón Excel exporta **todas** las solicitudes que encuentran los filtros,
no solo la página.

**Ver.** Muestra la solicitud con los nombres de sus códigos, flechas a la
solicitud anterior y siguiente de la vigencia, el estado y el CDP. Quien
tiene el permiso `u` puede cambiar, en una solicitud no anulada:

- la fecha de solicitud (y con ella el vencimiento), el objeto y las
  vigencias futuras;
- **los rubros**, si la solicitud está pendiente y no tiene CDP: agregar
  rubros nuevos, eliminar rubros y cambiar el valor de cada uno en la
  tabla. Si la solicitud ya tiene CDP o está aprobada, la pantalla dice por
  qué los rubros no se pueden cambiar.

La etiqueta "En edición" se pone ámbar mientras hay cambios sin guardar, y
el navegador pregunta antes de salir de la página o de pasar a otra
solicitud. El PDF (`solicitudCdpPdf.php`) imprime la solicitud
**guardada**; si hay cambios sin guardar, la pantalla lo avisa antes.

## Reglas al guardar

Las revisa el servidor (`NuevaSolicitudCdp`, `EdicionSolicitudCdp`,
`SolicitudCdpRecorder`), con los mensajes de la pantalla vieja:

- "Todos los campos con (*) son obligatorios" si falta fecha, objeto, tipo
  de presupuesto, tipo de gasto (cuando aplica), sector (en inversión),
  tipo de contrato, o número y fecha del acto administrativo.
- Con PAA "NO APLICA" y algún rubro de la vigencia actual (vigencia del
  gasto 1) hay que escoger acto administrativo.
- "Debes agregar minimo un detalle para guardar".
- El valor de la solicitud debe ser igual al total de los rubros.
- Un rubro igual a otro en todos sus códigos se rechaza ("Este detalle ya
  ha sido agregado"); sin cuenta, "Falta incluir valor CCPET."; sin CPC
  cuando la cuenta lleva CPC, "Falta incluir el cpc".
- Sectores 19 y 22, en entidad departamental (`orden` Dptal, tipo EG):
  detalle sectorial distinto de 0, y en el 19 también el sectorial de
  gasto.
- **Saldo**: los rubros que caen en el mismo rubro presupuestal se suman y
  no pueden pasar su saldo ("El valor no puede ser mayor al saldo: el rubro
  X tiene $… y se piden $…"). Al editar, el saldo no cuenta los rubros de
  la propia solicitud, y cada rubro presupuestal puede quedar hasta su
  saldo o hasta lo que la solicitud ya pedía de él: bajar valores siempre
  se puede, aunque la solicitud se hubiera guardado por encima del saldo.
- Una solicitud nueva no puede tener fecha anterior a la última solicitud
  **pendiente**. Al editar, la fecha no puede quedar antes de la solicitud
  anterior de la vigencia ni después de la siguiente (las anuladas no
  cuentan).
- La solicitud toma la vigencia del usuario y el consecutivo siguiente de
  esa vigencia, leído con bloqueo (`FOR UPDATE`): dos usuarios que guardan a
  la vez nunca reciben el mismo número.

## Anular

En **ver**, con el permiso `d`. Solo se anula una solicitud **pendiente
sin CDP**; en otro caso el botón muestra el motivo ("La solicitud N ya
tiene el CDP M.", "ya está anulada"). Anular deja el estado en `N`, con lo
que su valor deja de restar del saldo, y escribe la auditoría.

## Dónde vive el código

- `modules/Presupuesto/SolicitudCdp/`: `LineaSolicitud`, `NuevaSolicitudCdp`,
  `EdicionSolicitudCdp`, `VigenciasFuturasSolicitud`, `SolicitudCdpRecorder`
  (crear, editar, anular), `SaldoSolicitudQuery` (saldo),
  `RubroInversionQuery` (selector de inversión), `SolicitudCdpCatalog`
  (listas), `SolicitudCdpQuery` (ver), `BusquedaSolicitudCdpQuery`,
  `BusquedaSolicitudCdpFilters`, `SolicitudCdpEncontrada` y
  `BusquedaSolicitudCdpSpreadsheet` (buscar y Excel).
- `app/Http/Controllers/Presupuesto/Procesos/SolicitudCdp/SolicitudCdpController.php`.
- Vistas: `Vistas/Presupuesto/Procesos/SolicitudCdp/{crear,buscar,ver}.php`.
- Vue: `assets/js/Presupuesto/Procesos/SolicitudCdp/`:
  `solicitud_cdp_comun.js` (editor de rubros, selector de inversión,
  vigencias futuras y listas, compartidos por crear y ver),
  `solicitud_cdp_crear.js`, `solicitud_cdp_buscar.js`, `solicitud_cdp_ver.js`.
- Auditoría: `ccpet_auditoria` con la función "Solicitud Cdp" (id 2,
  `AuditoriaCdpLog::SOLICITUD`) y `auditoria`.
- Pruebas: `tests/Unit/Modules/Presupuesto/SolicitudCdp/`.

## Endpoints

Todos bajo `/presupuesto/procesos/solicitud-cdp/`, por POST salvo las páginas.

| Endpoint | Recibe | Devuelve |
|---|---|---|
| `crear`, `buscar`, `ver/{consecutivo}` (GET) | `?vigencia=` en ver | la página |
| `datos-iniciales` | — | vigencia del usuario, fecha mínima, áreas, dependencias, vigencias del gasto, fuentes, detalles sectoriales, sectoriales de gasto, políticas públicas, entidad, PAA |
| `tipos-gasto` | `budget_type` | tipos de gasto (cuentas de nivel 3) |
| `cuentas` | `line_type` (1 funcionamiento, 2 inversión), `expense_type` | cuentas CCPET |
| `cpc` | `account` | códigos CPC de la cuenta (vacío si no lleva) |
| `fuentes` | rubro de funcionamiento sin fuente (`budget_section`, `payment_method`, `expense_validity`, `account`) y `request_id` al editar | fuentes con saldo en la cuenta: código, nombre y saldo |
| `saldo` | un rubro y `request_id` al editar | saldo del rubro presupuestal |
| `rubros-inversion` | `keyword`, `sector`, `program`, `product`, `per_page`, `page`, `with_filters` | rubros de inversión con saldo y, si se piden, los filtros |
| `guardar` | encabezado, `lines` (JSON), `future_years` (JSON) | número y vigencia |
| `busqueda` | `text`, `number`, `date_from`, `date_to`, `status`, `per_page`, `page` | una página de solicitudes |
| `excel` | los mismos filtros | `solicitudes_cdp.xlsx` |
| `datos` | `fiscal_year`, `number` | la solicitud, `puede_guardar`, `puede_editar_rubros`, `motivo_rubros`, `anulacion` |
| `actualizar` | `id`, `request_date`, `purpose`, `future_years`, y `lines` solo si cambiaron | — |
| `anular` | `id` | — |

## Enlaces viejos

- `plan-creaSolicitudCdp.php` y `plan-buscaSolicitudCdp.php` (RETIRED)
  redirigen a crear y buscar. El menú sigue apuntando a
  `plan-creaSolicitudCdp` y llega por esa redirección; los permisos son los
  de esa opción.
- `plan-visualizarSolicitudCdp.php?id=` (RETIRED) busca el número y la
  vigencia de ese id y redirige a ver; con un id desconocido va a buscar.
- `plan-solicitudCdpExcel.php` y
  `planeacion/solicitudCdp/controllers/cdp_controller.php` (RETIRED)
  responden 410: nadie los llama.
- `planeacion/solicitudCdp/js/cdp_functions.js` (RETIRED) ya no lo carga
  nadie.
- `solicitudCdpPdf.php` **sigue activo**: imprime la solicitud con los campos
  que le enviaba la pantalla vieja.

## Cómo se verificó contra la página legacy

- **Saldo**: se compararon los 171 rubros presupuestales distintos de las
  solicitudes de 2026 (148 de inversión) contra la acción `saldo` de
  `cdp_controller.php`: 0 diferencias.
- **Fuentes con saldo**: cada saldo es el de `SaldoSolicitudQuery` (el que
  se comparó arriba). En el navegador, la cuenta 2.1.2.02.02.008
  (dependencia 16, CSF, vigencia actual) ofreció solo la fuente 1.2.1.0.00
  con $19,634,607.00.
- **Selector de inversión**: contra `proyectos_bpin` del
  `RubroController` legacy (sin paginar): las mismas 152 filas en el mismo
  orden, 0 diferencias en nombres y en saldos; los filtros (14 sectores, 21
  programas, 56 productos) iguales.
- **Buscar**: 376 solicitudes de 2026, con valor y CDP; Excel por HTTP.
- **Guardar, editar rubros y anular**: contra la base local dentro de una
  transacción revertida: se creó una solicitud (número 377) en un rubro
  con saldo, se editó la 366 (bajar un valor, quitar un rubro), se anuló
  la nueva y se revisó la auditoría; las tablas quedaron con el mismo
  checksum. Un rubro sin saldo se rechazó con el mensaje esperado.
- **Navegador**: las tres pantallas con Firefox: búsqueda y enlace al CDP;
  en ver, cambiar el valor de un rubro enciende "cambios sin guardar", el
  selector de inversión lista y llena el rubro, y el PDF envía la solicitud
  guardada; en crear, el formulario de rubros de funcionamiento. No se
  guardó ni se anuló desde el navegador.

## Comportamientos conservados

Cada uno tiene su prueba.

- La solicitud toma la vigencia del usuario, sea cual sea su fecha.
- Solo las solicitudes **pendientes** fijan la fecha mínima de una nueva
  (de cualquier vigencia).
- El `tipo_presupuesto` de cada rubro guardado es el de la solicitud (3 en
  una mixta); el PDF distingue los rubros por el indicador.
- El saldo replica `saldoRubroGastoCcpet()`: en funcionamiento solo cuentan
  las filas con CPC no nulo; en inversión las modificaciones solo cuentan
  filas sin CPC cuando `configbasica.area` es `S`; la apropiación inicial y
  los CDP toman toda meta que empiece por la del rubro y las
  modificaciones, la meta exacta; no se filtra por área; cada componente se
  redondea a 2 decimales.
- Restan del saldo las solicitudes pendientes sin CDP activo.
- El PAA lista las entradas activas de la vigencia después de "NO APLICA".
- Las cuentas de funcionamiento son las del tipo de gasto con apropiación,
  adición o traslado (con su código auxiliar); las de inversión, todas las
  2.3.
- El CPC de una cuenta son los códigos de su clasificador cuyo primer
  dígito es el último de la cuenta (salvo que sea 0).
- En el selector de inversión, la palabra busca el inicio del BPIN, del
  nombre del proyecto o de la fuente, y una meta "0" se lee como sin meta.
- La búsqueda lista solo la vigencia del usuario, del número mayor al
  menor; el texto busca cualquier parte del objeto y el número, el número
  completo; no lista solicitudes cuya área no existe.

## Diferencias deliberadas

1. **Las validaciones las hace el servidor.** La pantalla vieja revisaba en
   el navegador los campos obligatorios, los rubros repetidos, el CPC, los
   sectores 19 y 22 y el saldo (rubro por rubro); el servidor ahora las
   repite y suma los rubros que caen en el mismo rubro presupuestal.
2. **Consecutivo con bloqueo**: dos usuarios que guardan a la vez no
   reciben el mismo número.
3. **Editar rubros en ver**: agregar, quitar y cambiar valores en una
   solicitud pendiente sin CDP. Antes solo se cambiaban fecha, objeto y
   vigencias futuras. Al editar, el saldo no cuenta la propia solicitud, y
   cada rubro presupuestal puede quedar hasta su saldo o hasta lo que la
   solicitud ya pedía de él.
4. **Anular en ver**, y solo una solicitud pendiente sin CDP: el
   controlador viejo anulaba cualquier id que le enviaran.
5. **Ver por vigencia y número** (`ver/{consecutivo}?vigencia=`), con
   flechas a la solicitud anterior y siguiente de la misma vigencia; la
   página vieja usaba el id y sus flechas recorrían los ids de todas las
   vigencias.
6. **El rango de fechas de la búsqueda filtra**: la pantalla vieja lo
   mostraba y no lo enviaba.
7. **Ver CDP**: la búsqueda enlaza al CDP activo hecho desde la solicitud.
   El botón viejo buscaba el CDP por el número de la solicitud en vez de
   su id, y abría el CDP de otra solicitud o ninguno.
8. **Excel** hecho por el servidor con todas las filas que encuentran los
   filtros, con estado en palabras y total.
9. **La auditoría de la edición** lleva el número de la solicitud; la vieja
   guardaba el id.
10. **Fuentes**: el nombre es el de la última versión de
    `ccpet_fuentes_cuipo` (hoy tiene una sola).
11. **El objeto** se guarda con los espacios repetidos colapsados; se
    conservan las tildes.
12. **El área solicitante** está en el encabezado (la pantalla vieja la
    mostraba en el formulario del rubro, pero se guardaba en el
    encabezado).
13. **El PDF imprime lo guardado**, no lo que hay en pantalla, y avisa si
    hay cambios sin guardar.
14. **Cuenta antes que fuente, y solo fuentes con saldo.** La pantalla vieja
    pedía la fuente antes que la cuenta y ofrecía todas las fuentes. Ahora
    la fuente se escoge después de la cuenta, entre las que aparecen en la
    apropiación inicial, las adiciones o los créditos de la cuenta en la
    vigencia y aún tienen saldo.
15. **Tipo de gasto en los rubros de funcionamiento de una solicitud
    mixta**: la pantalla vieja buscaba las cuentas de todo el 2.1.
16. **Separador de miles al digitar** los valores.
17. **El vencimiento no pasa del 31 de diciembre** del año de la solicitud
    (principio de anualidad del presupuesto): es la fecha más 120 días, o el
    31 de diciembre si esos 120 días caen en el año siguiente. La pantalla
    vieja lo dejaba pasar al año siguiente. Se aplica al crear y al cambiar
    la fecha en ver; las solicitudes ya guardadas conservan su vencimiento
    hasta que se les cambie la fecha (en la base local, 131 tienen
    vencimiento en el año siguiente). Ver muestra el vencimiento guardado
    mientras la fecha no cambie.
