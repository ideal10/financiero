# Recibo de caja

Esta guía describe la pantalla **Tesorería › Recibo de caja**: qué hace,
dónde vive su código, cómo se comparó con las páginas legacy que reemplaza
(`teso-recibocaja.php`, `teso-buscarecibocaja.php` y
`teso-recibocajaver.php`, con su ventana de notas
`notaspararevelacioneditar.php`) y qué errores de lógica de esas páginas se
conservan a propósito.

La migración **no cambia la funcionalidad**: la pantalla escribe y muestra lo
mismo que las páginas legacy, incluidos sus errores. Cada error conservado
que toca lo que se guarda tiene su propia prueba, para que corregirlo sea una
decisión explícita de tesorería y contabilidad.

## Qué hace

Un recibo de caja (`tesoreciboscaja`) recauda una liquidación de uno de tres
tipos y lo contabiliza en un comprobante tipo **5**:

| Recaudo | Liquidación | Ingresos |
|---|---|---|
| Predial (`1`) | `tesoliquidapredial` y sus años (`tesoliquidapredial_det`) | `tesoingresos_predial` 01/02 (urbano) o 03/04 (rural), vigencia actual o anterior |
| Industria y Comercio (`2`) | `tesoindustria`, una cuota | `tesoingresos_ica` del tipo de ingreso de la declaración |
| Otros Recaudos (`3`) | `tesorecaudos` y sus líneas (`tesorecaudos_det`) | `tesoingresos` |

Si el año tiene cobro por recibo (`dominios` `COBRO_RECIBOS`, tipo `S`), se
agrega como primera línea.

Tiene tres pantallas:

- **Crear** (`/tesoreria/recaudos/recibos-caja/crear`): fecha, vigencia,
  tipo de recaudo, número de liquidación (doble clic o el botón `...` lista
  las liquidaciones pendientes del tipo elegido), forma de recaudo (caja,
  con el selector de cajas activas que propone la principal, o banco, con
  el selector de cuentas bancarias), concepto con su nota para revelaciones,
  cuota, contribuyente, valor y el detalle de ingresos con el total en
  letras. Al guardar abre el recibo en Ver.
- **Buscar** (`/tesoreria/recaudos/recibos-caja/buscar`): por número de
  recibo, rango de fechas y tipo de recaudo, paginado. Propone las fechas
  del primer día del mes a hoy y busca al abrir (al volver de Ver
  repite la búsqueda anterior); doble clic abre el
  recibo. Tiene Excel (todos los resultados) y CSV (la página en pantalla).
- **Ver** (`/tesoreria/recaudos/recibos-caja/ver/{número}`): el recibo, sus
  pestañas *Recibo caja* (ingresos y valor en letras) y *Afectación
  presupuestal* (`pptorecibocajappto`), la caja de un recibo en efectivo
  (la que tiene su cuenta), la nota para revelaciones (se puede
  editar) y el PDF, que sigue siendo `teso-pdfrecaja01.php`. Doble clic en la
  liquidación o en un ingreso abre su pantalla legacy. Las flechas van al
  recibo anterior o siguiente que exista (no aparecen cuando no hay más
  hacia ese lado) y digitar un número y dar Enter abre ese.

### Al guardar

Comunes a los tres tipos:

1. Revisa el periodo cerrado (`dominios` `PERMISO_MODIFICA_DOC`) y que el
   número de la pantalla siga libre.
2. Si el concepto está vacío toma el de la liquidación. La cuenta débito es
   la de la caja elegida (`teso_cajas`, que debe seguir activa) o la del
   banco elegido. Esa cuenta queda en `tesoreciboscaja.cuentacaja`. Las cajas
   se configuran en **Parametrización › Parámetros Tesorería**
   ([parametros-tesoreria.md](parametros-tesoreria.md)).

**Predial:**

1. Rechaza la liquidación si ya tiene un recibo activo.
2. Escribe el recibo: su número es el que le da la base. Pone la
   liquidación en `P` y marca pagados los años (`tesoprediosavaluos`).
