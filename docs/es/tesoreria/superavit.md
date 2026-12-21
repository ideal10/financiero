# Superávit

Tesorería › Recaudo › Superávit. Registra el recaudo de los recursos del
balance (superávit) que un acuerdo de presupuesto adicionó como ingresos: guarda
el superávit (`tesosuperavit`) y una línea por cada ingreso adicionado
(`tesosuperavit_det`). No genera comprobante contable. Reemplaza
`teso-superavit-ccpet.php`, `teso-buscaSuperavit-ccpet.php`,
`teso-verSuperavit-ccpet.php` y `teso-superavitccpetexcel.php`, que se
eliminaron.

Ver también [migrar una pantalla](../migrar-una-pantalla.md).

## Qué hace

| Pantalla | URL | Permiso |
|---|---|---|
| Crear | `tesoreria/recaudos/superavit/crear` | `w` |
| Buscar | `tesoreria/recaudos/superavit/buscar` | `r` |
| Ver | `tesoreria/recaudos/superavit/ver/{consecutivo}` | `r` (editar y anular: `w`) |

El permiso es el de la opción de menú `tesoreria/recaudos/superavit/crear`
(antes `teso-superavit-ccpet`; mientras una base no haya sincronizado el menú,
el controlador usa la clave vieja).

- **Crear**: fecha, vigencia, acuerdo y concepto. Al elegir el acuerdo y la
  vigencia carga los ingresos que el acuerdo adicionó; cada valor se puede bajar
  (antes, con doble clic y una ventana; ahora, en la misma tabla). Al elegir un
  acuerdo se propone su vigencia. Al guardar abre Ver.
- **Buscar**: como la legacy, no lista nada hasta buscar. Filtra por
  consecutivo, ID del acuerdo y fechas (por defecto, del 1 de enero del año a
  hoy); de 10 en 10 o todos. Doble clic en una fila abre Ver. Exporta a Excel
  todos los superávit que encuentra el filtro.
- **Ver**: los datos, el acuerdo, los ingresos con su total, flechas al anterior
  y al siguiente y el PDF. Si el superávit está activo y hay permiso de
  escritura, la misma pantalla edita la fecha, el concepto y el valor de cada
  línea (Guardar) y anula (Anular, en la barra); el acuerdo y la vigencia no se
  editan. Un superávit anulado o sin permiso se ve de solo lectura.
  La pantalla no se desplaza: solo la tabla de ingresos, con el total fijo
  abajo; la pestaña bajo la cabecera la recoge para ver la tabla completa.

## Reglas

| Regla | Origen |
|---|---|
| Se ofrecen los acuerdos con adición (`ccpetacuerdos.valoradicion > 0`), de cualquier año y estado | backend legacy |
| Las vigencias son los años abiertos (`admbloqueoanio.bloqueado = 'N'`) | `ccp-bancoproyectos.php?buscar=years` |
| Los ingresos son las filas de `ccpet_adiciones` del acuerdo y la vigencia con cuenta que empieza por 1, de cualquier estado | backend legacy |
| Fecha, vigencia, acuerdo y concepto son obligatorios ("Falta informacion para guardar.") | JavaScript legacy, ahora también en el servidor |
| Un valor no puede ser menor a 0 ni mayor al adicionado; se comparan las partes enteras (`parseInt`), así que 100.9 pasa sobre 100 | JavaScript legacy, ahora también en el servidor |
| El total suma la parte entera de cada valor | JavaScript legacy |
| Cada línea guarda rubro, fuente, vigencia del gasto, sección presupuestal, medio de pago y el clasificador de la adición en `clasificador_superavit`; `clasificador` queda vacío y `clasificacion` en 0 | backend legacy |
| Un acuerdo se puede recaudar más de una vez; uno sin ingresos en la vigencia guarda un superávit en 0 | legacy |
| Buscar lista solo los activos, del más viejo al más nuevo; consecutivo y acuerdo se comparan con `LIKE` sin comodines; las fechas filtran solo si están las dos | `teso-buscaSuperavit-ccpet.php` |
| Anular deja el superávit en N y no toca sus líneas | `teso-buscaSuperavit-ccpet.php` |
| Editar permite cada línea hasta lo que el acuerdo adicionó para ella (misma cuenta, fuente, sección, medio de pago y vigencia del gasto); si ya no hay adición igual, hasta su valor actual | nuevo |
| Auditoría en `auditoria` (función "Superavit"): crear, editar (valores antes y después) y anular, con el detalle que muestra Administración › Auditoría | nuevo |

## Dónde vive el código

- Dominio: `modules/Tesoreria/Superavit/` (`SuperavitCatalog`, `Superavit`,
  `SuperavitRecorder`, `SuperavitEdicion`, `SuperavitEditor`,
  `SuperavitAnnulment`, `SuperavitRepository`, `SuperavitSearch`,
  `SuperavitPdf`, `SuperavitSpreadsheet`).
