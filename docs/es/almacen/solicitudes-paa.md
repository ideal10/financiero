# Solicitudes del PAA: certificados y modificaciones

Almacén › Movimientos › Plan anual de adquisiciones, en dos opciones:

- **Solicitudes**: cada usuario pide certificados y modificaciones de un
  [PAA](plan-adquisiciones.md) y ve solo las suyas.
- **Aprobar solicitudes**: el almacenista ve las de todos y las aprueba o las
  devuelve. Al entrar muestra todos los estados.

Las dos búsquedas empiezan en la vigencia del año actual, no en la del usuario.

Los certificados ya no se expiden directamente: siempre salen de una solicitud
aprobada. Reemplazan a la pantalla «crear» de `certificado-paa` y a
`plan-solicitudCertificadoPAA.php`, `plan-buscaCertificadoPAA.php` y
`plan-visualizarSolicitudCertificadoPAA.php`, que se eliminaron.

## Permisos

Las dos opciones se crean **sin permisos para ningún rol**: hay que darlos en
Administración. Quien tenga escritura en «Aprobar solicitudes» puede aprobar, así
que solo debe tenerla el almacenista designado. Ningún otro permiso, ni los de las
opciones anteriores, permite aprobar.

## Estados

| Estado | Qué significa |
|---|---|
| Pendiente | Espera al almacenista. Quien la hizo la puede cambiar o anular. Aparta el saldo. |
| Devuelta | El almacenista escribió qué corregir. No aparta saldo. Al guardarla vuelve a pendiente y se revisa el saldo otra vez. |
| Aprobada | Ya expidió el certificado o modificó el PAA. No se cambia ni se anula. |
| Anulada | La anuló quien la hizo, o el almacenista, antes de aprobarla. |

## Reglas

### De certificado

- **Saldo**: valor en la vigencia, menos los certificados sin anular, menos las
  solicitudes de certificado pendientes. No se puede pedir más. Se revisa al
  guardar y al aprobar, con el PAA bloqueado, para que dos personas no tomen el
  mismo saldo.
- Se eligen uno o varios códigos UNSPSC, solo de los del PAA.
- La **información complementaria** es opcional (500 caracteres) y sale en el PDF.
- La **fecha** es la que pide el solicitante, dentro de la vigencia del PAA, y es
  la del certificado aunque se apruebe después.
- Al aprobar, el almacenista marca qué códigos **ingresan al almacén**.
- **Después de aprobada**, el almacenista puede cambiar en «Aprobar solicitudes»
  la fecha del certificado y los códigos que ingresan al almacén, si el certificado
  no está anulado. La solicitud conserva la fecha pedida.
- **Datos del PAA**: el certificado sale con los que tenía el PAA cuando se guardó la
  solicitud (`paa_datos`). Si una modificación se aprueba antes que el certificado,
  las dos pantallas avisan qué cambió. Para que lleve los datos actuales, quien la
  hizo la guarda de nuevo. El saldo y los códigos siempre se revisan contra el PAA
  actual.

### De modificación

- Se cambian todos los datos del PAA, aunque tenga certificados, con las reglas
  del catálogo. El motivo es obligatorio (300 caracteres).
- El **valor en la vigencia** no puede quedar por debajo de lo certificado más lo
  pendiente. Un PAA que ya estaba certificado por encima de su valor puede
  conservarlo, pero no bajarlo.
- No se quitan códigos certificados ni pedidos en solicitudes pendientes.
- Solo puede haber una modificación en trámite por PAA, porque cada una propone el
  registro completo. Una que no cambia nada se rechaza.
- Un PAA sin certificados ni solicitudes en trámite se sigue modificando
  directamente en el catálogo.

### De las dos

- **Quién solicita** es obligatorio: un empleado de la entidad con un cargo activo
  (los mismos de Atención al ciudadano). No tiene que ser el usuario que la escribe.
  Se guardan su nombre y su cargo de ese momento, que salen en la firma. Al editar una
  solicitud hecha antes de pedir este dato, hay que elegirlo.
- El PAA debe estar activo y su vigencia sin bloquear.
- El tipo y el PAA de una solicitud no se cambian; se anula y se hace otra.
- El número es consecutivo por vigencia, común a los dos tipos.
- Todo queda en la auditoría con su detalle: la solicitud, el certificado y el
  cambio del PAA (antes → después, con el motivo y el número de la solicitud).

## PDF

El título de cada documento tiene su color, para que nadie tome uno por el otro:

| | Solicitud (amarillo) | Certificado (verde) |
|---|---|---|
| Cuándo existe | Desde que se guarda, para certificado o modificación | Al aprobar una de certificado |
| Quién lo descarga | Quien la registró, en «Solicitudes», y el almacenista | **Solo el almacenista**, en «Aprobar solicitudes» |
| Quién lo firma | El empleado que solicita y el almacenista | El almacenista |

- La solicitud advierte que no es el certificado. La de modificación compara cada
  dato actual con el solicitado. Una anulada lleva el sello.