3. Escribe el comprobante y la contabilidad y presupuesto de cada año, por
   concepto (predial, sobretasa ambiental y bomberil, intereses, descuentos,
   alumbrado, papelería), en `Modules\Tesoreria\ReciboCaja\ContabilizacionPredial`.
   El recibo guarda en `id_comp` el id de su comprobante.
4. Al final registra el pago en AMS (`AMS\PropertyTax::recordPaymentReceipt`).
   Si AMS lo rechaza, o si algo local falló antes, no queda nada guardado.

**Industria y Comercio:**

1. Escribe el recibo con el número `MAX(id_recibos) + 1`, el que mostraba
   la pantalla; el comprobante, el detalle y la nota toman ese mismo número.
2. Suma la cuota pagada a `tesoindustria.pagos` y la cierra (`P`) en la
   última.
3. Contabiliza anticipo, impuesto, sanciones, avisos y bomberil por cuota, el
   presupuesto y un ajuste de redondeo, en `ContabilizacionIndustriaComercio`.

**Otros Recaudos:**

0. Rechaza un ingreso mal parametrizado (ver el último punto de «Qué cambió»).
1. Rechaza el recaudo si ya tiene un recibo activo.
2. El número es `MAX(id_recibos) + 1`. Escribe el comprobante, la
   contabilidad y el presupuesto de cada línea por su porcentaje
   (`ContabilizacionOtrosRecaudos`), y después el recibo (movimiento `101`)
   con ese mismo número.
3. Pone el recaudo en `P`.

Al final escribe el detalle (`tesoreciboscaja_det`) y la nota.

Todo se guarda en una transacción. El comprobante tipo 5 se escribe con
`Modules\Contabilidad\Comprobante\ComprobanteStore` cuando ya están todas sus líneas: los
débitos y créditos del encabezado son la suma de sus líneas, y se rechaza
(sin guardar nada) un comprobante sin líneas (falta parametrización), uno
cuyas líneas no cuadran, o un número que ya tiene un comprobante tipo 5
activo.

Los permisos son los de la opción del menú (`teso-recibocaja`): `r` para
abrir, buscar, ver, el Excel y la nota, `w` para guardar.

### Auditoría

