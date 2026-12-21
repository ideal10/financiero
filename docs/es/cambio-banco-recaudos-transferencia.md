# Cambio de banco de recaudos por transferencia

Esta guía describe la pantalla **Tesorería › Cambio de Banco › Modificar Banco
Recaudo Transferencia**: qué hace, dónde vive su código, qué reglas aplica y qué
cambió respecto a las páginas legacy que reemplaza
(`teso-modificarBancoRecaudoBuscar.php` y `teso-modificarBancoRecaudoEditar.php`,
con su AJAX en `tesoreria/modificarbanco_transferencia/`). Sigue el mismo patrón
que el [cambio de banco de recibos de caja](cambio-banco-recibos-caja.md) y
reutiliza sus piezas.

## Qué hace

Un recaudo por transferencia (`tesorecaudotransferencia`, movimiento `101`) con
situación de fondos entra a una cuenta bancaria de la entidad: guarda su número
en el banco (`ncuentaban`) y el NIT del banco (`banco`), y su comprobante contable
(`comprobante_det`, tipo de comprobante `14`) debita la cuenta contable de ese
banco (`1110…`). Si el dinero entró a otra cuenta, esta pantalla:

1. cambia el número de cuenta y el banco del recaudo;
2. pasa a la cuenta contable nueva las líneas del comprobante que están en la
   cuenta bancaria anterior;
3. deja el cambio registrado en `tesorecaudotransferencia_banco`: el número de
   cuenta anterior y el nuevo, quién lo hizo, cuándo y por qué;
4. escribe la entrada de **auditoría**.

Tiene dos pantallas:

- **Buscar** (`/tesoreria/cambio-banco/recaudos-transferencia/buscar`), con dos
  pestañas:
  - *Recaudos general*: todos los recaudos con su medio de pago (CSF o SSF) y su
    estado, filtrando por número o concepto y por tercero (nombre o documento);
  - *Recaudos modificados*: el historial de cambios, filtrando además por
    liquidación.

  Doble clic en una fila abre el recaudo.

  **Exportar Excel** baja la pestaña que está en pantalla con todas las filas de
  la búsqueda (no solo la página), en el Excel de listados del sistema
  (`App\Spreadsheet\ListingSpreadsheet`, armado por `CambioBancoSpreadsheet`):
  - Recaudos: recaudo, liquidación, medio de pago, cédula/NIT, tercero, fecha,
    valor, concepto y estado; los anulados y reversados salen en gris y fuera
    del total;
  - Cambios: recaudo, tercero, fecha del recaudo, fecha y hora del cambio,
    usuario, cuentas anterior y nueva, y causa.

  El archivo es `cambio_banco_recaudos_transferencia.xlsx` (`_cambios` para el
  historial).
- **Ver** (`/tesoreria/cambio-banco/recaudos-transferencia/ver/{recaudo}`): los
  datos del recaudo, la cuenta bancaria, la causa del cambio, los cambios
  anteriores y el detalle de ingresos (`tesorecaudotransferencia_det` con los
  nombres de `tesoingresos`). Las flechas pasan al recaudo anterior o siguiente.

## Reglas

