# Identificar recaudo por clasificar

Esta guía describe la pantalla **Tesorería › Identificar recaudo por
clasificar** (`tesoidentificar`, comprobante tipo **35**): qué hace, dónde vive
su código, cómo se verificó contra las páginas legacy que reemplaza
(`teso-identificar.php`, `teso-sinidentificar-ventana.php`,
`teso-buscaidentificar.php`, `teso-editaidentificar.php`,
`teso-pdfidentificar.php`, `teso-ingresosidentificarexcel.php` y
`reversar-identificar.php`), qué errores de esas páginas se corrigieron y
cuáles se conservan a propósito.

Las líneas del comprobante **son las mismas** que escribían las páginas legacy.
Cada error conservado tiene su propia prueba, para que corregirlo sea una
decisión explícita de tesorería y contabilidad.

## Qué hace

Identificar un recaudo por clasificar es decir que el dinero que entró al
banco sin saber de qué era (ver [recaudo por clasificar](recaudo-por-clasificar.md),
comprobante 27) ya fue clasificado. El comprobante 35 cancela el 27 (débito a
la cuenta del concepto, crédito a la del banco) y el recaudo pasa a estado `I`.

Tiene tres pantallas y un PDF:

- **Crear** (`/tesoreria/recaudos/identificar/crear`): en dos pasos, con el
  resumen de lo que falta para guardar. Primero el recaudo, que se busca en una
  ventana por número, concepto o contribuyente; después la fecha (hoy, con
  **Ayer** y **Hoy** a un clic; se admite desde la del recaudo) y el concepto (hasta
  200 caracteres). El resumen muestra el contribuyente, el
  banco, el centro de costo, el valor y sus letras, y abajo las líneas y el **asiento
  contable que quedará** con ese recaudo y esa fecha, o por qué no se puede armar
  (`IdentificacionRecorder::preview()`, las mismas reglas con que guarda). **Solo la
  fecha y el concepto se digitan**; lo demás sale del recaudo elegido.
- **Buscar** (`/tesoreria/recaudos/identificar/buscar`): por número
  exacto del ingreso, que trae solo ese, sin los demás filtros; por número del
  recaudo o por texto (contribuyente o concepto), en todas las fechas; y por valor
  exacto, cuenta bancaria, estado y fechas (cada una por su lado), que se combinan.
  De 25 en 25. Abre en el mes actual y muestra cuántos hay en cada estado y cuánto
  suman. Doble clic abre el ingreso (desde allí se anula),
  y al volver se repite la última búsqueda. El **Excel** repite la búsqueda en el
  servidor con todas las páginas: los anulados y reversados salen en gris y no
  suman.
- **Ver** (`/tesoreria/recaudos/identificar/ver/{número}`): arriba,
  la ficha del documento (`Vistas/Templates/identidad.php`), que no se mueve al bajar
  (estado, fecha, recaudo por clasificar y valor), y el recorrido
  del dinero en tres pasos con su estado: el recaudo por clasificar (con su
  enlace), el ingreso identificado y el comprobante 35. Debajo, de qué es el
  recaudo, el valor con su banco y la discriminación contable. Avisa si el
  ingreso está activo pero su comprobante está anulado, no existe o no cuadra.
  **Anular** está en la barra de botones, junto a Nuevo y Buscar, y solo sale si
  el ingreso está activo y el usuario puede modificar documentos de esa fecha. Las flechas abren el anterior o el
  siguiente, y se puede digitar otro número. En el Ver del recaudo hay el enlace
  contrario, al ingreso identificado (el activo, o el más reciente).
- **PDF**: los mismos datos, con marca de agua si no está activo. Firman los
  de "Firmas pdf" (Administración > Recursos), documento "Ingreso identificado", vigentes en su
  fecha; si no hay, sale "Recibido y sello" en blanco.

Estados que muestra: `S` y `P` Activo, `R` Reversado, `N` Anulado.

### Al guardar

1. Revisa que la fecha no sea anterior a la del recaudo. Bloquea el recaudo y revisa que siga por clasificar (`S`) y sin otro ingreso
   identificado activo. Toma de él (`tesosinidentificar`) el contribuyente, el
   centro de costo, el banco y todas las líneas (`tesosinidentificar_det`, con el
   nombre del ingreso de `tesoingresos` activo).
