# Recaudo Transferencia SGR

Tesorería › Recaudo › Recaudo Transferencia SGR. Registra lo que llega al banco
por transferencias del Sistema General de Regalías: guarda el recaudo
(`tesorecaudotransferenciasgr`, movimiento 101), una línea por cada fuente de
recurso (`tesorecaudotransferenciasgr_det`), las retenciones de ingresos propios
que se descuentan (`tesorecaudotransferenciaretencionsgr`) y, si hay
retenciones, su comprobante contable (tipo 46, con el número del recaudo).
Reemplaza `teso-recaudotransferenciasgr.php`,
`teso-buscarecaudotransferenciasgr.php` y
`teso-editarecaudotransferenciasgr.php`, que se eliminaron.

Ver también [comprobantes](../contabilidad/comprobantes.md) y
[migrar una pantalla](../migrar-una-pantalla.md).

## Qué hace

| Pantalla | URL | Permiso |
|---|---|---|
| Crear | `tesoreria/recaudos/transferencia-sgr/crear` | `w` |
| Buscar | `tesoreria/recaudos/transferencia-sgr/buscar` | `r` |
| Ver | `tesoreria/recaudos/transferencia-sgr/ver/{numero}` | `r` (anular: `d`) |

El permiso es el de la opción de menú `tesoreria/recaudos/transferencia-sgr/crear`
(llave `opciones.legacy.110`, antes `teso-recaudotransferenciasgr`; mientras
una base no haya sincronizado el menú, el controlador usa la clave vieja). El
menú abre Crear, como antes.

- **Crear**, en tres pasos: de dónde llegó el dinero (contribuyente, cuenta
  bancaria, fecha, concepto, destino y centro de costo), los ingresos (una
  fuente de recurso de `tesomediodepago` y su valor) y las retenciones de
  ingresos propios. A la derecha, los totales, lo que falta para guardar y los
  avisos; abajo, el comprobante que quedaría, calculado por el servidor con las
  mismas reglas con que guarda (`previsualizar`).
  - Una retención que no se puede contabilizar sale como "(sin parametrizar)",
    dice por qué y enlaza a sus parámetros en otra pestaña; al volver se revisa
    de nuevo.
  - Avisa cuando el recaudo quedará **sin comprobante** (no lleva retenciones) o
    cuando el comprobante será por menos que el recaudo, y lo repite al
    confirmar.
- **La fecha** tiene **Ayer** y **Hoy** a un clic y la fecha en palabras, y dice si el periodo está
  abierto para el usuario.
- **Buscar**: la búsqueda estándar (número exacto, texto, valor, fechas y
  estados) más el destino y la cuenta bancaria; Excel con todas las páginas.
- **Ver**: de solo consulta, con la ficha del documento, los ingresos, las
  retenciones, la afectación presupuestal si la tiene y su comprobante. PDF.
  "Anular" aparece si está activo, el usuario tiene el permiso `d` y la fecha
  está en un periodo que tenga abierto.

El recaudo no afecta el presupuesto: `pptoingtranpptosgr` solo la escribe
Contabilidad › Reflejar.

## Reglas

