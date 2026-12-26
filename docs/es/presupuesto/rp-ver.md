# Ver RP

Esta guía describe la pantalla **Presupuesto › Registro presupuestal › Ver**:
qué hace, dónde vive su código, cómo se verificó contra la página legacy que
reemplaza (`ccp-rpVisualizar.php`) y qué comportamientos de esa página se
conservan a propósito.

La migración **no cambia lo que se ve ni lo que se imprime**: el encabezado,
las líneas con los nombres de sus clasificadores, el total y el PDF salen como
antes. Al guardar se agregan validaciones, listadas en
[Diferencias deliberadas](#diferencias-deliberadas), cada una con su prueba.

## Qué hace

Ruta: `/presupuesto/procesos/registro-presupuestal/ver/<número>?vigencia=<año>`.
Sin `vigencia` toma la del usuario, como antes. Es la pantalla que abre el RP
básico después de guardar.

- **Ficha:** la ficha del documento (`Vistas/Templates/identidad.php`), que no se mueve al bajar:
  número (se escribe otro para abrirlo, o con las flechas al anterior o al
  siguiente), estado, fecha, vigencia, CDP y valor.
- **Datos** (panel izquierdo): fecha, tercero con su
  nombre, contrato, cuenta bancaria, supervisor y objeto. Quien no tiene permiso
  para guardar los ve bloqueados.
- **Movimiento:** si el RP tiene reversiones, unas tarjetas arriba cambian entre
  creación (201), reversión total (401) y reversión parcial (402).
- **Resumen** (panel derecho): valor del movimiento, también en letras, el CDP
  con su fecha y un enlace para abrirlo, quién solicita y el usuario que hizo el RP.
- **Rubros:** cuenta con su proyecto y programático, fuente, dependencia,
  vigencia del gasto, medio de pago, CPC y valor, con el total.
- **Supervisor:** es el del registro de contrato y no se cambia aquí, sino en
  [ese registro](registro-contrato.md) (ver la diferencia 12).
- **Guardar** cambia la fecha, el contrato, el objeto y el
  tercero del movimiento que se ve, y la cuenta bancaria del RP.
  - Un clic en el tercero abre el buscador (`selector-tercero`), que solo
    muestra los activos; al cambiarlo hay que
    escoger de nuevo su cuenta (si tiene una sola, se escoge sola).
  - La cuenta se escoge con un clic entre las del tercero.
- **PDF:** imprime con `rpPdf.php` si `configbasica.version` es 2, y si no con
  `ccp-rpPdf.php`, igual que antes. La pantalla les envía los mismos campos que
  enviaba el formulario legacy, con el RP guardado: lo que se cambió en
  pantalla y no se guardó no sale en el PDF.
- **Anular:** el botón Anular de la barra (para quien tiene el permiso `d`)
  anula el RP completo. Si no se puede, dice por qué; si se puede, pide
  confirmar. Ver [Anular](#anular).
- **Permisos:** la opción es `presupuesto/procesos/registro-presupuestal/menu`,
  la misma del RP básico. Para abrir la pantalla e imprimir se necesita `r`;
  para guardar, `w`; para anular, `d`.

## Reglas al guardar

`EdicionRpRecorder`, en una transacción:

- la fecha, el tercero y la cuenta bancaria son obligatorios;
- la fecha tiene que ser de la vigencia del RP;
- en un 201, la fecha no puede ser anterior a la del RP 201 anterior ni
  posterior a la del siguiente. Los RP anulados (`N`) y reversados (`R`) no
  cuentan;
- en una reversión (401/402), la fecha no puede ser anterior a la del RP. Al lado de la fecha se lee ese rango («Se admite fecha desde el… hasta el…») y, si
  la escogida no cabe, se avisa antes de guardar. Sale de `EdicionRpRecorder::dateRange()`,
  con la misma regla del guardado;
- el tercero tiene que existir. Si se cambia el tercero o la cuenta bancaria,
  la cuenta tiene que ser del tercero;
- se actualiza solo la fila del movimiento que se ve, en `ccpetrp`. El contrato
  se corta a 10 caracteres, el tamaño de la columna;
- la cuenta bancaria reemplaza la de todas las filas del RP en `ccpetrp_banco`.
  Si el RP no tiene ninguna fila, se crea una;
- se escriben las dos auditorías: `ccpet_auditoria` con la función `Rp` y la
  acción "Editar", y `auditoria` con la acción `editar`.

## Anular

`AnulacionRpRecorder` (antes en la búsqueda de RP, ver
[rp-buscar.md](rp-buscar.md)) revisa que el RP:

- exista y esté activo (S);
- no tenga un destino de compra activo (`ccpetdc`);
- no esté ligado a una nómina activa (`hum_nom_cdp_rp`);
- tenga sin comprometer todo su valor: el saldo del RP (obligaciones, nómina y
  reversiones, como lo calcula el RP básico) debe ser igual a la suma de sus
  líneas 201.

Al abrir el RP, `datos` responde si se puede anular y, si no, el motivo. El
servidor lo vuelve a revisar, con el RP bloqueado, antes de anular. Si cumple,
pone el estado N en todas las filas del RP (también en las de sus
reversiones), deja en 0 el valor de todas sus líneas y devuelve a activo (S) su
CDP si estaba completo (C). También escribe las dos auditorías ("Anular").

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Presupuesto/Rp/`: `RpRepository` (el movimiento con sus nombres, los movimientos del RP, el último número, el supervisor del registro de contrato y el PDF que usa la entidad), `EdicionRp` (lo que llega del formulario), `EdicionRpRecorder` (guardar), `AnulacionRpRecorder` (anular). Usa `RpBasicoQuery` para el tercero y sus cuentas, y `SaldoRpQuery` para el saldo |
| Controlador | `app/Http/Controllers/Presupuesto/Procesos/RegistroPresupuestal/RpController.php` |
| Rutas | `routes/presupuesto.php`: `presupuesto/procesos/registro-presupuestal/ver/{consecutivo}`, `…/datos`, `…/guardar`, `…/anular` |
| Vista | `Vistas/Presupuesto/Procesos/RegistroPresupuestal/ver.php` |
| Vue | `assets/js/Presupuesto/Procesos/RegistroPresupuestal/rp_ver.js` |
| Pruebas | `tests/Unit/Modules/Presupuesto/Rp/RpRepositoryTest.php`, `EdicionRpRecorderTest.php`, `EdicionRpTest.php`, `AnulacionRpRecorderTest.php` |

## Endpoints

`POST` a `/presupuesto/procesos/registro-presupuestal/<ruta>`:

| Ruta | Recibe | Responde |
|---|---|---|
| `datos` (permiso `r`) | `fiscal_year`, `rp`, `movement_type` | el movimiento, los movimientos del RP, el último número, el total en letras, la página del PDF y, con permiso `d`, `anulacion` (`posible`, `motivo`) |
| `anular` (permiso `d`) | `fiscal_year`, `rp` | mensaje |
| `guardar` (permiso `w`) | `fiscal_year`, `rp`, `movement_type`, `date` (d/m/Y), `contract`, `purpose`, `third_party`, `bank_account` | mensaje |
| `basico/terceros`, `basico/tercero` | ver [rp-basico.md](rp-basico.md#endpoints) | búsqueda de terceros, y nombre y cuentas bancarias de uno |

## Enlaces viejos

- `ccp-rpVisualizar.php?is=<número>&vig=<año>` redirigía a la pantalla nueva y
  se eliminó el 2026-12-20. Los auxiliares de gastos, la nómina y las ejecuciones abren
  `presupuesto/procesos/registro-presupuestal/ver/<número>?vigencia=<año>`.
- El RP básico abre directamente la pantalla nueva después de guardar.
- `terceros-ventana-rp.php`, `ventana-funcionarios.php` y
  `peticionesjquery/getBancosTercero.php` quedan como estaban. Esta pantalla ya
  no los usa; otras páginas pueden usarlos.

## Cómo se verificó contra la página legacy

Las pruebas arman una base descartable con el esquema real de las tablas.

Sobre la base de Cubarral se ejecutaron las consultas de la página legacy,
copiadas tal cual, y `RpRepository::find()` para **cada movimiento de cada RP
de 2021 a 2026**: 4.246 movimientos y 8.997 líneas. Se comparó, sin ninguna
diferencia:

- del encabezado: fecha, estado, contrato, CDP con su fecha y solicitante,
  tercero y su nombre, supervisor y su nombre, cuenta bancaria con su
  descripción, objeto y usuario;
- de cada línea: tipo de gasto, dependencia, medio de pago, vigencia del gasto,
  proyecto, programático, cuenta, fuente y CPC con sus nombres, DIVIPOLA, CHIP
  y valor;
- el total.

Por HTTP se probaron:

- la redirección de los enlaces viejos;
- la pantalla y los datos de los RP 28 y 30 (este último en su 401);
- un RP que no existe;
- los PDF de `rpPdf.php` y `ccp-rpPdf.php`;
- los rechazos al guardar: faltan datos, fecha de otra vigencia, fecha
  posterior a la del RP siguiente, tercero inexistente y cuenta ajena.

Los rechazos no cambiaron nada en la base. También se guardó un cambio real en
el RP 28 dentro de una transacción que se deshizo al final.

Falta probar en el navegador: guardar un cambio de tercero con su cuenta, y el
PDF.

**Anulación.** Se intentó anular cada uno de los 3.774 RP activos de Cubarral,
cada intento dentro de una transacción que se deshizo: se aceptan 92 y se
rechazan los demás, con el motivo. Una anulación completa (RP 1075 de 2026)
dejó el RP en N, sus líneas en 0 y las dos auditorías, y se deshizo al final.
Por HTTP, `datos` respondió que el RP 1075 se puede anular y que los RP 28 y
1072 no, porque están ligados a las nóminas 571 y 667. Falta pulsar Anular en
el navegador.

## Comportamientos conservados

1. **Los nombres salen de cualquier versión de los catálogos** (la primera fila
   que se encuentre). La vigencia del gasto se busca por `codigo`, aunque la
   línea guarda su id. La dependencia se busca por su id tal como está
   guardado. Un CPC que empieza por un dígito menor que 5 es un bien, y
   cualquier otro un servicio
   (`test_the_names_come_from_any_catalog_version_with_the_legacy_lookups`).
2. **Solo se muestran las líneas con valor, ordenadas por cuenta**
   (`test_only_the_lines_with_a_value_are_shown_ordered_by_account`).
3. **La fecha y el solicitante del CDP son los del movimiento del CDP del mismo
   tipo.** Por eso una reversión del RP los muestra vacíos, salvo que el CDP
   también tenga una reversión de ese tipo
   (`test_a_reversal_shows_the_cdp_date_and_requester_only_when_its_cdp_has_that_movement_too`).
4. **La cuenta bancaria que se muestra es la primera fila del RP en
   `ccpetrp_banco` que exista en `teso_cuentas_terceros`,** buscada solo por
   número, sea de quien sea. En Cubarral, 592 RP tienen una cuenta que no es de
   su tercero y 1.038 se ven sin cuenta.
5. **Se edita cualquier movimiento, sea cual sea su estado,** y solo cambia la
   fila de ese movimiento: si se cambia el tercero de un 201, su reversión
   conserva el anterior
   (`test_it_updates_only_the_header_of_the_movement_shown_and_every_bank_row_of_the_rp`).
6. **La cuenta bancaria es obligatoria y reemplaza la de todas las filas del
   RP,** también las vacías que dejaban las reversiones legacy.
7. **El contrato se corta a 10 caracteres.**
8. **La flecha "siguiente" se detiene en el último número** del tipo de
   movimiento que se ve.

## Diferencias deliberadas

1. **SQL con parámetros y una sola transacción.** El legacy armaba el SQL con
   los valores del formulario: unas comillas en el objeto rompían el `UPDATE`.
2. **Guardar exige el permiso `w`.** La página legacy no revisaba permisos.
3. **La fecha tiene que ser de la vigencia del RP**
   (`test_the_date_must_be_in_the_fiscal_year`). El legacy dejaba poner una
   fecha de otro año.
4. **Los RP vecinos de un 201 son los 201 más cercanos que no estén anulados ni
   reversados.** El legacy miraba solo el número anterior y el siguiente; si
   uno de ellos estaba reversado, no revisaba ese lado
   (`test_the_date_of_a_201_stays_between_the_nearest_rps_not_annulled_nor_reversed`).
5. **La fecha de una reversión se compara con la del RP,** no con los RP
   vecinos, y no puede ser anterior
   (`test_a_reversal_date_may_not_predate_its_rp_but_is_not_checked_against_other_rps`).
6. **El tercero tiene que existir, y una cuenta bancaria nueva tiene que ser
   suya.** Si no se cambia ni el tercero ni la cuenta, se acepta la cuenta
   guardada aunque sea de otro, para poder corregir los demás datos de esos RP
   (`test_the_third_party_must_exist_and_own_a_new_bank_account`,
   `test_a_stored_bank_account_of_another_owner_does_not_block_other_changes`).
7. **Un RP sin fila en `ccpetrp_banco` recibe una.** El legacy hacía un
   `UPDATE` que no cambiaba nada y decía que había guardado (409 RP de Cubarral
   no tienen fila) (`test_an_rp_without_a_bank_row_gets_one`).
8. **Se escriben las dos auditorías.** El legacy no auditaba la edición
   (`test_it_writes_both_audit_logs_under_the_rp_function`).
9. **Mensajes claros.** El legacy decía "la fecha está fuera del rango
   permitido" también cuando faltaba la cuenta bancaria.
10. **Un número que no existe muestra un aviso** en lugar de la pantalla vacía.
    Al cambiar de número se conserva el movimiento si el RP lo tiene; si no, se
    muestra el 201.
11. **El PDF municipal recibe `detallegreso` vacío.** `ccp-rpPdf.php` lo lee
    sin usarlo; como el formulario legacy no lo enviaba, el PDF fallaba cuando
    PHP mostraba los avisos.
12. **El supervisor es el del registro de contrato** del CDP, y aquí solo se
    muestra. El RP no guarda de qué registro salió: se toma el no anulado de su
    mismo CDP y vigencia; si hay varios, el del tercero del RP y luego el más
    reciente. Si no hay registro, o no tiene supervisor, se muestra el guardado
    en el RP (`test_the_supervisor_is_the_one_of_the_contract_registration_of_the_cdp`).
    Guardar no toca el supervisor del RP. El legacy dejaba escribirlo; en
    Cubarral solo dos RP (448 de 2022 y 387 de 2025) tienen uno propio.
13. **El PDF imprime lo guardado,** no lo que hay en pantalla. Si hay cambios
    sin guardar, la pantalla lo avisa antes de imprimir. El legacy imprimía lo que
    se veía en pantalla, y así salía, por ejemplo, una fecha que no se había
    guardado.
14. **Aviso de cambios sin guardar.** Si se puede guardar, una etiqueta dice
    "En edición" y se vuelve ámbar ("cambios sin guardar") cuando lo que hay en
    pantalla difiere de lo guardado. Entonces el navegador pide confirmar antes de
    salir de la página, y la pantalla pide confirmar antes de cambiar de número o
    de movimiento. El legacy no avisaba.
15. **Se anula desde aquí.** En el legacy se anulaba desde la búsqueda de RP.
    El botón Anular dice si el RP se puede anular y, si no, por qué
    (`test_the_screen_is_told_why_an_rp_cannot_be_annulled_without_changing_anything`).
16. **No se anula un RP con obligaciones, nómina o reversiones.** El legacy
    anulaba cualquier RP activo sin destino de compra, aunque tuviera órdenes de
    pago o estuviera ligado a una nómina, que quedaban apuntando a un RP anulado.
    En Cubarral la búsqueda legacy ofrecía anular 1.169 RP; ahora se pueden 92
    (`test_only_an_active_rp_without_obligations_payroll_or_reversals_is_annulled`).
17. **El servidor revisa que el RP se pueda anular,** en una transacción, y
    exige el permiso `d`. El legacy no revisaba permisos y solo miraba el
    destino de compra.
18. **Las dos auditorías de la anulación usan la función `Rp`.** El legacy
    registraba la función 41, que no existe en `ccpet_funciones`
    (`test_it_writes_both_audit_logs_under_the_rp_function`).
