# Arquitectura

Cómo está organizado financiero, dónde va el código nuevo y cuánto de eso está
conectado hoy. La versión en inglés es [../architecture.md](../architecture.md).

financiero es una aplicación PHP legacy (un archivo por pantalla, con SQL y HTML
mezclados) que se reemplaza pantalla por pantalla. Nada se reescribe de una vez:
el código viejo y el nuevo corren juntos, en la misma sesión y sobre la misma
base de datos. Lo que lo hace seguro es que **la lógica de negocio vive en
`modules/`**, dividida por dominio de negocio; todo lo demás es un cascarón
delgado alrededor de ella, código técnico compartido o legacy.

> **Meta vs. hoy.** Esta guía describe el estándar objetivo. Lo que existe ahora y
> lo que falta construir antes de que el estándar sea totalmente usable está en
> [Estado de adopción](#estado-de-adopción). Léalo antes de empezar un módulo nuevo.

## Las capas

| Capa | Carpeta | Namespace | Contiene | ¿Código nuevo? |
|---|---|---|---|---|
| Dominio | `modules/<Modulo>/<Funcionalidad>/` | `Modules\<Modulo>\<Funcionalidad>\` | Consultas, reglas, cálculos, objetos de valor, generadores de PDF y Excel; una carpeta por dominio de negocio (`Tesoreria`, `Contabilidad`, `Almacen`…) | **Sí: toda la lógica de negocio** |
| Núcleo compartido | `app/` | `App\` | Código técnico sin reglas de negocio: `Database`, `Query`, `Request`, `Storage`, `Pdf`, `Spreadsheet`… nombres en inglés | Sí, poco |
| Cascarón HTTP | `app/Http/Controllers/<Modulo>/` | `App\Http\Controllers\<Modulo>\` | Controladores estilo Laravel: leen la petición, revisan el permiso, llaman clases de `Modules\` y responden | Sí, delgado |
| Puente con AMS | `ams/` | `AMS\` | Cliente de AMS, login embebido, alojamiento de módulos | Sí |
| API JSON | `api/` | — | Endpoints que llama AMS (`api/cash-receipt.php`…) | Sí, delgados |
| Rutas | `routes/<modulo>.php` | — | Archivos de rutas de illuminate/routing (`App\Http\Kernel`) | Sí |
| Transitorio | `Vistas/`, `assets/js/`, el archivo de menú `Librerias/services/Navegacion/Utiles/Variables.php` | — | Vistas, archivos Vue y entradas de menú de las pantallas nuevas | Sí, por ahora; solo presentación |
| Pruebas | `tests/` | `Tests\` | Pruebas PHPUnit de todo lo anterior | Sí |
| Legacy | los controladores movidos en `app/Http/Controllers/` (formateados a PSR-12, cuerpos sin cambios), `Modelos/`, `Models/`, `Helpers/`, `Interfaces/`, `FunctionsAux/`, `Controllers/`, `Librerias/core`, pantallas `*.php` de la raíz, `*.inc`, carpetas por pantalla (`tesoreria/`, `presupuesto_ccpet/`…) | — | La aplicación vieja | **No**: puede llamar a `modules/` y `app/`, no debe crecer |

Dos cosas que hay que tener claras:

- **`Vistas/` es transitoria; los controladores movidos son legacy.** Las
  pantallas nuevas son scripts en `assets/js/` con el [stylebook](stylebook.md);
  `Vistas/` guarda las demás. Los controladores que estaban en `Controladores/` ahora viven en
  `app/Http/Controllers/` con su cuerpo sin cambios (SQL en el controlador,
  archivos de modelo en `Modelos/`): ese es el patrón viejo y no se extiende. Un
  controlador nuevo es delgado y llama clases de `Modules\`.
- **`app/` ya no es el hogar de la lógica de negocio.** Lo era antes de `modules/`.
  Los seis dominios que tenía (`App\Accounting`, `App\Treasury`, `App\Budget`,
  `App\Planning`, `App\Contracting`, `App\Inventory`) pasaron a `modules/`; vea
  [Antiguo código `App\<Modulo>`](#antiguo-código-appmodulo). `App\Home`,
  `App\Identity`, `App\Audit`… se quedan como núcleo.

## Flujo de una pantalla nueva (meta)

```
navegador ── GET /tesoreria/informes/recaudos-por-clasificar
   │          routes/tesoreria.php  registra la URL para
   │          App\Http\Controllers\Tesoreria\ReporteRecaudosPorClasificarController::reporte
   ▼
Router ── App\Http\Kernel (illuminate/routing) instancia el controlador y llama reporte()
   │        checkPermiso('r', '<opción de menú>'), arma $data, muestra la vista
   ▼
Vistas/Templates/stylebook.php ── la página de toda pantalla nueva: los datos en JSON y la librería (stylebook.md)
   │        $data['js'] apunta a assets/js/Tesoreria/…/reporte_recaudos_por_clasificar.js
   ▼
Vue 3 ── fetch POST <ruta de getReporte>
   ▼
Controller::getReporte() ── Modules\Tesoreria\RecaudoPorClasificar\ReporteRepository(…)->rows(ReporteFilters::fromInput($_POST))
   ▼
JSON {status, data, total}  (o {status: false, msg: "…"}, que se muestra con Swal)
```

- **Rutas:** se registran en `routes/<modulo>.php` con su verbo y parámetros
  con nombre: `Route::get('<url>', [XController::class, 'index'])`,
  `Route::post('<url>/ver/{consecutivo}', …)`, o `Route::resource()` para un CRUD
  (`make:controller --route=` / `--resource` la escribe). Cada endpoint, incluidos
  los que llama Vue, tiene su propia ruta explícita. Vea
  [Enrutamiento](#enrutamiento).
- **Controlador:** delgado, en `App\Http\Controllers\<Modulo>\`, llamado
  `<Pantalla>Controller`. Sus dependencias (repositorios, recorders) se inyectan
  en el constructor o en la acción; el constructor declara la **opción de menú**
  de la que cuelga la pantalla (`$this->middleware('menu:<opción>')`) y las
  acciones la siguen revisando (`checkPermiso('r', self::OPTION)`). Valida la
  petición (`$this->validate()`), llama a `modules/` y responde. Sin SQL ni
  reglas de negocio.
- **Claves de `$data` de la vista:** `titulo_pagina`, `nombre_tipo_pagina`,
  `tipo_pagina`, `modulo` (`teso`, `cont`, …), `botones` (barra de herramientas),
  `vue` (`true`), `js` (ruta dentro de `assets/js/`). Se muestra con
  `getView(..., manual: true)` para que la ruta de la vista no dependa de dónde
  está el archivo del controlador.
- **Vue:** Vue 3 y SweetAlert (`Swal`) son globales; se monta en `#myapp`; se envía
  `FormData` con `fetch`. Las fechas se muestran día/mes/año y los valores con dos
  decimales y coma de miles.
- **Respuestas:** el JSON usa `JSON_UNESCAPED_UNICODE`; una excepción `Invalid…` del
  dominio trae un mensaje en español que se muestra al usuario tal cual.

Las páginas que se quedan en la raíz como vistas delgadas (leen la petición, llaman
clases de `modules/`, muestran HTML) están bien; son el patrón legacy solo si les
crece lógica.

## Quién puede abrir una página

Toda dirección pide login; la sesión siempre tiene la entidad, así que
`empty($_SESSION)` no prueba nada.

- **Una página que se abre por su propia dirección** no pasa por el router, así
  que su primera línea es `App\Http\LoginRequired::check()`, después del
  autoload. Sin usuario, una página va al login y un script recibe un 401.
- **Un controlador** declara su opción de menú (`$this->middleware('menu:…')`),
  que además carga sus permisos, o llama a `LoginRequired::check()`.

`LoginRequiredTest` y `ControllersAskForLoginTest` fallan si alguno no lo hace;
las pocas direcciones abiertas están en esas pruebas. Esto es solo el login: lo
que el usuario puede hacer lo sigue diciendo la opción de menú o
`checkPermisoLegacy()`.

## Enrutamiento

financiero corre una aplicación pequeña al estilo Laravel sobre los componentes
sueltos de Illuminate. `index.php` entrega el valor de `?url=` (lo fijan las
reescrituras de `.htaccess` y `docker/Caddyfile`) a
`App\Http\Kernel::handleLegacyUrl()`:

- **Contenedor.** `App\Foundation\Application` es el contenedor de servicios y
  la instancia global (`app()`, facades). Registra y arranca los providers de
  `app/Providers/`: `RouteServiceProvider` (router, generador de URLs, cada
  archivo `routes/*.php` dentro del grupo de middleware `web` y después el
  fallback), `DatabaseServiceProvider` (vea
  [Componentes del framework](#componentes-del-framework)) y
  `ValidationServiceProvider` (mensajes en español en `lang/es/validation.php`).
  `artisan` usa el mismo contenedor.
- **Kernel.** `App\Http\Kernel` corre el middleware global y el router. Los
  grupos y alias están en sus constantes: `web` = `SubstituteBindings` (route
  model binding), `menu` = `App\Http\Middleware\MenuOption`. Convierte las
  excepciones en respuestas: una `ValidationException` responde 422
  `{status: false, msg, errors}` (la forma que el código Vue muestra con Swal);
  un modelo inexistente o un 404 redirige a `principal/inicio`, o responde 404
  para un recurso estático; otro `abort()` responde su estado y su mensaje.
- **Rutas.** Rutas con nombre en `routes/<modulo>.php`. Los segmentos fijos
  coinciden sin importar mayúsculas (`App\Http\Routing\Route`: las opciones de
  menú guardadas en cada inquilino y los enlaces viejos escriben la misma URL con
  distinta caja); los valores de los parámetros conservan la suya. Se quita
  `.php` al final de un segmento. Una barra final se ignora. Los valores llegan a
  la acción como parámetros con nombre (`ver/{consecutivo?}` →
  `ver(string $consecutivo = '')`). Las rutas legacy usan `Route::any`; las
  nuevas usan su verbo, y `Route::resource` para un CRUD.
- **Inyección de dependencias.** El `ControllerDispatcher` de Illuminate
  construye el controlador con el contenedor (inyección por constructor) y
  resuelve los parámetros con tipo de clase de la acción (inyección por método,
  por ejemplo `Request`).
- **Route model binding.** Un parámetro tipado con un modelo Eloquent
  (`show(Bodega $bodega)` para `{bodega}`) se busca por su llave; si la fila no
  existe, redirige a inicio. `Route::bind()` y `Route::model()` funcionan en los
  archivos de rutas.
- **Opción de menú.** Cada controlador nombra la opción con cuyos permisos
  corren sus acciones: `$this->middleware('menu:<opción>')`, con `only()` cuando
  sirve a varias. `MenuOption` deja esa opción en `$_SESSION['permisos']`, que
  leen `checkPermiso()` sin ruta, la auditoría y el token del PDF firmado. Aplica
  a las rutas con nombre del controlador y a sus URLs automáticas.
  Sin un usuario con sesión iniciada detiene la petición: una página va al inicio de
  sesión y un script recibe un 401 `{status: false, msg}` que dice que la sesión se cerró.
- **Fallback.** Una URL que no coincide con ninguna ruta se resuelve segmento por
  segmento bajo `app/Http/Controllers/`: el primer `<Segmento>Controller.php` es
  el controlador, el siguiente segmento el método y cada segmento posterior un
  argumento, en orden (los parámetros con tipo de clase se inyectan). Así siguen
  funcionando las URLs automáticas `/<Carpeta>/<Clase>/<método>/<arg>` de los
  archivos Vue y JS. Solo se pueden llamar los métodos públicos, no estáticos,
  que declara el controlador concreto; corre el middleware del controlador. Si
  no encuentra nada: inicio (404 para un recurso).
- **Controlador base.** `App\Http\Controllers\Controller` extiende el de
  Illuminate. Para los controladores legacy movidos conserva `$this->view` y
  `$this->model`, que load() fija a partir de la ruta vieja
  (`Controladores/A/B/X.php` → `Vistas/A/B`, `Modelos/A/B/XModel.php`) cuando el
  constructor llama a `parent::__construct()`. Una acción puede devolver una
  respuesta, un arreglo o un modelo (JSON); una que hace `echo` y `die` no
  devuelve nada, y su `LegacyOutputResponse` no envía nada más.
- **Funciones globales.** `app()`, `base_path()`, `route()`, `url()` y `abort()`
  están en `app/Helpers.php`. `view()`, `validator()` y `redirect()` no: hay
  archivos legacy que definen funciones con esos nombres.

`tests/Unit/Http/Routing/RoutingTest.php` revisa cada URL registrada del router
viejo (`tests/fixtures/routing/legacy-resolution.php`: rutas con nombre, cada
método de controlador, las opciones de menú y las URLs de `assets/js`). Donde una
URL llegaba a una acción antes y llega ahora, el controlador, el método, los
argumentos y la opción de menú deben coincidir. Toda otra diferencia debe ser una
de las manías que el router nuevo corrigió a propósito (listadas en el test);
cualquier otra lo hace fallar.

Los controladores movidos se formatearon a PSR-12 con Pint, como el resto de
`app/` (una comparación token por token mostró que solo cambiaron formas
equivalentes: `else if` por `elseif`, llaves, el `?>` final, mayúsculas de
`NULL`/`TRUE` e imports sin uso), así que `composer lint` los mantiene en
forma. Sus cuerpos siguen siendo legacy.

## Endpoints JSON para AMS (`api/`)

Un script por endpoint. Carga `vendor/autoload.php` y entrega un closure a
`App\Http\AmsEndpoint::get()` o `::post()`; el closure recibe un `AmsRequest`
(cuerpo o query, la conexión del inquilino) y devuelve un `AmsAnswer`. El script
solo tiene lo propio de su endpoint: validar la entrada, llamar clases de
`modules/` y decir qué pasó. Los endpoints que escriben comprobantes exigen
`user_document`, salvo los de pagos electrónicos e ICA (ver [comprobantes.md](contabilidad/comprobantes.md)).
Impuesto predial e integración con AMS: [impuesto-predial.md](impuesto-predial.md),
[modulos-ams.md](modulos-ams.md).

`AmsEndpoint` hace lo demás, en este orden: oculta del cuerpo los errores de
PHP, resuelve el inquilino, revisa el token y el método, lee la solicitud,
ejecuta el closure con `mysqli_report(ERROR | STRICT)`, convierte en respuesta
lo que haya lanzado, deshace la transacción que quede abierta y registra el
mensaje con su `X-Correlation-Id`.

### La respuesta

Es la versión 1 del contrato del puente (`App\Http\AmsContract`); sus archivos
de ejemplo están en `tests/Fixtures/AmsBridge/v1/`, los mismos que tiene AMS.

```json
{"ok": true, "outcome": "booked", "code": null, "retryable": false, "message": "Contabilizado."}
{"ok": false, "outcome": null, "code": "data.period_closed", "retryable": false, "message": "…", "error": "…"}
```

Las llaves que AMS leía antes del contrato (`id_recibos`, `numerotipo`,
`already_processed`, `already_reversed`, `error`…) siguen junto a estas.
`message` se le muestra al funcionario: en español, nunca SQL ni el texto de una
excepción. Las consultas anteriores al contrato (terceros, procesos,
pendientes…) conservan su cuerpo cuando salen bien y solo llevan el sobre cuando
fallan.

El prefijo de `code` dice qué hace AMS con él:

| Código | Estado | Cuándo |
|---|---|---|
| `config.token_missing` / `config.token_invalid` | 401 / 403 | el bearer no es el de la entidad |
| `config.tenant_unknown` / `config.endpoint_missing` | 404 | no hay inquilino para el host, no hay script para la ruta (`index.php`) |
| `config.accounts_missing` | 422 | `MissingAccounts`: falta un concepto o una cuenta, nombrados en `missing` |
| `data.payload_invalid` | 422 | falta un campo o está mal, o una regla rechaza la escritura |
| `data.amount_mismatch` | 422 | `AmountMismatch`: las partes no suman |
| `data.payer_missing` / `data.user_missing` | 422 | el predio sin propietario; el funcionario no existe |
| `data.period_closed` | 422 | `ClosedPeriod`, lanzada por `WriteGuard` |
| `data.document_missing` | 404 | lo que AMS nombra no está |
| `data.booking_reversed` | 409 | la reversión de ese registro ya se recibió, o un funcionario anuló su comprobante |
| `data.document_number_taken` | 409 | la copia de ese número es de otro documento de AMS |
| `data.idempotency_conflict` | 409 | la misma `Idempotency-Key` ya llegó con otro contenido |
| `data.installment_not_open` | 409 | la cuota de ICA no es la que toca |
| `data.conflict` | 409 | el tercero o el proceso no está como AMS lo leyó |
| `temporary.internal` | 500 | cualquier otra cosa; el texto queda solo en el log |
| `temporary.database_unavailable` | 503 | no se llega a la base de datos |

### El dinero

El dinero se compara y se suma en centavos enteros (`App\Money\Cents`), nunca con
decimales flotantes. `Cents::fromString()` es exacto y rechaza fracciones de
centavo; `Cents::nearest()` es para las columnas DOUBLE y los números de un AMS
anterior al contrato. Lo que se guarda es `Cents::toString()` (`665000`, `12.50`).

Desde el contrato 1, un valor de predial es un texto en pesos enteros y sin signo
(`$request->cents()`); los renglones de ICA pueden traer centavos, porque solo
redondea el renglón 38 del formulario. Antes de escribir un comprobante, con
cualquier contrato:

- en cada detalle, `neto + interés - descuento = total`, y el descuento no pasa
  del interés;
- los detalles, con el cobro de papelería, suman el valor del documento;
- cada concepto con valor tiene sus cuentas, también el cobro de papelería (35);
  si no, la respuesta es `config.accounts_missing` con lo que falta;
- los débitos son iguales a los créditos, y lo que entra al banco es igual al
  recibo, al centavo;
- el último abono de un acuerdo lo deja pagado y con sus vigencias saldadas por
  el total (`SaldoAcuerdo`; desde el contrato 1, los anteriores no lo dicen);
- en ICA, `renglones + rounding_adjustment = total - favor_balance`.

### Lo contabilizado para AMS

`Modules\Tesoreria\PuenteAms\RegistroContable` guarda en `ams_registro_contable`
cada documento contabilizado para AMS, una fila por documento y ciclo
(`DocumentoContable`): la llave y la huella del mensaje, lo que se escribió
(`referencia`), su valor y fecha, y su reversión. Pasan por él las cinco familias
de comprobantes y la auditoría de nómina, y es lo que hace seguro un mensaje
repetido, tardío o cruzado:

- **El documento se busca antes de revisar cualquier otra cosa.** Periodo,
  funcionario, cuentas y valores se revisan dentro del closure que arma el
  comprobante (`AsientoContable`); así, una respuesta `data.*`, salvo
  `idempotency_conflict`, o `config.accounts_missing` prueba que no está
  contabilizado.
- **Un mensaje repetido** responde lo que se contabilizó, con `replayed: true`.
  La huella (`AmsContract::hash()`) deja por fuera `user_document`: lo puede
  reintentar otra persona.
- **Una reversión que no encuentra nada deja una marca**: si la contabilización
  llega tarde, responde `data.booking_reversed`.
- **Un comprobante anulado a mano en financiero termina su ciclo.** Solo un
  `booking_cycle` mayor vuelve a contabilizar el documento; su reversión se
  acepta.
- **Dos solicitudes a la vez**: la que pierde deshace lo suyo y responde lo que
  hizo la otra, también si lo que la detuvo fue ese registro (el número ya usado,
  la cuota de ICA ya pagada).

Con `X-Bridge-Dry-Run: 1`, un endpoint registrado con `takesDryRun: true`
responde `would_book` con los asientos (`entries`) antes de insertar nada, así
que no gasta números. Los demás lo rechazan.

Los registros anteriores (`ams_electronic_payment_vouchers`,
`ams_ica_payment_vouchers`, `ams_agreement_payment_vouchers`,
`ams_settlement_vouchers`, `ams_ica_tax_postings`) se siguen escribiendo durante
una versión, en la misma transacción, y mandan si los dos difieren
(`RegistroAnterior`): volver a la versión anterior, o tener ambas corriendo, no
contabiliza dos veces. No guardan las marcas, así que la versión anterior sí
contabilizaría un documento cuya reversión llegó primero.

### Lo que se le avisa a AMS

Lo que este lado le cuenta a AMS (los recibos de caja de predial, los de los
abonos a acuerdos, sus anulaciones y la de una factura que pidió) pasa por la
bandeja de salida, `ams_salidas`
(`Modules\Tesoreria\PuenteAms\SalidasRepository`). El mensaje se escribe en la
transacción de lo que cuenta y lo envía después del commit `SalidasSender`, con
`AMS\BridgeClient`:

- **Nunca se llama a AMS para avisarle algo dentro de una transacción ni desde el
  código de una pantalla**: la respuesta se puede perder.
  `OutboxIsTheOnlyMessengerTest` lista las únicas excepciones, con su razón.
- **Si algo hay que pedirlo antes** (la factura de las vigencias que salda un
  abono), se deja primero lo que lo deshace (`SalidasRepository::arm()`) y se cierra
  en la transacción que guarda lo demás (`disarm()`). Si eso no llega a ocurrir,
  sale solo.
- **Cada mensaje tiene una llave fija** (`fin:receipt:501:0`, y `:reversal`): si se
  envía otra vez, AMS no hace nada.
- **Los mensajes de un documento conservan su orden**, y cada uno lo envía una
  sola solicitud a la vez.
- **Sin respuesta** se intenta más tarde, cada vez más espaciado, hasta una hora.
  Aquí nada corre solo: AMS llama a `api/ams-outbox-flush.php` cada minuto. Un
  rechazo `data.*` no se repite y espera a un funcionario (`revisar`).
- **Lo que se deshace antes del primer intento** nunca se envía (`resuelto`).

### Lo que se le consulta a AMS

Las pantallas leen AMS con `AMS\PropertyTax`, `AMS\Payroll` y `AMS\Content`, sobre
`AMS\Client`. Una respuesta es un 2xx con JSON. El silencio, un cuerpo vacío, una
redirección (nunca se sigue), una página, cualquier otro estado o un ajuste que
falta son una `ApiException`:

- **Una pantalla nunca muestra por eso una lista vacía**: muestra
  `ApiException::forStaff()`, que dice «AMS no responde…», o lo que dijo AMS cuando
  rechazó por algo que un funcionario puede revisar.
- **Solo AMS puede decir que no hay nada**: un 404 significa eso si trae un código
  `data.*` (`ApiException::isMissing()`). Cualquier otro 404 es una dirección
  equivocada o un AMS anterior.

### Lo que AMS lee

Además de las consultas anteriores, AMS pide:

| `GET api/` | Responde |
|---|---|
| `open-years.php` | `years`: los años sin bloquear en `admbloqueoanio`, del más reciente al más antiguo |
| `payroll-approvals.php?fiscal_year&month` | `approved` y `payrolls`: las nóminas del mes con una aprobación vigente |
| `bridge-records.php?kind&after&limit&since` | `items` y `next_after`: lo que este lado tiene del puente, por páginas (`RegistrosPuente`) |

Una consulta que falla es un error, nunca una lista vacía.

`bridge-records.php` es para la comparación diaria de AMS y no corrige nada. Una
página trae hasta `limit` registros (500, el máximo) después del número de
`after`, y la siguiente empieza en `next_after`; `since` es la fecha del
documento.

- `invoices`: las copias, con su `revision` y `synced_at`.
- `bookings`: todas las filas del registro. `debit` y `credit` salen de los
  comprobantes vigentes: de un recibo, lo que entró a su cuenta de banco o caja y
  lo que las demás cuentas tomaron por eso; de cualquier otro, los totales de su
  comprobante. `active` es falso cuando AMS lo reversó o cuando aquí se anularon
  todos sus comprobantes, caso en que `reversed_at` sigue vacío.
- `receipts`: los recibos de caja, también los anulados. `received` es el dinero
  y `amount` lo que pagó del documento. Uno anterior a `origen_tipo` dice lo que
  indiquen su tipo y su número, o nada si se registró para AMS. El de un abono a un
  acuerdo de este lado dice la factura autorizada que recaudó, que es lo que AMS conoce:
  `agreement_payment` es solo de los acuerdos de AMS.

### Estado del puente

`GET api/health.php` responde `contract`, `capabilities`, `database`,
`accounts.missing`, `period.open_today` (abierto para al menos un usuario) y
`outbox`. Ahí las cuentas faltantes, incluidas las de prescripciones,
exoneraciones y exenciones (conceptos 01 a 09), solo avisan, y una base caída
sigue siendo un 200 con `database: false`.

## Tenencia y conexiones

`App\Database` es la única fuente de conexiones: el inquilino sale del host de la
petición cuando `TENANCY_ENABLED=true`; si no, de `DB_*`; si no, de los archivos
`zxy` legacy. `conectar_v7()` delega en ella. Las clases de dominio reciben la
conexión (o un repositorio) por el constructor; nunca abren la suya ni leen
`$_SESSION`, `$_POST` o `$_GET`.

Con la tenencia activa, `DB_*` apuntan al registro central (`App\CentralDatabase`):
`php central-migrate` ejecuta las migraciones de `Database/Central/` y
`php register-tenant` agrega un inquilino. La fila del registro guarda además los
ajustes que son de cada inquilino y no de la instalación, leídos con
`Tenancy::setting()`:

- **Tokens del puente AMS.** `ams_token` (financiero -> AMS, `ams_service_token()`)
  y `ams_inbound_token` (AMS -> financiero, `ams_inbound_token_refusal()`).
  El token entrante reemplazado se sigue aceptando 24 horas
  (`ams_inbound_token_previous`, `_until` en UTC, escritos por
  `App\TenantAmsTokens`; las columnas se crean con `php central-migrate`).
  Mientras la columna del inquilino esté vacía, y siempre con la tenencia
  apagada, se usan `AMS_TOKEN` / `AMS_INBOUND_TOKEN` del `.env` de la
  instalación, como antes. `AMS_SCHEME`, `AMS_HOST` y `AMS_PORT` siguen en `.env`,
  comunes a todos los inquilinos: el subdominio del inquilino se antepone a
  `AMS_HOST` al ejecutar. Los tokens de un inquilino se fijan con
  `php ams-configure --tenant=<dominio> --token=<token> [--inbound-token=<valor>]`
  (`--tenant` es obligatorio con la tenencia activa; si el inquilino no tiene
  token entrante se genera uno y se conserva al repetir el comando; `.env` no se
  escribe), o en la pantalla "Puente AMS" (`administracion/sistema/ams-bridge/estado`),
  que edita los tokens del inquilino actual, los muestra ocultos hasta pulsar
  "Mostrar tokens" y puede regenerar el entrante. Con la tenencia apagada,
  `ams-configure` y esa pantalla escriben `.env` como siempre.
- **Cliente SSO.** `identity_client_id`, `identity_client_secret`,
  `identity_redirect_uri` e `identity_entity_id`, el cliente de inicio de sesión
  del inquilino contra el emisor de AMS, leídos por
  `App\Identity\Oidc\OidcClientConfig`. Cada uno recurre a su
  `IDENTITY_CLIENT_ID` / `_SECRET` / `_REDIRECT_URI` / `_ENTITY_ID` de `.env`
  mientras la columna esté vacía, y siempre con la tenencia apagada.
  `identity_mode` es el modo de ingreso propio del inquilino, e
  `IDENTITY_MODE` mientras esté vacío; `IDENTITY_ISSUER` sigue en `.env`, común a
  todos los inquilinos. Se fijan con `php identity-configure --tenant=<dominio>
  --client-id=<id> --client-secret=<secreto> --redirect-uri=<url>
  --entity-id=<ulid>` (todos obligatorios con la tenencia activa; `.env` no se
  escribe), o en la parte "Cliente SSO" de la pantalla "Puente AMS". Ver
  [identidad.md](identidad.md#un-cliente-por-inquilino).

Como `db_password`, estas columnas se guardan en texto plano.

## Componentes del framework

El código de framework hecho a mano (router, modelos, paginación, migraciones) se
reemplazará por paquetes de Illuminate, **un componente a la vez**. El router, el
contenedor y la validación ya están reemplazados; el componente de base de datos
está instalado y conectado, y las consultas pasan a él, módulo por módulo, con las
reglas de persistencia del ADR 0001.

| Hecho a mano hoy | Componente de Illuminate | Estado |
|---|---|---|
| `Librerias/core/Mysql.php`, `Conexion.php`, `Migrator.php`, `Migration.php`, `app/CentralMigrator.php`; `App\Query` en los módulos nuevos | `illuminate/database` (constructor de consultas, Eloquent, migraciones) con `support`, `collections` | **Instalado y conectado** (`DatabaseServiceProvider`: conexiones `tenant`, por defecto, y `central`, abiertas al primer uso, con las opciones PDO legacy). Eloquent para CRUD simple y route model binding (`make:model`); la migración de las consultas está en curso (unos 160 de los ~880 archivos de `modules/` ya usan `illuminate/database`; el resto sigue en `App\Query`/mysqli) |
| `Librerias/core/Paginacion.php`, `App\Pagination` | `illuminate/pagination` | Se decide junto con el de base de datos |
| `Librerias/core/Router.php`, `Controllers.php`, `Rutas/` (eliminados) | `illuminate/routing`, `http`, `container`, `events` | **Hecho** (vea [Enrutamiento](#enrutamiento)) |
| `Librerias/core/Views.php` | `illuminate/view` (Blade) | Después, sin decidir |
| validación ad hoc | `illuminate/validation`, `translation` | **Instalado** para el código nuevo: `Controller::validate()`, 422 con mensajes en español |
| `$_SESSION` nativo | `illuminate/session` | **No**: unos 2.300 archivos legacy leen `$_SESSION`; sigue nativo |

Restricciones que condicionan el despliegue:

- **mysqli vs PDO.** `App\Database::mysqli()`, `App\Query` y las pantallas de la raíz
  usan mysqli; los modelos MVC legacy (`Conexion`) e Illuminate usan PDO. Una
  transacción de mysqli y una de PDO no se pueden compartir. `ComprobanteStore` se une a
  la transacción de quien lo llama sobre la misma conexión mysqli, así que una
  escritura que toca comprobantes sigue en mysqli hasta que `ComprobanteStore` tenga su
  contraparte PDO. Una escritura nunca mezcla los dos drivers.
- **Tenencia.** La conexión PDO de un módulo se construye con
  `App\Database::configFor()`; la resolución del inquilino sigue en `App\Database`.
- **Controladores que hacen `echo` y `die`.** Los controladores legacy escriben la
  salida y llaman `die()`; el router de Illuminate espera objetos de respuesta. El
  `App\Http\Controllers\Controller` base devuelve un `LegacyOutputResponse` cuyo
  send() no hace nada, así que los encabezados, el estado y el cuerpo que escribió
  la acción quedan como están.
- **Funciones globales.** `illuminate/support` define funciones globales (`env`,
  `collect`, `value`, `tap`, `with`…). financiero ya no define `env`:
  `app/Helpers.php` carga `.env` en el repositorio `Env` de Illuminate y todo lee
  con el `env()` de Illuminate. También define `app()`, `base_path()`, `route()`,
  `url()` y `abort()`, pero no `view()` (`comun.inc`), `validator()`
  (`Librerias/core/Helpers.php`) ni `redirect()` (una función anidada en
  `cont-buscacomprobantes.php`), que el código legacy ya define.
- **Versiones en bloque.** Todos los paquetes `illuminate/*` se mantienen en la misma
  versión mayor (`^13.0`).

## Antiguo código `App\<Modulo>`

`App\Accounting`, `App\Treasury`, `App\Budget`, `App\Planning`,
`App\Contracting` y `App\Inventory` eran la lógica de negocio escrita cuando
`app/` era el hogar de la capa de dominio. Como decidió el
[ADR 0001](adr/0001-estructura-de-modulos.md), pasaron a `Modules\<Modulo>` en
diciembre de 2026, con los nombres en español del [glosario](nombres-e-idioma.md):

- cada módulo se movió en dos commits propios: `php artisan modules:move
  <Modulo>` (el `git mv` y el cambio de namespace) y luego `modules:move
  <Modulo> --names` (los nombres de clase); `modules:verify` probó que ninguno
  cambió nada más que nombres (cada archivo PHP comparado por tokens, con las
  referencias de clase resueltas) y que ningún nombre de clase del repositorio
  apunta a un archivo que no existe;
- orden: Contratacion, Almacen, Planeacion, Presupuesto, Contabilidad,
  Tesoreria; Contabilidad se movió entera y no por lotes, porque el verificador
  la cubrió en un solo paso;
- `Audit`, `Home`, `Help`, `Users`, `Navigation` y las carpetas técnicas
  se quedan en `app/` como núcleo, en inglés;
- los commits, ADR y revisiones anteriores usan los nombres en inglés;
  `app/Console/Rename/Glossary.php` relaciona cada clase vieja con la nueva.

## Retirar lo legacy

Desde diciembre de 2026 las páginas reemplazadas se eliminan junto con los
backends que solo ellas usaban; el historial de git conserva lo que hacían. Las
páginas raíz retiradas antes (`RETIRED`) se eliminaron el 2026-12-20, salvo las
pantallas bloqueadas de predial que el menú todavía abre en solo lectura. El
procedimiento completo está en [migrar-una-pantalla.md](migrar-una-pantalla.md).

## Estado de adopción

El estándar es una meta. Esto es lo que es cierto hoy, para que nadie dé por
conectado lo demás:

| Pieza | Estado |
|---|---|
| Núcleo `app/`, `ams/`, `api/` | Existen y funcionan |
| Código de dominio `App\<Modulo>` (en inglés) | **Ya no existe**: pasó a `modules/` en diciembre de 2026 |
| Controladores movidos + `Vistas/` + Vue | Existen y así se construyeron las pantallas recientes; ahora son legacy (controladores, cuerpo sin cambios) / transitorios (vistas) |
| Carpeta `modules/` y entrada PSR-4 `"Modules\\": "modules/"` | **Hecho.** En `composer.json`, `lint`, `lint:check` y `rector.php`; tiene los seis dominios de negocio |
| Router, contenedor y controladores | **Hecho.** `App\Foundation\Application` con providers, `App\Http\Kernel` con middleware, illuminate/routing con parámetros con nombre, inyección de dependencias, route model binding y `Route::resource`; las 216 clases de `Controladores/` están en `app/Http/Controllers/` (junto con los controladores nuevos), cada una con su opción de menú en un middleware; las URLs automáticas `/<Carpeta>/<Clase>/<método>` funcionan con el fallback. `tests/Unit/Http/Routing/RoutingTest.php` obliga a cada URL conocida a dar lo mismo que el router viejo o una corrección deliberada |
| `illuminate/database`, `validation` | **Instalados y conectados**; las consultas se mueven a `illuminate/database` módulo por módulo, y las que aún no se movieron siguen en mysqli/`App\Query` |
| `artisan` (`App\Console`) | **Hecho.** `./sail php artisan list`; generadores de la estructura de `modules/`, en lugar del `tools/scaffold` eliminado ([ADR 0001](adr/0001-estructura-de-modulos.md)). `make:controller --route=` registra la ruta, `--resource [--model=]` un `Route::resource`; `make:model` escribe un modelo Eloquent en la carpeta de una funcionalidad |
| Paso de `App\<Modulo>` → `Modules\<Modulo>` | **Hecho** (diciembre de 2026) con `modules:map`, `modules:move` y `modules:verify`; ver [Antiguo código `App\<Modulo>`](#antiguo-código-appmodulo) |

Orden: los traslados de módulos ya están hechos (la entrada PSR-4, `modules/`,
`artisan`, el router e `illuminate/database` también); lo que sigue es pasar las
consultas que quedan en mysqli/`App\Query` al constructor de consultas con las
reglas de persistencia del ADR 0001. Hasta que eso termine, corrija las
funcionalidades existentes donde están y pregunte antes de empezar un módulo
nuevo.
