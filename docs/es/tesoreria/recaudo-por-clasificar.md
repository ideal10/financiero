# Recaudo por clasificar

Esta guía describe la pantalla **Tesorería › Recaudo por clasificar**
(`tesosinidentificar`, comprobante tipo **27**): qué hace, dónde vive su
código, cómo se verificó contra las páginas legacy que reemplaza
(`teso-sinidentificar.php`, `teso-buscasinidentificar.php`,
`teso-editasinidentificar.php`, `teso-pdfsinidentificar.php`,
`teso-sinidentificarpdf.php` y `teso-ingresossinidentificarexcel.php`) y qué
errores de lógica de esas páginas se conservan a propósito.

La migración **no cambia lo que se escribe**: la pantalla guarda, anula e
identifica lo mismo que las páginas legacy, incluidos sus errores. Cada error
conservado tiene su propia prueba, para que corregirlo sea una decisión
explícita de tesorería y contabilidad.

## Qué hace

Un recaudo por clasificar es un dinero que entró al banco sin saber todavía
de qué ingreso es. Se registra con un ingreso fijo (el del dominio
`INGRESOS_IDENTIFICAR`) y se contabiliza en un comprobante tipo 27; cuando
tesorería lo identifica, se clasifica con las pantallas de
[identificar recaudo por clasificar](identificar-recaudo.md) (comprobante 35).

Tiene tres pantallas:

- **Crear** (`/tesoreria/recaudos/por-clasificar/crear`): número (el
  siguiente), fecha, vigencia (la del usuario), la cuenta bancaria (con el
  selector de cuentas), concepto, contribuyente, el ingreso (fijo), el
  centro de costo y los valores. Cada valor se agrega a la tabla con
  **Agregar**; abajo salen el total y el valor en letras.
- **Buscar** (`/tesoreria/recaudos/por-clasificar/buscar`): por número, por
  concepto o por fechas. Abre en el mes actual y busca sola. Pide las dos
  fechas o ninguna. Cada fila activa tiene el botón **Anular** (solo si el
  usuario puede modificar documentos de esa fecha); doble clic abre el
  recaudo. El botón **Excel** repite en el servidor la última búsqueda
  (`Modules\Tesoreria\RecaudoPorClasificar\RecaudoSpreadsheet`, sobre el Excel
  de listados común): entidad, título y filtros arriba; número, concepto,
  fecha, documento, contribuyente, valor y estado; y el total de los activos
  (los anulados y reversados salen en gris y no suman).
- **Ver** (`/tesoreria/recaudos/por-clasificar/ver/{número}`): el recaudo con
  su banco, sus líneas, su estado real, el enlace al ingreso identificado (si
  lo tiene, ver [identificar recaudo](identificar-recaudo.md)) y el PDF. Las
  flechas junto al número abren el anterior o el siguiente. Aquí también se
  hace la **identificación manual** (ver abajo).

Estados que muestra: `S` y `P` Activo, `I` Identificado, `R` Reversado, `N`
Anulado. Las páginas legacy pintaban un semáforo que no seguía el estado
(ver *Qué cambió*).

### Identificación manual

En Ver, un recaudo puede quedar identificado con el número del comprobante
con el que se clasificó fuera del sistema:

- sin registro en `tesoidentidicadoscont` (la tabla se llama así en la base):
  *por identificar*, se puede digitar el comprobante;
- con registro (comprobante distinto de vacío o `0`): *identificado*, se
  puede cambiar el número;
- estado `I` sin registro, o con comprobante `0` o nulo: queda de solo
  lectura con "Con comprobante".

Guardar marca el recaudo `I` y escribe o actualiza el número. No toca ningún
comprobante. La columna `comprobante` es **entera** (`tesoidentidicadoscont`:
`id`, `id_identificado`, `comprobante`) y la base de producción no es
estricta: lo digitado se guarda como lo corta la base (ver *Errores de lógica
conservados*).

### Al guardar

