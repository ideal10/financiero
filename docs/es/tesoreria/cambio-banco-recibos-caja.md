# Cambio de banco de recibos de caja

Esta guía describe la pantalla **Tesorería › Cambio de Banco › Modificar Banco
Recibo Caja**: qué hace, dónde vive su código, qué reglas aplica y qué cambió
respecto a las páginas legacy que reemplaza (`teso-modificarBancoReciboCajaBuscar.php`
y `teso-modificarBancoReciboCajaEditar.php`, con su AJAX en
`tesoreria/modificarbanco_recibocaja/`). Sigue el mismo patrón que el
[cambio de banco de egresos](cambio-banco-egresos.md) y reutiliza sus piezas.

## Qué hace

Un recibo de caja (`tesoreciboscaja`) recaudado por banco queda consignado en una
cuenta bancaria de la entidad (`cuentabanco`); uno recaudado por caja queda en la
cuenta de caja (`cuentacaja`). Si se consignó en otra cuenta, o el dinero de caja
se llevó al banco, esta pantalla:

1. cambia la cuenta del recibo. Un recibo de caja pasa a `recaudado = 'banco'`,
   con la cuenta nueva en `cuentabanco` y `cuentacaja` vacía, como se guardan los
   recibos recaudados por banco;
2. pasa a la cuenta nueva las líneas de su comprobante contable
   (`comprobante_det`, tipo de comprobante `5`) que están en la cuenta del banco
   anterior o, si era de caja, en la cuenta de caja;
3. deja el cambio registrado en `tesoreciboscaja_banco`: el número de cuenta
   anterior (o la cuenta de caja) y el nuevo, si estaba en banco o en caja
   (`recaudo_ant`), quién lo hizo, cuándo y por qué;
4. escribe la entrada de **auditoría**.

Tiene dos pantallas:

- **Buscar** (`/tesoreria/cambio-banco/recibos-caja/buscar`), con dos pestañas:
  - *Recibos general*: todos los recibos con su estado, filtrando por número o
    concepto y por tercero (nombre o documento);
  - *Recibos modificados*: el historial de cambios, filtrando además por
    liquidación.

  Doble clic en una fila abre el recibo.

  **Exportar Excel** baja la pestaña que está en pantalla con todas las filas de
  la búsqueda (no solo la página), en el Excel de listados del sistema
  (`App\Spreadsheet\ListingSpreadsheet`, armado por `CambioBancoSpreadsheet`):
  - Recibos: recibo, liquidación, tipo, cédula/NIT, tercero, fecha, valor,
    concepto y estado; los anulados y reversados salen en gris y fuera del
    total;
  - Cambios: recibo, tercero, fecha del recibo, fecha y hora del cambio,
    usuario, cuentas anterior y nueva, y causa.

  El archivo es `cambio_banco_recibos_caja.xlsx` (`_cambios` para el historial).
- **Ver** (`/tesoreria/cambio-banco/recibos-caja/ver/{recibo}`): los datos del
  recibo, la cuenta bancaria, la causa del cambio, los cambios anteriores y el
  detalle de ingresos. Las flechas pasan al recibo anterior o siguiente.

El tercero y el detalle dependen del tipo de recibo, como en la página legacy:

| Tipo | Liquidación (tercero) | Detalle |
|---|---|---|
| `1` Predial | `tesoliquidapredial` | `tesoreciboscaja_det` con los nombres de `tesoingresos_predial` |
| `2` Industria y Comercio | `tesoindustria` | El ingreso `02` por el valor de una cuota (`valortotal / ncuotas`) |
| `3` Otros Recaudos | `tesorecaudos` | `tesorecaudos_det` con los nombres de `tesoingresos` |

## Reglas

