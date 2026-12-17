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
| Núcleo compartido | `app/` | `App\` | Código técnico sin reglas de negocio: `Database`, `Query`, `Env`, `Request`, `Storage`, `Pdf`, `Spreadsheet`… nombres en inglés | Sí, poco |
| Cascarón HTTP | `app/Http/Controllers/<Modulo>/` | `App\Http\Controllers\<Modulo>\` | Controladores estilo Laravel: leen la petición, revisan el permiso, llaman clases de `Modules\` y responden | Sí, delgado |
| Puente con AMS | `ams/` | `AMS\` | Cliente de AMS, login embebido, alojamiento de módulos | Sí |
| API JSON | `api/` | — | Endpoints que llama AMS (`api/cash-receipt.php`…) | Sí, delgados |
| Transitorio | `Rutas/`, `Vistas/`, `assets/js/`, el archivo de menú `Librerias/services/Navegacion/Utiles/Variables.php` | — | Registro de rutas, vistas, archivos Vue y entradas de menú de las pantallas nuevas | Sí, por ahora; solo registro y presentación |
| Pruebas | `tests/` | `Tests\` | Pruebas PHPUnit de todo lo anterior | Sí |
| Legacy | `Controladores/`, `Modelos/`, `Models/`, `Helpers/`, `Interfaces/`, `FunctionsAux/`, `Controllers/`, `Librerias/core`, pantallas `*.php` de la raíz, `*.inc`, carpetas por pantalla (`tesoreria/`, `presupuesto_ccpet/`…) | — | La aplicación vieja | **No**: puede llamar a `modules/` y `app/`, no debe crecer |

Dos cosas que hay que tener claras:

- **`Rutas/` y `Vistas/` son transitorias; `Controladores/` es legacy.** Las rutas y
  vistas de las pantallas nuevas todavía viven en `Rutas/` y `Vistas/` por ahora,
  hasta que un `routes/` y un `resources/views` estilo Laravel las reemplacen.
  `Controladores/` (clases globales, SQL en el controlador, archivos de modelo en
  `Modelos/`) es el patrón viejo y no se extiende: los controladores nuevos van en
  `app/Http/Controllers/`.
- **`app/` ya no es el hogar de la lógica de negocio.** Lo era antes de `modules/`.
  Las carpetas `App\Accounting`, `App\Treasury`, `App\Budget`, `App\Planning`,
  `App\Contracting`, `App\Inventory`, `App\Home`… existentes tienen lógica de
  negocio con nombres de módulo en inglés; vea
  [Código `App\<Modulo>` existente](#código-appmodulo-existente).

## Flujo de una pantalla nueva (meta)

```
navegador ── GET /tesoreria/informes/recaudos-por-clasificar
   │          Rutas/tesoreria.php  registra la URL para
   │          App\Http\Controllers\Tesoreria\ReporteRecaudosPorClasificarController::reporte
   ▼
Router ── instancia el controlador con namespace y llama reporte()
   │        checkPermiso('r', '<opción de menú>'), arma $data, muestra la vista
   ▼
Vistas/Tesoreria/…/reporte.php ── headerAdmin($data) … HTML + directivas Vue … footerAdmin($data)
   │        $data['js'] apunta a assets/js/Tesoreria/…/reporte_recaudos_por_clasificar.js
   ▼
Vue 3 ── fetch POST <ruta de getReporte>
   ▼
Controller::getReporte() ── Modules\Tesoreria\RecaudoPorClasificar\ReporteRepository(…)->rows(ReporteFilters::fromInput($_POST))
   ▼
