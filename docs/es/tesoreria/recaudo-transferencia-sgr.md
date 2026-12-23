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
| Ver | `tesoreria/recaudos/transferencia-sgr/ver/{numero}` | `r` (anular: `w`) |

El permiso es el de la opción de menú `tesoreria/recaudos/transferencia-sgr/crear`
(llave `opciones.legacy.110`, antes `teso-recaudotransferenciasgr`; mientras
una base no haya sincronizado el menú, el controlador usa la clave vieja). El
menú abre Crear, como antes.

- **Crear**: cabecera recogible con fecha, vigencia (la del usuario), destino
  (Nacional, Departamental o Municipal), centro de costo, cuenta bancaria
  ("Recaudado en", doble clic para elegir), contribuyente (se escribe el
  documento o se elige con doble clic) y concepto. Dos pestañas: "Recaudo
  transferencia" (fuente de recurso de `tesomediodepago` y valor; total y "Son"
  en letras) y "Retención ingresos propios" (las retenciones del destino; total
  de descuentos y, en municipal, la diferencia con el recaudo). Avisa si se
  sale con cambios sin guardar. Al guardar abre Ver.
- **Buscar**: número, concepto y fechas (al abrir, del 1 de enero a hoy);
  lista de la más nueva a la más vieja, de 25 en 25 (o todas). Doble clic abre
  Ver.
- **Ver**: la cabecera con flechas a la anterior y la siguiente, el estado y
  tres pestañas: ingresos, retenciones y afectación presupuestal. PDF. "Anular", en
  la barra de herramientas, aparece si el recaudo está activo, el usuario tiene
  permiso de escritura y la fecha no está bloqueada (antes se anulaba desde la
  tabla de Buscar).

## Reglas

| Regla | Origen |
|---|---|
| Fecha, concepto, cuenta bancaria, centro de costo, contribuyente y destino son obligatorios; el concepto hasta 200 caracteres y se guarda en mayúsculas (`strtoupper`, que no cambia las letras con tilde) | `guardar` |
| Municipal: debe llevar retenciones y el total del recaudo debe ser igual al de retenciones, comparados sin decimales (`parseInt`) | `validar` |
| La fecha no puede ser anterior a la del último recaudo activo | `guardar` |
| Número: el mayor `id_recaudo` más uno (de cualquier movimiento), tomado con bloqueo al guardar | `guardar` |
| `vigencia` = la del usuario (`vigencia_usuarios`); si no tiene, el año de la fecha | `guardar` |
| `banco` = el tercero titular de la cuenta; `ncuentaban` = el número; `valortotal` = la suma de las fuentes; `detalleretencion` vacío | `guardar` |
| Las líneas se guardan con estado 0 (la pantalla mandaba `'S'` a una columna numérica) | `guardar` |
| Retenciones ofrecidas: activas, que se pagan a terceros (`terceros = 1`) y con una fila de `tesoretenciones_det` para el destino | `buscaretenciones` |
| Los conceptos de una retención son los de sus filas de `tesoretenciones_det` del destino del recaudo; si son varias, el descuento se reparte según sus porcentajes | corregido |
| Cuenta de un concepto (RE o SR, módulo 4): la **vigente** en la fecha del recaudo, en su centro de costo | corregido |
| Comprobante 46, por cada retención, con el detalle "Descuento . código - nombre", el contribuyente y el centro de costo: débito a la cuenta contable del banco, crédito a la cuenta RE (`conceptocausa`), débito a la cuenta SR (`conceptosgr`), crédito a la cuenta de la **última** fuente de recurso agregada | `guardar` (`RecaudoSgrAsiento`) |
| Sin retenciones no hay comprobante | `guardar` |
| Anular (solo activos): comprobante anulado y estado N en el recaudo y en sus retenciones | `buscar` |
| Ver: las retenciones inactivas salen sin nombre; la afectación presupuestal (`pptoingtranpptosgr`) es la de la vigencia del usuario, con el nombre de `pptocuentas` de esa vigencia | `editar` |
| Buscar por número usa `LIKE` (12 encuentra 2, 12, 120…) | `buscar` |

## Dónde vive el código

- Dominio: `modules/Tesoreria/RecaudoTransferenciaSgr/` (`NuevoRecaudoSgr`,
  `RecaudoSgrCatalog`, `RecaudoSgrAsiento`, `RecaudoSgrRecorder`,
  `RecaudoSgrRepository`, `RecaudoSgrSearch`, `RecaudoSgrDetail`,
  `RecaudoSgrPdf`).
- Controlador: `app/Http/Controllers/Tesoreria/Recaudos/RecaudoTransferenciaSgrController.php`.
- Rutas: `routes/tesoreria.php`.
- Vistas: `Vistas/Tesoreria/Recaudos/RecaudoTransferenciaSgr/`.
- Vue: `assets/js/Tesoreria/Recaudos/recaudo_transferencia_sgr.js`.
- Pruebas: `tests/Unit/Modules/Tesoreria/RecaudoTransferenciaSgr/`.

## Endpoints

Todos bajo `tesoreria/recaudos/transferencia-sgr/`, por POST:

| Ruta | Entrada | Salida |
|---|---|---|
| `datos-iniciales` | — | fecha, consecutivo, vigencia, centros de costo |
| `retenciones` | `destino` | retenciones del destino |
| `cuentas-bancarias` | `buscar` | cuentas bancarias activas |
| `fuentes` | `buscar` | fuentes de recurso activas |
| `terceros` | `buscar` | terceros |
| `tercero` | `documento` | nombre del tercero |
| `letras` | `total` | el valor en letras |
| `guardar` | `fecha`, `concepto`, `destino`, `cuenta_bancaria`, `centro_costo`, `tercero`, `ingresos` (JSON de `fuente`, `valor`), `retenciones` (JSON de `retencion`, `valor`) | `consecutivo` |
| `busqueda` | `numero`, `concepto`, `fecha_inicial`, `fecha_final`, `pagina`, `por_pagina` | filas, total, páginas |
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
- Ver muestra la afectación presupuestal de la vigencia del usuario y las
  retenciones inactivas sin nombre.
- Buscar por número usa `LIKE`.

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
  quedaba con líneas sin cuenta). **En `cubarral_alcal` las retenciones tienen
  `conceptosgr = -1`: hasta que se parametrice el concepto SR no se puede
  guardar un recaudo con retenciones.**
- Una retención de otro destino o que no se paga a terceros se rechaza; la lista
  no repite retenciones con varias filas de detalle.
- Anular revisa el periodo bloqueado, aunque el recaudo no tenga comprobante
  (antes solo crear lo revisaba).
- Solo se anulan recaudos activos; anular y crear quedan en la auditoría con su
  detalle.
- Las flechas de Ver van al recaudo anterior y al siguiente que existan.
- Buscar se pagina y filtra por fechas; al abrir muestra el año en curso
  (antes listaba todos los recaudos).
- El PDF es nuevo y sale del recaudo guardado.

Lo que no se migró:

- La reversión (movimiento 301). Su buscador, `ventana-recaudosgrreversar.php`,
  se eliminó el 2026-12-15 (`85d307c3d2`, páginas que solo usaban
  `conectar_bd()`), y desde entonces la opción no funcionaba. Marcaba el
  recaudo como R, guardaba una cabecera 301 con el mismo número y reversaba el
  comprobante 46. No hay recaudos 301 en ninguna base; se decidió no migrarla.
- "Editar" nunca guardaba cambios: ahora es Ver, de solo lectura.