| Regla | Dónde |
|---|---|
| Solo se cambia un recibo **activo** (`estado = 'S'`). | `BancoReciboDetails::changeBlocker()` |
| Un recibo **recaudado por banco** necesita su cuenta bancaria, y uno **recaudado por caja**, su cuenta de caja: sin ella no se sabe qué líneas del comprobante mover. | `BancoReciboDetails::changeBlocker()` |
| La cuenta debe ser una cuenta bancaria **activa** (`tesobancosctas.estado = 'S'`), de cualquier tipo. | `CambioBancoReciboRequest::fromInput()` |
| La **causa** del cambio es obligatoria. | `CambioBancoReciboRequest::fromInput()` |
| El **periodo** del recibo debe estar abierto para el usuario. | `Modules\Contabilidad\PeriodoCerrado` |
| Si la cuenta es la misma, no se guarda nada. Un recibo de caja siempre cambia, porque pasa a banco. | `CambioBancoReciboRequest::changes()` |
| Un recibo se puede cambiar **varias veces**, como en la página legacy. | — |
| Si otra persona cambió el banco mientras tanto, no se guarda y se pide recargar. | `CambioBancoReciboRepository::record()` |
| Las escrituras (recibo, comprobante, registro y auditoría) se hacen **todas o ninguna**. | `CambioBancoReciboRepository::record()` (transacción) |

