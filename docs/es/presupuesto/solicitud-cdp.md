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

Crear y Ver son un solo formulario de cuatro pasos, como la
[solicitud de proyecto](../planeacion/solicitud-proyecto.md): atrás siempre se puede y
adelante solo hasta el primer paso incompleto, que dice qué falta. El servidor lo
vuelve a revisar todo al guardar.

1. **Soporte.** Contrato o acto administrativo, con sus datos; fecha, tipo de
   presupuesto, tipo de gasto (en funcionamiento, deuda y gastos de operación) y los
   certificados de proyecto. Cambiar el tipo de presupuesto quita los rubros, y antes lo
   pregunta.
2. **Rubros.** Los rubros con su valor y, plegadas, las vigencias futuras.
3. **Solicitante.** Área solicitante y objeto, que se copian de los certificados.
4. **Revisar y guardar.** Todo lo anterior, para leer, con los avisos.

**La fecha** tiene **Ayer** y **Hoy** al pie de su calendario y debajo dice los límites que la
pantalla conoce, también en Ver cuando se puede editar. Presupuesto no revisa el
periodo cerrado del usuario, así que no dice si está abierto; las demás reglas de la
fecha se revisan al guardar.

### Con el stylebook

Las tres pantallas están escritas desde cero sobre la librería de estilos de Ideal 10
([stylebook.md](../stylebook.md)) y son la referencia para las que siguen. Los datos, las
reglas y lo que se envía al guardar no cambiaron.

- **El título dice qué se puede hacer**: Crear, Editar o Ver Solicitud de CDP. A su lado
  sale «Cambios sin guardar», solo cuando los hay.
- **Los datos de la solicitud abierta** van en una tarjeta bajo el título, con las flechas a
  la anterior y la siguiente.
- **Un rubro se abre con doble clic** (o Enter) para completarlo o cambiarlo; no hay lápiz.
  Al completar uno, la ventana sigue con el siguiente al que le falte la cuenta. El valor
  también se cambia en la tabla.
- **Cada pregunta va en su tarjeta**, con los títulos de antes («¿Con qué se soporta?», «¿De qué
  presupuesto sale?»…). Lo mismo en Ver cuando ya no se puede cambiar toda.
- **Revisar empieza por el valor en grande**, con los certificados de los que sale y, aparte, las
  vigencias futuras; siguen los datos, los requisitos para contratar con su marca y los rubros.
- **Se parece a la pantalla anterior**: los mismos títulos, columnas y orden, con lo que se agrega
  en un recuadro punteado o al pie de su tarjeta. En la tabla de rubros, la vigencia del gasto y el
  medio de pago tienen su columna. Las vigencias futuras empiezan plegadas en la línea «¿Un acuerdo
  compromete vigencias futuras?».
- **Buscar** pone el estado, el área y el tipo de presupuesto en la segunda fila de filtros.
- **El valor total y los botones** están en una tarjeta al pie, siempre a la vista.

### Los requisitos para contratar

Un contrato necesita tres cosas para empezar, y la solicitud las reúne:

| Requisito | Quién lo certifica | En la solicitud |
|---|---|---|
| Está en el plan anual de adquisiciones | Almacén | **Certificado PAA**, obligatorio |
| Si es de inversión, está en el banco de proyectos | Planeación | **Certificado de proyecto**, recomendado en cada rubro de inversión de la vigencia actual; seguir sin él hay que aceptarlo |
| Tiene disponibilidad | Presupuesto | El CDP que se expide con esta solicitud |

Un **acto administrativo** no exige ninguno de los dos certificados: no pide el del PAA
(queda "No aplica") y el de proyecto es opcional.

En Revisar y en Ver, el cuadro **Requisitos para contratar** dice cuáles están y pasa a
**Listo para contratar** cuando la solicitud ya tiene CDP. No sale en las que tienen CDP y
son anteriores a los certificados.

### Certificado PAA

