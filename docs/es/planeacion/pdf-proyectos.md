# PDF de Planeación: inscripción, solicitud y certificado

Los tres documentos usan el diseño común (`App\Pdf\DocumentPdf`): encabezado con logo,
número, fecha y vigencia; pie con los datos de la entidad, y tarjetas de firma.

| Documento | Ruta | Quién firma |
|---|---|---|
| Inscripción | `/planeacion/procesos/inscripcion-proyecto/pdf/{id}` | Nadie: tarjeta en blanco. No está en Firmas pdf |
| Solicitud | `/planeacion/procesos/solicitud-proyecto/pdf/{id}` | El titular del cargo que encabeza el área que solicita (`planaccargos` y `planestructura_terceros`) |
| Certificado | `/planeacion/procesos/certificado-proyecto/pdf/{consecutivo}/{vigencia}` | El de Firmas pdf (`adm_firma` 1) en la fecha del certificado |

## Se conserva

- En la inscripción, «Se firma a los…» lleva la fecha en que se imprime; en los otros dos,
  la del documento.
- La solicitud no usa Firmas pdf para firmar. El de ese catálogo (`adm_firma` 2) solo sale
  en «Hecho por».
- Si en Firmas pdf coinciden dos firmantes del certificado, firma el primero.
- Sin firmante, el certificado deja la línea para escribir el nombre.
- Los correos del pie de la solicitud y el certificado son los del módulo, si los tiene.

## Diferencias con los anteriores

- La solicitud y el certificado anulados llevan el sello de anulado; antes solo la
  inscripción.
- Nombres y cargos de quien firma van en mayúsculas.
- En la inscripción, el código y el nombre de producto, indicador, meta y fuente van en
  una sola columna, el estado del proyecto en casillas y los valores con centavos.
- La vigencia sale en el encabezado, y la hora de impresión ya no sale en el pie.
- Las tablas largas repiten su encabezado en cada página.

## Dónde vive el código

- `modules/Planeacion/Documentos/` (lo común), `InscripcionProyecto/`, `SolicitudProyecto/`
  y `CertificadoProyecto/`. Pruebas en `tests/Unit/Modules/Planeacion/`.
- La solicitud y el certificado los arma su controlador; la inscripción,
  `Vistas/Planeacion/Procesos/InscripcionProyecto/inscripcion-proyecto-pdf.php`.