2. Marca el recaudo `estado = 'I'` y escribe `tesoidentificar` (`idcomp` = el
   recaudo, vigencia del usuario, banco = NIT del titular, `ncuentaban` = número
   de la cuenta, concepto en mayúsculas, contribuyente y centro de costo del
   recaudo, `valortotal` = suma de las líneas, estado `S`, movimiento `201`) y
   una fila de `tesoidentificar_det` por línea.
3. En la misma transacción escribe el comprobante tipo 35, **con el número que
   recibió el ingreso**, por `Modules\Contabilidad\Comprobante\ComprobanteStore`
   (totales del encabezado = suma de débitos y de créditos). Por cada línea y por
   cada fila de `tesoingresos_det` de la vigencia más reciente del ingreso, toma
   la parametrización del concepto contable (`conceptoscontables_det`, módulo 4,
   tipo `C`) más reciente **a la fecha, incluida la de ese mismo día**, con cuenta, y por cada cuenta
   con el mismo centro de costo y `debito = 'N'` escribe un **débito** a la cuenta
   del concepto y un **crédito** a la cuenta contable del banco, por
   `valor × porcentaje / 100`, con el detalle "Ingreso por Identificar " y el
   nombre del ingreso en mayúsculas. Sin líneas no se guarda nada.
4. Escribe la auditoría (función "Identificar recaudo por clasificar") con el
   detalle de lo guardado, cuando la sesión trae módulo.

Si algo falla se deshace todo.

### Anular

Solo desde Ver, y solo estado `S`. Revisa el periodo cerrado con la fecha del
ingreso ("No tiene permisos para anular este documento."), anula el comprobante
(35, número) si está activo, pone `estado = 'N'` en el ingreso y devuelve a
`estado = 'S'` la fila identificada (`I`) del recaudo, en una sola transacción.
Si al recaudo le queda otro ingreso identificado activo, sigue identificado. Las
líneas de ambos no se tocan. Deja auditoría con el detalle.

### Permisos

