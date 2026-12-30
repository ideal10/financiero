# Certificado laboral

Gestión Humana > Procesos > Contratos > Contratos laborales, pestaña **Certificado laboral** de
Ver. En Buscar, el botón **Certificado** de cada contrato lleva a ella. No está en Crear: primero
tiene que existir el contrato.

Consultar y abrir el PDF pide el permiso de ver contratos; expedir, el de crear.

## Qué dice

Lo arma el servidor con lo **guardado** en el contrato; la pestaña muestra el texto antes de
expedirlo.

| Dato | De dónde sale |
|---|---|
| Nombre y documento | El tercero del contrato |
| Desde cuándo | La fecha de ingreso; una renovación no la cambia |
| Hasta cuándo | La fecha de retiro de Novedades de contratos. Si es futura, la persona sigue vinculada |
| Vínculo | El tipo de vinculación y, si es trabajador oficial, el tipo de contrato |
| Cargo y dependencia | Los del contrato o los de su última renovación |
| Salario, si se pide | El del nivel del cargo este año, o en el año del retiro |

Al expedirlo se escoge si lleva el **salario**, a quién va **dirigido** y las **funciones**. Estas
hay que escribirlas, porque el sistema no tiene un manual de funciones: quedan para el próximo
certificado del mismo cargo.

El botón **Norma** muestra el Decreto 1083 de 2015, artículo 2.2.2.3.8 (lo mínimo para acreditar
experiencia: entidad, tiempo y funciones) y el Código Sustantivo del Trabajo, artículo 57,
numeral 7.

## Cuándo no se expide

- El tipo de vinculación está por definir. El de un contrato terminado se completa desde Buscar.
- Es un pensionado: no tiene un cargo que certificar.
- El contrato está terminado y no tiene fecha de retiro. Se escribe en Novedades de contratos.
- La fecha de ingreso es futura, o el contrato no tiene cargo o tercero.
- Se pide el salario y el nivel del cargo no lo tiene.

## Reglas

- Cada uno tiene su número y queda guardado como se expidió: su PDF no cambia aunque cambie el
  contrato. No se edita ni se anula; si tiene un error se expide otro.
- Es de un solo contrato. Si la persona tuvo varios, se expide uno por cada uno.
- Las fechas y el cargo van en frases distintas: al ascender a alguien el contrato solo guarda el
  cargo nuevo, y no se sabe desde cuándo lo tiene.
- No dice la ciudad: en la entidad revisada, el municipio de los datos básicos no era el suyo.
- Firman los de **Certificado laboral** en Administración > Recursos > Firmas pdf, según la fecha
  del certificado. Si no hay nadie, la firma sale en blanco.
- Expedir deja el detalle en Auditoría.

## Dónde vive el código

- `modules/GestionHumana/Certificado/`: `CertificadoLaboral` (lo que dice), `CertificadoRepository`
  (lo arma, lo guarda y lo lee) y `CertificadoLaboralPdf`. La llave de las firmas está en
  `Modules\GestionHumana\DocumentoFirmado`.
- `app/Http/Controllers/GestionHumana/Procesos/Contratos/CertificadoLaboralController.php`, con
  `GET certificado-laboral/datos/{contrato}`, `POST certificado-laboral/expedir` y
  `GET certificado-laboral/pdf/{numero}`, bajo `gestion-humana/procesos/contratos/`.
- `assets/js/GestionHumana/Procesos/Contratos/ContratosLaborales/formulario/certificado.js`.
- `2026_12_30_000174_create_hum_certificados_laborales`: la tabla, el documento en Firmas pdf y
  las normas.
- Pruebas: `tests/Unit/Modules/GestionHumana/Certificado/`. La pantalla y el PDF se revisaron en el
  navegador con una copia de los datos.
