# Ingresos predial (buscar, crear y editar)

Esta guía describe las pantallas **Tesorería › Recursos › Menú de Ingresos ›
Predial** (`/tesoreria/ingresos/predial/buscar`, `crear` y `editar/{codigo}`),
que reemplazan `teso-buscaingresosPredial.php`, `teso-ingresosPredial.php` y
`teso-editaingresosPredial.php`.

## Qué hace

Administra los códigos de ingreso de predial (`tesoingresos_predial`) y su
detalle contable (`tesoingresos_predial_det`): con qué concepto contable,
cuenta presupuestal, cuenta clasificadora, fuente y porcentaje se contabiliza
cada código.

- **Buscar** lista los códigos, filtra por código o nombre, activa o desactiva
  un código y exporta la lista a Excel. Doble clic (o **Editar**) abre editar;
  al volver, el código editado queda en negrilla (`?idcta=`).
- **Crear** guarda un código nuevo con su nombre y sus líneas.
- **Editar** cambia el nombre y reemplaza las líneas del código; las flechas
  van al código anterior o siguiente.

Permisos: ver y exportar piden lectura de la opción `tesoreria/ingresos/menu`
(Menu de Ingresos, la única que abre estas pantallas); crear, editar y el
interruptor de estado piden escritura.

### Relación con AMS

Los recibos de predial que llegan de AMS se contabilizan con los códigos
`01`–`04` (`ContabilizacionReciboCaja::incomeCode()`) y con las líneas de la
**última vigencia** del código en `tesoingresos_predial_det` (concepto, cuenta
presupuestal y fuente). La caja (`teso-recibocaja`) y el reflejo leen lo mismo.
Por eso:

- **Editar en la última vigencia** (o en una más nueva) cambia con qué se
  contabilizan los recibos de AMS desde ese momento.
- **Editar en una vigencia anterior** a la última no cambia nada de lo que se
  contabiliza (así lo hacía la página legacy); la pantalla lo avisa.
- **Activar o desactivar** un código no cambia nada de lo que se contabiliza:
  nadie lee `tesoingresos_predial.estado` fuera de esta pantalla.

## Reglas

| Regla | Detalle |
|---|---|
| Filas de buscar | Solo las de `estado` no vacío, ordenadas por `codigo` como texto (`01`, `10`, `9`, `P07`). |
| Filtro | `CONCAT_WS(' ', codigo, nombre) LIKE '%texto%'`, el texto tal cual (sin recortar espacios); `%` y `_` funcionan como comodines. |
| Presupuesto y concepto en buscar | Primera línea guardada (menor `id_det`) con `estado = 'S'` y `modulo = 4`, sin importar la vigencia. |
| Códigos bloqueados | `01`, `02`, `03`, `P07`, `P64` muestran un candado y no se pueden activar ni desactivar. La comparación es la de PHP `==`: `1` o `003` también quedan bloqueados. `04` no está bloqueado. |
| Código nuevo | El mayor código numérico (los que empiezan por letra no cuentan) más uno, con cero a la izquierda si es de un dígito: `01`…`09`, `10`. Se asigna al guardar. |
| Tipo | Siempre C (compuesto), el único que ofrecía la legacy. |
| Línea | Obligatorios el concepto contable (conceptos PR de tesorería) y el porcentaje (número de hasta 5 caracteres). La cuenta presupuestal, la cuenta clasificadora (según el clasificador programado de la cuenta) y la fuente son opcionales, como en la legacy. Los porcentajes no se suman ni se limitan a 100. |
| Lo que carga editar | Las líneas del módulo 4 de la última vigencia del código (contando líneas de cualquier módulo para saber cuál es la última), en cualquier estado, ordenadas por cuenta presupuestal. |
| Lo que guarda editar | Actualiza el nombre, borra las líneas tipo C del código en la vigencia del usuario (`vigencia_usuarios()`) y escribe las del formulario en esa vigencia, con estado S. Las demás vigencias quedan como estaban. |
| Lo que guarda crear | El código con estado S y sus líneas en la vigencia del usuario. |
| Auditoría | Crear guarda lo creado con sus líneas; editar guarda el cambio de nombre y las líneas agregadas y eliminadas; el interruptor guarda «Estado: Activo → Inactivo». |