Se escoge uno de los [certificados PAA](../almacen/solicitudes-paa.md) vigentes del año,
no el código del plan. De él salen el código (`id_paa`) y, si está vacío, el objeto.

- Lo que le queda es su valor menos lo pedido en solicitudes de CDP sin anular. Se puede pedir
  por partes en varias solicitudes. Uno que ya se pidió completo no se puede escoger.
- **Por menor valor**: si le queda menos de lo que pide la solicitud, avisa cuánto falta y
  recomienda modificar primero el plan (Almacén › Solicitudes) y pedir un certificado por el
  valor completo, porque uno expedido no se amplía. Se puede seguir: al guardar hay que marcar
  que se acepta, y la auditoría lo guarda como **PAA por menor valor**, con lo que quedaba, lo
  pedido y lo que falta. El servidor lo exige, y solo vale para el faltante que vio el usuario:
  si otra solicitud tomó valor mientras tanto, se pide aceptar otra vez. También se pide cada
  vez que se guarda una edición que sigue sin alcanzar.
- Se guarda en `plan_solicitud_cdp.certificado_paa_id` (`inve_certificado_paa.id`; migración
  `…000129`). Las anteriores al 2026-12-26 solo tienen el código, y no se adivinó de qué
  certificado salieron: la ventana separa los que **parecen ya solicitados** (otra solicitud
  por contrato, sin certificado, pide el mismo valor del mismo código). Es un aviso.
- Una solicitud anterior, pendiente, pide su certificado al editarla; la ventana abre con los
  de su código del plan. Expedir el CDP de una que no lo tiene no se impide.
- Mientras una solicitud lo use, Almacén no lo anula ni le pone una fecha posterior a la de ella.
- Desde Ver del certificado en Almacén se llega a sus solicitudes y a **Solicitar CDP**
  (`crear?certificado_paa=ID`).

En 2026, 261 de las 271 solicitudes por contrato sin anular tenían certificado de su mismo
código, 234 por el mismo valor; de las 57 por acto, solo una tenía código del plan.

### Certificados de proyecto

En inversión y en mixta se pueden agregar **uno o varios**
[certificados de proyecto](../planeacion/certificado-proyecto.md) vigentes del año. Cada uno
trae sus rubros presupuestales (BPIN, indicador, fuente, dependencia, medio de pago), su
área, su objeto y sus vigencias futuras; el área, el objeto y las vigencias solo se copian
si están vacíos. Si no se ha escogido el tipo de presupuesto, queda en Inversión.

- En la ventana, un clic en el certificado lo agrega y la cierra. Para agregar varios se marcan
  sus casillas y se oprime **Agregar**; si ya hay marcados, el clic en otro los agrega todos.
- El valor propuesto de cada rubro es lo menor entre lo que le falta por solicitar al
  certificado y el saldo de Presupuesto. Si el saldo no alcanza, avisa; sin saldo, el
  rubro no se agrega.
- El certificado **no trae la cuenta CCPET ni el CPC**: se piden al abrir cada
  rubro con doble clic, y la ventana sigue con el próximo que falte. Sin ellos no se pasa del paso 2.
- Al completar un rubro se puede **repartir en varias cuentas y CPC**, cada uno con su
  valor: se escribe el valor del primero y se oprime **Agregar otra cuenta o CPC**. La
  cuenta queda puesta para escoger otro CPC, o se cambia por otra, y se propone lo que
  falta por repartir. **Aplicar al rubro** cambia el renglón por uno por cada parte, todos
  del mismo certificado. Se puede repartir menos de lo que tenía (se borra el valor que
  queda), pero no más de lo disponible. Mientras haya partes no se cambia de rubro.
- Un certificado se puede pedir por partes en varias solicitudes. "Por solicitar" es lo
  certificado menos lo pedido en solicitudes sin anular.
- Las solicitudes anteriores al 2026-12-26 no dicen de qué certificado salieron, y no se
  adivinó. En su lugar, la ventana separa los que **parecen ya solicitados**: otra solicitud,
  sin certificado, pide todos sus rubros por el mismo valor. Es un aviso, no lo impide.