| Regla | Origen |
|---|---|
| Fecha, concepto, cuenta bancaria, centro de costo, contribuyente y destino son obligatorios; el concepto hasta 200 caracteres y se guarda en mayúsculas (`strtoupper`, que no cambia las letras con tilde) | `guardar` |
| Municipal: debe llevar retenciones y el total del recaudo debe ser igual al de retenciones, comparados sin decimales (`parseInt`) | `validar` |
| La fecha no puede ser anterior a la del último recaudo activo, sea del año que sea; el aviso dice cuál es | `guardar` |
| Número: el mayor `id_recaudo` más uno (de cualquier movimiento), tomado con bloqueo al guardar | `guardar` |
| `vigencia` = la del usuario (`vigencia_usuarios`); si no tiene, el año de la fecha | `guardar` |
| `banco` = el tercero titular de la cuenta; `ncuentaban` = el número; `valortotal` = la suma de las fuentes; `detalleretencion` vacío | `guardar` |
| Las líneas se guardan con estado 0 (la pantalla mandaba `'S'` a una columna numérica) | `guardar` |
| Retenciones ofrecidas: las activas con una fila de `tesoretenciones_det` para el destino, propias o de terceros | corregido |
| Los conceptos de una retención son los de sus filas de `tesoretenciones_det` del destino del recaudo; si son varias, el descuento se reparte según sus porcentajes | corregido |
| Cuenta de un concepto (RE o SR, módulo 4): la **vigente** en la fecha del recaudo, en su centro de costo | corregido |
| Comprobante 46, por cada retención, con el detalle "Descuento . código - nombre", el contribuyente y el centro de costo: débito a la cuenta contable del banco, crédito a la cuenta RE (`conceptocausa`), débito a la cuenta SR (`conceptosgr`), crédito a la cuenta de la **última** fuente de recurso agregada | `guardar` (`RecaudoSgrAsiento`) |
| Sin retenciones no hay comprobante | `guardar` |
| Anular (solo activos): comprobante anulado y estado N en el recaudo y en sus retenciones | `buscar` |
| Ver: la afectación presupuestal (`pptoingtranpptosgr`) es la de la vigencia del recaudo, con el nombre de `pptocuentas` de esa vigencia | corregido |

## Dónde vive el código

- Dominio: `modules/Tesoreria/RecaudoTransferenciaSgr/` (`NuevoRecaudoSgr`,
  `RecaudoSgrCatalog`, `RecaudoSgrAsiento`, `RecaudoSgrRecorder`,
  `RecaudoSgrRepository`, `RecaudoSgrSearch`, `RecaudoSgrDetail`,
  `RecaudoSgrPdf`, `RecaudoSgrSpreadsheet`).
- Controlador: `app/Http/Controllers/Tesoreria/Recaudos/RecaudoTransferenciaSgrController.php`.
- Rutas: `routes/tesoreria.php`.
- Vistas: `Vistas/Tesoreria/Recaudos/RecaudoTransferenciaSgr/`; la ventana de
  cuentas bancarias, `Vistas/Tesoreria/_documento/modal_cuentas.php`, es la misma
  de Recaudo por clasificar.
- Vue: `assets/js/Tesoreria/Recaudos/recaudo_transferencia_sgr.js`.
- Pruebas: `tests/Unit/Modules/Tesoreria/RecaudoTransferenciaSgr/`.

## Endpoints

Todos bajo `tesoreria/recaudos/transferencia-sgr/`, por POST:

| Ruta | Entrada | Salida |
|---|---|---|
| `datos-iniciales` | — | centros de costo, cuentas bancarias, fuentes de recurso, vigencia |
| `retenciones` | `destino`, `centro_costo`, `fecha` | retenciones del destino; en `issue`, por qué no se puede contabilizar |
| `terceros` | `keyword`, `person` | terceros |
| `previsualizar` | lo mismo que `guardar`, aunque falten datos | letras, periodo abierto, error de la fecha, comprobante y su error; no guarda |
| `guardar` | `fecha`, `concepto`, `destino`, `cuenta` (la contable del banco), `centro_costo`, `tercero`, `ingresos` (JSON de `fuente`, `valor`), `retenciones` (JSON de `retencion`, `valor`) | `consecutivo` |
| `busqueda` | `numero`, `texto`, `valor`, `destino`, `cuenta`, `estado`, `fecha_inicial`, `fecha_final`, `pagina`, `por_pagina` | filas, total, estados, páginas |
| `excel` | los mismos filtros | el Excel |
| `anular` | `recaudo` | mensaje |
| `datos` | `recaudo` | el recaudo, el valor en letras y sus vecinos |
| `pdf` | `recaudo` | el PDF |

## Enlaces viejos

La opción del menú (`opciones.legacy.110`) apunta a `crear`; nada más abría las
tres páginas. `teso-pdfrecaudostrans.php` se queda porque lo usan otras
pantallas de transferencias; el PDF de esta pantalla ahora es `pdf`.
`cont-recaudotransferenciasgr-reflejar.php` (Contabilidad › Reflejar) no se
tocó. No hace falta migración: las tablas no cambian.

## Equivalencia y rarezas conservadas

