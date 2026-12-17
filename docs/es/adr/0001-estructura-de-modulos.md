# ADR 0001: Estructura de módulos, persistencia y herramientas

La versión en inglés está en [../../adr/0001-module-structure.md](../../adr/0001-module-structure.md).

- **Estado:** Aceptado (2026-12-17; propuesto el 2026-12-16). La parte de herramientas (artisan, reglas de Rector movidas) está hecha. Decidido el 2026-12-17: `illuminate/routing` reemplaza por completo al router legacy, todas las clases de `Controladores/` pasan a `app/Http/Controllers/`, las URLs automáticas viejas siguen funcionando con un `Route::fallback`, y `App\<Modulo>` se mueve módulo por módulo. El reemplazo del router está hecho (2026-12-17). El avance está en el [estado de adopción](../arquitectura.md).
- **Quién decide:** quienes mantienen financiero.
- **Reemplaza:** los puntos abiertos "Eloquent models: open" y "las plantillas de `tools/scaffold` deben actualizarse" de [arquitectura.md](../arquitectura.md).

## Contexto

financiero es una aplicación PHP legacy que se reemplaza pantalla por pantalla y
que al final se migrará a AMS (una aplicación Laravel cuya regla es usar nombres
de dominio en inglés). Hoy conviven tres esquemas: el MVC legacy
(`Controladores/`, `Modelos/`, `Vistas/`), unas 2.400 pantallas en la raíz y el
código de dominio en `App\<Modulo>` (≈560 archivos) que pasará a
`modules/<Modulo>/`. Había que fijar cómo se organiza `modules/`, si usa un ORM,
dónde vive la capa HTTP y qué herramienta genera el código nuevo.

## Decisión

| Tema | Decisión |
|---|---|
| Agrupación | **Por funcionalidad**: `modules/<Modulo>/<Funcionalidad>/`. Sin carpetas por rol (`Models/`, `Repositories/`) a nivel de módulo. |
| Módulos | Uno por prefijo de archivo legacy (`teso-` → `Tesoreria`, `cont-` → `Contabilidad`, `plan-` → `Planeacion`…). |
| Idioma | Dominio en español, roles en inglés ([nombres-e-idioma.md](../nombres-e-idioma.md)). Al pasar a AMS se renombra a inglés, con el glosario como mapa del codemod. |
| Entidades | Viven en la carpeta de la funcionalidad, junto a las clases que las usan. |
| Persistencia | **Query builder por defecto** (repositorios, reportes). **Eloquent solo para un CRUD simple de una tabla.** Lo que escribe comprobantes sigue en mysqli con `VoucherStore`. Una escritura nunca mezcla mysqli y PDO. |
| Acceso entre módulos | Por el lector o servicio del módulo dueño. Nunca las tablas ni los modelos de otro módulo. |
| Capa HTTP | `illuminate/routing`; controladores en `app/Http/Controllers/<Modulo>/`; rutas en `routes/<modulo>.php` en la raíz. |
| Presentación | `Vistas/` y `assets/js/` se quedan donde están. |
| `App\<Modulo>` existente | Pasa a `Modules\<Modulo>` módulo por módulo, cada movimiento en un commit propio de `git mv` y cambio de namespace. |
| MVC legacy | Congelado. Primero se migran las pantallas de `Controladores/` + `Modelos/` + `Vistas/`, y después las de la raíz. |
| Herramientas | `./sail php artisan` (illuminate/console) reemplaza a `tools/scaffold`; se elimina `tools/`; las reglas de Rector viven en `app/Console/Rector/`. |

## Estructura, con ejemplos

Los nombres son ilustrativos.

```
modules/Tesoreria/RecaudoPorClasificar/      escribe comprobantes: mysqli, sin Eloquent
  RecaudoSearch.php  Recaudo.php  RecaudoRepository.php
  RecaudoRecorder.php  InvalidRecaudo.php  RecaudoPdf.php
app/Http/Controllers/Tesoreria/RecaudoPorClasificarController.php
routes/tesoreria.php
tests/Unit/Modules/Tesoreria/RecaudoPorClasificar/

modules/Contabilidad/BalanceDePrueba/        reporte de solo lectura: query builder
  BalanceDePruebaFilters.php  BalanceDePruebaRow.php
  BalanceDePruebaReport.php  BalanceDePruebaSpreadsheet.php
app/Http/Controllers/Contabilidad/BalanceDePruebaController.php

modules/Almacen/Bodega/                      CRUD simple de una tabla: Eloquent
  Bodega.php (extiende Model: $table, $timestamps = false, casts)
  BodegaRequest.php  InvalidBodega.php
app/Http/Controllers/Almacen/BodegaController.php
```

El controlador y la ruta nunca van dentro de `modules/`. Una carpeta de
funcionalidad solo tiene los roles que necesita
([guia-codigo-nuevo.md](../guia-codigo-nuevo.md)).

## Por qué carpetas por funcionalidad y no por rol

- La unidad de trabajo es la migración de una pantalla con su prueba de
  paridad, no una entidad: una carpeta de funcionalidad es un pull request, un
  `git mv`, un retiro.