- **Contrato sin certificado de proyecto**: si un rubro de inversión de la vigencia actual no
  sale de un certificado, los pasos Rubros y Revisar avisan cuántos son y por cuánto, y
  recomiendan el proceso: solicitar el certificado (Planeación › Solicitud de proyecto) y,
  cuando se expida, agregarlo en el paso Soporte. Se puede seguir: al guardar hay que marcar
  que se acepta, y la auditoría lo guarda como **Inversión sin certificado de proyecto**, con
  los rubros y sus valores. El servidor lo exige, también cada vez que se guarda una edición
  que sigue sin él. El cuadro de requisitos lo deja como pendiente. Hasta el 2026-12-27 era
  obligatorio y no dejaba guardar.
- En un **acto administrativo** no se pide aceptarlo: al revisar, avisa cuántos no salen de un
  certificado.
- Los rubros que ya estaban sin certificado y caben en el que se agrega quedan amarrados a él,
  con su cuenta y su valor, en vez de repetirse.

El enlace se guarda en cada rubro (`plan_solicitud_cdp_det.certificado_id`, el
`contrasolicitudproyecto.codigo`; migración `…000128`). Desde Ver del certificado se llega a
sus solicitudes y a **Solicitar CDP** (`crear?certificado=ID`).

### Los datos

Encabezado: fecha de solicitud (el vencimiento se calcula a 120
días, sin pasar del 31 de diciembre del año de la solicitud), área solicitante, certificado del plan anual de adquisiciones (en un contrato), tipo de presupuesto (funcionamiento, inversión, mixto, servicio
a la deuda, gastos de operación), tipo de gasto (en funcionamiento, deuda y
gastos de operación), sector (lo toma del rubro de inversión escogido),
contrato o acto administrativo y objeto. El valor de la solicitud no se
digita: es la suma de los rubros y cambia al agregarlos, quitarlos o
cambiarles el valor.

Rubros. El botón **Agregar rubro**, al pie de la tarjeta, abre una ventana
con los mismos pasos del [CDP básico](cdp-basico.md) y de las modificaciones
presupuestales:

1. **Tipo de gasto.** Es el de la solicitud. En una **mixta** se escoge aquí
   entre funcionamiento e inversión.
2. **Rubro.** Un clic abre el buscador: texto, dependencia, vigencia del
   gasto, medio de pago y, en inversión, sector, programa y producto. Cada
   fila muestra el rubro completo y su saldo, y marca los que ya están en la
   solicitud. En funcionamiento, deuda y gastos de operación solo salen las
   cuentas del tipo de gasto del encabezado (p. ej. 2.1.2); en una mixta, el
   tipo de gasto es un filtro más. En el mismo campo de búsqueda se puede
   **escribir el código completo**, como se muestra o sin formato; en una mixta,
   el código define si el rubro es de funcionamiento o de inversión.
3. **Clasificadores y valor.** Los datos del rubro con su saldo y, según el
   caso, la cuenta CCPET (inversión), el CPC (si la cuenta lleva), el detalle
   sectorial, el sectorial de gasto y la política pública (inversión). Cada
   uno se busca con un clic. "Agregar a la lista" lo pasa
   a la tabla y "Quitar" lo descarta. El **doble clic** en la tabla vuelve a abrir un
   rubro para cambiarle la cuenta, los clasificadores o el valor; para otro rubro,
   se quita y se agrega. Al agregar y al editar también se puede repartir el rubro
   en varios CPC, igual que al completar uno de un certificado.

Los valores (valor del rubro, valores de la tabla y
de las vigencias futuras) se escriben con **separador de miles** mientras se
digitan, con hasta dos decimales.

El formulario muestra el **saldo disponible** del rubro: el del servidor
menos lo que los otros rubros de la tabla ya toman del mismo rubro
presupuestal y, si sale de un certificado, sin pasar de lo que a este le
queda. Vigencias futuras: número y
objeto del acuerdo y las vigencias (año, sector, fuente, proyecto, valor).