## Dónde vive el código

- Dominio: `modules/Tesoreria/ImpuestoPredial/Ingresos/` (`IngresoPredial`,
  `IngresoPredialSearch`, `IngresoPredialRepository`, `IngresoPredialDetalle`,
  `IngresoPredialForm`, `IngresoPredialLinea`, `IngresoPredialCatalog`,
  `IngresoPredialRecorder`, `IngresoPredialSpreadsheet`, `InvalidIngresoPredial`).
  El catálogo reutiliza las búsquedas de clasificadores y fuentes de
  `Modules\Tesoreria\RetencionPago\RetencionPagoCatalog`.
- Controlador: `app/Http/Controllers/Tesoreria/Ingresos/IngresosPredialController.php`.
- Rutas: `routes/tesoreria.php`.
- Vistas: `Vistas/Tesoreria/Ingresos/Predial/` (`buscar.php`, `crear.php`,
  `editar.php`, `_formulario.php`).
- Vue: `assets/js/Tesoreria/Ingresos/ingresos_predial.js`.
- Pruebas: `tests/Unit/Modules/Tesoreria/ImpuestoPredial/Ingresos/`.

## Endpoints

| Método | Ruta | Entrada | Salida |
|---|---|---|---|
| GET | `tesoreria/ingresos/predial/buscar` | `idcta`, `filtro` (opcionales) | Buscar |
| GET | `tesoreria/ingresos/predial/crear` | | Crear |
| GET | `tesoreria/ingresos/predial/editar/{codigo}` | | Editar |
| POST | `…/busqueda` | `texto` | `{status, data: [{code, name, budget_account, concept, income_type, status, locked}], puede_escribir}` |
| POST | `…/estado` | `codigo`, `estado` (S o N) | `{status, msg}` |
| POST | `…/excel` | `texto` | `ingresos_predial.xlsx` |
| POST | `…/datos-iniciales` | | `{status, conceptos, clasificadores, vigencia, siguiente}` |
| POST | `…/cuentas` | `buscar` | `{status, data: [{code, name, selectable}]}` |
| POST | `…/cuenta` | `codigo` | `{status, cuenta, clasificador}` |
| POST | `…/clasificadoras` | `clasificador`, `buscar` o `codigo` | `{status, data}` o `{status, cuenta}` |
| POST | `…/fuentes` | `buscar` o `codigo` | `{status, data}` o `{status, fuente}` |
| POST | `…/datos` | `codigo` | `{status, ingreso: {code, name, status, year, locked, lines}, vecinos}` |
| POST | `…/guardar` | `nombre`, `lineas` (JSON) | `{status, msg, codigo}` |
| POST | `…/actualizar` | `codigo`, `nombre`, `lineas` (JSON) | `{status, msg, codigo}` |

## Enlaces viejos

- `teso-buscaingresosPredial.php`, `teso-ingresosPredial.php` y
  `teso-editaingresosPredial.php` se eliminaron. Ninguna opción del menú las
  abría: la entrada **Predial** del menú de ingresos abre ahora
  `tesoreria/ingresos/predial/buscar`, y el doble clic sobre una línea de
  predial en ver recibo de caja abre `tesoreria/ingresos/predial/editar/{codigo}`.
- Los selectores legacy (`cuentasppto-ventana1.php`, `cuin-ventana.php`,
  `fuentes-ventana1.php`…) se quedan: otras pantallas los usan.

## Cómo se verificó la paridad

En tres copias de tenant (cubarral_alcal, san_juan_alcal, santa_rosalia_alcal):

- **Buscar**: la consulta legacy y `IngresoPredialRepository::search()` con 16
  filtros por tenant (vacío, `0`, `01`, `1`, `imp`, `rural`, `04 imp`, espacio,
  `_`, `%`, `Á`…): 48 combinaciones, mismas filas, orden, columnas y candados,
  0 diferencias.
- **Editar**: la carga legacy y `find()` en los 12 códigos: mismas líneas
  (cuenta, porcentaje, concepto, clasificadora, fuente), 0 diferencias. El
  código siguiente de crear coincide en los tres tenants.
