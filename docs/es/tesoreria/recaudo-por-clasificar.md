# Recaudo por clasificar

Esta guía describe la pantalla **Tesorería › Recaudo por clasificar**
(`tesosinidentificar`, comprobante tipo **27**): qué hace, dónde vive su
código, cómo se verificó contra las páginas legacy que reemplaza
(`teso-sinidentificar.php`, `teso-buscasinidentificar.php`,
`teso-editasinidentificar.php`, `teso-pdfsinidentificar.php`,
`teso-sinidentificarpdf.php` y `teso-ingresossinidentificarexcel.php`) y qué
errores de lógica de esas páginas se conservan a propósito.

La migración conservó lo que se escribía, incluidos sus errores; cada error
conservado tiene su propia prueba, para que corregirlo sea una decisión
explícita de tesorería y contabilidad. Después, en diciembre de 2026, la
pantalla se rehízo con los pasos, la vista previa y la búsqueda común, y se
agregó **editar** (ver *Qué cambió en el rediseño*).

## Qué hace

Un recaudo por clasificar es un dinero que entró al banco sin saber todavía
de qué ingreso es. Se registra con un ingreso fijo (el del dominio
`INGRESOS_IDENTIFICAR`) y se contabiliza en un comprobante tipo 27; cuando
tesorería lo identifica, se clasifica con las pantallas de
[identificar recaudo por clasificar](identificar-recaudo.md) (comprobante 35).

Tiene tres pantallas:

- **Crear** (`/tesoreria/recaudos/por-clasificar/crear`), en dos pasos con el
  resumen al lado:
  1. *De dónde llegó el dinero*: el contribuyente, la cuenta bancaria, la fecha
     (**Ayer** y **Hoy** a un clic, la fecha en palabras y si el periodo está abierto) y el
     concepto (hasta 200 caracteres). El contribuyente y el concepto no son
     obligatorios; el resumen avisa si van vacíos.
  2. *Ingresos que quedan por clasificar*: el centro de costo y cada valor, con
     **Agregar ingreso**. El ingreso no se escoge: es el del dominio
     `INGRESOS_IDENTIFICAR`, y se muestra con el rubro que tenga parametrizado.

  El resumen lleva el total, en letras, lo que falta y **Guardar**. Abajo se ve
  el **comprobante contable que quedará**, calculado en el servidor con la misma
  clase que guarda (`previsualizar`). El número se asigna al guardar.
- **Buscar** (`/tesoreria/recaudos/por-clasificar/buscar`), con la búsqueda
  común: número exacto; contribuyente o concepto; valor exacto; número de la
  identificación; cuenta bancaria; fechas y estados con cuántos hay en cada uno.
  El número ignora los demás filtros; el texto y la identificación ignoran las
  fechas. Abre desde el 1 de enero. El **Excel** repite la última búsqueda con
  todas las páginas y dice los filtros en palabras; suma los pendientes y los
  identificados (los anulados y reversados salen en gris).
- **Ver** (`/tesoreria/recaudos/por-clasificar/ver/{número}`; sin número abre el
  último): si se puede cambiar, el mismo formulario de Crear; si no, los datos de
  consulta. Además, el comprobante guardado, el enlace al ingreso identificado
  (ver [identificar recaudo](identificar-recaudo.md)), el PDF y la
  **identificación manual**.

Estados que muestra: `S` y `P` **Pendiente de identificar**, `I`
**Identificado**, `R` Reversado, `N` Anulado. Un recaudo que sigue en `S` pero
tiene un ingreso identificado activo (los hay viejos) se muestra y se filtra como
Identificado.

### Por qué no exige orden de fechas

La liquidación y el recaudo de ingresos internos no dejan guardar con una fecha
anterior a la del último documento. **Aquí no se aplica**: el recaudo se registra
cuando se conoce el extracto, con la fecha en que entró el dinero, y más de la
mitad de los guardados tienen fecha anterior a la del número previo. Solo se
exige que la fecha esté en un periodo abierto para el usuario
(`test_the_date_may_be_earlier_than_the_last_collection`).

### El presupuesto

Este recaudo **no escribe en el presupuesto**, y su identificación tampoco: el
comprobante 35 solo cancela el 27. En la ejecución de ingresos se ve el recaudo
con que después se registra, en su propia pantalla, el ingreso que era. La
pantalla lo avisa.