| Regla | Dónde |
|---|---|
| Solo se cambia un recaudo **activo** (`estado = 'S'`). | `BancoRecaudoTransferenciaDetails::changeBlocker()` |
| Solo se cambia un recaudo **con situación de fondos** (CSF, `mediopago = '1'`, o vacío en los anteriores a 2019). Los SSF (`mediopago` `2` en adelante, de `tesomediodepago`: FONPET, ADRES, Ministerio de Educación, EMSA…) no entran a un banco: su comprobante va a una cuenta `19…` o `13…`. | `BancoRecaudoTransferenciaDetails::changeBlocker()` |
| El comprobante debe tener líneas en **una sola** cuenta bancaria (`1110…`). Si no tiene ninguna, el recaudo no entró a un banco (pasa con recaudos CSF de giros como los de ADRES); si tiene varias, no se sabe cuál cambiar. | `BancoRecaudoTransferenciaDetails::changeBlocker()` |
| La cuenta debe ser una cuenta bancaria **activa** (`tesobancosctas.estado = 'S'`), de cualquier tipo. | `CambioBancoRecaudoTransferenciaRequest::fromInput()` |
| La **causa** del cambio es obligatoria. | `CambioBancoRecaudoTransferenciaRequest::fromInput()` |
| El **periodo** del recaudo debe estar abierto para el usuario. | `Modules\Contabilidad\PeriodoCerrado` |
| Si el número de cuenta y la cuenta del comprobante ya son los de la cuenta elegida, no se guarda nada. | `CambioBancoRecaudoTransferenciaRequest::changes()` |
| Un recaudo se puede cambiar **varias veces**, como en la página legacy. | — |
| Si otra persona cambió el banco o el comprobante mientras tanto, no se guarda y se pide recargar. | `CambioBancoRecaudoTransferenciaRepository::record()` |
| Las escrituras (recaudo, comprobante, registro y auditoría) se hacen **todas o ninguna**. | `CambioBancoRecaudoTransferenciaRepository::record()` (transacción) |

La cuenta actual se toma de `tesobancosctas` por el número del recaudo. Hay
recaudos CSF cuyo número no está registrado (en cubarral, 262 activos, 207 de
ellos anteriores a 2022): para ellos la pantalla muestra la cuenta contable del
comprobante como "no registrada" y el cambio igual se puede hacer.