1. Revisa el periodo cerrado del usuario (`bloqueos()`: `dominios`
   `PERMISO_MODIFICA_DOC`, `valor_final <= fecha`, `valor_inicial = cédula`).
   Si no hay fila: "No Tiene los Permisos para Modificar este Documento".
2. Revisa que el número no exista en ningún movimiento: "Ya Existe un Recibo
   con este numero".
3. En una sola transacción escribe el comprobante tipo 27 con
   `Modules\Contabilidad\Comprobante\ComprobanteStore`, con los totales del encabezado como
   suma de débitos y créditos. Por cada línea y por cada fila de
   `tesoingresos_det` de la vigencia más reciente del ingreso, toma la
   parametrización del concepto contable (`conceptoscontables_det`, módulo 4,
   tipo `C`) de la `fechainicial` más reciente `<=` la fecha, y por cada
   cuenta con el mismo centro de costo y `debito = 'N'` escribe un **crédito**
   a la cuenta del concepto y un **débito** a la cuenta contable del banco,
   por `valor × porcentaje / 100`, con el detalle "Ingreso por Identificar "
   y el nombre del ingreso en mayúsculas, el tercero y el centro de costo del
   formulario. Sin líneas no se guarda nada.
4. Escribe `tesosinidentificar` (`idcomp` vacío, vigencia del usuario, banco =
   NIT del titular, `ncuentaban` = número de la cuenta, concepto en
   mayúsculas, `valortotal` = suma de lo digitado, estado `S`, movimiento
   `201`, usuario) y una fila de `tesosinidentificar_det` por línea.

Si algo falla se deshace todo.

### Anular

Desde Buscar, solo estado `S`. Revisa el periodo cerrado con la fecha del
recaudo ("No tiene permisos para anular este documento."), anula el
comprobante (27, número) si está activo y pone `estado = 'N'` en **todas** las
filas del recaudo, en una sola transacción. Las líneas
(`tesosinidentificar_det`) no se tocan. No deja auditoría, como el legacy.

### Permisos

