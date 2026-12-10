# Cambio de banco de egresos

Esta guía describe la pantalla **Tesorería › Cambio de Banco › Modificar Banco
Egreso**: qué hace, dónde vive su código, qué reglas aplica y qué cambió respecto
a las páginas legacy `teso-buscaegresobanco.php` y `teso-egresobancover.php`, que
reemplaza. Sirve también de ejemplo de cómo modernizar una pantalla legacy de
financiero con Vue y con la lógica en `app/`.

## Qué hace

Un egreso (`tesoegresos`, movimiento `201`) se paga desde una cuenta bancaria de
la entidad, con un cheque o una transferencia. Si después hay que pagarlo desde
otra cuenta (o con otro número de cheque o transferencia, o con otra forma de
pago), esta pantalla:

1. cambia la cuenta, la referencia y la forma de pago del egreso;
2. cambia la cuenta y el cheque en las líneas de banco de su comprobante contable
   (`comprobante_det`, tipo de comprobante `6`);
3. deja el cambio registrado en `tesoegresos_banco`: qué había antes, qué quedó,
   quién lo hizo, cuándo y por qué.

Tiene dos pantallas:

- **Buscar** (`/tesoreria/cambio-banco/egresos/buscar`), con dos pestañas:
  - *Pagos general*: los egresos activos, filtrando por número o concepto y por
    tercero (nombre o documento);
  - *Pagos modificados*: el historial de cambios, filtrando además por orden de pago.

  Doble clic en una fila abre el egreso.
- **Ver** (`/tesoreria/cambio-banco/egresos/ver/{egreso}`): los datos del egreso,
  su orden de pago y sus rubros, el formulario del cambio y, si ya lo tiene, el
  pago anterior. Las flechas pasan al egreso anterior o siguiente.

## Reglas

Son las de la página legacy, ahora en `App\Treasury\BankChange`:

| Regla | Dónde |
|---|---|
| Un egreso se cambia **una sola vez**. Si ya tiene un registro en `tesoegresos_banco`, la pantalla lo muestra en solo lectura. | `DisbursementBankDetails::changeBlocker()`, y otra vez dentro de la transacción en `BankChangeRepository::record()` |
| Solo se cambia un egreso **activo** (`estado = 'S'`). | `DisbursementBankDetails::changeBlocker()` |
| La **causa** del cambio es obligatoria. | `BankChangeRequest::fromInput()` |
| La cuenta debe ser una cuenta bancaria **activa** (`tesobancosctas.estado = 'S'`), y para **cheque**, una cuenta **corriente**. | `PaymentMethod::accepts()`, `BankChangeRequest::fromInput()` |
| El **periodo** del egreso debe estar abierto para el usuario (la misma consulta de `bloqueos()`: `dominios` `PERMISO_MODIFICA_DOC`). | `App\Accounting\ClosedPeriod` |
| Si no cambia ni la cuenta, ni la referencia, ni la forma de pago, no se guarda nada. | `BankChangeRequest::changes()` |
| Las tres escrituras (egreso, comprobante y registro) se hacen **todas o ninguna**. | `BankChangeRepository::record()` (transacción) |

Los permisos son los de la opción del menú **Cambio de Banco**
(`teso-modificabancos`): `r` para buscar y ver, `u` para guardar. El botón
Guardar solo aparece cuando el usuario tiene `u` y el egreso se puede cambiar.

## Dónde vive el código

