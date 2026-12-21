# Reservas

Tesorería › Recaudo › Reservas. Registra el recaudo de las reservas (y de los
pasivos exigibles) que un acuerdo de presupuesto adicionó como ingresos: guarda
la reserva (`tesoreservas`) y una línea por cada ingreso adicionado
(`tesoreservas_det`). No genera comprobante contable. Reemplaza
`teso-reservas-ccpet.php`, `teso-buscaReservas-ccpet.php`,
`teso-verReservas-ccpet.php` y `teso-buscareservasexcel.php`, que se
eliminaron.

Ver también [migrar una pantalla](../migrar-una-pantalla.md).

## Qué hace

| Pantalla | URL | Permiso |
|---|---|---|
| Crear | `tesoreria/recaudos/reservas/crear` | `w` |
| Buscar | `tesoreria/recaudos/reservas/buscar` | `r` |
| Ver (y editar) | `tesoreria/recaudos/reservas/ver/{consecutivo}` | `r` (guardar y anular: `w`) |

El permiso es el de la opción de menú `tesoreria/recaudos/reservas/crear`
(antes `teso-reservas-ccpet`; mientras una base no haya sincronizado el menú,
el controlador usa la clave vieja). El menú abre Crear, como antes.

- **Crear**: fecha (hoy), vigencia (la del año), acuerdo y concepto. Al elegir
  la vigencia se listan sus acuerdos con adición; al elegir el acuerdo se
  cargan los ingresos que adicionó (antes había que pulsar "Agregar"). Cada
  valor se puede bajar en la misma tabla (antes, con doble clic y una
  ventana); mientras se escribe, el valor se muestra en pesos ($1,234,567.89).
  El consecutivo que se muestra es el siguiente; el definitivo se
  asigna al guardar. Al guardar abre Ver.
- **Buscar**: filtra por consecutivo, ID del acuerdo y fechas (por defecto, del
  1 de enero del año a hoy) y busca al abrir; de 10 en 10 o todos. Doble clic
  abre la reserva. Exporta a Excel todas las reservas que encuentra el filtro.
- **Ver**: los datos, el acuerdo, los ingresos con su total, flechas a la
  anterior y a la siguiente y el PDF. Si la reserva está activa y el usuario
  tiene permiso de escritura, la misma pantalla es editable: fecha, concepto y
  valor de cada línea, con **Guardar** y **Anular** en la barra. Una reserva
  anulada, o un usuario sin escritura, la ve de solo lectura. El acuerdo y la
  vigencia no se editan.

La página no hace scroll: la cabecera se recoge con la pestaña de abajo y la
tabla de ingresos ocupa el alto que queda, con los totales fijos abajo.

## Reglas

| Regla | Origen |
|---|---|
| Se ofrecen los acuerdos de la vigencia con adición (`ccpetacuerdos.valoradicion > 0`), de cualquier estado | backend legacy |
| Las vigencias son los años abiertos (`admbloqueoanio.bloqueado = 'N'`) | `ccp-bancoproyectos.php?buscar=years` |
| Los ingresos son las filas de `ccpet_adiciones` del acuerdo y la vigencia con `tipo_cuenta = 'I'`, de cualquier estado, en el orden de la tabla | backend legacy |
| Fecha, vigencia, acuerdo y concepto son obligatorios | JavaScript legacy, ahora también en el servidor |
| Un valor no puede ser menor a 0 ni mayor al adicionado; se comparan las partes enteras (`parseInt`), así que 100.9 pasa sobre 100 | JavaScript legacy, ahora también en el servidor |
| El total de la cabecera suma la parte entera de cada valor | JavaScript legacy |
| Cada línea guarda rubro, fuente, vigencia del gasto, el medio de pago en `clasificador` y `clasificacion` = 16, sea cual sea la sección de la adición (el auxiliar de ingresos filtra por esas columnas) | backend legacy |
| Un acuerdo se puede recaudar más de una vez; uno sin ingresos en la vigencia guarda una reserva en 0 | legacy |
| Buscar lista solo las activas, de la más vieja a la más nueva; consecutivo y acuerdo se comparan con `LIKE` sin comodines; las fechas filtran solo si están las dos | `teso-buscaReservas-ccpet.php` |
| Anular deja la reserva en N y no toca sus líneas | `teso-buscaReservas-ccpet.php` |
| Al editar, cada línea va hasta lo que el acuerdo adicionó para ella (misma cuenta, fuente, vigencia del gasto y medio de pago); si ya no hay adición igual, hasta su valor actual | nuevo |
| Auditoría en `auditoria` (función "Reservas"): crear, editar (antes → después, líneas agregadas y eliminadas) y anular | nuevo |

## Dónde vive el código

- Dominio: `modules/Tesoreria/Reservas/` (`ReservaCatalog`, `Reserva`,
  `ReservaRecorder`, `ReservaEdicion`, `ReservaEditor`, `ReservaAnnulment`,
  `ReservaRepository`, `ReservaSearch`, `ReservaPdf`, `ReservaSpreadsheet`).
- Controlador: `app/Http/Controllers/Tesoreria/Recaudos/ReservasController.php`.
- Rutas: `routes/tesoreria.php`.
- Vistas: `Vistas/Tesoreria/Recaudos/Reservas/`.
- Vue: `assets/js/Tesoreria/Recaudos/reservas.js`.
- Pruebas: `tests/Unit/Modules/Tesoreria/Reservas/`.

