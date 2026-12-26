# CDP básico

Esta guía describe la pantalla **Presupuesto › Gestión CDP › CDP básico**: qué
hace, dónde vive su código, cómo se verificó contra la página legacy que
reemplaza (`ccp-cdpbasico.php` y su `vue/presupuesto_ccp/ccp-cdpbasico.js`) y
qué comportamientos de esa página se conservan a propósito.

La migración **no cambia qué filas se escriben**. Un CDP creado o reversado aquí
deja en `ccpetcdp`, `ccpetcdp_detalle`, `ccpet_auditoria` y `auditoria` las
mismas filas que dejaba el legacy, con sus rarezas. Cada rareza tiene su propia
prueba, para que corregirla sea una decisión explícita de presupuesto. Las
diferencias deliberadas están en su propia sección.

## Qué hace

Ruta: `/presupuesto/procesos/cdp/basico/crear`. El tipo de movimiento elige el
formulario.

**La fecha** tiene **Ayer** y **Hoy** a un clic, y al lado se lee en palabras con los
límites que la pantalla conoce (`assets/js/Components/elegir_fecha.js`), también en
Ver cuando se puede editar. Presupuesto no revisa el periodo cerrado del usuario, así
que no dice si está abierto. **Se admite fecha desde…** muestra la del último
CDP activo o completo del año, si la entidad restringe las fechas: es la misma
regla del guardado (`FechaMinimaCdp`).

- **201 · Crear documento movimiento.** Se escriben fecha, solicita y objeto, y
  se agregan líneas. Cada línea tiene tipo de gasto, dependencia (sección
  presupuestal), medio de pago (CSF/SSF), vigencia del gasto, cuenta CCPET,
  fuente y valor. Para inversión (tipo de gasto 3) lleva además proyecto y
  programático. Los clasificadores CPC, DIVIPOLA y CHIP no afectan el saldo. El
  CPC solo se pide si la cuenta está programada con un clasificador de bienes
  (2) o de servicios (3), y siempre en el último nivel: un código de 5 dígitos
  que tiene códigos de 7 debajo no se puede escoger (ni en el árbol, ni en la
  búsqueda, ni al guardar); hay que bajar al de 7.
- **Agregar rubro** (también en la edición de rubros de Ver) es el panel de las
  modificaciones presupuestales, en tres pasos: 1) el tipo de gasto, en botones;
  2) el rubro, con clic para abrir el buscador o escribiendo el código completo
  (como se muestra según la parametrización o sin formato, p. ej.
  `2.1.1.01.01.001.01-1.2.1.0.00-16-1-CSF`); 3) los datos del rubro (fuente,
  dependencia, vigencia del gasto, medio de pago y saldo disponible), la cuenta
  CCPET si es de inversión, CPC, DIVIPOLA, CHIP y el valor, con **Agregar a la
  lista** y **Quitar**. El buscador lista los rubros con presupuesto inicial o
  alguna modificación en la vigencia, 25 por página, con su saldo para CDP;
  filtra mientras se escribe y por dependencia, vigencia del gasto, medio de
  pago y, en inversión, sector, programa y producto. Marca el rubro elegido y
  los que ya están en el detalle.
- **401 · Reversar documento total** y **402 · Reversar documento parcial.** Se
  escoge la fecha de reversión y el CDP, con doble clic para ver los CDP del año
  que tienen saldo. La fila del CDP muestra también la fecha y quién solicitó el
  CDP, y debajo aparecen el objeto del CDP y la descripción de la reversión. La
  pantalla muestra cada línea con su saldo y el valor a reversar, que por
  defecto es todo el saldo de la línea.
- **Tablas del detalle.** Las dos tablas (líneas agregadas y detalle a
  reversar) agrupan los clasificadores en cinco columnas. **Rubro** muestra el
  tipo de gasto y la cuenta, o el proyecto con su programático y su cuenta.
  Luego vienen **Fuente**, **Dependencia**, **Vigencia del gasto / medio de
  pago** y **Complementarios** (CPC, DIVIPOLA y CHIP). Antes eran once
  columnas.
- Al guardar se abre el CDP en `/presupuesto/procesos/cdp/ver/<cdp>?vigencia=<año>`
  (ver [cdp-ver.md](cdp-ver.md)). Antes se abría `ccp-cdpVisualizar.php`, que
  ahora redirige ahí.
- **Permisos:** la opción del menú es `ccp-gestioncdp`, la misma que revisaba
  la página legacy. Para abrir la pantalla y consultar se necesita `r`; para
  guardar o reversar, `w`.

## Reglas