Los de la opción del menú (`tesoreria/recaudos/identificar/crear`; en las sesiones abiertas antes de que el menú apuntara aquí, los de `teso-identificar`): `r` para buscar, ver, PDF y
Excel; `w` para crear y anular. No usa `d`.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Tesoreria/RecaudoPorClasificar/Identificacion/`: `Identificacion` (lo que se digita), `IdentificacionLine`, `RecaudoPorIdentificar` (el recaudo elegido), `IdentificacionRecorder` (guardar), `IdentificacionAnnulment` (anular), `IdentificacionRepository` (recaudos pendientes, recaudo elegido, buscar, ver, vecinos), `IdentificacionSearch`, `IdentificacionDetail`, `IdentificacionPdf`, `IdentificacionSpreadsheet`, `InvalidIdentificacion` |
| Controlador | `app/Http/Controllers/Tesoreria/Recaudos/IdentificarRecaudoController.php` |
| Rutas | `routes/tesoreria.php`: `tesoreria/recaudos/identificar/crear`, `.../buscar` y `.../ver`, y los `POST` de abajo |
| Vistas | `Vistas/Tesoreria/Recaudos/IdentificarRecaudo/` |
| Vue | `assets/js/Tesoreria/Recaudos/identificar_recaudo.js` (Crear), `assets/js/utils/buscador.js` (Buscar) y `assets/js/Tesoreria/documento_comun.js` (Ver y Anular, compartido con [devolución de comisión](devolucion-comision.md); sus vistas comunes están en `Vistas/Tesoreria/_documento/`) |
| Pruebas | `tests/Unit/Modules/Tesoreria/RecaudoPorClasificar/Identificacion/` |

## Endpoints

Todos bajo `tesoreria/recaudos/identificar/`, por `POST`. Responden JSON, salvo
`pdf` y `excel`.

| Ruta | Permiso | Recibe | Responde |
|---|---|---|---|
| `previsualizar` | w | `recaudo`, `fecha` | el asiento que quedaría (`comprobante`) y `periodo_abierto`, o el motivo; no guarda |
| `recaudos` | w | `buscar` | hasta 200 recaudos por identificar, los más nuevos primero |
| `recaudo` | w | `recaudo` | el recaudo elegido y el valor en letras |
| `guardar` | w | `recaudo`, `fecha`, `concepto` | `consecutivo` (el número del ingreso) |
| `busqueda` | r | `numero`, `recaudo`, `texto`, `valor`, `cuenta`, `estado`, `fecha_inicial`, `fecha_final`, `pagina`, `por_pagina` | filas, total, valor de los activos, `estados` (cuántos y cuánto en cada uno), páginas |
| `anular` | w | `ingreso` | mensaje |
| `excel` | r | los mismos filtros | el `.xlsx` con todos los resultados |
| `datos` | r | `ingreso` | el ingreso (`documento`), vecinos y letras |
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
- `teso-buscaidentificar.php` lleva a Buscar; `?idcta=N` pasaba a `?recibo=N`; hoy Buscar resalta el de `?documento=N`.
- `teso-editaidentificar.php` (llevaba a Ver), `teso-pdfidentificar.php`,
  `teso-ingresosidentificarexcel.php`, `teso-sinidentificar-ventana.php` (ahora
  un modal de Crear) y `reversar-identificar.php` (respondían 410) se
  eliminaron el 2026-12-20: el PDF se imprime desde Ver y el Excel desde Buscar.

## Errores de lógica conservados

Estos comportamientos venían de las páginas legacy y **siguen igual**. Se
listan para que tesorería y contabilidad decidan cuáles corregir. Todos tienen
prueba en `IdentificacionRecorderTest` salvo que se indique otra.

### Al guardar

1. **Solo la fecha y el concepto salen del formulario.** El contribuyente, el
   centro de costo, el banco y las líneas se leían del recaudo en cada
   petición, así que el centro de costo que se veía editable no cambiaba nada
   (`test_the_cost_center_is_the_collections`, `IdentificacionTest`).
2. **Se identifican todas las líneas del recaudo, de cualquier movimiento y
   estado**, aunque la pantalla legacy tenía un enlace para eliminar cada una:
   al guardar se volvían a leer todas. Las de una reversión (`401`) se guardan
   como del movimiento `201`, y el contribuyente es el de la última fila del
   recaudo (`test_only_the_date_and_the_concept_come_from_the_form_and_every_line_of_the_collection_is_identified`,
   `IdentificacionRepositoryTest`).
3. **No revisa el periodo cerrado por su cuenta**: lo rechaza el almacén de
   comprobantes con "Fecha de comprobante se encuentra bloqueada!", y un
   usuario sin fila `PERMISO_MODIFICA_DOC` tampoco guarda
   (`test_a_user_without_permission_for_the_date_saves_nothing`,
   `test_a_user_without_a_lock_row_saves_nothing`).
4. **Los totales del encabezado del comprobante son débitos y créditos**
   (primera prueba).
5. **La cuenta del concepto va al débito y el banco al crédito**, al revés que
   en el comprobante 27 que este cancela; y se debita la cuenta contable del
   banco mientras en el ingreso se guarda el NIT del titular en `banco` y el
   número de cuenta en `ncuentaban`
   (`test_the_bank_of_the_header_is_the_holders_nit_and_the_credit_goes_to_the_accounting_account`).
6. **Solo cuentan las filas de la parametrización con `debito = 'N'` y el
   mismo centro de costo**, comparados como números: "1" encuentra "01"
   (`test_only_the_accounts_of_the_cost_center_marked_as_credit_side_are_booked`,
   `test_the_cost_center_is_the_collections`).
7. **La parametrización es la más reciente a la fecha** que tenga cuenta; las filas sin
   cuenta no cuentan para elegirla, y si esa fecha no tiene cuenta del centro
   de costo no hay líneas
   (`test_a_parametrization_without_an_account_is_not_the_latest`,
   `test_the_latest_parametrization_counts_even_when_it_has_no_account_of_the_cost_center`).
8. **Un ingreso mal parametrizado se rechaza** antes de guardar: sin líneas,
    con un concepto sin cuenta con `debito = 'N'` en la fecha, o con
    porcentajes que no suman 100. La legacy arrastraba la fecha de la
    parametrización del concepto anterior y escribía una línea con la cuenta
    vacía, o no escribía nada
    (`test_an_income_with_a_concept_that_has_no_account_on_the_date_is_refused_instead_of_keeping_the_previous_date`,
    `test_an_income_whose_concept_has_no_account_dated_before_the_identification_is_refused`,
    `test_an_income_whose_percentages_do_not_add_up_to_100_is_refused`,
    `test_an_identification_without_voucher_lines_saves_nothing`).
9. **El código del concepto debe existir tal cual**: la legacy lo comparaba
    como número ("057" encontraba "57"); ahora "057" se rechaza como
    desconocido, y uno que no es un número no genera líneas
    (`test_a_concept_code_written_with_a_leading_zero_is_refused_as_unknown`,
    `test_a_concept_code_that_is_not_a_number_books_nothing`).
10. **El porcentaje del ingreso se aplica al comprobante pero no a
    `valortotal`**, que queda con la suma de las líneas; y cada fila de
    `tesoingresos_det` de la vigencia más reciente genera sus propias líneas
    (`test_the_fiscal_year_is_the_users_and_the_total_is_the_sum_of_the_lines`,
    `test_each_row_of_the_latest_income_version_books_its_own_percentage`).
11. **La vigencia que se guarda es la del usuario**, no la de la fecha (misma
    prueba del punto 10). Desde el 2026-12-25 la pantalla no la muestra.
12. **El concepto se pasa a mayúsculas con `strtoupper`**, que no toca las
    tildes ni la eñe: "niño" queda "NIñO"
    (`test_the_concept_is_upper_cased_without_touching_accents`).
13. **El detalle de las líneas lleva el nombre del ingreso aunque esté vacío**:
    "Ingreso por Identificar " (`test_the_lines_are_described_with_the_name_of_the_income_upper_cased_even_when_it_has_none`).
14. **Sin líneas de comprobante no se escribe nada**
    (`test_an_identification_without_voucher_lines_saves_nothing`).
15. **Sin nombre del titular del banco no se guarda**: la pantalla legacy pedía
    que el nombre del banco no estuviera vacío; ese nombre solo salía si la
    cuenta bancaria del recaudo es una activa con titular en `terceros`
    ("Falta informacion para Crear la Cuenta"). Mientras tanto la cuenta del
    comprobante se busca sin mirar el estado, y si el número no corresponde a
    ninguna cuenta se usa el propio número
    (`test_a_collection_whose_bank_account_is_not_an_active_one_is_refused`,
    `test_a_bank_holder_without_a_name_is_refused`, `IdentificacionRepositoryTest`).
### Anular (`IdentificacionAnnulmentTest`)

16. **Un ingreso sin comprobante activo se anula igual.**

### Buscar (`IdentificacionRepositoryTest`)

17. **El selector de recaudos** lista los de estado `S` de cualquier movimiento
    (`test_the_pending_collections_include_any_movement`).

## Qué cambió respecto a las páginas legacy

Errores corregidos:

- **Un recaudo no se identifica dos veces** ni se identifica uno anulado
  (`test_a_collection_with_an_active_identification_is_not_identified_again`,
  `test_a_collection_that_is_no_longer_waiting_is_refused`), y la ventana ya no
  ofrece los que tienen un ingreso activo aunque sigan en `S`. Los que ya
  estaban repetidos no se tocan: se arreglan anulando el que sobra, y el recaudo
  sigue identificado con el otro
  (`test_a_collection_with_another_active_identification_stays_identified`).
- **El comprobante lleva el número del ingreso.** Era el mayor más uno, que podía
  no ser el que recibía la fila, y Anular habría anulado el comprobante de otro
  (`test_the_voucher_takes_the_number_the_identification_gets`).
- **Anular no revive filas anuladas o reversadas** del recaudo
  (`test_only_the_identified_row_of_the_collection_goes_back_to_waiting`); al
  guardar tampoco se marcan.
- **La fecha no puede ser anterior a la del recaudo** (decisión del 2026-12-22;
  `test_a_date_before_the_collections_is_refused_but_the_same_day_is_not`). Los
  ingresos viejos con fecha anterior no se tocan.
- **La parametrización contable rige desde su misma fecha**, como en el
  comprobante 27; antes, desde el día siguiente (decisión del 2026-12-22;
  `test_the_parametrization_is_in_force_from_its_own_date`).
- **Auditoría** al crear y anular (antes no había).
- **Buscar encuentra lo que contiene el texto** (antes "MARZO" no encontraba
  "APORTES MARZO" y "%" era comodín), y una fecha final sola sí filtra. Al buscar por
  texto o por recaudo no se aplican las fechas (desde el 2026-12-23, como en los
  demás buscadores).

Además:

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
- **Recaudo:** Buscar tiene una columna con el recaudo que identificó, Ver lo
  enlaza y el PDF lo muestra.
- **PDF:** uno solo, desde Ver, con **todas** las líneas (el legacy imprimía
  diez), el valor en letras, el diseño común (`App\Pdf\DocumentPdf`) y marca de
  agua cuando no está activo.
- **Excel:** el servidor repite la búsqueda completa y arma el Excel de
  listados común.
- **Ver:** muestra solo las líneas del movimiento `201` y es de solo lectura.
  Al guardar abre el ingreso creado.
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
