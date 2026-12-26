# Legalización de comisión

Tesorería › Pagos › Legalizaciones de Comisión. Registra en qué se gastó el dinero de
una comisión pagada con una obligación, con sus soportes en PDF, y hace su comprobante
contable (tipo 48). Lo que no se gastó va por
[devolución de comisión](devolucion-comision.md), en una o varias veces. Reemplaza
`teso-creaLegalizacionComision.php`, `teso-buscaLegalizacionComision.php`,
`teso-visualizarLegalizacionComision.php` y `tesoreria/legalizacion_comision/`,
que se eliminaron.

Ver también [comprobantes](../contabilidad/comprobantes.md) y
[migrar una pantalla](../migrar-una-pantalla.md).

## Qué hace

| Pantalla | URL | Permiso |
|---|---|---|
| Crear | `tesoreria/pagos/legalizacion-comision/crear` | `w` |
| Buscar | `tesoreria/pagos/legalizacion-comision/buscar` | `r` |
| Ver | `tesoreria/pagos/legalizacion-comision/ver/{consecutivo}` | `r`; guardar `u`, anular `d` |

- **Crear**: la obligación (en una ventana o digitando el número), la fecha con
  elección rápida, el detalle, los gastos (tercero, concepto y valor; el primero se
  propone a nombre del beneficiario) y los anexos. El resumen dice cuánto se pagó,
  cuánto devolvió, cuánto queda por legalizar y cuánto quedaría por devolver. Abajo
  sale el comprobante que quedará, calculado por el servidor.
- **Buscar**: la búsqueda compartida con N.º de obligación y
  concepto como filtros propios. El texto busca en el detalle, el beneficiario y los
  terceros de los gastos. El Excel lleva todas las páginas.
- **Ver**: si está activa y en un periodo abierto, se cambia ahí mismo (fecha, detalle,
  gastos y anexos; no el número ni la obligación). Si no, es de solo consulta. Avisa si
  queda dinero sin legalizar ni devolver, o si entre las dos cosas se pasa de lo pagado.
- **PDF**: de lo guardado, con marca de agua si está anulada. Firman los de "Firmas
  pdf" (Administración > Recursos), documento "Legalización de comisión", vigentes en
  su fecha; si no hay, la firma sale en blanco. Antes salían de `pptofirmas` (id 28).

## Reglas

| Regla | Origen |
|---|---|
| Se ofrecen las obligaciones (`tesoordenpago`, 201) marcadas como comisión (`tesoordenpago_comision` = S), no reversadas y sin una legalización activa; una anulada (N) también se ofrece | legacy |
| Por legalizar = `valorpagar − valorretenciones` − devoluciones activas. Antes también restaba las anuladas | legacy, corregida |
| La devolución, a su vez, resta lo legalizado: entre las dos no se pasa de lo pagado (los documentos viejos sí pueden pasarse) | nueva |
| No se ofrece la que ya se devolvió completa | nueva |
| Los gastos no pueden sumar más de lo que queda por legalizar | JavaScript legacy, ahora también en el servidor |
| La fecha no puede ser anterior a la de la obligación y debe estar en un periodo abierto para el usuario; al editar, la guardada y la nueva | nueva / legacy |
| Conceptos: `conceptoscontables` módulo 4, tipo LE | legacy |
| La cuenta del gasto es la activa del concepto que rige en la fecha; se prefiere la del centro de costo de la obligación y, si no hay, sirve la de otro. Antes era la primera fila, aunque estuviera inactiva | legacy, corregida |
| Comprobante 48, dos líneas por gasto: débito a la cuenta del concepto con el tercero del gasto; crédito a la `cuenta_deb` de la primera cuenta activa de la obligación con el beneficiario. Las dos en el centro de costo de su sección (vacío si no tiene) | legacy |
| Anular deja la legalización en N y anula su comprobante si tiene uno activo; la obligación queda libre | legacy |
| Quitar un anexo borra la fila, no el archivo; la auditoría conserva su ruta | nueva |
| Auditoría en `teso_auditoria` (función "Legalizacion Comision") y `auditoria`, con lo guardado, lo que cambió o la anulación | legacy, con detalle nuevo |

## Fallas de la pantalla anterior que se corrigieron

- **Inyección SQL** al ver, al buscar la cuenta de un concepto y al anular.
- Guardar y anular solo pedían sesión, no el permiso de la opción.
- El periodo cerrado se revisaba con la fecha que enviaba el navegador.
- El servidor creía el valor de la obligación, el beneficiario, el total y las cuentas
  que enviaba el navegador.
- El PDF se armaba con datos enviados por el navegador: se podía imprimir uno falso.
- Los anexos no se revisaban; ahora deben ser PDF por su contenido, de hasta 20 MB, y
  si uno falla no se guarda nada.
- Se podía anular dos veces, y dos usuarios a la vez podían tomar el mismo número.
- `tercero` era un número: un documento mayor que 2.147.483.647 se guardaba como
  2147483647 sin avisar. Los valores eran FLOAT y perdían pesos en cifras grandes. La
  migración `2026_12_25_000120_rewrite_legalizacion_comision` cambia los tipos. Lo que
  ya se guardó mal **no se recupera**: el dato bueno está en el comprobante 48.

## Pendiente de decidir

- `ComisionesPorLegalizarQuery` compara contra el valor bruto de la obligación: una
  comisión con retenciones nunca llega al 100 %.
- "Imprimir Legalizaciones" es otra opción, lee las mismas tablas y no cambió.

## Dónde vive el código

- Dominio: `modules/Tesoreria/LegalizacionComision/`.
- Controlador: `app/Http/Controllers/Tesoreria/Pagos/LegalizacionComisionController.php`; rutas en `routes/tesoreria.php`.
- Vistas: `Vistas/Tesoreria/Pagos/LegalizacionComision/`; Vue: `assets/js/Tesoreria/Pagos/legalizacion_comision.js`.
- Pruebas: `tests/Unit/Modules/Tesoreria/LegalizacionComision/`.

## Endpoints

Bajo `tesoreria/pagos/legalizacion-comision/`, por POST:

| Ruta | Entrada | Salida |
|---|---|---|
| `datos-iniciales` | — | conceptos |
| `obligaciones`, `obligacion` | `buscar` / `obligacion` | las que se pueden legalizar (hasta 200) / una |
| `terceros` | `keyword`, `person` | la ventana de terceros |
| `previsualizar` | lo de `guardar` y `legalizacion` si se edita | comprobante, letras, periodo y error, sin guardar |
| `guardar` | `fecha`, `obligacion`, `detalle`, `gastos` (JSON `[{tercero, concepto, valor}]`), `archivos[]`, `nombres[]` | `consecutivo` |
| `actualizar` | lo mismo, `legalizacion` y `quitar` (JSON de id de anexos) | mensaje |
| `anular` | `legalizacion` | mensaje |
| `busqueda`, `excel` | `numero`, `obligacion`, `concepto`, `texto`, `valor`, `estado`, `fecha_inicial`, `fecha_final`, `pagina`, `por_pagina` | filas, total y estados / `legalizaciones_comision.xlsx` |
| `datos`, `pdf` | `legalizacion` | la legalización y sus vecinas / el PDF |

## Cómo se verificó

Con pruebas en una base desechable y con las consultas de solo lectura sobre una base
real, que no tenía legalizaciones, comisiones ni conceptos LE: no se pudo comparar con
documentos viejos. Las pantallas se revisaron en Firefox con respuestas simuladas.