### Si cambian los parámetros del ingreso

Quien puede entrar a los ingresos tiene el enlace **Modificar parámetros**, que
los abre en otra pestaña. Al volver, la pantalla revisa si cambió la
parametrización de los ingresos agregados (`IngresoFingerprint`) o cuál es el
ingreso fijo; si cambió, no deja guardar hasta oprimir **Actualizar parámetros**,
que conserva los valores. La causación no se elige: este comprobante se escribe
siempre, con las cuentas de la parametrización.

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
comprobante y deja auditoría. No se ofrece si el recaudo ya tiene su ingreso
identificado, ni deja guardar si el formulario tiene cambios pendientes. La
columna `comprobante` es **entera** (`tesoidentidicadoscont`: `id`,
`id_identificado`, `comprobante`) y la base de producción no es estricta: lo
digitado se guarda como lo corta la base (ver *Errores de lógica conservados*).

### Al guardar

1. Revisa el periodo cerrado del usuario (`bloqueos()`: `dominios`
   `PERMISO_MODIFICA_DOC`, `valor_final <= fecha`, `valor_inicial = cédula`).
   Si no hay fila: "No es posible guardar: la fecha está en un periodo cerrado
   para usted."
2. Toma el número siguiente (`MAX + 1`, contando las filas de reversión) y lo
   bloquea hasta terminar.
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

5. Deja la auditoría con lo guardado: cabecera, ingresos y líneas del comprobante.

Si algo falla se deshace todo.

### Editar

Desde Ver, con permiso `u`, solo si está pendiente de identificar, no tiene un
ingreso identificado activo, y la fecha guardada y la nueva están en un periodo
abierto. En una sola transacción, con la fila bloqueada, reescribe la cabecera,
las líneas y el comprobante 27; si no tenía comprobante, lo crea. Conserva el
número, la vigencia y el usuario que lo creó, y no toca las filas de reversión
`401`. La auditoría guarda solo lo que cambió. Un comprobante en una conciliación
cerrada no se puede cambiar.

Si la cuenta bancaria del recaudo ya no está activa, el formulario pide elegir
otra. Un recaudo guardado con un ingreso fijo anterior puede conservarlo; las
líneas nuevas llevan el actual.

### Anular

Desde Ver, con permiso `d` y las mismas condiciones de editar. Anula el
comprobante (27, número) si está activo y pone `estado = 'N'` en **todas** las
filas del recaudo, en una sola transacción. Las líneas
(`tesosinidentificar_det`) no se tocan. Deja auditoría.

### Permisos

