# Cambio de banco de ingresos internos

Esta guía describe la pantalla **Tesorería › Cambio de Banco › Modificar Banco
Ingresos Internos**: qué hace, dónde vive su código, qué reglas aplica y qué
cambió respecto a las páginas legacy que reemplaza
(`teso-modificarBancoIngresosBuscar.php` y `teso-modificarBancoIngresoEditar.php`,
con su AJAX en `tesoreria/modificarbanco_ingresos/`). Sigue el mismo patrón que
el [cambio de banco de recibos de caja](cambio-banco-recibos-caja.md) y reutiliza
sus piezas.

## Qué hace

Un recibo de ingresos internos (`tesosinreciboscaja`, movimiento `101`) recaudado
por banco guarda la cuenta contable del banco en `cuentabanco`, y su comprobante
contable (`comprobante_det`, tipo de comprobante `25`) la debita. Si el dinero
entró a otra cuenta, esta pantalla:

1. cambia la cuenta bancaria del recibo;
2. pasa a la cuenta nueva las líneas del comprobante que están en la cuenta
   anterior;
3. deja el cambio registrado en `tesosinreciboscaja_banco`: el número de cuenta
   anterior y el nuevo, quién lo hizo, cuándo y por qué;
4. escribe la entrada de **auditoría**.

Tiene dos pantallas:

- **Buscar** (`/tesoreria/cambio-banco/ingresos-internos/buscar`), con dos
  pestañas:
  - *Recibos general*: todos los recibos con su forma de recaudo y su estado,
    filtrando por número o concepto y por tercero (nombre o documento);
  - *Recibos modificados*: el historial de cambios, filtrando además por
    liquidación.

  Doble clic en una fila abre el recibo.

  **Exportar Excel** baja la pestaña que está en pantalla con todas las filas de
  la búsqueda (no solo la página), en el Excel de listados del sistema
  (`App\Spreadsheet\ListingSpreadsheet`, armado por `CambioBancoSpreadsheet`):
  - Recibos: recibo, liquidación, recaudado (caja o banco), cédula/NIT, tercero,
    fecha, valor, concepto y estado; los anulados y reversados salen en gris y
    fuera del total;
  - Cambios: recibo, tercero, fecha del recibo, fecha y hora del cambio,
    usuario, cuentas anterior y nueva, y causa.

  El archivo es `cambio_banco_ingresos_internos.xlsx` (`_cambios` para el
  historial).
- **Ver** (`/tesoreria/cambio-banco/ingresos-internos/ver/{recibo}`): los datos
  del recibo, la cuenta bancaria, la causa del cambio, los cambios anteriores y el
  detalle de ingresos (`tesosinreciboscaja_det` con los nombres de
  `tesoingresos`). Las flechas pasan al recibo anterior o siguiente.

El concepto y el tercero salen de la liquidación del recibo (`tesosinrecaudos`).

## Reglas

| Regla | Dónde |
|---|---|
| Solo se cambia un recibo **activo** (`estado = 'S'`). | `ReciboIngresoInternoDetails::changeBlocker()` |
| Un recibo **recaudado por caja** no se cambia: no tiene banco. La página legacy tampoco podía guardarlo. | `ReciboIngresoInternoDetails::changeBlocker()` |
| El comprobante debe tener líneas en la cuenta bancaria del recibo; si no, no se sabe qué líneas cambiar. | `ReciboIngresoInternoDetails::changeBlocker()` |
| La cuenta nueva debe ser una cuenta bancaria **activa** (`tesobancosctas.estado = 'S'`), de cualquier tipo. La actual puede estar inactiva o no estar registrada. | `CambioBancoReciboRequest::fromInput()` |
| La **causa** del cambio es obligatoria. | `CambioBancoReciboRequest::fromInput()` |
| El **periodo** del recibo debe estar abierto para el usuario. | `Modules\Contabilidad\PeriodoCerrado` |
| Si la cuenta es la misma, no se guarda nada. | `CambioBancoIngresoInternoRecorder` |
| Un recibo se puede cambiar **varias veces**, como en la página legacy. | — |
| Si otra persona cambió el banco mientras tanto, no se guarda y se pide recargar. | `CambioBancoIngresoInternoRepository::record()` |
| Las escrituras (recibo, comprobante, registro y auditoría) se hacen **todas o ninguna**. | `CambioBancoIngresoInternoRepository::record()` (transacción) |