**Saldo del rubro** (`SaldoRubroQuery`, port de `saldoPorRubro()` de
`vue/presupuesto_ccp/funcionesccp.inc.php`):

- funcionamiento y deuda: presupuesto inicial (`ccpetinicialgastosfun`, sin
  filtrar `area`) + adiciones − reducciones + traslados crédito −
  traslados contracrédito − (CDP 201 − reversiones `4%`);
- inversión: lo mismo, pero el inicial sale del proyecto
  (`ccpproyectospresupuesto_presupuesto`, `valorcsf` o `valorssf` según el
  medio de pago) y la cuenta no cuenta;
- cada componente se redondea a 2 decimales antes de sumar, y el total también.

**Saldo de un CDP** (`SaldoCdpQuery`, port de la función almacenada
`fx_ccpet_saldodisponibilidad`): CDP 201 − reversiones del CDP − RP 201 + RP
reversados. Cada suma usa `LIKE` por clasificador (`%` = todos) y
`fecha <= <fecha>`. La reversión siempre toma la fecha `<año>-12-31`.

**Crear:**

- el número es el mayor `consvigencia` 201 del año + 1 (`ConsecutivoCdp`). Se
  toma al guardar, con las filas bloqueadas, como primer paso de la
  transacción, y el que muestra la pantalla es solo informativo;
- con `configbasica.restriccion_fechas = 'S'`, la fecha no puede ser anterior a
  la del último CDP 201 del año en estado S o C;
- el valor de cada línea no puede pasar del saldo del rubro menos lo que ya
  tomaron las líneas anteriores del mismo rubro;
- dos líneas que solo difieren en DIVIPOLA, CHIP o valor son la misma línea, y
  se rechaza la segunda ("Detalle repetido");
- el CPC tiene que existir y empezar por el último dígito de la cuenta.