| Pieza | Archivo | Qué hace |
|---|---|---|
| Dominio | `app/Treasury/BankChange/` | Reglas, validación, consultas y escritura. Sin `$_POST` ni `$_SESSION`. |
| Paginación | `app/Pagination.php` | Calcula el `LIMIT` y los botones que dibuja el componente compartido `paginacion`. Sirve para cualquier búsqueda. |
| Periodo cerrado | `app/Accounting/ClosedPeriod.php` | La versión con consulta preparada de `bloqueos()`. |
| Controlador | `Controladores/Tesoreria/Pagos/CambioBancoEgreso.php` | Delgado: lee la petición, llama a `App\` y responde HTML o JSON. |
| Rutas | `Rutas/tesoreria.php` | `tesoreria/cambio-banco/egresos/buscar` y `.../ver`. |
| Vistas | `Vistas/Tesoreria/Pagos/CambioBancoEgreso/` | `buscar.php` y `ver.php`, con `headerAdmin` y `footerAdmin`. |
| Vue | `assets/js/Tesoreria/Pagos/cambio_banco_egreso.js` | Vue 3. Llama a `getBuscar`, `getDatos` y `guardar`. |
| Migración | `Database/Migraciones/2026_12_10_000068_alter_tesoegresos_banco_tipo_nu.php` | Ver abajo. |
| Tests | `tests/Unit/PaginationTest.php`, `tests/Unit/Treasury/BankChange/` | Puros y con base de datos desechable. |

Las clases de `App\Treasury\BankChange`:

- `DisbursementSearch`: los filtros de la búsqueda (`buscar`, `tercero`,
  `pagina`, `por_pagina`).
- `BankChangeRepository`: todo el SQL, con sentencias preparadas. Los nombres de
  tablas y columnas legacy solo aparecen aquí y en los `fromRow()`.
- `DisbursementSummary`, `BankChangeRecord`, `DisbursementBankDetails` y
  `BankAccount`: los datos que muestra la pantalla, con nombres en inglés.
- `BankChangeRequest`: el formulario validado.
- `BankChangeRecorder`: aplica las reglas en orden y guarda.
- `PaymentMethod`: cheque o transferencia.
- `InvalidBankChange`: un error que se le muestra al usuario tal cual (en español).

El patrón es el mismo de `Parametrización › Presupuesto › Plantillas de
contratos` (`PlantillasContrato`). El controlador MVC solo pone la ruta, los
permisos y la vista, y la lógica queda en `app/`, donde se prueba sin servidor
ni sesión.

## Endpoints

Todos son `POST` a `/Tesoreria/Pagos/CambioBancoEgreso/<método>` y responden JSON.
Los campos que solo lee el código nuevo tienen nombres en inglés.

| Método | Recibe | Responde |
|---|---|---|
| `getBuscar` | `tipo` (`egresos` o `cambios`), `buscar`, `tercero`, `pagina`, `por_pagina` | `data` y la paginación (`start_page`, `limit_page`, `total_pages`, `total_records`, `page`) |
| `getDatos` | `egreso` | `egreso`, `vecinos`, `cuentas`, `valor_letras`, `puede_guardar` |
| `guardar` | `egreso`, `forma_pago`, `cuenta`, `referencia`, `causa` | `status` y `msg` |

## Enlaces viejos

`teso-buscaegresobanco.php` y `teso-egresobancover.php` quedan como
redirecciones (marcadas `RETIRED`), para no romper enlaces ni marcadores:

- `teso-buscaegresobanco.php?idcta=N` → `/tesoreria/cambio-banco/egresos/buscar?egreso=N`
  (resalta el egreso N);
- `teso-egresobancover.php?idegre=N` → `/tesoreria/cambio-banco/egresos/ver/N`.

El menú `teso-modificabancos.php` ya enlaza directo a la ruta nueva.

## Migración: `tesoegresos_banco.tipo_nu`

`tipo_nu` guarda la forma de pago nueva (`cheque` o `transferencia`), igual que
`tipo_ant` guarda la anterior. Pero se creó como `int(11)`, así que MariaDB
guardaba un `0` en cada cambio, o rechazaba la fila con un `sql_mode` estricto.
La migración la vuelve `varchar(40)`. A las filas guardadas con `0` les pone la
forma de pago que tiene hoy el egreso, que es la del cambio porque un egreso solo
se cambia una vez. Si alguna fila queda con `0`, el historial muestra la forma de
pago nueva en blanco.

## Qué cambió respecto a la página legacy

La funcionalidad es la misma. Estos cambios son correcciones:

- **Seguridad:** la búsqueda y el guardado ya no interpolan valores del
  formulario en el SQL, y la vista no los imprime sin escapar.
- **Transacción:** antes, si fallaba el `INSERT` del registro, el egreso y el
  comprobante quedaban cambiados sin rastro. Ahora se hace todo o nada.
- **Fecha del cambio:** `fecha_mod` guardaba la fecha del egreso. Ahora guarda la
  fecha en que se hace el cambio. El periodo cerrado se sigue revisando con la
  fecha del egreso, que es la del comprobante.
- **Sin cambios no se escribe nada.** Antes se reescribían el egreso y las líneas
  de banco del comprobante aunque no hubiera cambio.
- **Periodo cerrado:** antes la página no decía nada y no guardaba. Ahora muestra
  el motivo.
- **Egresos no activos:** antes se podía cambiar un egreso anulado navegando con
  las flechas. Ahora solo se cambian los activos.
- **Egresos pagados por caja** (`pago = 'caja'`): la página legacy no tenía esa
  opción y, si no se cambiaba primero la forma de pago, podía dejar el banco
  vacío. Ahora la pantalla avisa que el egreso está registrado por caja y pide
  elegir cheque o transferencia y la cuenta.
- **Pestaña "Pagos modificados":** la columna de estado nunca se mostraba (leía
  una columna que la consulta no traía). Ahora muestra usuario, causa y las
  cuentas con su número.
- **Navegación:** las flechas pasan al egreso anterior o siguiente que existe, no
  al número ±1. La búsqueda recuerda sus filtros al volver desde el ver.
- **Código muerto que no se trasladó:** el bloque comentado de anular, las
  funciones JS sin uso (`eliminar`, `agregardetalle`, `pdf` hacia
  `pdfegresocambio.php`, `despliegamodalm`…) y los campos ocultos que nadie leía.

## Pruebas

```bash
vendor/bin/phpunit tests/Unit/PaginationTest.php tests/Unit/Treasury/BankChange
```

`BankChangeRepositoryTest` crea las tablas en una base de datos desechable y se
salta si no están las variables `PROPERTY_TAX_TEST_DB_HOST`, `_PORT`, `_USER` y
`_PASSWORD`. Cubre la búsqueda (filtros, paginación, comillas y comodines como
texto), la lectura del egreso, el guardado completo, el cambio único, el periodo
cerrado, el egreso anulado y la petición sin cambios.

## Para las otras opciones de Cambio de Banco

Egreso nómina, recibo de caja, recaudo transferencia e ingresos internos pueden
seguir el mismo camino dentro de `App\Treasury\BankChange`, con un repositorio por
documento. `Pagination`, `ClosedPeriod`, `BankAccount` y `PaymentMethod` ya
sirven tal cual.