Los permisos son los de la opción del menú **Cambio de Banco**
(`teso-modificabancos`): `r` para buscar y ver, `u` para guardar. El botón
Guardar solo aparece cuando el usuario tiene `u` y el recibo se puede cambiar.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Tesoreria/CambioBanco/`: `CambioBancoIngresoInternoRepository`, `CambioBancoIngresoInternoRecorder`, `ReciboIngresoInternoDetails`, `ReciboIngresoInternoSummary`, `CambioBancoIngresoInternoAudit` |
| Compartido | `CambioBancoReciboRequest` y `CambioBancoReciboRecord` (de recibos de caja: el historial tiene las mismas columnas), `CambioBancoQueries`, `CambioBancoSearch`, `CuentaBancariaDirectory`, `CuentaBancaria`, `InvalidCambioBanco`, `App\Pagination`, `Modules\Contabilidad\PeriodoCerrado`, `App\Audit` |
| Controlador | `app/Http/Controllers/Tesoreria/Recaudos/CambioBancoIngresoInternoController.php` |
| Rutas | `routes/tesoreria.php`: `tesoreria/cambio-banco/ingresos-internos/buscar` y `.../ver` |
| Vistas | `Vistas/Tesoreria/Recaudos/CambioBancoIngresoInterno/buscar.php` y `ver.php` |
| Vue | `assets/js/Tesoreria/Recaudos/cambio_banco_ingreso_interno.js` |
| Tests | `tests/Unit/Modules/Tesoreria/CambioBanco/CambioBancoIngresoInternoRepositoryTest.php` y `BankChangeSpreadsheetTest.php` (el Excel de la búsqueda) |

## Auditoría

Cada cambio deja una fila en `auditoria` (Administración › Reportes ›
Auditoría), en la misma transacción del cambio:

| Campo | Valor |
|---|---|
| Módulo y opción | Los de la opción **Cambio de Banco** (`teso-modificabancos`) |
| Acción | `editar` |
| Función | "Cambio banco ingresos internos" |
| Consecutivo | El número del recibo |
| Detalle | Cabecera con recibo, fecha, liquidación, tercero y causa; tabla **Dato / Anterior / Nuevo** con banco, cuenta contable y número de cuenta |

## Endpoints

Todos son `POST` a `/Tesoreria/Recaudos/CambioBancoIngresoInterno/<método>` y
responden JSON.

| Método | Recibe | Responde |
|---|---|---|
| `getBuscar` | `tipo` (`recibos` o `cambios`), `buscar`, `tercero`, `pagina`, `por_pagina` | `data` y la paginación |
| `excel` | `data`: JSON con `tipo` (`recibos` o `cambios`), `buscar` y `tercero` | El `.xlsx` de la pestaña (no JSON) |
| `getDatos` | `recibo` | `recibo`, `vecinos`, `cuentas`, `puede_guardar` |
| `guardar` | `recibo`, `cuenta`, `causa` | `status` y `msg` |

## Enlaces viejos

`teso-modificarBancoIngresosBuscar.php` y `teso-modificarBancoIngresoEditar.php`
quedan como redirecciones (marcadas `RETIRED`): `...Editar.php?id=N` lleva a
`/tesoreria/cambio-banco/ingresos-internos/ver/N`. Los archivos de
`tesoreria/modificarbanco_ingresos/` también quedan marcados `RETIRED`. Los PHP
responden `410` sin ejecutar nada, porque armaban su SQL con lo que llegaba en la
petición. El menú **Cambio de Banco** (`/tesoreria/cambio-banco/menu`) enlaza
directo a la ruta nueva.

## Qué cambió respecto a la página legacy

La funcionalidad es la misma. Estos cambios son correcciones:

- **Tercero:** la página legacy lo buscaba en `tesorecaudos` (otros recaudos) con
  el número de la liquidación, que no es la tabla de ingresos internos. Mostraba
  el tercero equivocado (en cubarral, en 5.479 de 5.499 recibos). Ahora sale de
  `tesosinrecaudos`.
- **Seguridad:** el SQL usa sentencias preparadas. Antes la búsqueda, el recibo,
  la cuenta y la causa se interpolaban en las consultas.
- **Transacción y auditoría:** antes, si fallaba el `INSERT` del historial, el
  recibo y el comprobante quedaban cambiados sin rastro, y nada iba a la
  auditoría.
- **Comprobante:** antes se cambiaban todas las líneas con cuenta `1110…` o
  `1105…` del comprobante. Ahora solo las que están en la cuenta bancaria del
  recibo. Hay un recibo en cubarral (el 200) cuyo comprobante está en caja
  aunque el recibo dice banco: queda bloqueado.
- **Reversiones:** el `UPDATE` no filtraba `tipo_mov`, así que también cambiaba
  la fila de reversión (`301`). Ahora se lista y se cambia solo el movimiento
  `101`.
- **Recibos anulados o reversados:** antes se podían cambiar. Ahora solo se
  cambian los activos.
- **Cuenta actual inactiva o no registrada:** la página legacy no podía guardar
  esos recibos ("Error de datos"). Ahora sí se pueden pasar a una cuenta activa.
- **Periodo cerrado:** la página legacy no lo revisaba.
- **Comprobante:** las líneas se mueven con
  `Modules\Contabilidad\Comprobante\ComprobanteStore::reassignLines()`, que exige un
  comprobante activo ("El comprobante no existe" si no lo hay o está anulado)
  y revisa el periodo cerrado con la fecha guardada del comprobante.
- **Misma cuenta:** antes se guardaba un "cambio" sin cambio.
- **Historial:** se perdían los cambios de usuarios que ya no existen en
  `usuarios` (`INNER JOIN`). Ahora se muestran con su documento.
- **Búsqueda:** buscaba solo por el comienzo del número, de 200 en 200, y el total
  de la primera pestaña fallaba (usaba una variable sin definir). Ahora busca por
  número o concepto y por tercero, con el tamaño de página que se elija, y
  recuerda los filtros al volver desde el ver.
- **Navegación:** las flechas pasan al recibo anterior o siguiente que existe, no
  al número ±1. El enlace desde el ver apuntaba a
  `teso-modificarBancoIngresoEditar` sin `.php`.
- **Aviso de cambios sin guardar:** una etiqueta arriba del ver dice "En edición" y se
  vuelve ámbar ("cambios sin guardar") cuando se cambia la cuenta bancaria o se escribe la
  causa. Mientras tanto, el navegador pide confirmar antes de salir de la página, y
  las flechas o el número para pasar a otro recibo piden confirmar si se perderían los
  cambios. El legacy no avisaba.