- Controlador: `app/Http/Controllers/Tesoreria/Recaudos/SuperavitController.php`.
- Rutas: `routes/tesoreria.php`.
- Vistas: `Vistas/Tesoreria/Recaudos/Superavit/`.
- Vue: `assets/js/Tesoreria/Recaudos/superavit.js`.
- Pruebas: `tests/Unit/Modules/Tesoreria/Superavit/`.

## Endpoints

Todos bajo `tesoreria/recaudos/superavit/`, por POST:

| Ruta | Entrada | Salida |
|---|---|---|
| `datos-iniciales` | — | acuerdos y vigencias |
| `ingresos` | `acuerdo`, `vigencia` | ingresos adicionados |
| `guardar` | `fecha`, `vigencia`, `acuerdo`, `concepto`, `valores` (JSON id_adicion → valor) | `consecutivo` |
| `actualizar` | `superavit`, `fecha`, `concepto`, `valores` (JSON id de línea → valor) | `consecutivo` |
| `busqueda` | `numero`, `acuerdo`, `fecha_inicial`, `fecha_final`, `pagina`, `por_pagina` | filas, total, páginas |
| `anular` | `superavit` | mensaje |
| `excel` | filtros de la última búsqueda | `superavit.xlsx` |
| `datos` | `superavit` | el superávit, sus vecinos y el tope de cada línea |
| `pdf` | `superavit` | el PDF |

## Enlaces viejos

Se eliminaron las cuatro páginas y sus backends `vue/teso-superavit-ccpet.js`,
`vue/teso-verSuperavit-ccpet.js`, `vue/presupuesto_ccp/teso-superavit-ccpet.php`
y `vue/presupuesto_ccp/teso-verSuperavit-ccpet.php`. La entrada del menú apunta a
la ruta nueva. Los auxiliares de ingresos de presupuesto
(`ccp-auxiliarIngresos.php`, `ccp-auxiliarIngresosCuentaExcel.php`,
`AuxiliarIngresosModel.php` y `ccp-ejecuIngresosAuxiliar.js`) enlazaban a
`teso-verSuperavit-ccpet.php?is=`; ahora enlazan a `ver/{consecutivo}`.
`teso-superavit.php` (Ingreso Superávit Fiscal, inactiva en el menú) es otra
pantalla y no cambia. No hace falta migración: las tablas no cambian y el menú se
actualiza con la sincronización de `Variables.php`.

## Equivalencia y rarezas conservadas

Contra Cubarral (20 superávit, 167 líneas, 71 acuerdos con adición) se comparó
con las consultas legacy: Buscar sin filtros y con acuerdo y fechas, Ver de los
20, la lista de acuerdos y los ingresos del acuerdo 193; todo igual. Rarezas
conservadas, cada una con su prueba:

- Se comparan partes enteras (`test_values_are_checked_by_their_whole_part_as_the_legacy_screen_did`)
  y el total las suma (`test_it_saves_the_header_one_line_per_income_addition_and_the_audit`).
- Se ofrecen adiciones anuladas (`test_the_income_lines_are_the_additions_of_the_year_starting_with_1_even_annulled`).
- Un acuerdo se recauda varias veces y uno sin ingresos guarda 0
  (`test_an_agreement_may_be_collected_again_and_one_without_lines_saves_zero`).
- Consecutivo y acuerdo se comparan exactos (`test_number_and_agreement_are_exact_like_comparisons`).

## Diferencias con la pantalla legacy

- Editar (en Ver), la auditoría y el PDF son nuevos.
- Buscar y Ver piden permiso de lectura; editar y anular, escritura (las páginas
  legacy no revisaban permisos fuera de Crear).
- El consecutivo se toma al guardar, con bloqueo (antes, al abrir la página: dos
  usuarios a la vez chocaban).
- El servidor lee los ingresos del acuerdo y revisa los valores (antes guardaba
  lo que mandaba el navegador, sin transacción y armando el SQL con los valores).
- Un concepto con comas o comillas se guarda completo (antes se cortaba en la
  primera coma o fallaba el guardado).
- El interruptor de Buscar podía "desanular", pero como Buscar solo lista
  activos nunca se alcanzaba; no se portó. Anular pasó de cada fila de Buscar a
  la barra de Ver; pide confirmación y solo anula activos.
- Buscar valida que estén las dos fechas antes de buscar (antes, igual), abre
  con las fechas del 1 de enero del año a hoy (antes, vacías) y la paginación
  cuenta páginas.
- El Excel trae todos los superávit del filtro con el total, en el diseño
  compartido (antes, solo la página visible).
- **Aviso de cambios sin guardar.** En Crear y en Ver (activo y con permiso), una etiqueta arriba
  a la derecha dice "En creación" o "En edición" y se vuelve ámbar ("cambios
  sin guardar") en cuanto se elige o escribe algo que se perdería (en Ver,
  cuando la fecha, el concepto o un valor difieren de lo guardado). Mientras
  tanto, el navegador pide confirmar antes de salir de la página. Un superávit
  de solo lectura no la muestra. El legacy no avisaba.
