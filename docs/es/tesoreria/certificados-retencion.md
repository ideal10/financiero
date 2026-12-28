# Certificados de retención

Esta guía describe la pantalla **Tesorería › Herramientas › Certificados**
(`tesocertificados_retencion` y `tesocertificados_retencion_det`): qué hace, dónde vive
su código, qué se conserva de la pantalla anterior y qué cambió. Reemplaza a
`teso-certificados.php` y `certificadospdf.php`, eliminadas el 2026-12-27 junto con
`pdfcertificados.php`, una copia que ya nadie abría.

## Qué hace

Certifica lo que la entidad le retuvo a un tercero en unas fechas. Cada PDF que se
genera queda guardado con su número. No escribe comprobantes ni presupuesto.

El menú abre **Crear**. Quien puede consultar pero no crear pasa a Buscar.

- **Crear** (`/tesoreria/herramientas/certificados-retencion/crear`): el tercero, el tipo
  (nacional, departamental o municipal), si se quiere una sola retención, y las fechas,
  con botones para el año gravable anterior y el actual. Las retenciones se consultan
  solas. **Generar** guarda el certificado, abre su PDF y pasa a Ver. El **Excel** lleva
  la consulta y no guarda nada.
- **Buscar** (`…/buscar`), el historial, con la búsqueda común: número exacto; obligación
  certificada; tercero, retención o quien lo expidió; total retenido exacto; tipo, fechas
  de expedición y estado. Su **Excel** lleva todas las páginas.
- **Ver** (`…/ver/{número}`): lo que se certificó, con sus documentos. Tiene **PDF** (la
  reimpresión), **Excel** (los documentos, por retención) y **Anular**. Avisa si las
  retenciones de ese periodo ya no son las que se certificaron.

## Reglas

- **Qué suma**: si la retención se causa en la obligación (`tesoparametros.conta_pago`
  1), las de las obligaciones de esas fechas, pagadas o no, que no estén anuladas ni
  reversadas. Si se causa en el egreso, las de los egresos activos; una obligación pagada
  por partes cuenta una sola vez, en la fecha de su último egreso. En los dos casos se
  suman las de los egresos no presupuestales que no estén anulados.
- **No incluye** las retenciones de la nómina: van en el certificado de ingresos y
  retenciones.
- **Tipo**: `tesoretenciones.destino`. Las que no tienen tipo no se certifican.
- **Pago sujeto a retención**: la base que se guardó con cada retención; si no se guardó,
  el IVA o la base de la obligación. En un egreso no presupuestal, todo su valor.
- **Solo se totaliza lo retenido**: una misma base lleva varias retenciones.
- **Se guarda lo certificado**: los documentos, el nombre y el dígito del tercero y la
  ciudad. La reimpresión sale de ahí, aunque después cambien las obligaciones. El
  encabezado (nombre, NIT y logo de la entidad) es el actual.
- **Un certificado vigente por consulta** (tercero, tipo, fechas y retención). La base lo
  impide también (`uk_certificado_vigente`). Si comparte días con otro vigente, avisa y deja
  seguir.
- **No se certifican** días futuros, ni un periodo sin retenciones, ni uno cuyo total
  cambió desde que se mostró.
- **No se edita.** Si está mal, se anula (permiso `d`) y se genera otro.
- **Auditoría**: al generar, lo certificado por retención; al anular, el cambio de estado.
- **Firmas del PDF**: de "Firmas pdf" (Administración > Recursos), documento "Certificado
  de retención" (llave `tesoreria.certificado-retencion`), vigentes en la fecha de
  expedición; si no hay, sale en blanco para firmar a mano.
- **Notas del PDF**: solo el nacional cita el artículo 381 del Estatuto Tributario y la
  DIAN, y dice que no requiere firma autógrafa. El texto dice que lo retenido "fue
  consignado oportunamente", como antes: el sistema no lo comprueba.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Tesoreria/CertificadoRetencion/`: `ConsultaRetenciones` (lo que se pide), `RetencionesReader`, `RetencionesPracticadas` y `RetencionDocumento` (lo retenido), `TipoRetencion` (título y notas), `CertificadoRetencionRecorder` (generar y anular), `CertificadoRetencionRepository`, `…Detail`, `…Search`, `…Pdf`, `…Spreadsheet` (Buscar) y `RetencionesSpreadsheet` (Crear y Ver) |
| Controlador | `app/Http/Controllers/Tesoreria/Herramientas/CertificadosRetencionController.php` |
| Rutas | `routes/tesoreria.php`, `tesoreria/herramientas/certificados-retencion/…` |
| Vistas | `Vistas/Tesoreria/Herramientas/CertificadosRetencion/` |
| Vue | `assets/js/Tesoreria/Herramientas/certificados_retencion.js` |
| Migraciones | `…000132_create_tesocertificados_retencion`, `…000133_add_firma_certificado_retencion` |
| Pruebas | `tests/Unit/Modules/Tesoreria/CertificadoRetencion/` |

Rutas POST: `terceros`, `consultar`, `guardar`, `anular`, `busqueda`, `datos`, `pdf`,
`excel`, `excel-consulta` y `excel-certificado`.

## Qué cambió

Seguridad:

- El PDF se armaba con campos ocultos del formulario y no revisaba permisos: cualquiera
  podía imprimir un certificado con el tercero y los valores que quisiera. Ahora los
  calcula el servidor y el PDF solo recibe un número.
- El tercero, el tipo, la retención y las fechas iban dentro del SQL y del HTML sin
  escapar: había inyección SQL y XSS.
- El CSV quedaba en un archivo fijo por usuario, y un texto que empezara por `=` se abría
  como fórmula.

Lógica:

- No quedaba constancia: ni número, ni quién lo expidió, ni qué se certificó.
- El pago sujeto a retención era siempre la base de toda la obligación, aunque se hubiera
  retenido sobre otra base.
- Las retenciones en $0 salían en el certificado con su base. Ya no salen.
- La primera fila de la tabla del PDF salía vacía.
- El CSV traía los datos corridos de columna. Ahora es un Excel con subtotales.
- Los certificados de estampillas y de ICA decían que lo retenido se consignó a la DIAN y
  citaban el artículo 381. Ahora cada tipo tiene sus notas.
- El filtro "ICA" encontraba una sola retención, por su nombre. Ahora se puede escoger
  cualquiera del tipo.

## Cómo se comprobó la paridad

El 2026-12-27 se compararon con la consulta anterior los 1.049 certificados posibles de la
base local (cada tercero, tipo y año de 2023 a 2026): el valor retenido por retención es
el mismo en todos. En 105 cambia el pago sujeto a retención, por la corrección de arriba, y
se omiten 7 retenciones en $0. Esa entidad causa en la obligación: la rama del egreso solo
se comprobó con las pruebas.
