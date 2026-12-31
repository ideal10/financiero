# Certificado de contratos por tercero

Presupuesto > Herramientas > Certificados de contratos por tercero. Certifica los
contratos que un tercero ha celebrado con la entidad en un periodo.

Ruta: `/presupuesto/herramientas/certificado-contratos-tercero/buscar`, la misma de
antes. Pide el permiso `r` de esa opción.

## Cómo se usa

1. Se escoge el tercero (se escribe el documento o se busca, también entre los
   inactivos), el periodo y la fecha de expedición. Empieza en el año actual y hoy.
2. **Generar** trae los contratos y quién firma.
3. **Exportar PDF** abre el certificado en otra pestaña, con los filtros del último
   Generar. Sin contratos no se expide.

Con los filtros en la dirección (`?documento=…&fecha_inicial=…&fecha_final=…&fecha_expedicion=…`)
se genera de una vez. El certificado no se guarda ni tiene número.

## Qué contratos salen

Se conserva lo que hacía la pantalla anterior; cada punto tiene su prueba:

- Los registros de contrato aprobados (`A`). **Las adiciones no salen ni suman** al
  valor del contrato.
- El periodo mira la fecha de inicio; si no tiene, la del registro.
- **Ejecución**: lo pagado sobre el valor del contrato. Lo pagado son las órdenes en
  estado `P` de los RP no anulados del CDP a nombre del tercero, de la misma vigencia.
  Como las adiciones no suman al valor, puede pasar de 100 %. Dos contratos con el
  mismo CDP y tercero muestran cada uno todo lo pagado.
- **Estado**: Finalizado si se pagó todo o si terminó antes de la fecha de expedición;
  si no, En ejecución. El día en que termina sigue en ejecución.
- **Tipo**: el del registro; si no tiene, el de la solicitud de su CDP; si tampoco,
  "Acto administrativo" o "No especificado".
- Una fecha de expedición no válida se toma como hoy.

## Funciones del contrato

El registro de contrato no guarda las funciones, así que se escriben aquí: el botón de la
columna **Funciones** abre la ventana del contrato, una por renglón (hasta 6,000 letras).
Quedan guardadas para los próximos certificados; dejar la ventana vacía las borra.

El certificado solo las lleva si se marca **Incluir las funciones en el certificado**, que
se marca solo al guardar unas. El contrato que no tenga sale sin ellas, y la nota de la
pantalla dice cuántos son.

Escribirlas pide el permiso de crear (`w`) de la opción; sin él se pueden incluir las que
haya. Cada cambio queda en la auditoría con las funciones agregadas y eliminadas.

## Quién firma

El primero, en orden, de Administración > Recursos > Firmas pdf, documento
"Certificados de contratos por tercero" (`adm_firma.llave` =
`contratacion.certificado-contratos-tercero`), en la **fecha de expedición**. Quien ya no
es usuario no firma.

Si no hay nadie, la pantalla pide el nombre y el cargo, solo para ese certificado. Si
faltan, pregunta antes de expedirlo con la firma por completar.

## Qué cambió a propósito

- Pantalla y PDF nuevos: Ideal 10 stylebook y la base compartida de los PDF.
- Los valores redondos dicen "un millón **de** pesos", y "veintiún", no "veintiuno".
- El firmante se busca por la llave, no por el nombre. La migración `…000176` se la da
  al documento que ya existía y conserva sus firmantes; ya no se crea al iniciar
  sesión ni al abrir la pantalla.
- El firmante se consulta al Generar, no al cambiar la fecha.
- El nombre sigue la regla de `TerceroRecord`, la de las demás pantallas.
- Una solicitud de CDP repetida ya no repite el contrato.

## Dónde está

| Qué | Dónde |
|---|---|
| Lógica y PDF | `modules/Contratacion/CertificadoContratos/` |
| Firmante | `Modules\Contratacion\DocumentoFirmado`, `App\Pdf\DocumentSigners::onDate()` |
| Funciones | `FuncionesContrato`, tabla `ccp_registro_contrato_funciones` (migración `…000177`) |
| Valor en letras | `App\Pdf\AmountInWords` (también el contrato de trabajo) |
| Controlador | `app/Http/Controllers/Presupuesto/Herramientas/CertificadoContratosTerceroController.php` |
| Pantalla | `assets/js/Presupuesto/Herramientas/certificado_contratos_tercero.js` |
| Pruebas | `tests/Unit/Modules/Contratacion/CertificadoContratos/` |

| Método | Ruta | Qué hace |
|---|---|---|
| GET | `…/buscar` | La pantalla |
| POST | `…/getReporte` | Los contratos y el firmante |
| POST | `…/getTerceros` | El buscador de terceros |
| POST | `…/guardarFunciones` | Las funciones de un contrato |
| POST | `…/pdf` | El certificado |

## Cómo se comprobó

El 2026-12-30 se comparó con el modelo anterior en la base local, para cada tercero con
contratos (2025 y 2026): los 332 contratos iguales en orden, etiqueta, tipo, objeto,
fechas, valor, ejecución y estado, y también el nombre y el documento del tercero. En
letras solo cambió el "de" de los valores redondos.