## Endpoints

Todos bajo `tesoreria/recaudos/reservas/`, por POST:

| Ruta | Entrada | Salida |
|---|---|---|
| `datos-iniciales` | — | fecha de hoy, siguiente consecutivo y vigencias |
| `acuerdos` | `vigencia` | acuerdos con adición de la vigencia |
| `ingresos` | `acuerdo`, `vigencia` | ingresos adicionados |
| `guardar` | `fecha`, `vigencia`, `acuerdo`, `concepto`, `valores` (JSON id_adicion → valor) | `consecutivo` |
| `actualizar` | `reserva`, `fecha`, `concepto`, `valores` (JSON id de línea → valor) | `consecutivo` |
| `busqueda` | `numero`, `acuerdo`, `fecha_inicial`, `fecha_final`, `pagina`, `por_pagina` | filas, total, páginas |
| `anular` | `reserva` | mensaje |
| `excel` | filtros de la última búsqueda | `reservas.xlsx` |
| `datos` | `reserva` | la reserva, sus vecinas y el tope de cada línea |
| `pdf` | `reserva` | el PDF |

## Enlaces viejos

Se eliminaron las cuatro páginas y sus backends `vue/teso-reservas-ccpet.js`,
`vue/teso-verReservas-ccpet.js`, `vue/presupuesto_ccp/teso-reservas-ccpet.php`
y `vue/presupuesto_ccp/teso-verReservas-ccpet.php`. La entrada del menú apunta
a `tesoreria/recaudos/reservas/crear`. Los auxiliares de ingresos de
presupuesto (`ccp-auxiliarIngresos.php`, `ccp-auxiliarIngresosCuentaExcel.php`,
`AuxiliarIngresosModel.php` y `ccp-ejecuIngresosAuxiliar.js`) enlazaban a
`teso-verReservas-ccpet.php?is=`; ahora enlazan a `ver/{consecutivo}`.
`teso-reservas.php` (Ingreso Reservas) es otra opción del menú y no cambia. No
hace falta migración: las tablas no cambian y el menú se actualiza con la
sincronización de `Variables.php`.

## Equivalencia y rarezas conservadas

Contra Cubarral (16 reservas) se comparó la reserva 16 con las adiciones del
acuerdo 139 de 2025: mismas líneas (`tipo_cuenta = 'I'`), `clasificacion` 16,
medio de pago en `clasificador` y un total de cabecera (95.099.803) que suma
las partes enteras de las líneas (95.099.804,35). Rarezas conservadas, cada una
con su prueba:

- Se comparan partes enteras (`test_values_are_checked_by_their_whole_part_as_the_legacy_screen_did`)
  y el total las suma (`test_it_saves_the_header_one_line_per_income_addition_and_the_audit`);
  por eso en Ver el total de la cabecera puede diferir en centavos del total de
  la tabla.
- `clasificacion` = 16 en todas las líneas (`test_every_line_gets_budget_section_16_as_the_legacy_screen_wrote`).
- Se ofrecen adiciones anuladas (`test_the_income_lines_are_the_income_additions_of_the_year_even_annulled`).
- Un acuerdo se recauda varias veces y uno sin ingresos guarda 0
  (`test_an_agreement_may_be_collected_again_and_one_without_income_lines_saves_zero`).
- Buscar solo lista activas (`test_the_search_lists_only_active_collections_oldest_first`)
  y compara consecutivo y acuerdo exactos (`test_number_and_agreement_are_exact_like_comparisons`).

## Diferencias con la pantalla legacy

- Editar (dentro de Ver), la auditoría y el PDF son nuevos.
- **Anular se movió a Ver** (botón de la barra, con confirmación); Buscar ya no
  tiene el interruptor. El interruptor podía "desanular", pero como Buscar solo
  lista activas nunca se alcanzaba; no se portó. Solo se anulan activas.
- Buscar y Ver piden permiso de lectura; guardar, editar y anular, escritura
  (las páginas legacy no revisaban permisos fuera de Crear).
- Los acuerdos se recargan al cambiar la vigencia (antes quedaban los del año
  de la fecha con que abrió la página, aunque se cambiara la vigencia).
- El servidor lee los ingresos del acuerdo y revisa los valores; si no se
  pulsaba "Agregar", la legacy guardaba la cabecera sin líneas y en 0.
- El consecutivo se toma al guardar, con bloqueo (antes, al abrir la página: dos
  usuarios a la vez chocaban); todo en una transacción y sin armar el SQL con
  los valores. Un concepto con comas o comillas se guarda completo.
- En Ver la columna del medio de pago se llama "Medio de pago" (antes
  "Cuin/Bienes/Servicios", aunque mostraba CSF/SSF).
- Buscar abre con las fechas del 1 de enero del año a hoy y busca de una vez
  (antes pedía usar el filtro); la paginación cuenta páginas.
- El Excel trae todas las reservas del filtro con el total, en el diseño
  compartido (antes, solo la página visible).
- **Aviso de cambios sin guardar.** En Crear y en Ver (cuando es editable), una
  etiqueta arriba a la derecha dice "En creación" o "En edición" y se vuelve
  ámbar en cuanto algo difiere de lo cargado; mientras tanto, el navegador pide
  confirmar antes de salir. En Ver de solo lectura se muestra el estado de la
  reserva (Activo / Anulado).