**Buscar.** Es la búsqueda estándar, siempre en la vigencia del usuario, de la más nueva
a la más vieja. El número busca solo esa solicitud; el texto (objeto, BPIN o nombre del
proyecto), el CDP y los certificados PAA y de proyecto buscan en todas las fechas; el valor, el
área y el tipo de presupuesto se suman a los demás. Los estados se leen **Pendiente de CDP**,
**Con CDP** y **Anulada**. El Excel lleva todas las páginas.

**Ver.** Arriba, la ficha del documento (`Vistas/Templates/identidad.php`), con las flechas a
la solicitud anterior y siguiente de la vigencia. Con el permiso `u`:

- **pendiente y sin CDP**: se puede cambiar **toda**, en los mismos pasos de Crear y con sus
  mismas reglas. Abre en Revisar;
- **con CDP**: solo la fecha (y con ella el vencimiento), el objeto y las vigencias futuras.
  La pantalla dice por qué lo demás no.

Hasta el 2026-12-26, en una pendiente solo cambiaban esos tres datos y los rubros. Ahora
también el área, el plan de adquisiciones, el tipo de presupuesto y el soporte, así que una
solicitud vieja incompleta pide llenar lo que le falte antes de guardar.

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
- **Contrato** (`RequisitosContrato`): el certificado PAA existe, está vigente, es del año
  de la solicitud, su fecha no es posterior a la de ella y le queda valor; cada rubro de inversión
  de la vigencia actual sale de un certificado de proyecto, o el usuario aceptó seguir sin él. Se
  lee con bloqueo.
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
- **Certificado de proyecto**: está vigente, es del año de la solicitud, tiene ese rubro y no
  se le pide más de lo que le queda. La fecha de la solicitud no puede ser anterior a la suya,
  tampoco al editar una con CDP. Se lee con bloqueo, para que dos usuarios no pidan a la vez lo mismo.
- El mismo rubro con la misma cuenta y CPC no puede salir de dos certificados en una solicitud.
- La solicitud toma la vigencia del usuario y el consecutivo siguiente de
  esa vigencia, leído con bloqueo (`FOR UPDATE`): dos usuarios que guardan a
  la vez nunca reciben el mismo número.

## Anular

