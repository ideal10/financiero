# Identificar recaudo por clasificar

Esta guía describe la pantalla **Tesorería › Identificar recaudo por
clasificar** (`tesoidentificar`, comprobante tipo **35**): qué hace, dónde vive
su código, cómo se verificó contra las páginas legacy que reemplaza
(`teso-identificar.php`, `teso-sinidentificar-ventana.php`,
`teso-buscaidentificar.php`, `teso-editaidentificar.php`,
`teso-pdfidentificar.php`, `teso-ingresosidentificarexcel.php` y
`reversar-identificar.php`) y qué errores de lógica de esas páginas se
conservan a propósito.

La migración **no cambia lo que se escribe**: la pantalla guarda y anula lo
mismo que las páginas legacy, incluidos sus errores. Cada error conservado
tiene su propia prueba, para que corregirlo sea una decisión explícita de
tesorería y contabilidad.

## Qué hace

Identificar un recaudo por clasificar es decir que el dinero que entró al
banco sin saber de qué era (ver [recaudo por clasificar](recaudo-por-clasificar.md),
comprobante 27) ya fue clasificado. El comprobante 35 cancela el 27 (débito a
la cuenta del concepto, crédito a la del banco) y el recaudo pasa a estado `I`.

Tiene tres pantallas:

- **Crear** (`/tesoreria/recaudos/identificar/crear`): número (el siguiente),
  fecha (hoy), vigencia (la del usuario), el recaudo (doble clic abre la lista
  de recaudos por clasificar activos, con su buscador), el centro de costo, el
  concepto, el banco, el contribuyente y las líneas del recaudo, con el total
  y el valor en letras. **Solo la fecha y el concepto se digitan**; lo demás
  sale del recaudo elegido (ver *Errores de lógica conservados*).
- **Buscar** (`/tesoreria/recaudos/identificar/buscar`): por número, por
  concepto o por fechas. Abre en el mes actual y busca sola. Pide las dos
  fechas o ninguna. Cada fila activa tiene el botón **Anular** (solo si el
  usuario puede modificar documentos de esa fecha); doble clic abre el ingreso.
  Una columna muestra el recaudo que identificó. El botón **Excel** repite en
  el servidor la última búsqueda
  (`Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificacionSpreadsheet`,
  sobre el Excel de listados común): los anulados y reversados salen en gris y
  no suman.
- **Ver** (`/tesoreria/recaudos/identificar/ver/{número}`): el ingreso
  identificado con su banco, sus líneas, su estado real, un enlace al recaudo
  (`/tesoreria/recaudos/por-clasificar/ver/{recaudo}`) y el PDF. Las flechas
  junto al número abren el anterior o el siguiente. En el Ver del recaudo hay
  el enlace contrario, al ingreso identificado (el activo, o el más reciente).

Estados que muestra: `S` y `P` Activo, `R` Reversado, `N` Anulado.

### Al guardar

1. Toma del recaudo elegido (`tesosinidentificar`) el contribuyente, el centro
   de costo, el banco y todas las líneas (`tesosinidentificar_det`, con el
   nombre del ingreso de `tesoingresos` activo).
2. En una sola transacción escribe el comprobante tipo 35 con
   `Modules\Contabilidad\Comprobante\ComprobanteStore` (totales del encabezado = suma de
   débitos y de créditos). Por cada línea y por cada fila de `tesoingresos_det`
   de la vigencia más reciente del ingreso, toma la parametrización del
   concepto contable (`conceptoscontables_det`, módulo 4, tipo `C`) más reciente
   **anterior** a la fecha y con cuenta, y por cada cuenta con el mismo centro
   de costo y `debito = 'N'` escribe un **débito** a la cuenta del concepto y un
   **crédito** a la cuenta contable del banco, por `valor × porcentaje / 100`,
   con el detalle "Ingreso por Identificar " y el nombre del ingreso en
   mayúsculas. Sin líneas no se guarda nada.