- Hoy no hay ORM. La mayoría de las clases son objetos de valor de solo lectura
  y consultas escritas para reproducir particularidades legacy; una carpeta
  `Models/` compartida tendría poco que guardar y invitaría al "modelo gordo por
  tabla" de `Modelos/` y `Models/`.
- Una carpeta por rol en cada módulo mezcla todas las pantallas del módulo y
  dispersa los archivos de una pantalla, lo que hace propenso a errores retirarla.
- El rol ya está en el nombre de la clase (`…Repository`, `…Recorder`); la
  carpeta lo repetiría.

Costo: es menos familiar que `app/Models` de Laravel. Una funcionalidad que pase
de unos diez archivos puede tener subcarpetas por rol dentro; es una decisión
local, no un cambio de esta decisión.

## Reglas de persistencia

1. Query builder (`illuminate/database`, planeado) por defecto. Mientras no esté
   instalado, `App\Query` sobre mysqli.
2. Eloquent solo cuando la funcionalidad es crear, leer, actualizar y borrar de
   una sola tabla. Definir `$table`, `$primaryKey`, `$timestamps = false` y casts
   para las columnas legacy; exponer nombres de negocio con accessors.
3. `comprobante_cab` y `comprobante_det` se escriben solo con
   `App\Accounting\Voucher\VoucherStore`. Si llegan a tener modelos, son de solo
   lectura (rechazan `save()` y `delete()`).
4. Una transacción mysqli y una PDO no se pueden compartir: una funcionalidad es
   toda de una o de la otra, y las pantallas legacy que escriben las mismas
   tablas siguen en mysqli.
5. La conexión PDO sale de `App\Database::configFor()` para que el tenant se
   siga resolviendo en un solo lugar.

## Herramientas: artisan

`./sail php artisan` ejecuta una pequeña aplicación `illuminate/console`
(`App\Console\Kernel`, sin framework detrás). Sus comandos generan la estructura
de arriba y nada más:

| Comando | Crea |
|---|---|
| `make:feature <Modulo> <Funcionalidad> <Nombre> [--recorder] [--report]` | entidad, filtros, repositorio, excepción (y recorder, reporte) con sus pruebas |
| `make:entity`, `make:filters`, `make:repository`, `make:recorder`, `make:report`, `make:exception` | una clase de ese rol y su prueba |
| `make:controller <Modulo> <Pantalla> [--option=<opción de menú>] [--route=<url>]` | `app/Http/Controllers/<Modulo>/<Pantalla>Controller.php` y su ruta en `routes/<modulo>.php` |

Los nombres van en PascalCase sin tildes; nada se sobrescribe sin `--force`. Las
plantillas están en `app/Console/stubs/`. El `tools/scaffold` anterior generaba
`Controladores/` + `Modelos/`, el patrón que esta decisión retira. Se eliminó
`tools/`: las reglas de Rector pasaron a `app/Console/Rector/`
(`App\Console\Rector`, configuraciones en `app/Console/Rector/config/`) y los
scripts de mantenimiento puntuales y `phpspreadsheet-migrate.sh` se borraron
(quedan en el historial de git).

## Consecuencias

- `illuminate/console` (y sus dependencias) es ahora una dependencia de
  producción. `illuminate/routing` está instalado y reemplazó al router legacy;
  `illuminate/database` sigue por instalar y verificar con
  `composer require --dry-run`.
- `modules/` contiene carpetas de funcionalidad; nada crea una carpeta
  `Models/`, `Repositories/` o `Services/` a nivel de módulo.
- El controlador generado extiende `App\Http\Controllers\Controller`, la base
  de los controladores movidos.
- `CLAUDE.md` y las guías describen la misma estructura; reciben un enlace a
  esta decisión y a artisan, y el resto se actualiza cuando la primera pantalla
  confirme la estructura.

## Puntos abiertos

1. **Modelos dentro de la carpeta de la funcionalidad vs "otros módulos van por
   un lector".** Un modelo Eloquent en `Almacen/Bodega/` aún puede importarlo otro
   módulo. Hay que hacerlo cumplir con una prueba de arquitectura que falle ante
   un import entre módulos, o será solo una convención.
2. **Un modelo por tabla.** Con "Eloquent solo para CRUD simple", la mayoría de
   las tablas no tiene modelo. Si cada tabla debe tener uno, las tablas
   compartidas (`terceros`, `cuentas`, `vigencias`) necesitan un dueño,
   probablemente un `Modules\Comun` compartido.
3. **Dos renombres.** Nombres en español ahora y en inglés en AMS implican un
   codemod después; el glosario de `nombres-e-idioma.md` debe mantenerse completo.
4. **Clase base del controlador.** Resuelto: `App\Http\Controllers\Controller`
   (extiende `Illuminate\Routing\Controller`) conserva lo que hacía la clase legacy
   `Controllers` (`$this->view`, `$this->model`, load()) para los controladores
   movidos; los nuevos también la extienden.
