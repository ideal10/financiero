# Cambio de banco de egresos

Esta guía describe las pantallas **Tesorería › Cambio de Banco › Modificar Banco
Egreso** y **Modificar Banco Egreso Nómina**: qué hacen, dónde vive su código,
qué reglas aplican y qué cambió respecto a las páginas legacy que reemplazan
(`teso-buscaegresobanco.php` y `teso-egresobancover.php`;
`teso-buscaegresonominabanco.php` y `teso-egresonominabancover.php`). Sirve
también de ejemplo de cómo modernizar una pantalla legacy de financiero con Vue
y con la lógica en `app/`.

Las dos pantallas son la misma con distintas tablas. Lo que sigue describe la
de egresos; las diferencias de nómina están en [Egresos de nómina](#egresos-de-nómina).

> Lo pagado sale de lo que cada egreso pagó de cada rubro (`PagosSql`), así que una
> obligación pagada por partes no se cuenta dos veces: ver
> [egresos](egresos.md#tablas-nuevas-y-reportes).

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

  **Exportar Excel** baja la pestaña que está en pantalla con todas las filas de
  la búsqueda (no solo la página), en el Excel de listados del sistema
  (`App\Spreadsheet\ListingSpreadsheet`, armado por `CambioBancoSpreadsheet`):
  - Egresos: egreso, orden de pago (o nómina), cédula/NIT, tercero, fecha,
    valor, concepto y estado, con el total;
  - Cambios: egreso, orden de pago (o nómina), tercero, fechas del egreso y del
    cambio, usuario, cuentas anterior y nueva, formas de pago anterior y nueva,
    y causa.

  El archivo es `cambio_banco_egresos.xlsx` (o
  `cambio_banco_egresos_nomina.xlsx`; `_cambios` para el historial).
- **Ver** (`/tesoreria/cambio-banco/egresos/ver/{egreso}`): los datos del egreso,
  su orden de pago y sus rubros, el formulario del cambio y, si ya lo tiene, el
  pago anterior. Las flechas pasan al egreso anterior o siguiente.

## Reglas

Son las de la página legacy, ahora en `Modules\Tesoreria\CambioBanco`:

| Regla | Dónde |
|---|---|
| La cuenta nueva debe tener [saldo contable](egresos.md#saldo-contable-de-la-cuenta-bancaria) para el pago. No estaba en la página legacy. | `SaldoContable`, dentro de la transacción en `CambioBancoRepository::record()` |
| Un egreso se cambia **una sola vez**. Si ya tiene un registro en `tesoegresos_banco`, la pantalla lo muestra en solo lectura. | `BancoEgresoDetails::changeBlocker()`, y otra vez dentro de la transacción en `CambioBancoRepository::record()` |
| Solo se cambia un egreso **activo** (`estado = 'S'`). | `BancoEgresoDetails::changeBlocker()` |
| La **causa** del cambio es obligatoria. | `CambioBancoRequest::fromInput()` |
| La cuenta debe ser una cuenta bancaria **activa** (`tesobancosctas.estado = 'S'`), y para **cheque**, una cuenta **corriente**. | `FormaPago::accepts()`, `CambioBancoRequest::fromInput()` |
| El **periodo** del egreso debe estar abierto para el usuario (la misma consulta de `bloqueos()`: `dominios` `PERMISO_MODIFICA_DOC`). | `Modules\Contabilidad\PeriodoCerrado` |
| Si no cambia ni la cuenta, ni la referencia, ni la forma de pago, no se guarda nada. | `CambioBancoRequest::changes()` |
| Las escrituras (egreso, comprobante, registro y auditoría) se hacen **todas o ninguna**. | `CambioBancoRepository::record()` (transacción) |
| Todo cambio queda en la **auditoría** (Administración › Reportes › Auditoría). | `CambioBancoAudit`, `App\Audit\AuditLog` |

Los permisos son los de la opción del menú **Cambio de Banco**
(`teso-modificabancos`): `r` para buscar y ver, `u` para guardar. El botón
Guardar solo aparece cuando el usuario tiene `u` y el egreso se puede cambiar.

## Dónde vive el código

| Pieza | Archivo | Qué hace |
|---|---|---|
| Dominio | `modules/Tesoreria/CambioBanco/` | Reglas, validación, consultas y escritura. Sin `$_POST` ni `$_SESSION`. |
| Paginación | `app/Pagination.php` | Calcula el `LIMIT` y los botones que dibuja el componente compartido `paginacion`. Sirve para cualquier búsqueda. |
| Periodo cerrado | `modules/Contabilidad/PeriodoCerrado.php` | La versión con consulta preparada de `bloqueos()`. |
| Controladores | `app/Http/Controllers/Tesoreria/Pagos/CambioBancoEgresoController.php` y `CambioBancoEgresoNominaController.php` | Delgados: leen la petición, llaman a `App\` y responden HTML o JSON. El de nómina hereda del de egresos y solo cambia el libro, las URLs y el título. |
| Rutas | `routes/tesoreria.php` | `tesoreria/cambio-banco/egresos/...` y `tesoreria/cambio-banco/egresos-nomina/...` (`buscar` y `ver`). |
| Vistas | `Vistas/Tesoreria/Pagos/CambioBancoEgreso/` | `buscar.php` y `ver.php`, con `headerAdmin` y `footerAdmin`, para las dos pantallas (`$data['nomina']`). |
| Vue | `assets/js/Tesoreria/Pagos/cambio_banco_egreso.js` | Vue 3, para las dos pantallas: deduce cuál es de la URL. Llama a `getBuscar`, `getDatos` y `guardar`. |
| Migración | `Database/Migraciones/2026_12_10_000068_alter_tesoegresos_banco_tipo_nu.php` | Ver abajo. |
| Tests | `tests/Unit/PaginationTest.php`, `tests/Unit/Modules/Tesoreria/CambioBanco/` | Puros y con base de datos desechable. |

Las clases de `Modules\Tesoreria\CambioBanco`:

- `CambioBancoSearch`: los filtros de la búsqueda (`buscar`, `tercero`,
  `pagina`, `por_pagina`).
- `CambioBancoRepository`: todo el SQL, con sentencias preparadas. Los nombres de
  tablas y columnas legacy solo aparecen aquí y en los `fromRow()`.
- `EgresoSummary`, `CambioBancoRecord`, `BancoEgresoDetails` y
  `CuentaBancaria`: los datos que muestra la pantalla, con nombres en inglés.
- `CambioBancoRequest`: el formulario validado.
- `CambioBancoRecorder`: aplica las reglas en orden y guarda.
- `FormaPago`: cheque o transferencia.
- `TipoEgreso`: egreso o egreso de nómina. Dice qué tablas y qué tipo de
  comprobante usa el repositorio.
- `InvalidCambioBanco`: un error que se le muestra al usuario tal cual (en español).
- `CambioBancoAudit`: arma la entrada de auditoría del cambio.

El patrón es el mismo de `Parametrización › Presupuesto › Plantillas de
contratos` (`PlantillasContrato`). El controlador MVC solo pone la ruta, los
permisos y la vista, y la lógica queda en `app/`, donde se prueba sin servidor
ni sesión.

## Auditoría

Cada cambio guardado deja una fila en `auditoria`, la tabla que lee
**Administración › Reportes › Auditoría**. Se escribe dentro de la misma
transacción del cambio: si la auditoría falla, el cambio no se guarda.

| Campo | Valor |
|---|---|
| Módulo y opción | Los de la opción del menú **Cambio de Banco** (`teso-modificabancos`) |
| Usuario, IP y fecha | Quien guarda, desde dónde y cuándo (hora de Bogotá) |
| Acción | `editar` |
| Función | "Cambio banco egreso" o "Cambio banco egreso nómina" |
| Consecutivo | El número del egreso |
| Detalle | Cabecera con egreso, fecha, orden de pago o nómina, tercero y causa; tabla **Dato / Anterior / Nuevo** con forma de pago, banco, cuenta contable, número de cuenta y cheque o transferencia |

La escritura vive en `App\Audit` (`AuditLog`, `AuditEntry`, `AuditContext`,
`AuditDetail`, `AuditAction`), con consulta preparada y sin leer la sesión: el
controlador le pasa el módulo, la opción, el usuario y la IP. Cualquier otra
pantalla nueva puede usarla igual. `teso_auditoria` no se escribe: solo la leen
algunos PDF legacy para saber quién creó ciertos documentos.

## Endpoints

Todos son `POST` a `/Tesoreria/Pagos/CambioBancoEgreso/<método>` (o
`/Tesoreria/Pagos/CambioBancoEgresoNomina/<método>`) y responden JSON.
Los campos que solo lee el código nuevo tienen nombres en inglés.

| Método | Recibe | Responde |
|---|---|---|
| `getBuscar` | `tipo` (`egresos` o `cambios`), `buscar`, `tercero`, `pagina`, `por_pagina` | `data` y la paginación (`start_page`, `limit_page`, `total_pages`, `total_records`, `page`) |
| `excel` | `data`: JSON con `tipo` (`egresos` o `cambios`), `buscar` y `tercero` | El `.xlsx` de la pestaña (no JSON) |
| `getDatos` | `egreso` | `egreso`, `vecinos`, `cuentas`, `valor_letras`, `puede_guardar` |
| `guardar` | `egreso`, `forma_pago`, `cuenta`, `referencia`, `causa` | `status` y `msg` |

## Enlaces viejos

`teso-buscaegresobanco.php` y `teso-egresobancover.php` quedan como
redirecciones (marcadas `RETIRED`), para no romper enlaces ni marcadores:

- `teso-buscaegresobanco.php?idcta=N` → `/tesoreria/cambio-banco/egresos/buscar?egreso=N`
  (resalta el egreso N);
- `teso-egresobancover.php?idegre=N` → `/tesoreria/cambio-banco/egresos/ver/N`.

Las de nómina hacen lo mismo hacia `tesoreria/cambio-banco/egresos-nomina/...`.
El menú **Cambio de Banco** ya enlaza directo a las rutas nuevas. Vive en
`/tesoreria/cambio-banco/menu` (`app/Http/Controllers/Tesoreria/Herramientas/CambioBancoMenuController.php`).
`teso-modificabancos.php` redirigía ahí y se eliminó el 2026-12-20; la opción del menú,
que lleva los permisos de todas estas pantallas, abre `tesoreria/cambio-banco/menu`.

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
- **Comprobante:** las líneas se mueven con
  `Modules\Contabilidad\Comprobante\ComprobanteStore::reassignLines()`, que exige un
  comprobante activo ("El comprobante no existe" si no lo hay o está anulado)
  y revisa el periodo cerrado con la fecha guardada del comprobante.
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
- **Aviso de cambios sin guardar:** en Ver, mientras el cambio de banco se puede
  guardar, una etiqueta dice "En edición" y se vuelve ámbar ("cambios sin
  guardar") cuando la forma de pago, la cuenta, la referencia o la causa difieren
  de lo cargado. Las flechas y el número de egreso preguntan antes de descartar,
  y el navegador pide confirmar antes de salir de la página (también en nómina).
  El legacy no avisaba.
- **Código muerto que no se trasladó:** el bloque comentado de anular, las
  funciones JS sin uso (`eliminar`, `agregardetalle`, `pdf` hacia
  `pdfegresocambio.php`, `despliegamodalm`…) y los campos ocultos que nadie leía.

## Egresos de nómina

`tesoreria/cambio-banco/egresos-nomina/buscar` y `.../ver/{egreso}` funcionan
igual que las de egresos, con las mismas reglas, sobre otras tablas:

| | Egresos | Nómina |
|---|---|---|
| Documento | `tesoegresos` (201) | `tesoegresosnomina` (201) |
| Comprobante | `comprobante_det` tipo `6` | `comprobante_det` tipo `17` (líneas "Pago Banco" y "Banco SALUD/PENSION…") |
| Historial | `tesoegresos_banco` | `tesoegresosnomina_banco` (`tipo_nu` ya era texto: no necesita migración) |
| `id_orden` | Orden de pago | Nómina |
| Tercero y valor | De la orden de pago | Del egreso (`valorpago`), sin retenciones |
| Detalle | Rubros de la orden de pago | Líneas activas de `tesoegresosnomina_det`: tipo, tercero, cuenta, CC y valor |

Además de las correcciones de egresos, respecto a las páginas legacy de nómina:

- **Cheque:** el número de cheque no se podía escribir (el campo era de solo
  lectura) y la página le anteponía "123" al número anterior. Ahora se escribe.
- **JavaScript roto:** cambiar la cuenta en modo cheque (`documento` por
  `document`) y la flecha "siguiente" (`arseFloat`) daban error.
- **Periodo cerrado:** la página de nómina no lo revisaba. Ahora sí, como en
  egresos.
- **Búsqueda:** el filtro "Número de pago" buscaba por número en una pestaña y
  por tercero en la otra, y el total de "Pagos modificados" contaba solo la
  vigencia del usuario mientras la lista traía todas.
- **El `UPDATE` del egreso** no filtraba `tipo_mov`. Ahora solo cambia el 201.
- **Anular no se trasladó.** La búsqueda legacy tenía un ícono "Anular" que,
  además del egreso de nómina, anulaba el egreso normal (`tesoegresos`) con el
  mismo número, reabría su orden de pago y dejaba en cero el comprobante, sin
  transacción, sin periodo cerrado y sin auditoría. Los egresos de nómina se
  anulan en **Tesorería › Pagos › Nómina**, que revisa el permiso `d` de su
  opción y el periodo, libera los descuentos y deja auditoría.
- **Botones que no se trasladaron:** "Nuevo" (creaba un pago de nómina, no un
  cambio de banco) y "Exportar PDF" (apuntaba a `pdfegresonominacambio.php`,
  que no existe).

## Pruebas

```bash
vendor/bin/phpunit tests/Unit/PaginationTest.php tests/Unit/Modules/Tesoreria/CambioBanco
```

`BankChangeRepositoryTest` crea las tablas en una base de datos desechable y se
salta si no están las variables `PROPERTY_TAX_TEST_DB_HOST`, `_PORT`, `_USER` y
`_PASSWORD`. Cubre la búsqueda (filtros, paginación, comillas y comodines como
texto), la lectura del egreso, el guardado completo, el cambio único, el periodo
cerrado, el egreso anulado y la petición sin cambios. Para nómina cubre la
búsqueda, la lectura con sus líneas activas y que el guardado no toca el egreso
normal ni el comprobante tipo `6` que tengan el mismo número. Para la auditoría
cubre la fila y su detalle, que un cambio rechazado no deja fila y que si la
auditoría no se puede escribir el cambio se deshace (`tests/Unit/Audit` cubre el
formato del detalle y la escritura).

## Para las otras opciones de Cambio de Banco

Las demás opciones ya siguen este camino dentro de `Modules\Tesoreria\CambioBanco`:
[recibos de caja](cambio-banco-recibos-caja.md),
[recaudos por transferencia](cambio-banco-recaudos-transferencia.md) e
[ingresos internos](cambio-banco-ingresos-internos.md). Cada una tiene su propio
repositorio y comparte la búsqueda (`CambioBancoQueries`, `CambioBancoSearch`), las
cuentas (`CuentaBancariaDirectory`, `CuentaBancaria`), `Pagination` y `PeriodoCerrado`.