JSON {status, data, total}  (o {status: false, msg: "…"}, que se muestra con Swal)
```

- **Rutas:** se registran en `Rutas/<modulo>.php`. Registrar un controlador *con
  namespace* necesita un cambio al router que todavía no existe (vea el
  [Estado de adopción](#estado-de-adopción)); cada endpoint, incluidos los que
  llama Vue, tiene su propia ruta explícita.
- **Controlador:** delgado, en `App\Http\Controllers\<Modulo>\`, llamado
  `<Pantalla>Controller`. Sesión, revisión del permiso (`checkPermiso()` de la
  **opción de menú** de la que cuelga la pantalla) y respuesta. Sin SQL ni reglas de
  negocio.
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

## Endpoints JSON para AMS (`api/`)

Un script por endpoint: carga `vendor/autoload.php` y `comun.inc`, apaga
`display_errors` para que los avisos legacy no dañen el cuerpo, llama
`ams_require_inbound_token()`, valida la entrada (422 si es mala), llama clases de
`modules/` y responde con `App\Http\JsonResponse::send()`. Los endpoints que escriben
comprobantes exigen `user_document` (ver [comprobantes.md](comprobantes.md)).
Impuesto predial e integración con AMS: [impuesto-predial.md](impuesto-predial.md),
[modulos-ams.md](modulos-ams.md).

## Tenencia y conexiones

`App\Database` es la única fuente de conexiones: el inquilino sale del host de la
petición cuando `TENANCY_ENABLED=true`; si no, de `DB_*`; si no, de los archivos
`zxy` legacy. `conectar_v7()` delega en ella. Las clases de dominio reciben la
conexión (o un repositorio) por el constructor; nunca abren la suya ni leen
`$_SESSION`, `$_POST` o `$_GET`.

## Componentes del framework

El código de framework hecho a mano (router, modelos, paginación, migraciones) se
reemplazará por paquetes de Illuminate, **un componente a la vez**. Solo el
componente de base de datos está decidido; nada de lo siguiente está instalado aún.

| Hecho a mano hoy | Componente de Illuminate | Estado |
|---|---|---|
| `Librerias/core/Mysql.php`, `Conexion.php`, `Migrator.php`, `Migration.php`, `app/CentralMigrator.php`; `App\Query` en los módulos nuevos | `illuminate/database` (constructor de consultas, migraciones) con `support`, `collections` | **Decidido, no instalado.** Modelos Eloquent: abierto. |
| `Librerias/core/Paginacion.php`, `App\Pagination` | `illuminate/pagination` | Se decide junto con el de base de datos |
| `Librerias/core/Router.php` | `illuminate/routing`, `http`, `container` | Después, sin decidir; por ahora un cambio mínimo al router propio |
| `Librerias/core/Views.php` | `illuminate/view` (Blade) | Después, sin decidir |
| validación ad hoc | `illuminate/validation` | Después, sin decidir |
| `$_SESSION` nativo | `illuminate/session` | **No**: 2.447 archivos legacy leen `$_SESSION`; sigue nativo |

Restricciones que condicionan el despliegue:

- **mysqli vs PDO.** `App\Database::mysqli()`, `App\Query` y las pantallas de la raíz
  usan mysqli; los modelos MVC legacy (`Conexion`) e Illuminate usan PDO. Una
  transacción de mysqli y una de PDO no se pueden compartir. `VoucherStore` se une a
  la transacción de quien lo llama sobre la misma conexión mysqli, así que una
  escritura que toca comprobantes sigue en mysqli hasta que `VoucherStore` tenga su
  contraparte PDO. Una escritura nunca mezcla los dos drivers.
- **Tenencia.** La conexión PDO de un módulo se construye con
  `App\Database::configFor()`; la resolución del inquilino sigue en `App\Database`.
- **Controladores que hacen `echo` y `die`.** Los controladores legacy escriben la
  salida y llaman `die()`; el router de Illuminate espera objetos de respuesta. El
  reemplazo del router los mantiene funcionando sin cambios (un método que no
  devuelve nada da una respuesta vacía después de su propia salida) y se verifica
  en el navegador.
- **Funciones globales.** `illuminate/support` define funciones globales (`env`,
  `collect`, `value`, `tap`, `with`…). financiero ya no define `env`:
  `app/Helpers.php` carga `.env` en el repositorio `Env` de Illuminate y todo lee
  con el `env()` de Illuminate. `view()` en `comun.inc` y `validator()` en
  `Librerias/core/Helpers.php` solo chocarían con las funciones del framework
  completo, que los componentes sueltos no definen. Vuelva a revisarlo al instalar.
- **Versiones en bloque.** Todos los paquetes `illuminate/*` se mantienen en la misma
  versión mayor (`^13.0`).

Los metadatos de Packagist indican que estos paquetes encajan con PHP `^8.5` y con
Symfony 8, que ya está en `composer.lock`, pero todavía no se ha corrido
`composer require --dry-run`.

## Código `App\<Modulo>` existente

`App\Accounting`, `App\Treasury`, `App\Budget`, … son la lógica de negocio escrita
cuando `app/` era el hogar de la capa de dominio. Como decide el
[ADR 0001](adr/0001-estructura-de-modulos.md), pasan a `Modules\<Modulo>`
**módulo por módulo**, con los nombres en español del [glosario](nombres-e-idioma.md):

- cada módulo (o lote de uno grande) se mueve en dos commits propios: primero el
  `git mv` y el cambio de namespace, luego los nombres de clase; ninguno cambia nada
  más, y una comparación de tokens lo prueba;
- orden: Contratacion, Almacen, Planeacion, Presupuesto, Contabilidad (por lotes,
  primero `Comprobante`), Tesoreria;
- `Audit`, `Home`, `Help`, `Users`, `Navigation`, `Ideal10` y las carpetas técnicas
  se quedan en `app/` como núcleo, en inglés;
- mientras un módulo no se haya movido: el código de negocio nuevo va en
  `modules/`, una funcionalidad nunca queda repartida entre `App\<Modulo>` y
  `Modules\<Modulo>`, y una corrección pequeña se queda donde está la
  funcionalidad.

## Retirar lo legacy

Las páginas reemplazadas se conservan, se marcan `RETIRED` y reenvían o responden
410; el procedimiento completo está en [migrar-una-pantalla.md](migrar-una-pantalla.md).
El código muerto o duplicado que se encuentre en otro sitio se marca igual y no se
borra.

## Estado de adopción

El estándar es una meta. Esto es lo que es cierto hoy, para que nadie dé por
conectado lo demás:

| Pieza | Estado |
|---|---|
| Núcleo `app/`, `ams/`, `api/` | Existen y funcionan |
| Código de dominio `App\<Modulo>` (en inglés) | Existe: ≈560 archivos, importados por ≈1.277 archivos legacy |
| Controladores delgados en `Controladores/` + `Rutas/` + `Vistas/` + Vue | Existen y así se construyeron las pantallas recientes; ahora son legacy (controladores) / transitorios (rutas, vistas) |
| Carpeta `modules/` y entrada PSR-4 `"Modules\\": "modules/"` | **Hecho.** En `composer.json`, `lint`, `lint:check` y `rector.php`; la carpeta solo tiene un `.gitkeep` hasta que llegue el primer módulo |
| Router y controladores | **Lo siguiente.** `illuminate/routing` reemplaza por completo a `Librerias/core/Router.php`; todas las clases de `Controladores/` pasan a `app/Http/Controllers/` (`App\Http\Controllers\…\XController`, sin cambiar su cuerpo); las rutas pasan de `Rutas/` a `routes/<modulo>.php`; las URLs automáticas viejas `/<Namespace>/<Clase>/<método>` siguen funcionando con un `Route::fallback` que resuelve igual, así que ningún archivo Vue ni entrada del menú cambia |
| `illuminate/database` y compañía | **No instalados**, compatibilidad sin verificar |
| `artisan` (`App\Console`) | **Hecho.** `./sail php artisan list`; generadores de la estructura de `modules/`, en lugar del `tools/scaffold` eliminado ([ADR 0001](adr/0001-estructura-de-modulos.md)). El controlador generado necesita el cambio del router |
| Paso de `App\<Modulo>` → `Modules\<Modulo>` | Decidido, no iniciado: módulo por módulo con comandos de artisan (mapa del glosario, `RenameClassRector` de Rector, verificación por tokens); ver [Código `App\<Modulo>` existente](#código-appmodulo-existente) |

Orden: ahora el reemplazo del router (la entrada PSR-4, `modules/` y `artisan` ya
están), luego los traslados de módulos y después `illuminate/database` con las
reglas de persistencia del ADR 0001. Hasta que se reemplace el router, corrija las
funcionalidades existentes donde están y pregunte antes de empezar un módulo nuevo.