**Reversar:** el CDP tiene que tener saldo, cada valor tiene que estar entre 0
y el saldo de su línea, y el total tiene que ser mayor que cero (como en el
hotfix de master).

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Presupuesto/Cdp/`: `BusquedaRubroCdp` (buscador de rubros, sobre `Modificaciones\BusquedaRubroQuery`), `SaldoRubroQuery` y `SaldoRubroFilters` (saldo del rubro), `SaldoCdpQuery` y `LineaCdp` (saldo del CDP y de sus líneas), `CdpBasico`, `CdpBasicoLine` y `ReversionCdp` (lo que llega del formulario), `CdpBasicoRecorder` (crear y reversar), `CdpBasicoCatalog` (listas y búsquedas), `CdpReversibleQuery` (CDP con saldo), `AuditoriaCdp`, `InvalidCdpBasico` |
| Controlador | `app/Http/Controllers/Presupuesto/Procesos/Cdp/CdpBasicoController.php` |
| Rutas | `routes/presupuesto.php`, bajo `presupuesto/procesos/cdp/basico/` |
| Vista | `Vistas/Presupuesto/Procesos/Cdp/Basico/crear.php` y `_modales.php` |
| Vue | `assets/js/Presupuesto/Procesos/Cdp/cdp_basico.js` |
| Pruebas | `tests/Unit/Modules/Presupuesto/Cdp/` (`BusquedaRubroCdpTest`, `SaldoRubroQueryTest`, `SaldoCdpQueryTest`, `CdpBasicoRecorderTest`, `CdpBasicoCatalogTest`, `CdpReversibleQueryTest`, `CdpBasicoTest`, `ReversionCdpTest`) |

## Endpoints

`POST` a `/presupuesto/procesos/cdp/basico/<ruta>`. Guardar y reversar piden el
permiso `w`; el resto pide `r`. Una entrada inválida responde 422
`{status: false, msg, errors}`.

| Ruta | Recibe | Responde |
|---|---|---|
| `datos-iniciales` | `fiscal_year` | tipos de gasto, secciones, vigencias del gasto y número siguiente |
| `consecutivo` | `fiscal_year` | número siguiente |
| `cuentas` | `expense_type`, `keyword` | cuentas del tipo de gasto (última versión del CCPET) |
| `cuenta` | `expense_type`, `code` | la cuenta digitada (tiene que ser tipo C) y su clasificador CPC |
| `fuentes` | `account`, `expense_type`, `project`, `program` | fuentes de la línea |
| `nombre` | `catalog` (`fuente`, `proyecto`, `programatico`, `divipola`, `chip`, `cpc`), `code` | nombre del código digitado |
| `listado` | `catalog` (`proyecto`, `programatico`, `divipola`, `chip`), `keyword`, `fiscal_year`, `project` | filas del selector |
| `cpc` | `classifier` y `parent` (árbol) o `section` y `keyword` (búsqueda) | nodos del CPC |
| `saldo-rubro` | clasificadores de la línea | saldo del rubro |
| `rubros` | `fiscal_year`, `tipo_gasto`, `texto`, `rubro` (código completo), `page`, `per_page`, filtros (`dependencia`, `vigencia_gasto`, `medio_pago`, `sector`, `programa`, `producto`), `con_filtros` | una página de rubros con su saldo para CDP y, con `con_filtros`, las opciones de los filtros |
| `cdps-reversibles` | `fiscal_year`, `keyword` | CDP del año con saldo |
| `cdp` | `fiscal_year`, `cdp` | cabecera y líneas del CDP con su saldo |
| `guardar` | `date` (d/m/Y), `requested_by`, `purpose`, `lines` (JSON) | número del CDP |
| `reversar` | `movement_type` (401/402), `date`, `cdp`, `description`, `values` (JSON `{id_cdpdetalle: valor}`) | número del CDP |

## Enlaces viejos

- `ccp-cdpbasico.php` y `ccp-gestioncdp.php` (el menú Gestión CDP)
  redirigían a la pantalla nueva y se eliminaron el 2026-12-20. La opción del menú,
  que lleva los permisos de todas las pantallas de CDP, abre
  `/presupuesto/procesos/cdp/menu` (`CdpMenuController`).
- `vue/presupuesto_ccp/ccp-cdpbasico.js` (RETIRED) ya no lo carga nadie.
- `vue/presupuesto_ccp/ccp-cdpbasico.php` **sigue activo**: lo usan adición,
  reducción, traslados, auxiliar de gastos, ejecución presupuestal y RP básico.

## Cómo se verificó contra la página legacy

Las pruebas arman una base descartable con el esquema real de las tablas y modo
SQL no estricto, como producción.

Sobre la base de Cubarral (`cubarralalcal`) se compararon:

- **Saldos:** `saldoPorRubro()` contra `SaldoRubroQuery` en cada combinación de
  clasificadores que existe (353 de funcionamiento y 2.468 de inversión), y
  `fx_ccpet_saldodisponibilidad` contra `SaldoCdpQuery` en cada CDP 201 (al
  cierre del año y a su propia fecha) y en cada una de sus líneas (12.633
  comparaciones). En total fueron 15.454 comparaciones, con **0 diferencias**.
- **Escrituras:** en dos copias de las tablas, una con el backend legacy
  (`vue/presupuesto_ccp/ccp-cdpbasico.php?action=guardarCdp`) y otra con
  `CdpBasicoRecorder`, se repitió lo mismo: crear un CDP con una línea de
  funcionamiento y una de inversión con CPC, hacer dos reversiones parciales
  sobre el CDP 427 y una total. Las filas de `ccpetcdp`, `ccpetcdp_detalle`,
  `ccpet_auditoria` y `auditoria` quedaron **idénticas**.
- **Endpoints:** se consultaron por HTTP sobre Cubarral los datos iniciales,
  una cuenta, el saldo de un rubro, el CPC, los CDP con saldo y el detalle del
  CDP 427.

Falta probar la pantalla en el navegador: crear un CDP de funcionamiento y uno
de inversión, intentar guardar por encima del saldo y hacer una reversión
parcial y después una total.

## Comportamientos conservados

Vienen del legacy y **siguen igual**. Se listan para que presupuesto decida
cuáles corregir.

1. **Una reversión parcial también marca el CDP como reversado.** Toda fila de
   `ccpetcdp` del CDP, incluida la 201, queda en estado `R`
   (`test_a_partial_reversal_marks_every_row_reversed_and_writes_every_line`).
2. **La cabecera de la reversión se escribe una sola vez.** Lleva valor y saldo
   0 y el solicitante del CDP. Una segunda reversión parcial solo agrega líneas
   (`test_a_second_partial_reversal_only_adds_lines`).
3. **Una reversión escribe todas las líneas del CDP,** también las que reversan
   0. Una línea sin valor reversa todo su saldo
   (`test_a_line_left_out_reverses_its_whole_balance`).
4. **En la reversión total el valor también se puede editar.** "Total" solo
   cambia el tipo de movimiento (401).
5. **La línea guarda el nombre del tipo de gasto, cortado a 15 caracteres,** y
   no su id: "Servicio de la "
   (`test_a_line_stores_the_expense_type_name_cut_to_fifteen_characters`).
6. **Al crear, `detalle_sectorial` no se escribe** (queda vacío), como antes.
   En la reversión sí se copia (ver la diferencia 8).
7. **La auditoría general nombra la opción con `ucfirst(strtolower())`,** que
   deja las mayúsculas con tilde como están ("Cdp bÁsico")
   (`test_it_writes_both_audit_logs`). Si la opción no viene del módulo, solo se
   escribe `ccpet_auditoria` (`test_the_general_audit_log_needs_a_module`).
8. **Las fuentes de una línea de funcionamiento repiten** las que vienen del
   inicial y de las adiciones
   (`test_the_sources_of_a_line_add_those_of_its_additions_and_credits_with_duplicates`).
9. **El saldo ignora el área** (`test_the_area_is_not_filtered`) y redondea cada
   componente antes de sumar (`test_each_component_is_rounded_before_adding`).

## Diferencias deliberadas

1. **SQL con parámetros y una sola transacción.** Cabecera, líneas, cambio de
   estado y auditoría se guardan juntos o no se guarda nada
   (`test_a_failed_save_writes_nothing`). El legacy armaba el SQL con los
   valores del formulario: un objeto con comillas rompía el `INSERT` de la
   cabecera y dejaba las líneas sin cabecera. Ahora se guarda tal como se
   escribió (`test_a_purpose_with_quotes_is_saved_as_typed`).
2. **El número se toma con las filas bloqueadas, antes de leer nada más**
   (`ConsecutivoCdpTest`,
   `test_the_number_is_reserved_before_anything_is_read_so_a_save_waiting_on_it_sees_the_cdp_saved_before`).
   El legacy también lo calculaba al guardar (`MAX + 1`), pero sin bloqueo: dos
   CDP guardados a la vez podían quedar con el mismo número. Si dos usuarios
   guardan a la vez, el segundo espera al primero y después valida la fecha y
   los saldos con ese CDP ya guardado. Las páginas legacy que aún crean CDP
   (`ccp-cdp.php`, `ccp-cdpnomina2022.php`) leen el máximo sin bloqueo: mientras un
   guardado de aquí está abierto, sus inserciones esperan, pero entre ellas
   todavía pueden chocar.
3. **Guardar exige el permiso `w`.** La página legacy guardaba con `r`.
4. **El servidor revisa el saldo y las líneas.** Antes solo lo hacía el
   navegador. Se revisa el saldo del rubro en la creación
   (`test_a_line_may_not_exceed_its_balance_less_the_lines_before_it`), el saldo
   de cada línea en la reversión
   (`test_a_reversal_may_not_exceed_a_line_balance_nor_go_below_zero`), el CPC
   (`test_an_account_with_a_cpc_classifier_needs_a_cpc_of_its_family`), el tipo
   de gasto y los datos obligatorios (`CdpBasicoTest`, `ReversionCdpTest`).
5. **Una cuenta digitada se acepta si es de tipo C.** El legacy la rechazaba
   siempre, porque comparaba otra columna con 'C'. Solo funcionaba el selector.
6. **El buscador de CDP para reversar filtra.** En el legacy el cuadro de
   búsqueda no hacía nada.
7. **Si no existe la función 'Cdp' en `ccpet_funciones`,** la auditoría queda
   con id 0 en lugar de fallar.
8. **Cada línea de una reversión copia el detalle sectorial, el área y la meta**
   de la línea que reversa. El legacy las dejaba vacías. Como el saldo de cada
   línea compara también el detalle sectorial, reversar un CDP hecho desde una
   solicitud (que sí lo trae) no bajaba el saldo de sus líneas. Para los CDP
   creados aquí no cambia nada, porque sus líneas no tienen esos datos
   (`test_a_reversal_line_copies_the_sectoral_detail_area_and_goal_of_the_line_it_reverses`).
   Ver [cdp-solicitud.md](cdp-solicitud.md).
9. **Aviso de cambios sin guardar.** Una etiqueta junto al tipo de
   movimiento dice "En creación" y se vuelve ámbar ("cambios sin guardar") en
   cuanto se escribe algo que se perdería. Mientras tanto, el navegador pide
   confirmar antes de salir de la página (cerrar, recargar, el menú o los
   botones Nuevo, Buscar y Atrás). El legacy no avisaba.
10. **Los rubros se buscan como en las modificaciones presupuestales**
    (`BusquedaRubroCdp`). Antes se escogían por separado dependencia, vigencia
    del gasto, medio de pago, cuenta, fuente, proyecto y programático, y el
    código escrito se partía por guiones en posiciones fijas. Ahora solo salen
    rubros con presupuesto en la vigencia, el código se reconoce con o sin
    formato y en inversión se escoge el proyecto con su indicador en una fila;
    la cuenta CCPET de inversión se sigue escogiendo aparte. Las filas que solo
    difieren en la meta salen una vez, porque el CDP no guarda meta.
