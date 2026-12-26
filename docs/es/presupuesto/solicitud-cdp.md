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

Las tres pantallas están armadas en paneles, como el RP básico y el CDP. En
crear, el **Resumen** de la derecha muestra el valor de la solicitud y lista lo
que falta para guardar; el servidor lo vuelve a revisar.

**La fecha** tiene **Ayer** y **Hoy** a un clic, y al lado se lee en palabras con los
límites que la pantalla conoce (`assets/js/Components/elegir_fecha.js`), también en
Ver cuando se puede editar. Presupuesto no revisa el periodo cerrado del usuario, así
que no dice si está abierto; las demás reglas de la fecha se revisan al guardar.

**Crear.** Encabezado: fecha de solicitud (el vencimiento se calcula a 120
días, sin pasar del 31 de diciembre del año de la solicitud), área solicitante, código del plan anual de adquisiciones (o "NO
APLICA"), tipo de presupuesto (funcionamiento, inversión, mixto, servicio
a la deuda, gastos de operación), tipo de gasto (en funcionamiento, deuda y
gastos de operación), sector (lo toma del rubro de inversión escogido),
contrato o acto administrativo y objeto. El valor de la solicitud no se
digita: es la suma de los rubros y cambia al agregarlos, quitarlos o
cambiarles el valor. Al
escoger un código del PAA, si el objeto está vacío, toma la descripción del
plan, como la pantalla vieja.

Rubros (pestaña "Vigencia actual"). El botón **Agregar rubro** abre un panel
con los mismos pasos del [CDP básico](cdp-basico.md) y de las modificaciones
presupuestales:

1. **Tipo de gasto.** Es el de la solicitud. En una **mixta** se escoge aquí
   entre funcionamiento e inversión.
2. **Rubro.** Un clic abre el buscador: texto, dependencia, vigencia del
   gasto, medio de pago y, en inversión, sector, programa y producto. Cada
   fila muestra el rubro completo y su saldo, y marca los que ya están en la
   solicitud. En funcionamiento, deuda y gastos de operación solo salen las
   cuentas del tipo de gasto del encabezado (p. ej. 2.1.2); en una mixta, el
   tipo de gasto es un filtro más. También se puede **escribir el código
   completo**, como se muestra o sin formato, y pulsar Enter; en una mixta,
   el código define si el rubro es de funcionamiento o de inversión.
3. **Clasificadores y valor.** Los datos del rubro con su saldo y, según el
   caso, la cuenta CCPET (inversión), el CPC (si la cuenta lleva), el detalle
   sectorial, el sectorial de gasto y la política pública (inversión). Cada
   código se escribe o se busca con doble clic. "Agregar a la lista" lo pasa
   a la tabla y "Quitar" lo descarta.

Los valores (valor del rubro, valores de la tabla y
de las vigencias futuras) se escriben con **separador de miles** mientras se
digitan, con hasta dos decimales.

El formulario muestra el **saldo disponible** del rubro: el del servidor
menos lo que los otros rubros de la tabla ya toman del mismo rubro
presupuestal. Vigencias futuras (pestaña "Vigencias futuras"): número y
objeto del acuerdo y las vigencias (año, sector, fuente, proyecto, valor).

**Buscar.** Lista las solicitudes de la vigencia del usuario, de la más
nueva a la más vieja, con filtros por objeto, número, rango de fechas y
estado (pendiente, aprobado, anulado), y paginación. Cada fila trae su
valor (la suma de sus rubros), su vencimiento y, si tiene, el número de su CDP con enlace a
`/presupuesto/procesos/cdp/ver/{cdp}`. Un clic en el número o doble clic en la fila abre la solicitud. El
botón Excel exporta **todas** las solicitudes que encuentran los filtros,
no solo la página.

**Ver.** Arriba, la ficha del documento (`Vistas/Templates/identidad.php`), que no se mueve al bajar.
Muestra la solicitud con los nombres de sus códigos, flechas a la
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
- **CPC del último nivel**: un código de 5 dígitos con códigos de 7 o más
  que empiezan por él no sale en la ventana, no se acepta escrito y el
  servidor no lo guarda. El de 5 sin códigos debajo sí se puede escoger.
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
  cuentan). Al lado de la fecha se lee ese rango («Se admite fecha desde el… hasta el…») y, si
  la escogida no cabe, se avisa antes de guardar. Sale de `SolicitudCdpRecorder::dateRange()`,
  con la misma regla del guardado.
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
  `BusquedaRubroSolicitud` (buscador de rubros, sobre el
  `BusquedaRubroQuery` de las modificaciones), `RubroInversionQuery` (los
  filtros de sector, programa y producto), `SolicitudCdpCatalog`
  (listas), `SolicitudCdpQuery` (ver), `BusquedaSolicitudCdpQuery`,
  `BusquedaSolicitudCdpFilters`, `SolicitudCdpEncontrada` y
  `BusquedaSolicitudCdpSpreadsheet` (buscar y Excel).