Los de la opción del menú (`tesoreria/recaudos/por-clasificar/crear`; en las
sesiones abiertas antes de que el menú apuntara aquí, los de
`teso-sinidentificar`): `r` para buscar, ver, PDF y Excel; `w` para crear y la
identificación manual; `u` para editar; `d` para anular.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Tesoreria/RecaudoPorClasificar/`: `Recaudo` (lo que se guarda), `RecaudoLine`, `RecaudoRecorder` (crear, editar y las líneas de la vista previa), `RecaudoAnnulment` (anular), `IdentificacionManual`, `RecaudoCatalog` (consecutivo, bloqueo de la fila, ingresos, centros de costo, cuentas bancarias), `RecaudoRepository` (buscar, totales por estado, ver, vecinos), `RecaudoSearch`, `RecaudoDetail`, `RecaudoPdf`, `RecaudoSpreadsheet`, `InvalidRecaudo` |
| Controlador | `app/Http/Controllers/Tesoreria/Recaudos/RecaudoPorClasificarController.php` |
| Rutas | `routes/tesoreria.php`: `tesoreria/recaudos/por-clasificar/crear`, `.../buscar`, `.../ver` y las de abajo |
| Vistas | `Vistas/Tesoreria/Recaudos/RecaudoPorClasificar/` (`_formulario.php` lo comparten Crear y Ver), la ficha y la búsqueda comunes |
| Vue | `assets/js/Tesoreria/Recaudos/recaudo_por_clasificar.js`, sobre `assets/js/Tesoreria/documento_comun.js` |
| Pruebas | `tests/Unit/Modules/Tesoreria/RecaudoPorClasificar/` |

## Endpoints

Todos son `POST` a `/tesoreria/recaudos/por-clasificar/<ruta>` y responden JSON,
salvo `pdf` y `excel`.

| Ruta | Permiso | Recibe | Responde |
|---|---|---|---|
| `datos-iniciales` | r | `recaudo` (al editar) | ingresos con su rubro y huella, centros de costo, cuentas, vigencia |
| `terceros` | r | `keyword`, `person` | terceros activos |
| `previsualizar` | r | lo de `guardar` y `recaudo` (al editar) | comprobante, letras, si el periodo está abierto, error |
| `guardar` | w | `fecha`, `cuenta` (contable), `concepto`, `tercero`, `cc`, `lineas` (JSON `[{ingreso, valor}]`) | `consecutivo` |
| `actualizar` | u | `recaudo` y lo de `guardar` | mensaje |
| `anular` | d | `recaudo` | mensaje |
| `busqueda` | r | `numero`, `texto`, `valor`, `identificacion`, `cuenta`, `estado`, `fecha_inicial`, `fecha_final`, `pagina`, `por_pagina` | `data`, `total`, `valor`, `estados`, `paginas` |
| `excel` | r | los mismos filtros | el `.xlsx` con todos los resultados |
| `datos` | r | `recaudo` | el recaudo, vecinos y letras |
| `identificacion-manual` | w | `recaudo`, `comprobante` | mensaje |
| `pdf` | r | `recaudo` | el PDF |

## Cómo se verificó contra las páginas legacy

Las pruebas de `tests/Unit/Modules/Tesoreria/RecaudoPorClasificar/` arman una base
descartable con el esquema real de las tablas (copiado de `cubarral_alcal`)
y modo SQL no estricto, como producción, y comprueban fila por fila lo que
las páginas legacy escribían (recaudo, líneas y comprobante), lo que
buscaban y lo que anulaban.

En la migración, sobre copias locales de cinco bases se reconstruyó con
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
  `?recibo=N`, y Buscar lo lee como `?documento=N`.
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
prueba en `RecaudoRecorderTest` salvo que se indique otra.

### Al guardar

1. **Sin fila de `PERMISO_MODIFICA_DOC` no se guarda**
   (`test_a_user_without_a_lock_row_saves_nothing`).
2. **El siguiente número es `MAX + 1` sobre todos los movimientos**, también las
   filas de reversión `401`
   (`test_the_number_is_taken_on_saving_counting_the_reversal_rows`).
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
    (`test_the_taxpayer_and_the_concept_may_be_blank`, `RecaudoTest`).
11. **Sin líneas de comprobante no se escribe nada**
    (`test_a_collection_without_voucher_lines_saves_nothing`).

### Anular (`RecaudoAnnulmentTest`)

12. **Se anulan todas las filas del recaudo** (todos los movimientos) y las
    líneas quedan como estaban.
13. **Un recaudo sin comprobante activo se anula igual.**

### Identificación manual (`IdentificacionManualTest`)

14. **No revisa el periodo cerrado.**
15. **Se puede identificar un recaudo anulado.**
16. **El comprobante manual se guarda en una columna entera sin validar**:
    "12" y " 12 " quedan 12, "12abc" queda 12, y un vacío o un texto como
    "CD-12" queda **0** (`test_the_voucher_number_is_saved_in_an_integer_column_as_the_database_cuts_it`).
17. **Un 0 cuenta como sin comprobante**: el recaudo queda identificado, y
    como Ver lo lee como "Con comprobante" queda de solo lectura y ya no se
    puede cambiar desde la pantalla. Lo mismo pasa con un comprobante vacío
    (`test_a_voucher_that_is_not_a_number_is_saved_as_zero_and_locks_the_collection`,
    `test_a_blank_voucher_number_is_saved_and_locks_the_collection`,
    `test_a_row_with_a_null_voucher_is_updated_and_counts_as_none`,
    `RecaudoDetailTest`). El rechazo "El recaudo ya está identificado con
    un comprobante." solo se da en ese caso (estado `I` sin número), el mismo
    en que la pantalla legacy mostraba el campo de solo lectura y sin botón
    (`test_an_identified_collection_without_a_voucher_is_read_only`); el
    servidor legacy no lo revisaba.

### Buscar (`RecaudoRepositoryTest`)

18. **Solo se listan los recaudos del movimiento `201`**, del más nuevo al más
    viejo.

### Esquema

19. **`idcomp` de `tesosinidentificar` es numérico y se guarda en 0** (la
    página legacy mandaba un vacío; la base lo convertía).
    Ver `RecaudoRecorderTest`, primera prueba.

## Qué cambió en el rediseño

Diferencias deliberadas de diciembre de 2026 frente a la primera migración:

- **Editar**, que no existía.
- **Anular** pasa de Buscar a Ver, pide el permiso `d` (antes `w`) y no deja
  anular un recaudo que siga en `S` con un ingreso identificado activo: hay que
  anular primero ese ingreso.
- **Auditoría** al crear, editar, anular e identificar a mano. Antes no quedaba.
- **El número se asigna al guardar.** Ya no se muestra uno provisional ni existe
  el rechazo por número repetido.
- **Un concepto contable sin cuenta para el centro de costo** en esa fecha se
  rechaza, diciendo cuál. Antes el comprobante quedaba sin esa parte
  (`test_an_income_with_a_part_without_account_for_the_cost_center_is_refused`).
- **El concepto de más de 200 caracteres se rechaza**; antes lo cortaba la base.
  Los saltos de línea quedan como espacios.
- **Búsqueda común** en lugar de los patrones `LIKE`: "%" y "_" son texto,
  "MARZO" encuentra "APORTES MARZO" y sin filtros salen todos.
- **Excel** con la cuenta bancaria y el ingreso con que se identificó. El PDF no
  cambia: sigue diciendo ACTIVO.

## Qué cambió respecto a las páginas legacy

De la primera migración; lo que el rediseño volvió a cambiar está arriba:

- **Seguridad:** todo el SQL usa sentencias preparadas. Antes un apóstrofo
  en el concepto o la búsqueda rompía la consulta (e inyectaba SQL).
- **Permisos:** se revisan los de la opción del menú.
- **Una transacción:** antes, si fallaba una línea del detalle, se seguía y
  se confirmaba lo demás; ahora se deshace todo.
- **Validaciones que solo rechazan datos falsificados:** la cuenta bancaria
  debe ser una que ofrece el selector, los valores deben ser mayores que 0,
  el recaudo debe existir para anular o identificar, y solo se anula un
  recaudo en estado `S` (el botón ya se ofrecía solo para ellos). El
  ingreso se toma del servidor (`INGRESOS_IDENTIFICAR`), no del formulario.
- **Estado real:** Buscar y el Excel muestran el estado guardado en lugar del semáforo del legacy.
- **Firmas del PDF:** las de "Firmas pdf" (Administración > Recursos), documento "Recaudo por
  clasificar", vigentes en su fecha; si no hay, "Recibido y sello" en blanco.
- **PDF:** uno solo, desde Ver, con **todas** las líneas (el legacy imprimía
  una), el valor en letras, el diseño común (`App\Pdf\DocumentPdf`) y marca
  de agua cuando no está activo.
- **Excel:** el servidor repite la búsqueda completa y arma el Excel de
  listados común.
- **Ver:** muestra solo las líneas del movimiento `201` (el legacy unía
  todos los movimientos y duplicaba las filas de un recaudo con reversión).
- **No se portó** la rama de reversión de Crear (`401`/`402`), ni el
  re-guardado de Ver (`oculto = 2`): ninguna pantalla llegaba a ellos. Las
  filas `401` que ya existan siguen contando para el número siguiente.
- **Aviso de cambios sin guardar.** La etiqueta de arriba se vuelve ámbar en
  cuanto se escribe algo que se perdería, y el navegador pide confirmar antes de
  salir. En Crear no cuentan la fecha ni el centro de costo que vienen puestos.
- **Un ingreso mal parametrizado se rechaza** antes de guardar (ver
  [ingresos-otros-tributos.md](ingresos-otros-tributos.md#alertas-de-mala-parametrización)):
  sin líneas, con un concepto sin cuenta con `debito = 'N'` en la fecha o con
  porcentajes que no suman 100. La legacy guardaba el comprobante sin la parte
  de ese ingreso o, si ninguno daba líneas, no guardaba nada sin decir por qué
  (`test_an_income_that_is_not_parametrized_is_refused`).