3. Marca el recaudo `estado = 'I'` y escribe `tesoidentificar` (`idcomp` = el
   recaudo, vigencia del usuario, banco = NIT del titular, `ncuentaban` = número
   de la cuenta, concepto en mayúsculas, contribuyente y centro de costo del
   recaudo, `valortotal` = suma de las líneas, estado `S`, movimiento `201`) y
   una fila de `tesoidentificar_det` por línea.

Si algo falla se deshace todo.

### Anular

Desde Buscar, solo estado `S`. Revisa el periodo cerrado con la fecha del
ingreso ("No tiene permisos para anular este documento."), anula el comprobante
(35, número) si está activo, pone `estado = 'N'` en el ingreso y `estado = 'S'`
en **todas** las filas del recaudo que identificó, en una sola transacción. Las
líneas de ambos no se tocan. No deja auditoría, como el legacy.

### Permisos

Los de la opción del menú (`tesoreria/recaudos/identificar/crear`; en las sesiones abiertas antes de que el menú apuntara aquí, los de `teso-identificar`): `r` para buscar, ver, PDF y
Excel; `w` para crear y anular. No usa `d`.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Tesoreria/RecaudoPorClasificar/Identificacion/`: `Identificacion` (lo que se digita), `IdentificacionLine`, `RecaudoPorIdentificar` (el recaudo elegido), `IdentificacionRecorder` (guardar), `IdentificacionAnnulment` (anular), `IdentificacionRepository` (recaudos pendientes, recaudo elegido, buscar, ver, vecinos), `IdentificacionSearch`, `IdentificacionDetail`, `IdentificacionPdf`, `IdentificacionSpreadsheet`, `InvalidIdentificacion` |
| Controlador | `app/Http/Controllers/Tesoreria/Recaudos/IdentificarRecaudoController.php` |
| Rutas | `routes/tesoreria.php`: `tesoreria/recaudos/identificar/crear`, `.../buscar` y `.../ver` |
| Vistas | `Vistas/Tesoreria/Recaudos/IdentificarRecaudo/` |
| Vue | `assets/js/Tesoreria/Recaudos/identificar_recaudo.js` |
| Pruebas | `tests/Unit/Modules/Tesoreria/RecaudoPorClasificar/Identificacion/` |

## Endpoints

Todos son `POST` a `/Tesoreria/Recaudos/IdentificarRecaudo/<método>` y
responden JSON, salvo `pdf` y `excel`.

| Método | Permiso | Recibe | Responde |
|---|---|---|---|
| `getDatosIniciales` | w | — | consecutivo, vigencia |
| `getRecaudosPendientes` | w | `buscar` | los recaudos activos del selector |
| `getRecaudo` | w | `recaudo` | el recaudo elegido y el valor en letras |
| `guardar` | w | `recaudo`, `fecha`, `concepto` | `consecutivo` (el número del ingreso) |
| `getBuscar` | r | `numero`, `concepto`, `fecha_inicial`, `fecha_final` | `data` (con `can_annul`) |
| `anular` | w | `ingreso` | mensaje |
| `excel` | r | los mismos filtros | el `.xlsx` con todos los resultados |
| `getDatos` | r | `ingreso` | el ingreso, vecinos y letras |
| `pdf` | r | `ingreso` | el PDF |

## Cómo se verificó contra las páginas legacy

Las pruebas arman una base descartable con el esquema real de las tablas
(copiado de `cubarral_alcal`) y modo SQL no estricto, como producción, y
comprueban fila por fila lo que las páginas legacy escribían (ingreso, líneas,
comprobante y recaudo), lo que buscaban y lo que anulaban.

Además, sobre copias locales de cinco bases se reconstruyeron con
`IdentificacionRecorder` las líneas del comprobante 35 de cada ingreso
identificado (movimiento 201) y se compararon, línea por línea (cuenta,
tercero, centro de costo, detalle, débito y crédito), con las que escribió la
página legacy:

| Base | Iguales | Solo cambia el detalle | Otras diferencias explicadas | Sin comprobante |
|---|---|---|---|---|
| aguas_castillo | 31 | 2 | 0 | 0 |
| san_juan_alcal | 7 | 0 | 0 | 0 |
| santa_rosalia_alcal | 46 | 0 | 1 | 1 |
| cubarral_servicios | 195 | 31 | 2 | 1 |
| cubarral_alcal | 948 | 130 | 233 | 18 |

Todas las diferencias vienen de datos que cambiaron después del guardado, no
de la lógica:
- **El detalle.** Entre 2021 y 2023 el legacy guardó "Ingreso por Identificar "
  sin el nombre del ingreso (o en minúsculas); hoy el ingreso tiene nombre.
- **El número de cuenta bancaria corregido después.** 225 ingresos de
  cubarral_alcal cuyo recaudo tiene el número `45053000927` y la cuenta
  contable ya lleva `45050000927`: el banco ya no se encuentra por su número.
- **Reversiones** (comprobantes con líneas "Reversion de …", recaudos con fila
  `401` cuyo contribuyente es el de esa última fila) y un ingreso reguardado
  con líneas duplicadas.
- **Parametrización rehecha después** (cubarral): ya no hay concepto contable
  vigente a la fecha, así que hoy no saldrían líneas.

## Enlaces viejos

Las páginas legacy quedan como redirecciones (marcadas `RETIRED`, con su código
como registro):

- `teso-identificar.php` lleva a Crear. La opción del menú (`Librerias/services/Navegacion/Utiles/Variables.php`) apunta directo a `tesoreria/recaudos/identificar/crear`, como entraba legacy, y cada base la toma al iniciar sesión.
- `teso-buscaidentificar.php` lleva a Buscar; `?idcta=N` pasa a `?recibo=N`.
- `teso-editaidentificar.php` (llevaba a Ver), `teso-pdfidentificar.php`,
  `teso-ingresosidentificarexcel.php`, `teso-sinidentificar-ventana.php` (ahora
  un modal de Crear) y `reversar-identificar.php` (respondían 410) se
  eliminaron el 2026-12-20: el PDF se imprime desde Ver y el Excel desde Buscar.

## Errores de lógica conservados

Estos comportamientos venían de las páginas legacy y **siguen igual**. Se
listan para que tesorería y contabilidad decidan cuáles corregir. Todos tienen
prueba en `IdentificationRecorderTest` salvo que se indique otra.

### Al guardar

1. **Solo la fecha y el concepto salen del formulario.** El contribuyente, el
   centro de costo, el banco y las líneas se leían del recaudo en cada
   petición, así que el centro de costo que se veía editable no cambiaba nada
   (`test_the_cost_center_is_the_collections`, `IdentificationTest`).
2. **Se identifican todas las líneas del recaudo, de cualquier movimiento y
   estado**, aunque la pantalla legacy tenía un enlace para eliminar cada una:
   al guardar se volvían a leer todas. Las de una reversión (`401`) se guardan
   como del movimiento `201`, y el contribuyente es el de la última fila del
   recaudo (`test_only_the_date_and_the_concept_come_from_the_form_and_every_line_of_the_collection_is_identified`,
   `IdentificationRepositoryTest`).
3. **El número del comprobante es el mayor número de ingreso más uno**, leído al
   abrir la pantalla (ahora al guardar, dentro de la transacción), y no el que
   recibe la fila (el `AUTO_INCREMENT`): si alguna vez se saltó un número, el
   comprobante y el ingreso dejan de coincidir
   (`test_the_voucher_number_is_the_largest_number_plus_one_and_the_identification_takes_the_next_auto_increment`).
   Hoy, en cuatro de las cinco bases, todo ingreso tiene un comprobante con su mismo número.
4. **No revisa el periodo cerrado por su cuenta**: lo rechaza el almacén de
   comprobantes con "Fecha de comprobante se encuentra bloqueada!", y un
   usuario sin fila `PERMISO_MODIFICA_DOC` tampoco guarda
   (`test_a_user_without_permission_for_the_date_saves_nothing`,
   `test_a_user_without_a_lock_row_saves_nothing`).
5. **No revisa que el recaudo siga activo ni que ya esté identificado**: se
   puede identificar uno anulado o ya identificado, y dos veces
   (`test_a_collection_that_is_no_longer_waiting_is_identified_all_the_same`,
   `test_a_collection_identified_twice_gets_two_identifications`).
6. **Los totales del encabezado del comprobante son débitos y créditos**
   (primera prueba).
7. **La cuenta del concepto va al débito y el banco al crédito**, al revés que
   en el comprobante 27 que este cancela; y se debita la cuenta contable del
   banco mientras en el ingreso se guarda el NIT del titular en `banco` y el
   número de cuenta en `ncuentaban`
   (`test_the_bank_of_the_header_is_the_holders_nit_and_the_credit_goes_to_the_accounting_account`).
8. **Solo cuentan las filas de la parametrización con `debito = 'N'` y el
   mismo centro de costo**, comparados como números: "1" encuentra "01"
   (`test_only_the_accounts_of_the_cost_center_marked_as_credit_side_are_booked`,
   `test_the_cost_center_is_the_collections`).
9. **La parametrización es la más reciente estrictamente anterior a la
   fecha** (en el comprobante 27 es "menor o igual") y con cuenta; las filas sin
   cuenta no cuentan para elegirla, y si esa fecha no tiene cuenta del centro
   de costo no hay líneas
   (`test_the_parametrization_is_the_latest_dated_strictly_before_the_identification`,
   `test_a_parametrization_without_an_account_is_not_the_latest`,
   `test_the_latest_parametrization_counts_even_when_it_has_no_account_of_the_cost_center`).
10. **Un ingreso mal parametrizado se rechaza** antes de guardar: sin líneas,
    con un concepto sin cuenta con `debito = 'N'` en la fecha, o con
    porcentajes que no suman 100. La legacy arrastraba la fecha de la
    parametrización del concepto anterior y escribía una línea con la cuenta
    vacía, o no escribía nada
    (`test_an_income_with_a_concept_that_has_no_account_on_the_date_is_refused_instead_of_keeping_the_previous_date`,
    `test_an_income_whose_concept_has_no_account_dated_before_the_identification_is_refused`,
    `test_an_income_whose_percentages_do_not_add_up_to_100_is_refused`,
    `test_an_identification_without_voucher_lines_saves_nothing`).
11. **El código del concepto debe existir tal cual**: la legacy lo comparaba
    como número ("057" encontraba "57"); ahora "057" se rechaza como
    desconocido, y uno que no es un número no genera líneas
    (`test_a_concept_code_written_with_a_leading_zero_is_refused_as_unknown`,
    `test_a_concept_code_that_is_not_a_number_books_nothing`).
12. **El porcentaje del ingreso se aplica al comprobante pero no a
    `valortotal`**, que queda con la suma de las líneas; y cada fila de
    `tesoingresos_det` de la vigencia más reciente genera sus propias líneas
    (`test_the_fiscal_year_is_the_users_and_the_total_is_the_sum_of_the_lines`,
    `test_each_row_of_the_latest_income_version_books_its_own_percentage`).
13. **La vigencia que se guarda es la del usuario**, no la de la fecha (misma
    prueba del punto 12).
14. **El concepto se pasa a mayúsculas con `strtoupper`**, que no toca las
    tildes ni la eñe: "niño" queda "NIñO"
    (`test_the_concept_is_upper_cased_without_touching_accents`).
15. **El detalle de las líneas lleva el nombre del ingreso aunque esté vacío**:
    "Ingreso por Identificar " (`test_the_lines_are_described_with_the_name_of_the_income_upper_cased_even_when_it_has_none`).
16. **Sin líneas de comprobante no se escribe nada**
    (`test_an_identification_without_voucher_lines_saves_nothing`).
17. **Sin nombre del titular del banco no se guarda**: la pantalla legacy pedía
    que el nombre del banco no estuviera vacío; ese nombre solo salía si la
    cuenta bancaria del recaudo es una activa con titular en `terceros`
    ("Falta informacion para Crear la Cuenta"). Mientras tanto la cuenta del
    comprobante se busca sin mirar el estado, y si el número no corresponde a
    ninguna cuenta se usa el propio número
    (`test_a_collection_whose_bank_account_is_not_an_active_one_is_refused`,
    `test_a_bank_holder_without_a_name_is_refused`, `IdentificationRepositoryTest`).
18. **La fecha puede ser cualquiera**: no se compara con la del recaudo.
    Solo se pide que exista, el concepto y el banco (`IdentificationTest`).

### Anular (`IdentificationAnnulmentTest`)

19. **Todas las filas del recaudo vuelven a `S`**, también las que estaban
    anuladas o con reversión, y las líneas de ambos quedan como estaban.
20. **No deja auditoría.**
21. **Un ingreso sin comprobante activo se anula igual.**

### Buscar (`IdentificationRepositoryTest`)

22. **El número y el concepto se buscan con `LIKE` sin comodines ni escape**:
    "%" y "_" funcionan como comodines y "MARZO" no encuentra "APORTES MARZO".
23. **Sin ningún filtro no hay resultados; una fecha final sola no filtra**, y
    si falta la final se usa hoy.
24. **Se listan todos los movimientos y estados**, del más nuevo al más viejo; un
    número guardado dos veces (el ingreso y su reversión) sale una vez, con su
    primera fila (el `GROUP BY id` del legacy).
25. **El selector de recaudos** lista los de estado `S` de cualquier movimiento,
    por número y concepto unidos con un espacio, sin comodines añadidos
    (`test_the_pending_collections_include_any_movement`,
    `test_the_pending_search_looks_in_the_number_and_the_concept_together`).

## Qué cambió respecto a las páginas legacy

No cambia lo que se escribe. Cambia:

- **Seguridad:** todo el SQL usa sentencias preparadas. Antes un apóstrofo en el
  concepto o la búsqueda rompía la consulta (e inyectaba SQL).
- **Permisos:** se revisan `r` y `w` de la opción del menú.
- **Una transacción:** antes, si fallaba una línea del detalle, se seguía y se
  confirmaba lo demás; ahora se deshace todo.
- **Validaciones que solo rechazan datos falsificados:** el recaudo debe
  existir para identificar, y solo se anula un ingreso en estado `S` (el botón
  ya se ofrecía solo para ellos).
- **Estado real:** Buscar y el Excel muestran Activo, Anulado o Reversado en
  lugar del semáforo del legacy, que pintaba verde todo lo que no era `R`.
- **Recaudo:** Buscar tiene una columna con el recaudo que identificó, y Ver y
  el PDF lo enlazan y lo muestran.
- **PDF:** uno solo, desde Ver, con **todas** las líneas (el legacy imprimía
  diez), el valor en letras, el diseño común (`App\Pdf\DocumentPdf`) y marca de
  agua cuando no está activo.
- **Excel:** el servidor repite la búsqueda completa y arma el Excel de
  listados común.
- **Ver:** muestra solo las líneas del movimiento `201` y es de solo lectura.
  Al guardar abre el ingreso creado (el legacy abría el número del comprobante,
  que puede no ser el del ingreso).
- **Buscar** abre en el mes actual y busca sola (el legacy abría vacío).
- **No se portó** la rama de reversión de Crear (`401`, "Reversion de ingresos
  por identificar", con `reversar-identificar.php`) ni el re-guardado de Ver
  (`oculto = 2`): ninguna pantalla llegaba a ellos. Las filas `401` que ya
  existan siguen leyéndose como antes.
- **Aviso de cambios sin guardar.** En Crear, una etiqueta arriba a la
  derecha dice "En creación" y se vuelve ámbar ("cambios sin guardar") en
  cuanto se elige el recaudo por clasificar o se escribe el concepto (la
  fecha que viene por defecto no cuenta). Mientras tanto, el navegador pide
  confirmar antes de salir de la página. Ver es de solo lectura y no la
  muestra. El legacy no avisaba.