- `app/Http/Controllers/Presupuesto/Procesos/SolicitudCdp/SolicitudCdpController.php`.
- Vistas: `Vistas/Presupuesto/Procesos/SolicitudCdp/{crear,buscar,ver}.php`.
- Vue: `assets/js/Presupuesto/Procesos/SolicitudCdp/`:
  `solicitud_cdp_comun.js` (editor y buscador de rubros,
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
| `cpc` | `account` | códigos CPC del último nivel de la cuenta (vacío si no lleva) |
| `rubros` | `budget_type` (1, 2, 4 o 5), `expense_type` (2.1.2), `texto`, `rubro` (código completo), `dependencia`, `vigencia_gasto`, `medio_pago`, `sector`, `programa`, `producto`, `per_page`, `page`, `con_filtros` y `request_id` al editar | una página de rubros con el saldo que valida la solicitud y, si se piden, las opciones de los filtros |
| `guardar` | encabezado, `lines` (JSON), `future_years` (JSON) | número y vigencia |
| `busqueda` | `text`, `number`, `date_from`, `date_to`, `status`, `per_page`, `page` | una página de solicitudes |
| `excel` | los mismos filtros | `solicitudes_cdp.xlsx` |
| `datos` | `fiscal_year`, `number` | la solicitud, `puede_guardar`, `puede_editar_rubros`, `motivo_rubros`, `anulacion` |
| `actualizar` | `id`, `request_date`, `purpose`, `future_years`, y `lines` solo si cambiaron | — |
| `anular` | `id` | — |

## Enlaces viejos

- `plan-creaSolicitudCdp.php` y `plan-buscaSolicitudCdp.php`, que redirigían
  a crear y buscar, se eliminaron el 2026-12-20. La opción del menú, que lleva los
  permisos, abre `presupuesto/procesos/solicitud-cdp/crear`.
- `plan-visualizarSolicitudCdp.php` (redirigía a ver), `plan-solicitudCdpExcel.php`
  (respondía 410) y la carpeta `planeacion/solicitudCdp/` (controlador, modelo y
  JS que ya nadie cargaba) se eliminaron el 2026-12-20.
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
- **Buscador de rubros** (2026-12-21): contra las consultas que reemplazó, en
  la base local: los mismos 152 rubros de inversión, con igual proyecto,
  sector y saldo, y los mismos 41 de funcionamiento con saldo.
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
14. **El rubro se escoge completo**, como en el CDP básico y las
    modificaciones. La pantalla vieja pedía por separado dependencia, medio
    de pago, vigencia del gasto, fuente y cuenta, y ofrecía todas las
    fuentes. El buscador muestra los rubros con presupuesto en la vigencia,
    también los que no tienen saldo (en rojo).
15. **Tipo de gasto en una solicitud mixta**: es un filtro del buscador; la
    pantalla vieja buscaba las cuentas de todo el 2.1.
16. **Separador de miles al digitar** los valores.
17. **El vencimiento no pasa del 31 de diciembre** del año de la solicitud
    (principio de anualidad del presupuesto): es la fecha más 120 días, o el
    31 de diciembre si esos 120 días caen en el año siguiente. La pantalla
    vieja lo dejaba pasar al año siguiente. Se aplica al crear y al cambiar
    la fecha en ver; las solicitudes ya guardadas conservan su vencimiento
    hasta que se les cambie la fecha (en la base local, 131 tienen
    vencimiento en el año siguiente). Ver muestra el vencimiento guardado
    mientras la fecha no cambie.
18. **El valor de la solicitud es la suma de los rubros.** La pantalla vieja lo
    pedía aparte y no dejaba guardar si no coincidían. El servidor sigue
    revisando que sean iguales.
19. **CPC del último nivel**: la pantalla vieja dejaba escoger el código de 5
    dígitos aunque tuviera códigos de 7.