Los permisos son los de la opción del menú **Cambio de Banco**
(`teso-modificabancos`): `r` para buscar y ver, `u` para guardar. El botón
Guardar solo aparece cuando el usuario tiene `u` y el recaudo se puede cambiar.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Tesoreria/CambioBanco/`: `CambioBancoRecaudoTransferenciaRepository`, `CambioBancoRecaudoTransferenciaRecorder`, `CambioBancoRecaudoTransferenciaRequest`, `BancoRecaudoTransferenciaDetails`, `RecaudoTransferenciaSummary`, `CambioBancoRecaudoTransferenciaRecord`, `CambioBancoRecaudoTransferenciaAudit` |
| Compartido | `CambioBancoQueries` (filtros, conteo, página y nombre del tercero, también de recibos), `CambioBancoSearch`, `CuentaBancariaDirectory` (`active()`, `findByNumber()`), `CuentaBancaria`, `InvalidCambioBanco`, `App\Pagination`, `Modules\Contabilidad\PeriodoCerrado`, `App\Audit` |
| Controlador | `app/Http/Controllers/Tesoreria/Recaudos/CambioBancoRecaudoTransferenciaController.php` |
| Rutas | `routes/tesoreria.php`: `tesoreria/cambio-banco/recaudos-transferencia/buscar` y `.../ver` |
| Vistas | `Vistas/Tesoreria/Recaudos/CambioBancoRecaudoTransferencia/buscar.php` y `ver.php` |
| Vue | `assets/js/Tesoreria/Recaudos/cambio_banco_recaudo_transferencia.js` |
| Tests | `tests/Unit/Modules/Tesoreria/CambioBanco/CambioBancoRecaudoTransferenciaRepositoryTest.php`, `TransferCollectionBankChangeRequestTest.php` y `BankChangeSpreadsheetTest.php` (el Excel de la búsqueda) |

## Auditoría

Cada cambio deja una fila en `auditoria` (Administración › Reportes ›
Auditoría), en la misma transacción del cambio:

| Campo | Valor |
|---|---|
| Módulo y opción | Los de la opción **Cambio de Banco** (`teso-modificabancos`) |
| Acción | `editar` |
| Función | "Cambio banco recaudo transferencia" |
| Consecutivo | El número del recaudo |
| Detalle | Cabecera con recaudo, fecha, liquidación, tercero y causa; tabla **Dato / Anterior / Nuevo** con banco, cuenta contable y número de cuenta |

## Endpoints

Todos son `POST` a `/Tesoreria/Recaudos/CambioBancoRecaudoTransferencia/<método>`
y responden JSON.

| Método | Recibe | Responde |
|---|---|---|
| `getBuscar` | `tipo` (`recaudos` o `cambios`), `buscar`, `tercero`, `pagina`, `por_pagina` | `data` y la paginación |
| `excel` | `data`: JSON con `tipo` (`recaudos` o `cambios`), `buscar` y `tercero` | El `.xlsx` de la pestaña (no JSON) |
| `getDatos` | `recaudo` | `recaudo`, `vecinos`, `cuentas`, `puede_guardar` |
| `guardar` | `recaudo`, `cuenta`, `causa` | `status` y `msg` |

## Enlaces viejos

`teso-modificarBancoRecaudoBuscar.php` y `teso-modificarBancoRecaudoEditar.php`
quedan como redirecciones (marcadas `RETIRED`): `...Editar.php?id=N` lleva a
`/tesoreria/cambio-banco/recaudos-transferencia/ver/N`. Los archivos de
`tesoreria/modificarbanco_transferencia/` también quedan marcados `RETIRED`. Los
PHP responden `410` sin ejecutar nada, porque armaban su SQL con lo que llegaba
en la petición. El menú **Cambio de Banco** (`/tesoreria/cambio-banco/menu`)
enlaza directo a la ruta nueva.

## Qué cambió respecto a la página legacy

La funcionalidad es la misma. Estos cambios son correcciones:

- **Seguridad:** el SQL usa sentencias preparadas. Antes la búsqueda, el recaudo,
  la cuenta y la causa se interpolaban en las consultas.
- **Transacción y auditoría:** antes, si fallaba el `INSERT` del historial, el
  recaudo y el comprobante quedaban cambiados sin rastro, y nada iba a la
  auditoría.
- **Comprobante:** antes se cambiaban todas las líneas con cuenta `1110…` o
  `1105…` del comprobante. Ahora solo las que están en la cuenta bancaria
  anterior.
- **Reversiones:** el `UPDATE` no filtraba `tipo_mov`, así que también cambiaba
  la fila de reversión (`301`) de un recaudo reversado, y el listado mostraba esos
  recaudos dos veces. Ahora se lista y se cambia solo el movimiento `101`.
- **Recaudos anulados o reversados:** antes se podían cambiar. Ahora solo se
  cambian los activos.
- **Recaudos sin situación de fondos (SSF):** antes se podían "cambiar": el
  recaudo quedaba con una cuenta bancaria aunque su comprobante no tenía línea de
  banco que mover. Ahora se bloquean y la pantalla explica por qué.
- **Periodo cerrado:** la página legacy no lo revisaba.
- **Comprobante:** las líneas se mueven con
  `Modules\Contabilidad\Comprobante\ComprobanteStore::reassignLines()`, que exige un
  comprobante activo ("El comprobante no existe" si no lo hay o está anulado)
  y revisa el periodo cerrado con la fecha guardada del comprobante.
- **Misma cuenta:** antes se guardaba un "cambio" sin cambio.
- **Historial:** se perdían los cambios de usuarios que ya no existen en
  `usuarios` (`INNER JOIN`). Ahora se muestran con su documento.
- **Búsqueda:** buscaba solo por el comienzo del número, de 200 en 200. Ahora
  busca por número o concepto y por tercero, con el tamaño de página que se elija,
  y recuerda los filtros al volver desde el ver.
- **Navegación:** las flechas pasan al recaudo anterior o siguiente que existe, no
  al número ±1.
- **Aviso de cambios sin guardar:** una etiqueta arriba del ver dice "En edición" y se
  vuelve ámbar ("cambios sin guardar") cuando se cambia la cuenta bancaria o se escribe la
  causa. Mientras tanto, el navegador pide confirmar antes de salir de la página, y
  las flechas o el número para pasar a otro recaudo piden confirmar si se perderían los
  cambios. El legacy no avisaba.