Los comprobantes 46 que hay en `cubarral_alcal` (21 recaudos de 2020) los hizo
una versión anterior de la página, que además asentaba el recaudo (banco contra
la cuenta de la fuente) y dos líneas por retención; no sirven para comparar. La
equivalencia se verificó contra el código de la pantalla legacy que se eliminó:
mismas tablas, columnas y valores en la cabecera, las líneas y las retenciones,
y las mismas cuatro líneas por retención. Rarezas conservadas, cada una con su
prueba (`NuevoRecaudoSgrTest`, `RecaudoSgrCatalogTest`, `RecaudoSgrRecorderTest`,
`RecaudoSgrRepositoryTest`):

- Los totales de un recaudo municipal se comparan sin decimales.
- Se acredita la cuenta de la última fuente agregada, aunque haya varias.
- El detalle del comprobante es "Descuento . código - nombre".
- La fecha no puede ser anterior a la del último recaudo activo.
- Las líneas guardan estado 0; la vigencia es la del usuario.
- Sin retenciones no hay comprobante, y con ellas va por lo retenido: la entrada
  al banco no se contabiliza completa. Las versiones de 2020 y Reflejar sí la
  asientan (banco contra la cuenta de la fuente). Hoy la pantalla lo avisa.

## Diferencias con la pantalla legacy

Errores corregidos a propósito, cada uno con su prueba:

- El número se toma al guardar, con bloqueo (antes, al abrir la página).
- La cuenta de un concepto es la vigente en la fecha y el centro de costo (antes
  la más antigua de cualquier centro de costo), y los conceptos son los del
  destino del recaudo (antes los de la primera fila de la retención).
- Contribuyente, destino y al menos una fuente son obligatorios; los valores
  deben ser mayores a cero.
- El servidor lee la cuenta bancaria, la cuenta de la fuente y las cuentas de
  las retenciones, y no guarda nada si falta alguna (antes el comprobante
  quedaba con líneas sin cuenta). **Una retención necesita
  concepto de causación y concepto SGR para el destino. El SGR solo se puede
  poner si la entidad es de tipo Regalías (Parametrización › MIPG › Entidad), así
  que en las demás no se puede guardar un recaudo municipal.**
- Se ofrecen todas las retenciones activas del destino. Antes, solo las que se
  pagan a terceros, que ya no guardan concepto de causación ni SGR
  ([retenciones de pago](retenciones-pago.md)): ninguna se podía contabilizar.
  Los recaudos municipales de 2020 usaron las propias.
- Una retención de otro destino se rechaza; la lista no repite las que tienen
  varias filas de detalle.
- El contribuyente tiene que existir en terceros.
- Anular revisa el periodo bloqueado, aunque el recaudo no tenga comprobante
  (antes solo crear lo revisaba).
- Solo se anulan recaudos activos; anular y crear quedan en la auditoría con su
  detalle.
- Las flechas de Ver van al recaudo anterior y al siguiente que existan.
- Anular pide el permiso `d` (antes, el de escritura).
- Buscar es la estándar: el número es exacto (antes, `LIKE`) y al abrir muestra
  el año en curso (antes, todos).
- Ver muestra la afectación presupuestal de la vigencia del recaudo (antes, la
  del usuario, que casi nunca coincide), el código y el nombre de las
  retenciones aunque estén inactivas, y el comprobante.
- El PDF es nuevo y sale del recaudo guardado, con los firmantes de "Firmas pdf" (Administración > Recursos),
  documento "Recaudo por transferencia SGR"; si no hay, "Recibido y sello" en blanco.

Lo que no se migró:

- La reversión (movimiento 301). Su buscador, `ventana-recaudosgrreversar.php`,
  se eliminó el 2026-12-15 (`85d307c3d2`, páginas que solo usaban
  `conectar_bd()`), y desde entonces la opción no funcionaba. Marcaba el
  recaudo como R, guardaba una cabecera 301 con el mismo número y reversaba el
  comprobante 46. No hay recaudos 301 en ninguna base; se decidió no migrarla.
- "Editar" nunca guardaba cambios: ahora es Ver, de solo lectura.