En **ver**, con el permiso `d`. Solo se anula una solicitud **pendiente
sin CDP**; en otro caso el botón muestra el motivo ("La solicitud N ya
tiene el CDP M.", "ya está anulada"). Anular deja el estado en `N`, con lo
que su valor deja de restar del saldo y de sus certificados, y escribe la auditoría.

## Dónde vive el código

- `modules/Presupuesto/SolicitudCdp/`: `LineaSolicitud`, `NuevaSolicitudCdp`,
  `EdicionSolicitudCdp`, `VigenciasFuturasSolicitud`, `SolicitudCdpRecorder`
  (crear, editar, anular), `SaldoSolicitudQuery` (saldo),
  `BusquedaRubroSolicitud` (buscador de rubros, sobre el
  `BusquedaRubroQuery` de las modificaciones), `RubroInversionQuery` (los
  filtros de sector, programa y producto), `SolicitudCdpCatalog`
  (listas), `SolicitudCdpQuery` (ver), `BusquedaSolicitudCdpQuery`,
  `SolicitudCdpSearch`, `SolicitudCdpEncontrada` y
  `BusquedaSolicitudCdpSpreadsheet` (buscar y Excel); `CertificadosProyectoQuery`,
  `CertificadoParaSolicitud`, `RubroCertificado` y `RevisionCertificados`
  (los certificados de proyecto); `CertificadosPaaQuery`, `CertificadoPaaParaSolicitud`
  y `RequisitosContrato` (el del PAA y lo que exige un contrato).
- `app/Http/Controllers/Presupuesto/Procesos/SolicitudCdp/SolicitudCdpController.php`.
- Página: `Vistas/Templates/stylebook.php`; esta pantalla no tiene vistas propias.
- Vue: `assets/js/Presupuesto/Procesos/SolicitudCdp/`:
  - `solicitud_cdp.js` (Crear y Ver) y `solicitud_cdp_buscar.js`;
  - `solicitud.js`: rutas, nombres y fechas que comparten;
  - `imprimir.js`: los datos que lee el PDF;
  - `formulario/`: las reglas (`linea.js`, `requisitos.js`, `pasos.js`), lo que llena el usuario
    (`formulario.js`), los pasos (`paso_*.js`) y sus partes: los certificados, los rubros,
    las vigencias futuras, lo que hay que aceptar para seguir (`por_aceptar.js`) y el resumen;
  - `solicitud_cdp_comun.js`: solo reexporta `assets/js/utils/numeros.js` para las pantallas que lo importan de aquí.
  - Lo compartido con otras pantallas viene de `assets/js/stylebook/index.js`.
- Auditoría: `ccpet_auditoria` con la función "Solicitud Cdp" (id 2,
  `AuditoriaCdpLog::SOLICITUD`) y `auditoria`.
- Pruebas: `tests/Unit/Modules/Presupuesto/SolicitudCdp/`.

## Endpoints

Todos bajo `/presupuesto/procesos/solicitud-cdp/`, por POST salvo las páginas.

| Endpoint | Recibe | Devuelve |
|---|---|---|
| `crear`, `buscar`, `ver/{consecutivo}` (GET) | `?vigencia=` en ver; `?certificado=` y `?certificado_paa=` en crear | la página |
| `datos-iniciales` | — | vigencia del usuario, fecha mínima, áreas, dependencias, vigencias del gasto, fuentes, detalles sectoriales, sectoriales de gasto, políticas públicas, entidad |
| `tipos-gasto` | `budget_type` | tipos de gasto (cuentas de nivel 3) |
| `cuentas` | `line_type` (1 funcionamiento, 2 inversión), `expense_type` | cuentas CCPET |
| `cpc` | `account` | códigos CPC del último nivel de la cuenta (vacío si no lleva) |
| `rubros` | `budget_type` (1, 2, 4 o 5), `expense_type` (2.1.2), `texto`, `rubro` (código completo), `dependencia`, `vigencia_gasto`, `medio_pago`, `sector`, `programa`, `producto`, `per_page`, `page`, `con_filtros` y `request_id` al editar | una página de rubros con el saldo que valida la solicitud y, si se piden, las opciones de los filtros |
| `certificados` | `request_id` al editar | los certificados vigentes de la vigencia, con sus rubros, lo que queda por solicitar y las solicitudes que piden lo mismo |
| `certificados-paa` | `request_id` al editar | los certificados PAA vigentes de la vigencia, con lo que queda por solicitar y las solicitudes que piden lo mismo |
| `rubros-certificados` | `ids` (JSON) y `request_id` al editar | esos certificados, con el saldo de cada rubro |
| `guardar` | encabezado, `lines` (JSON), `future_years` (JSON) | número y vigencia |
| `busqueda` | `numero`, `texto`, `cdp`, `certificado_paa`, `certificado`, `valor`, `estado`, `area`, `tipo`, `fecha_inicial`, `fecha_final`, `pagina`, `por_pagina` | una página, el total y cuántas hay en cada estado |
| `excel` | los mismos filtros | `solicitudes_cdp.xlsx` |
| `datos` | `fiscal_year`, `number` | la solicitud, `puede_guardar`, `puede_editar_rubros`, `motivo_rubros`, `anulacion` |
| `actualizar` | `id`, `request_date`, `purpose`, `future_years` y, si se puede cambiar toda, lo mismo que `guardar` | — |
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
20. **Un contrato exige el certificado PAA**, y si es de inversión pide los de proyecto o
    aceptar que se sigue sin ellos. La
    pantalla vieja pedía solo el código del plan, o "NO APLICA" con acto administrativo.