- **AMS**: sobre una copia desechable de las tablas, cada código se abrió y se
  guardó sin cambios en su última vigencia; lo que lee
  `ContabilizacionReciboCaja::incomeConcepts()` quedó igual en los 12 códigos
  (27 verificaciones en total, 0 diferencias).

Las pruebas `IngresoPredialRecorderTest` comprueban con qué contabilizaría AMS
después de crear, de editar en la última vigencia, en una nueva y en una
anterior, y después de desactivar `04`.

Peculiaridades que se mantienen a propósito, cada una con su prueba:

- Presupuesto y concepto de buscar salen de la primera línea guardada,
  normalmente de una vigencia vieja y no de la que usa la contabilización
  (`test_quirk_budget_account_and_concept_come_from_the_first_stored_active_line_not_the_latest_year`).
- `modulo = 4` compara texto con número: una línea con módulo `04` cuenta
  (`test_inactive_lines_and_other_modules_are_skipped_and_a_module_stored_as_04_counts`).
- El filtro no recorta espacios ni escapa comodines
  (`test_quirk_the_text_is_not_trimmed_and_its_wildcards_are_not_escaped`).
- Candado con `==` (`test_quirk_a_numeric_code_equal_to_a_locked_one_is_locked_too`).
- Tipo de ingreso sensible a mayúsculas
  (`test_quirk_the_income_type_label_is_case_sensitive_and_normal_otherwise`).
- La última vigencia de editar cuenta líneas de cualquier módulo
  (`test_quirk_the_latest_year_counts_lines_of_any_module`).
- Editar en una vigencia anterior a la última no cambia lo que se contabiliza
  (`test_quirk_editing_in_a_year_older_than_the_latest_changes_nothing_ams_posts_with`).

Las pantallas (controlador, vistas y Vue) no se probaron en el navegador.

## Diferencias con las páginas legacy

- **Permisos**: las páginas legacy no revisaban permisos; ahora ver pide
  lectura y crear, editar y cambiar el estado piden escritura de la opción
  Menu de Ingresos.
- **Validación en el servidor**: concepto PR, porcentaje numérico, cuenta
  presupuestal existente en la última versión del catálogo, cuenta
  clasificadora del clasificador de la cuenta y fuente existente. La legacy no
  validaba nada en el servidor.
- **Vigencia**: crear guarda las líneas en la vigencia del usuario (la legacy
  las dejaba sin vigencia), y ninguna de las dos guarda si el usuario no tiene
  vigencia asignada (la legacy escribía líneas con vigencia vacía).
- **Concepto que no es PR**: editar conserva el código del concepto guardado;
  la legacy lo dejaba vacío y al guardar lo borraba.
- **Precios**: ya no se escribe `tesoingresos_predial_precios`. Ninguna de las
  dos pantallas tenía campo de precio (todos los guardados son 0), el insert
  de crear fallaba siempre y nada más lee esa tabla.
- **Código nuevo**: se numera al guardar, dentro de la transacción, no al abrir
  el formulario.
- **Después de guardar**: crear y editar abren editar del código guardado; la
  legacy volvía a un crear en blanco o se quedaba en la página.
- **Códigos bloqueados**: también se rechazan en el servidor; la legacy solo
  ocultaba el interruptor. Cambiar al estado que ya tiene no escribe nada.
- **Auditoría**: crear, editar y el cambio de estado quedan en `auditoria` con
  su detalle; la legacy no registraba nada.
- **Excel**: exporta los ingresos de predial encontrados. El botón legacy
  enviaba a `teso-buscaingresosexcel.php`, que exporta los ingresos generales
  (`tesoingresos`).
- **Lista**: sin paginación; se muestran todos los códigos y el filtro se
  aplica al escribir. Se agregó la columna Estado.
- **Quitado**: el botón Agenda, las funciones sin botón `anular()` /
  `activar()` y el cambio de cuenta o clasificadora por doble clic sobre una
  línea guardada (se elimina la línea y se agrega de nuevo). **Duplicar
  pantalla** abre la misma pantalla; en la legacy usaba una variable sin
  definir.