Guardar queda en **Administración › Reportes › Auditoría** con la función
"Recibo de caja", el número del recibo, el usuario, la IP y la hora. El
detalle trae fecha, vigencia, tipo, liquidación, forma de recaudo y cuenta,
contribuyente, concepto, valor y cada ingreso. Las páginas legacy no
auditaban.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Tesoreria/ReciboCaja/`: `ReciboCaja` (lo que se guarda), `ReciboCajaRecorder` (guardar), `ContabilizacionPredial`, `ContabilizacionIndustriaComercio`, `ContabilizacionOtrosRecaudos`, `ReciboCajaQueries` (consultas y estado compartido), `ContabilizacionContext`, `ReciboCajaCatalog` (consecutivo, liquidación, cuentas, cobro por recibo), `LiquidacionReciboCaja`, `ReciboCajaLine`, `CobroRecibo`, `ReciboCajaRepository` (buscar, ver, nota), `ReciboCajaSearch`, `ReciboCajaDetail`, `ReciboCajaSpreadsheet` (Excel), `ReciboCajaAudit`, `InvalidReciboCaja` |
| Controlador | `app/Http/Controllers/Tesoreria/Recaudos/ReciboCajaController.php` |
| Rutas | `routes/tesoreria.php`: `tesoreria/recaudos/recibos-caja/crear`, `.../buscar` y `.../ver` |
| Vistas | `Vistas/Tesoreria/Recaudos/ReciboCaja/` |
| Vue | `assets/js/Tesoreria/Recaudos/recibo_caja.js` |
| Pruebas | `tests/Unit/Modules/Tesoreria/ReciboCaja/` |

## Endpoints

Todos son `POST` a `/Tesoreria/Recaudos/ReciboCaja/<método>` y responden
JSON, salvo `excel`.

| Método | Recibe | Responde |
|---|---|---|
| `getDatosIniciales` | — | `consecutivo`, `cajas` (las activas, la principal primero), `puede_guardar` |
| `getLiquidacion` | `tipo`, `liquidacion`, `vigencia` | la liquidación: concepto, contribuyente, valor, cuotas, líneas, total y letras |
| `getCuentasBancarias` | `buscar` | las cuentas del selector |
| `guardar` | `tipo`, `liquidacion`, `fecha`, `vigencia`, `numero`, `modo`, `cuenta` (banco), `cash_box` (id de la caja), `concepto`, `nota` | `consecutivo`; si falla, el mensaje y el siguiente número libre |
| `getBuscar` | `numero`, `fecha_inicial`, `fecha_final`, `tipo`, `pagina`, `por_pagina` | `data` y la paginación |
| `excel` | los mismos filtros | el `.xlsx` con todos los resultados |
| `getDatos` | `recibo` | `recibo`, `letras`, `vecinos` |
| `guardarNota` | `recibo`, `nota`, `valor` | — |

## El Excel

Antes era la página de resultados en pantalla con estilos básicos. Ahora:

- trae **todos** los recibos de la búsqueda, no solo la página visible;
- usa el Excel de listados común (`App\Spreadsheet\ListingSpreadsheet`),
  con el escudo, el nombre y NIT de la entidad, los filtros y la hora;
- fechas y valores son fechas y números de Excel (antes el formato de número
  caía en otra columna);
- tiene tipo, documento, contribuyente, dirección, concepto, valor,
  liquidación y estado (Activo, Pago, Anulado, Reversado);
- los anulados y reversados van en gris y fuera del total, con una nota de
  cuántos quedan fuera;
- el encabezado queda fijo y con filtros, y se imprime horizontal, a una
  página de ancho.

El CSV conserva las columnas y valores del `reporterecibos.csv` legacy: la
página en pantalla, el estado como letra y el valor sin formato.

## Cómo se comparó con las páginas legacy

Sobre copias locales de tres bases de tenants:

- **Guardar:** un script ejecutó el bloque de guardado de
  `teso-recibocaja.php` (extraído del archivo) y el código nuevo sobre el
  mismo estado, dentro de transacciones que se revierten, y comparó fila por
  fila recibo, detalle, comprobante (encabezado y líneas) y presupuesto. Con
  los 40 recibos más recientes de cada tipo en cada base: 359 de 360
  idénticos. El que difiere es un recibo de ICA a banco cuya cuenta ya no
  tiene número de cuenta bancaria, que la pantalla tampoco deja guardar.
- **Contra lo guardado:** se reconstruyeron 150 recibos de cada tipo y se
  compararon con lo que guardó la pantalla. En Otros Recaudos, 150 de 150.
  En Predial, 143 de 150: los 7 restantes los guardó una versión anterior de
  la pantalla (otro texto en la sobretasa bomberil, concepto sin `ord/tot`,
  sin la línea de presupuesto de impresión). En ICA, la parametrización de
  `tesoingresos_ica_det` cambió después de guardarlos, por eso la
  comparación útil es la anterior.
- **Buscar y Ver:** se revisaron recibos de los tres tipos, en caja y banco,
  y con acuerdo de pago.

## Enlaces viejos

Las páginas legacy quedan como redirecciones (marcadas `RETIRED`, con su
código como registro):

- `teso-recibocaja.php` lleva a Crear; el menú sigue apuntando ahí.
- `teso-buscarecibocaja.php` lleva a Buscar y conserva `?idcta=` como el
  recibo a resaltar.
- `teso-recibocajaver.php?idrecibo=N` lleva a Ver; sin número, a Buscar.
  Así siguen funcionando los auxiliares de ingresos de presupuesto y las
  pantallas de reflejar ICA.

## Errores de lógica conservados

Estos errores venían de las páginas legacy y **siguen igual**. Se listan para
que tesorería y contabilidad decidan cuáles corregir.

### Al guardar (todos)

1. **Corregido:** todo se guarda en una transacción y en Predial el pago se
   registra en AMS al final, así que ya no quedan recibos a medias ni pagos
   en AMS sin recibo.
2. **La cuenta contable es la de la última parametrización anterior a la
   fecha del recibo**, sin contar la del mismo día, y un concepto sin
   parametrización usa la fecha del concepto anterior.
3. ~~La cuenta de caja puede quedar vacía~~: corregido con las cajas (ver
   "Qué cambió").
4. **La nota se guarda con valor vacío** y la hora sin ceros (`9:5`).

### Predial

5. **El detalle repite la línea del año actual:** se agrega otra vez al
   final, con el ingreso del último año.
6. **Corregido:** el recibo de predial queda ligado a su comprobante
   (`id_comp`), no al último id insertado.
7. **Los ingresos (vigencia actual o anterior) se eligen por la vigencia de
   la pantalla**, no por la fecha del recibo.
8. Varias descripciones del comprobante tienen errores de texto
   ("Reconocimiento deIntereses", "Sobtretasa", "impresion" e "Impresion").

### Industria y Comercio

9. **Se puede guardar otra vez para la misma declaración:** la validación de
   duplicado siempre pasa. **Corregido en parte:** un número de recibo que
   ya tiene comprobante tipo 5 activo se rechaza.
10. **Corregido:** el comprobante, el detalle y la nota usaban el número de
    la pantalla (`MAX + 1`) y la fila del recibo el que le daba la base
    (`AUTO_INCREMENT`). Cuando el contador iba adelante, el recibo quedaba
    partido en dos números (en cubarral, la fila en 49265 y su comprobante y
    detalle en 48325) y Ver no lo encontraba. Ahora la fila se guarda con
    `MAX + 1`. Lo mismo en Otros Recaudos (n.º 18).
11. **El `id_comp` del comprobante se escribe en todos los recibos de la
    declaración**, no solo en el nuevo.
12. **Las descripciones del comprobante no llevan el año.**
13. **Los descuentos de la declaración no se aplican:** sus marcas siempre
    quedan vacías.
14. **El anticipo no se divide por cuotas**, el resto sí.
15. **Las sanciones negativas se contabilizan** (la condición es
    `|| valor > 0` y deja pasar cualquier valor).
16. **El ajuste de redondeo es acumulado** y va contra la cuenta del banco;
    en caja queda sin cuenta.
17. **La línea de cobro por recibo vuelve a contabilizar toda la
    declaración.**

### Otros Recaudos

18. **El número es `MAX + 1` leído antes de escribir el recibo.**
    **Corregido:** la fila tomaba el `AUTO_INCREMENT` y podía quedar con
    otro número que su comprobante y su detalle (en cubarral, la fila en
    49267 y el resto en 49266); ahora se guarda con ese `MAX + 1`. Si dos
    usuarios guardan a la vez, el segundo choca con la clave y no se guarda
    nada.
19. **La sección presupuestal se arrastra:** una línea sin sección toma la de
    la línea anterior.
20. **El tipo de tercero del ingreso se busca comparando el código como
    número** (`'07'` encuentra `7`).

### Crear

21. **Cambiar de liquidación no cambia el concepto** si ya tenía texto.
22. **La opción de acuerdo de pago y la cuenta puente no se pueden usar:**
    el tipo "Por acuerdo" nunca se activa en Crear.

### Buscar

23. **El tipo solo no busca:** pide "Utilice el filtro de busqueda".
24. **El número se busca con `LIKE` sin comodines:** "48" no encuentra el
    480, pero "4%" trae todos los que empiezan por 4.
25. **Una sola fecha no filtra.**
26. **Los recibos en estado `P` no muestran estado.**
27. La búsqueda tenía una anulación sin botón (código muerto). No se migró.

### Ver

28. **Los ingresos y el cobro por recibo se recalculan con la vigencia del
    usuario**, no con la del recibo: un recibo de otro año puede mostrar
    otros códigos.
29. **Con acuerdo de pago:** el acuerdo se encuentra por el número de recibo
    en cualquier acuerdo; el nombre del contribuyente queda vacío; la fecha y
    el estado se buscan por el número del acuerdo y pueden no salir; las
    líneas son las del acuerdo con el número de la liquidación del recibo.
30. **Editar la nota la guarda con fecha `0000-00-00`** y con el valor del
    recibo.

## Qué cambió respecto a las páginas legacy

No cambia lo que se guarda, lo que se busca ni lo que se muestra. Cambia:

- **Seguridad:** todo el SQL usa sentencias preparadas.
- **Errores de SQL:** antes se ignoraban y la pantalla seguía; ahora un
  fallo detiene el guardado con un mensaje.
- **Liquidación activa:** solo se guarda con una liquidación encontrada y
  activa. Antes se podía guardar un recibo sin líneas.
- **Número ocupado:** si otro usuario tomó el número de la pantalla, avisa y
  muestra el siguiente. Antes el botón no hacía nada hasta recargar.
- **Permisos:** se revisan `r` y `w` de la opción del menú en cada endpoint.
- **El Excel:** ver arriba.
- **Ver ya no escribe** `reporterecibos.csv` en el almacenamiento cada vez
  que se abre un recibo (nadie lo leía desde Ver). El CSV de Buscar se
  descarga directamente.
- **La cuenta bancaria en Ver es de solo lectura.** Antes era un selector
  que recargaba la página sin guardar nada.
- **Crear lista las liquidaciones pendientes del tipo de recaudo** (estado
  `S`, el mismo criterio con el que acepta una), con búsqueda y paginación.
  Antes había que conocer el número.
- **Buscar abre con los recibos del mes actual hasta hoy.** Antes abría
  con las fechas vacías y había que dar Buscar.
- **Las flechas de Ver saltan los números sin recibo.** Antes iban al
  número ±1 y, en un hueco de la numeración, mostraban la pantalla vacía.
- **Un recibo que no existe** muestra "El recibo N no existe."
- **Agenda no aparece**, como en las demás pantallas nuevas.
- **Varias cajas:** el recibo en efectivo elige una caja activa de
  `teso_cajas` y debita su cuenta. Antes usaba siempre
  `tesoparametros.cuentacaja`, que podía estar vacía. Ver muestra la caja y
  la auditoría la registra en "Recaudado en".
- **Aviso de cambios sin guardar.** En Crear, una etiqueta a la derecha de
  los datos del recibo dice "En creación" y se vuelve ámbar ("cambios sin
  guardar") en cuanto se elige o escribe algo que se perdería (recaudo,
  liquidación, modo, cuenta, concepto o nota; la fecha y la vigencia que
  vienen por defecto no cuentan). Mientras tanto, el navegador pide
  confirmar antes de salir de la página. El legacy no avisaba.
- **Un ingreso mal parametrizado se rechaza** (otros recaudos): antes de
  guardar se revisa cada ingreso de la liquidación contra `tesoingresos` /
  `tesoingresos_det` ([reglas](ingresos-otros-tributos.md#alertas-de-mala-parametrización)):
  sin líneas, porcentajes que no suman 100, concepto sin cuenta con
  `debito = 'S'` en la fecha (`'N'` para el cobro por recibo) o línea
  presupuestal sin cuenta, con cuenta no seleccionada, sin clasificadora donde
  la cuenta tiene clasificador o sin fuente (ni en la línea ni en
  `tesoingresos_fuentes`). La legacy guardaba el recibo sin ese asiento o sin
  esa fila de presupuesto sin avisar. Al comparar el recibo con la fecha se
  acepta la parametrización del concepto vigente **en** la fecha (`<=`), un
  poco más laxo que el `<` estricto con que se contabiliza; en ese caso el
  recibo se guarda como siempre
  (`test_an_income_whose_percentages_do_not_add_up_to_100_is_refused_and_nothing_is_saved`,
  `test_an_income_whose_concept_has_no_debit_account_is_refused_instead_of_leaving_the_entry_out`,
  `test_an_income_with_a_budget_account_that_is_not_selected_or_has_no_source_is_refused`).