- El almacenista de la solicitud sale de «Firmas pdf», código 6, vigente el día en que
  se hizo. Imprimirla no guarda un registro de documento firmado: su número se
  confundiría con el de un certificado.
- Los certificados anteriores a las solicitudes se descargan en `certificado-paa`, con
  el permiso de «Aprobar solicitudes». Sin ese permiso, allí no sale el botón PDF.

## Certificados

`certificado-paa` queda para consultar y anular. Diferencias:

- El certificado guarda los datos del PAA del momento en que se solicitó. Antes el
  PDF los leía del PAA, y una modificación posterior cambiaba lo ya firmado. Las
  migraciones `…000110` y `…000113` guardaron en los anteriores los datos del PAA.
- El **PDF** muestra, en orden: qué se certifica y por cuánto, los códigos
  certificados, la información complementaria y todos los datos del PAA (antes
  faltaban las fechas de creación y de inicio, el valor total, las vigencias
  futuras y los códigos del PAA).
- El valor ya no se edita. La fecha solo se cambia allí en los certificados
  anteriores a las solicitudes.
- «Anular» está en Ver, no en Buscar, y queda en la auditoría. El saldo se libera.
- Ver muestra las **solicitudes de CDP** que lo usan y permite **Solicitar CDP** con él
  ([solicitud de CDP](../presupuesto/solicitud-cdp.md)). Mientras tenga una sin anular no se
  anula, ni toma una fecha posterior a la de ella (`SolicitudesCdpCertificado`).
- El total de páginas de Buscar ahora tiene en cuenta el filtro de estado.

Lo firma el almacenista: «Firmas pdf», código 6 (`adm_firma`), el mismo de las
entradas no contables, con quien esté vigente en la **fecha del certificado**. Si
nadie firma en esa fecha, el espacio sale en blanco: hay que ampliar el rango en
«Firmas pdf», por ejemplo al empezar una vigencia.

## Dónde vive el código

| Parte | Archivo |
|---|---|
| Tablas | `inve_solicitud_paa`, `inve_solicitud_paa_codigo` (códigos pedidos o propuestos) e `inve_solicitud_paa_cambio` (datos propuestos y, al aprobar, los anteriores) |
| Reglas y saldo | `ReglasSolicitudPaa`, `SaldoPaaQuery`, `DatosSolicitudCertificado`, `DatosModificacionPaa` en `modules/Almacen/SolicitudPaa/` |
| Guardado | `SolicitudPaaRecorder` (crear, editar, anular) y `AprobacionPaaRecorder` (aprobar, devolver, corregir el certificado) |
| Quién solicita | `SolicitantePaa`; los empleados, de `Modules\Mipg\AtencionCiudadano\RadicacionCatalog` |
| PDF de la solicitud | `SolicitudPaaPdf`; los colores, en `App\Pdf\Palette` |
| Certificado | `CertificadoPaaRecorder` en `modules/Almacen/Adquisiciones/` |
| Consulta | `SolicitudPaaRepository`, `SolicitudPaaSearch` |
| Controladores | `SolicitudPaaController` y `AprobarSolicitudPaaController`, con `PantallaSolicitudPaaController` en común, en `app/Http/Controllers/Almacen/Movimientos/` |
| Pantallas | `buscar.js`, `crear.js` y `ver.js` en `assets/js/Almacen/Movimientos/SolicitudPaa/`, compartidas por las dos opciones, con la librería ([stylebook](../stylebook.md)) |
| Pruebas | `tests/Unit/Modules/Almacen/SolicitudPaa/` |

Rutas en `routes/almacen.php`: `almacen/movimientos/solicitud-paa/` (`buscar`,
`crear`, `ver/{id}` y por POST `busqueda`, `datos-iniciales`, `paas`,
`paa`, `productos`, `datos`, `numero`, `guardar`, `anular`, `pdf`) y
`almacen/movimientos/aprobar-solicitud-paa/` (`buscar`, `ver/{id}` y por POST
`busqueda`, `datos`, `numero`, `aprobar`, `devolver`, `cambiar-certificado`, `anular`,
`pdf`, `certificado`).

La migración `…000112` oculta las opciones que abrían las páginas eliminadas. La
tabla `contrasolicitudpaa` se conserva, sin uso nuevo. `serv-buscaRecaudos.php`,
una página sin menú de Servicios, todavía usa
`planeacion/solicitudCertificadoPAA/buscar/`.

## Cómo se verificó

En el navegador, sobre una copia de la base de desarrollo, con un usuario de cada
rol: solicitar un certificado y una modificación, el rechazo al pasar del saldo y
al bajar el valor de lo comprometido, aprobar, cambiar la fecha y los códigos que
ingresan al almacén, devolver, anular, el PDF, un certificado aprobado después de
cambiar la fuente del PAA, y el rechazo al aprobar sin permiso. Las reglas tienen pruebas automáticas.