Los permisos son los de la opción del menú **Cambio de Banco**
(`teso-modificabancos`): `r` para buscar y ver, `u` para guardar. El botón
Guardar solo aparece cuando el usuario tiene `u` y el recibo se puede cambiar.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Tesoreria/CambioBanco/`: `CambioBancoReciboRepository`, `CambioBancoReciboRecorder`, `CambioBancoReciboRequest`, `BancoReciboDetails`, `ReciboSummary`, `CambioBancoReciboRecord`, `TipoRecibo`, `CambioBancoReciboAudit` |
| Compartido | `CambioBancoQueries` (búsqueda, también de recaudos por transferencia), `CambioBancoSearch` (filtros), `CuentaBancariaDirectory` (cuentas bancarias), `CuentaBancaria`, `InvalidCambioBanco`, `App\Pagination`, `Modules\Contabilidad\PeriodoCerrado`, `App\Audit` |
| Controlador | `app/Http/Controllers/Tesoreria/Recaudos/CambioBancoReciboController.php` |
| Rutas | `routes/tesoreria.php`: `tesoreria/cambio-banco/recibos-caja/buscar` y `.../ver` |
| Vistas | `Vistas/Tesoreria/Recaudos/CambioBancoRecibo/buscar.php` y `ver.php` |
| Vue | `assets/js/Tesoreria/Recaudos/cambio_banco_recibo.js` |
| Tests | `tests/Unit/Modules/Tesoreria/CambioBanco/CambioBancoReciboRepositoryTest.php`, `ReceiptBankChangeRequestTest.php` y `BankChangeSpreadsheetTest.php` (el Excel de la búsqueda) |

## Auditoría

Cada cambio deja una fila en `auditoria` (Administración › Reportes ›
Auditoría), en la misma transacción del cambio:

| Campo | Valor |
|---|---|
| Módulo y opción | Los de la opción **Cambio de Banco** (`teso-modificabancos`) |
| Acción | `editar` |
| Función | "Cambio banco recibo de caja" |
| Consecutivo | El número del recibo |
| Detalle | Cabecera con recibo, fecha, liquidación, tipo, tercero y causa; tabla **Dato / Anterior / Nuevo** con recaudado (caja o banco), banco, cuenta contable y número de cuenta |

## Endpoints

Todos son `POST` a `/Tesoreria/Recaudos/CambioBancoRecibo/<método>` y responden
JSON.

| Método | Recibe | Responde |
|---|---|---|
| `getBuscar` | `tipo` (`recibos` o `cambios`), `buscar`, `tercero`, `pagina`, `por_pagina` | `data` y la paginación |
| `excel` | `data`: JSON con `tipo` (`recibos` o `cambios`), `buscar` y `tercero` | El `.xlsx` de la pestaña (no JSON) |
| `getDatos` | `recibo` | `recibo`, `vecinos`, `cuentas`, `puede_guardar` |
| `guardar` | `recibo`, `cuenta`, `causa` | `status` y `msg` |

## Enlaces viejos

`teso-modificarBancoReciboCajaBuscar.php` y `teso-modificarBancoReciboCajaEditar.php`
quedan como redirecciones (marcadas `RETIRED`): `...Editar.php?id=N` lleva a
`/tesoreria/cambio-banco/recibos-caja/ver/N`. Los archivos de
`tesoreria/modificarbanco_recibocaja/` también quedan marcados `RETIRED`. Los PHP
responden `410` sin ejecutar nada, porque armaban su SQL con lo que llegaba en la
petición. El menú **Cambio de Banco** (`/tesoreria/cambio-banco/menu`) enlaza directo a la ruta nueva.

## Qué cambió respecto a la página legacy

La funcionalidad es la misma. Estos cambios son correcciones:

- **Seguridad:** el SQL usa sentencias preparadas. Antes la búsqueda, el recibo,
  la cuenta y la causa se interpolaban en las consultas.
- **Transacción y auditoría:** antes, si fallaba el `INSERT` del historial, el
  recibo y el comprobante quedaban cambiados sin rastro, y nada iba a la
  auditoría.
- **Comprobante:** antes se cambiaban todas las líneas con cuenta `1110…` o
  `1105…` del comprobante, incluida la caja. Ahora solo las que están en la
  cuenta bancaria del recibo.
- **Recibos anulados o reversados:** antes se podían cambiar. Ahora solo se
  cambian los activos.
- **Recibos recaudados por caja:** antes, al cambiarlos, la línea de caja del
  comprobante pasaba al banco pero el recibo seguía diciendo `caja` con su
  `cuentacaja`. Ahora el recibo también pasa a banco, y la pantalla avisa que
  está registrado por caja. Los recibos de caja sin `cuentacaja` (hay algunos
  antiguos) no se cambian.

  La pantalla advierte que esto solo se usa cuando el dinero se consignó
  directamente en el banco. Si ya se registró una consignación de caja a banco
  ([consignaciones](consignaciones.md), comprobante tipo `8`), el valor queda dos veces en
  el banco y la caja queda descargada sin ese ingreso. El sistema no lo puede
  revisar, porque la consignación no dice qué recibos incluye.
- **Periodo cerrado:** la página legacy no lo revisaba.
- **Comprobante:** las líneas se mueven con
  `Modules\Contabilidad\Comprobante\ComprobanteStore::reassignLines()`, que exige un
  comprobante activo ("El comprobante no existe" si no lo hay o está anulado)
  y revisa el periodo cerrado con la fecha guardada del comprobante.
- **Misma cuenta:** antes se guardaba un "cambio" sin cambio.
- **Historial:** se perdían los cambios de usuarios que ya no existen en
  `usuarios` (`INNER JOIN`). Ahora se muestran con su documento.
- **Búsqueda:** buscaba solo por el comienzo del número, de 200 en 200, y la
  pestaña del historial tenía el mismo problema. Ahora busca por número o
  concepto y por tercero, con el tamaño de página que se elija. Recuerda los
  filtros al volver desde el ver.
- **Navegación:** las flechas pasan al recibo anterior o siguiente que existe, no
  al número ±1.
- **Código muerto que no se trasladó:** el botón "Agenda" y las librerías de
  Excel que la página cargaba sin usar.
- **Aviso de cambios sin guardar:** una etiqueta arriba del ver dice "En edición" y se
  vuelve ámbar ("cambios sin guardar") cuando se cambia la cuenta bancaria o se escribe la
  causa. Mientras tanto, el navegador pide confirmar antes de salir de la página, y
  las flechas o el número para pasar a otro recibo piden confirmar si se perderían los
  cambios. El legacy no avisaba.