Los de la opción del menú (`tesoreria/recaudos/por-clasificar/crear`; en las sesiones abiertas antes de que el menú apuntara aquí, los de `teso-sinidentificar`): `r` para buscar, ver, PDF y
Excel; `w` para crear, anular y la identificación manual. No usa `d`.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Tesoreria/RecaudoPorClasificar/`: `Recaudo` (lo que se guarda), `RecaudoLine`, `RecaudoRecorder` (guardar), `RecaudoAnnulment` (anular), `IdentificacionManual`, `RecaudoCatalog` (consecutivo, ingreso fijo, centros de costo, fecha de bloqueo, cuentas bancarias), `RecaudoRepository` (buscar, ver, vecinos), `RecaudoSearch`, `RecaudoDetail`, `RecaudoPdf`, `RecaudoSpreadsheet`, `InvalidRecaudo` |
| Controlador | `app/Http/Controllers/Tesoreria/Recaudos/RecaudoPorClasificarController.php` |
| Rutas | `routes/tesoreria.php`: `tesoreria/recaudos/por-clasificar/crear`, `.../buscar` y `.../ver` |
| Vistas | `Vistas/Tesoreria/Recaudos/RecaudoPorClasificar/` |
| Vue | `assets/js/Tesoreria/Recaudos/recaudo_por_clasificar.js` |
| Pruebas | `tests/Unit/Modules/Tesoreria/RecaudoPorClasificar/` |

## Endpoints

Todos son `POST` a `/Tesoreria/Recaudos/RecaudoPorClasificar/<método>` y
responden JSON, salvo `pdf` y `excel`.

| Método | Permiso | Recibe | Responde |
|---|---|---|---|
| `getDatosIniciales` | w | — | consecutivo, ingreso, centros de costo, fecha de bloqueo |
| `getLetras` | w | `valor` | el valor en letras |
| `getTerceros`, `getTercero` | w | `buscar` / `documento` | contribuyentes |
| `getCuentasBancarias` | w | `buscar` | las cuentas del selector |
| `guardar` | w | `consecutivo`, `fecha`, `cuenta_contable`, `cuenta`, `tercero_banco`, `banco`, `concepto`, `tercero`, `cc`, `valores` (JSON) | `consecutivo` |
| `getBuscar` | r | `numero`, `concepto`, `fecha_inicial`, `fecha_final` | `data` (con `can_annul`) |
| `anular` | w | `numero` | mensaje |
| `excel` | r | los mismos filtros | el `.xlsx` con todos los resultados |
| `getDatos` | r | `recibo` | el recaudo, vecinos y letras |
| `guardarIdentificacion` | w | `recibo`, `comprobante` | mensaje |
| `pdf` | r | `recibo` | el PDF |

## Cómo se verificó contra las páginas legacy

Las pruebas de `tests/Unit/Modules/Tesoreria/RecaudoPorClasificar/` arman una base
descartable con el esquema real de las tablas (copiado de `cubarral_alcal`)
y modo SQL no estricto, como producción, y comprueban fila por fila lo que
las páginas legacy escribían (recaudo, líneas y comprobante), lo que
buscaban y lo que anulaban.

Además, sobre copias locales de cinco bases se reconstruyó con
`RecaudoRecorder` el comprobante 27 de cada recaudo guardado (movimiento
201) y se comparó, línea por línea (cuenta, tercero, centro de costo,
detalle, débito y crédito), con el que escribió la página legacy:

| Base | Iguales | Distintos | Sin comprobante |
|---|---|---|---|
| aguas_castillo | 131 | 0 | 0 |
| san_juan_alcal | 66 | 0 | 0 |
| santa_rosalia_alcal | 176 | 2 | 0 |
| cubarral_servicios | 539 | 57 | 26 |
| cubarral_alcal | 2183 | 182 | 33 |

Todas las diferencias son posteriores al guardado o vienen de código que ya
no existe. Desde 2023 no queda ninguna fuera de estos dos casos:
- **El re-guardado de la página Ver.** Reescribía el detalle como
  "Recaudo Transferencia…" y a veces con otro tercero. Fueron 79 casos entre
  2018 y 2023, y en 2022 también las reversiones.
- **La parametrización rehecha después.** En 2014–2019 (cubarral) ya no hay
  concepto contable vigente a la fecha del recaudo, así que hoy no saldrían
  líneas.

## Enlaces viejos

Las páginas legacy quedan como redirecciones (marcadas `RETIRED`, con su
código como registro):

- `teso-sinidentificar.php` lleva a Crear. La opción del menú (`Librerias/services/Navegacion/Utiles/Variables.php`) apunta directo a `tesoreria/recaudos/por-clasificar/crear`, como entraba legacy, y cada base la toma al iniciar sesión.
- `teso-buscasinidentificar.php` lleva a Buscar; `?idcta=N` pasa a
  `?recibo=N`.
- `teso-editasinidentificar.php` (llevaba a Ver), `teso-pdfsinidentificar.php`,
  `teso-sinidentificarpdf.php` y `teso-ingresossinidentificarexcel.php`
  (respondían 410) se eliminaron el 2026-12-20: el PDF se imprime desde Ver y el Excel
  desde Buscar.

`teso-sinidentificar-ventana.php` y `teso-identificar*` se migraron después
(ver [identificar recaudo](identificar-recaudo.md)) y `teso-reporteidentificados.php`
después de ellas (ver [reporte de recaudos por clasificar](reporte-recaudos-por-clasificar.md)).

## Errores de lógica conservados

Estos comportamientos venían de las páginas legacy y **siguen igual**. Se
listan para que tesorería y contabilidad decidan cuáles corregir. Todos tienen
prueba en `CollectionRecorderTest` salvo que se indique otra.

### Al guardar

1. **El permiso se revisa antes que el número repetido**, y sin fila de
   `PERMISO_MODIFICA_DOC` no se guarda (`test_the_permission_is_checked_before_the_number`,
   `test_a_user_without_a_lock_row_saves_nothing`).
2. **El número ya usado se detecta en cualquier movimiento**, también si es
   una fila de reversión `401`. El siguiente número es `MAX + 1` sobre todos
   los movimientos (`test_a_number_already_taken_is_refused_even_by_a_reversal_row`,
   `CollectionCatalogTest`).
3. **Los totales del encabezado del comprobante son débitos y créditos**, no
   cero como en bienes y servicios (`test_it_saves_the_collection_its_lines_and_its_voucher`).
4. **La cuenta del banco que se debita es la contable**; en la cabecera se
   guarda el NIT del titular en `banco` y el número de cuenta en `ncuentaban`
   (`test_the_bank_of_the_header_is_the_holders_nit_and_the_debit_goes_to_the_accounting_account`).
5. **Solo cuentan las filas de la parametrización con `debito = 'N'` y el
   mismo centro de costo**, y los centros de costo se comparan como números:
   "1" encuentra "01" (`test_only_the_accounts_of_the_cost_center_marked_as_credit_side_are_booked`,
   `test_the_cost_centers_are_compared_as_numbers`).
6. **Se toma la parametrización más reciente `<=` la fecha, sin importar el
   centro de costo**: si esa fecha no tiene cuenta para el centro, no hay
   líneas y no se guarda (`test_the_parametrization_is_the_latest_of_the_concept_dated_on_or_before_the_collection`,
   `test_the_latest_parametrization_counts_even_when_it_has_no_account_of_the_cost_center`).
7. **El porcentaje del ingreso se aplica al comprobante pero no a
   `valortotal`**, que queda con lo digitado; y cada fila de
   `tesoingresos_det` de la vigencia más reciente genera sus propias líneas
   (`test_the_fiscal_year_is_the_users_and_the_total_is_what_was_typed`,
   `test_each_row_of_the_latest_income_version_books_its_own_percentage`).
8. **La vigencia que se guarda es la del usuario**, no la de la fecha
   (misma prueba del punto 7).
9. **El concepto se pasa a mayúsculas con `strtoupper`**, que no toca las
   tildes ni la eñe: "niño" queda "NIñO" (`test_the_concept_is_upper_cased_without_touching_accents`).
10. **El contribuyente y el concepto pueden ir vacíos**
    (`test_the_taxpayer_and_the_concept_may_be_blank`, `CollectionTest`).
11. **Sin líneas de comprobante no se escribe nada**
    (`test_a_collection_without_voucher_lines_saves_nothing`).

### Anular (`CollectionAnnulmentTest`)

12. **Se anulan todas las filas del recaudo** (todos los movimientos) y las
    líneas quedan como estaban.
13. **No deja auditoría.**
14. **Un recaudo sin comprobante activo se anula igual.**

### Identificación manual (`ManualIdentificationTest`)

15. **No revisa el periodo cerrado.**
16. **Se puede identificar un recaudo anulado.**
17. **El comprobante manual se guarda en una columna entera sin validar**:
    "12" y " 12 " quedan 12, "12abc" queda 12, y un vacío o un texto como
    "CD-12" queda **0** (`test_the_voucher_number_is_saved_in_an_integer_column_as_the_database_cuts_it`).
18. **Un 0 cuenta como sin comprobante**: el recaudo queda identificado, y
    como Ver lo lee como "Con comprobante" queda de solo lectura y ya no se
    puede cambiar desde la pantalla. Lo mismo pasa con un comprobante vacío
    (`test_a_voucher_that_is_not_a_number_is_saved_as_zero_and_locks_the_collection`,
    `test_a_blank_voucher_number_is_saved_and_locks_the_collection`,
    `test_a_row_with_a_null_voucher_is_updated_and_counts_as_none`,
    `CollectionDetailTest`). El rechazo "El recaudo ya está identificado con
    un comprobante." solo se da en ese caso (estado `I` sin número), el mismo
    en que la pantalla legacy mostraba el campo de solo lectura y sin botón
    (`test_an_identified_collection_without_a_voucher_is_read_only`); el
    servidor legacy no lo revisaba.
### Buscar (`CollectionRepositoryTest`)

20. **El número y el concepto se buscan con `LIKE` sin comodines ni escape**:
    "%" y "_" funcionan como comodines y "MARZO" no encuentra "APORTES MARZO".
21. **Sin ningún filtro no hay resultados; una fecha final sola no filtra**, y
    si falta la final se usa hoy.
22. **Solo se listan los recaudos del movimiento `201`**, del más nuevo al más
    viejo.

### Esquema

23. **`idcomp` de `tesosinidentificar` es numérico y se guarda en 0** (la
    página legacy mandaba un vacío; la base lo convertía).
    Ver `CollectionRecorderTest`, primera prueba.

## Qué cambió respecto a las páginas legacy

No cambia lo que se escribe. Cambia:

- **Seguridad:** todo el SQL usa sentencias preparadas. Antes un apóstrofo
  en el concepto o la búsqueda rompía la consulta (e inyectaba SQL).
- **Permisos:** se revisan `r` y `w` de la opción del menú.
- **Una transacción:** antes, si fallaba una línea del detalle, se seguía y
  se confirmaba lo demás; ahora se deshace todo.
- **Validaciones que solo rechazan datos falsificados:** la cuenta bancaria
  debe ser una que ofrece el selector, los valores deben ser mayores que 0,
  el recaudo debe existir para anular o identificar, y solo se anula un
  recaudo en estado `S` (el botón ya se ofrecía solo para ellos). El
  ingreso se toma del servidor (`INGRESOS_IDENTIFICAR`), no del formulario.
- **Estado real:** Buscar y el Excel muestran Activo, Identificado, Anulado o
  Reversado en lugar del semáforo del legacy.
- **PDF:** uno solo, desde Ver, con **todas** las líneas (el legacy imprimía
  una), el valor en letras, el diseño común (`App\Pdf\DocumentPdf`) y marca
  de agua cuando no está activo.
- **Excel:** el servidor repite la búsqueda completa y arma el Excel de
  listados común.
- **Ver:** muestra solo las líneas del movimiento `201` (el legacy unía
  todos los movimientos y duplicaba las filas de un recaudo con reversión).
- **Buscar** abre en el mes actual y busca sola (el legacy abría vacío).
- **No se portó** la rama de reversión de Crear (`401`/`402`), ni el
  re-guardado de Ver (`oculto = 2`): ninguna pantalla llegaba a ellos. Las
  filas `401` que ya existan siguen contando para el número siguiente y
  para saber si un número está usado.
- **Ver es de solo lectura** salvo la identificación manual.
- **Aviso de cambios sin guardar.** En Crear, una etiqueta arriba a la
  derecha dice "En creación" y se vuelve ámbar ("cambios sin guardar") en
  cuanto se elige o escribe algo que se perdería (cuenta, concepto,
  contribuyente, un valor o líneas agregadas; la fecha y el centro de costo
  que vienen por defecto no cuentan). En Ver, junto a la identificación
  manual, dice "En edición" y se vuelve ámbar si el número de comprobante
  difiere del guardado; cambiar de número con las flechas o escribiéndolo
  pide confirmar antes de descartarlo. Mientras tanto, el navegador pide
  confirmar antes de salir de la página. El legacy no avisaba.
- **Un ingreso mal parametrizado se rechaza** antes de guardar (ver
  [ingresos-otros-tributos.md](ingresos-otros-tributos.md#alertas-de-mala-parametrización)):
  sin líneas, con un concepto sin cuenta con `debito = 'N'` en la fecha o con
  porcentajes que no suman 100. La legacy guardaba el comprobante sin la parte
  de ese ingreso o, si ninguno daba líneas, no guardaba nada sin decir por qué
  (`test_an_income_that_is_not_parametrized_is_refused`).
