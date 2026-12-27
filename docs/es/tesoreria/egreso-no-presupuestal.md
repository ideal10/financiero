# Egreso no presupuestal

Esta guía describe la pantalla **Tesorería › Pagos › Egreso No Presupuestal**
(`tesopagotercerosvigant`, comprobante tipo **15**): qué hace, dónde vive su
código, qué se conserva de la pantalla anterior y qué cambió.

## Qué hace

Paga a un tercero las retenciones que se practicaron a otros (la DIAN, una
estampilla) o los ingresos que se recaudaron para él. Lo que se paga no toca el
presupuesto; las retenciones propias que se practican al pagar sí: son ingreso de la
entidad.

El menú abre **Crear**. Quien puede consultar pero no crear pasa a Buscar.

- **Crear** (`/tesoreria/pagos/egreso-no-presupuestal/crear`), en pasos con el
  resumen al lado:
  1. *A quién, cuándo y por qué se paga*: el tercero, la fecha (con **Ayer** y
     **Hoy**, y si está en un periodo abierto para el usuario) y el concepto.
  2. *De dónde sale el dinero*: transferencia o cheque, con su cuenta bancaria y su
     número; efectivo, si la entidad tiene cuenta de caja; o sin situación de
     fondos, con el medio de pago.
  3. *Resolución que ordena el pago*, opcional: número, fecha y archivo.

  Debajo, **lo que se paga** (retención o ingreso, centro de costo y valor, en
  varias líneas que se pueden cambiar o quitar) y las **retenciones que se
  practican al pagar**. Al final, los **rubros de ingresos que afectan** y el
  **comprobante contable que quedará**, calculados en el servidor con las mismas clases
  que guardan.
- **Buscar** (`…/buscar`), con la búsqueda común: número exacto; tercero, concepto,
  cheque, transferencia o resolución; valor exacto; cuenta de la que salió; retención
  o ingreso que se pagó; fechas y estados con cuántos hay en cada uno. El **Excel**
  repite la última búsqueda con todas las páginas; los anulados salen en gris y fuera
  del total.
- **Ver** (`…/ver/{número}`): si está activo, su fecha está en un periodo abierto y el
  usuario puede editar, el mismo formulario de Crear; si no, los datos de consulta.
  Además, el comprobante guardado, el PDF y **Anular**.

## Reglas

- **Saldo de la cuenta**: si la cuenta bancaria no tiene
  [saldo contable](egresos.md#saldo-contable-de-la-cuenta-bancaria) no se guarda.
- **Qué se puede pagar**: las retenciones activas marcadas de terceros y los ingresos
  activos marcados de terceros.
- **Cuenta de cada concepto**: la de **crédito** de su concepto contable (donde quedó
  lo recaudado) vigente a la fecha en su centro de costo; si no tiene, la de débito.
  Con varias líneas en la parametrización manda la última que tenga cuenta y, en un
  ingreso, las de su vigencia más nueva. Una cuenta que no empiece por 1 a 5 no sirve.
  Son reglas de la pantalla anterior.
- **Comprobante** (15, con el número del egreso). Por cada línea, un **débito** a la
  cuenta del concepto y un **crédito** a la del banco, la caja o el medio de pago, sin
  lo que se le retiene. Por cada retención que se practica, un **crédito** a la cuenta
  de su concepto de ingreso (repartido por los porcentajes de su parametrización) y un
  **débito** a la cuenta de cada concepto que se paga, según su valor.
- **Valor**: `tesopagotercerosvigant.valor` es lo que se paga, sin descontar las
  retenciones. El **neto** es lo que sale; va en Ver, en el Excel y en el PDF.
- **Un cheque** solo sale de una cuenta corriente.
- **Retenciones**: mayores que cero, sin repetir, y entre todas no pueden superar lo
  que se paga.
- **Afectación presupuestal** (`pptoretencionotrosegresos`): cada retención propia se
  reparte, al centavo, entre los rubros de su parametrización según sus porcentajes, con
  su fuente, sección y clasificadora, en la vigencia de la fecha del egreso, medio de pago
  `CSF` y vigencia del gasto 1. Es la regla del [egreso](egresos.md) con orden de pago. Una
  de terceros no afecta. Si a una le falta algo (rubro, fuente, decir si es de terceros),
  no se guarda y se dice qué. La leen la ejecución y el auxiliar de ingresos, el reporte
  de fuentes y el PAC; los de un egreso anulado no se cuentan.
- **Fechas**: en un periodo abierto para el usuario; al editar, también la que estaba
  guardada. No se exige que siga el orden de los números.
- **Editar** (permiso `u`): cabecera, líneas, retenciones, rubros y comprobante en una
  sola transacción. **Anular** (permiso `d`): deja todo en `N` y anula el comprobante. Un
  egreso anulado no se puede cambiar.
- **Auditoría** ("Otros Egresos"): al crear, lo guardado; al editar, solo lo que
  cambió; al anular, el cambio de estado.
- **Archivo**: PDF, imagen, Word o Excel, hasta 20 MB, en
  `informacion/resolucion_no_presupuestal/`, con un prefijo único que no se muestra.
- **Firmas del PDF**: de "Firmas pdf" (Administración > Recursos), documento "Egreso no
  presupuestal" (llave `tesoreria.egreso-no-presupuestal`), vigentes en la fecha del
  egreso; si no hay, sale en blanco para firmar a mano. Antes salían de `pptofirmas`.

## Datos antiguos

- **`tesopagotercerosvigant_det.movimiento`** guardaba el **id** de la retención y,
  desde el 4 de diciembre de 2025, su **código**. Los dos se cruzan: el 13 es "Turismo"
  por id y "Honorarios" por código. `RetencionGuardada` decide por la cuenta guardada
  y, si no alcanza, por la fecha. También se corrigieron la declaración de retenciones
  (no encontraba los pagos nuevos) y la impresión masiva (nombraba mal los viejos).
- **Líneas perdidas**: la llave de la tabla era (egreso, concepto, tipo), y la segunda
  línea de un mismo concepto no se guardaba, sin aviso. Ver lo dice cuando el detalle
  no suma el valor. La migración `…000116` les da un id propio y su centro de costo.
- **Cuentas de antes de 2018** (`11100514`): se leen como la actual (`111005014`).
- **Sin afectación presupuestal**: la pantalla anterior no la escribía, aunque los informes
  ya leían la tabla. Ver avisa si un egreso activo practicó retenciones propias y no la
  tiene; se escribe al guardarlo otra vez, sin cambiar nada más, si su periodo está abierto.
- Algunos pagos viejos no dicen con qué se pagó: salen como "Banco, sin número".

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Tesoreria/EgresoNoPresupuestal/`: `EgresoNoPresupuestal`, `EgresoLinea` y `EgresoRetencion` (lo que envía el formulario), `EgresoNoPresupuestalAsiento` (el comprobante), `EgresoNoPresupuestalAfectacion` (los rubros), `EgresoNoPresupuestalRecorder` (guardar, editar, anular), `EgresoNoPresupuestalReflejo`, `RetencionGuardada`, `ArchivoResolucion`, y el catálogo, la consulta, la búsqueda, el PDF y el Excel |
| Controlador | `app/Http/Controllers/Tesoreria/Pagos/EgresoNoPresupuestalController.php` |
| Rutas | `routes/tesoreria.php`, sección Pagos |
| Vistas | `Vistas/Tesoreria/Pagos/EgresoNoPresupuestal/` |
| Vue | `assets/js/Tesoreria/Pagos/egreso_no_presupuestal.js` |
| Reflejar | `cont-pagotercerosvigant-reflejar.php` (pantalla legacy; usa `EgresoNoPresupuestalReflejo`) |
| Migraciones | `…000116_alter_tesopagotercerosvigant_det`, `…000117_add_firma_egreso_no_presupuestal` |
| Pruebas | `tests/Unit/Modules/Tesoreria/EgresoNoPresupuestal/` |

| Ruta (`tesoreria/pagos/egreso-no-presupuestal/…`) | Qué hace |
|---|---|
| GET `crear`, `buscar`, `ver/{número}` | Las pantallas |
| POST `datos-iniciales`, `terceros` | Los catálogos |
| POST `previsualizar` | El comprobante y los rubros que quedarían; no guarda |
| POST `guardar`, `actualizar`, `anular` | Lo que dicen |
| POST `busqueda`, `excel` | Una página, y todas en Excel |
| POST `datos`, `pdf` | Uno guardado, y su PDF |

Los permisos son los de la opción `tesoreria/pagos/egreso-no-presupuestal/crear`
(`opciones.legacy.144`).

## Qué cambió frente a la pantalla anterior

- No se puede pagar de una cuenta bancaria sin saldo contable; antes no se revisaba.

**Seguridad**

- Todo el SQL usa sentencias preparadas; antes los datos del navegador iban dentro de
  la consulta. Lo que se muestra va escapado.
- Buscar, exportar y anular revisan el permiso; antes bastaba tener una sesión.
- El PDF y el Excel salen de lo guardado; antes imprimían lo que enviara el navegador,
  y se podía sacar un comprobante con datos inventados.
- El archivo de la resolución admite solo documentos, no reemplaza al de otro egreso y
  no pasa por una carpeta temporal que cualquiera vaciaba.

**Lógica**

- Editar conserva el modo y el medio de pago, la resolución y el archivo, y no duplica
  los valores cuando hay varias líneas.
- Un egreso anulado ya no vuelve a quedar activo al guardarlo.
- Dos líneas con el mismo concepto se guardan las dos, cada una con su centro de costo.
- Las retenciones que se practican se descuentan de la cuenta de cada concepto según su
  valor, y al centavo. Antes iban en pesos y todas a la cuenta del último.
- Si un concepto no tiene cuenta, no se guarda y se dice cuál; antes quedaba un
  comprobante con la cuenta vacía (los egresos 255, 355 y 390 de una entidad).
- El número lo pone la base; antes dos usuarios podían tomar el mismo.
- **Reflejar** usa el mismo cálculo. Antes leía el código de la retención como id y
  cambiaba la cuenta. No refleja un egreso con líneas perdidas.
- El valor del PDF en letras es el neto.
- Las retenciones propias afectan el presupuesto de ingresos. Reflejar no lo cambia: solo
  vuelve a escribir el comprobante.

## Límites

Un egreso viejo cuya cuenta contable empieza, en la parametrización de hoy, después de
su fecha no se puede cambiar ni reflejar hasta corregir el concepto contable. Se puede
consultar, imprimir y anular.

## Cómo se verificó

Pruebas con una base temporal, y el cálculo nuevo sobre los 539 egresos reales de una
entidad (2013 a 2026), sin escribir, contra su comprobante guardado: 250 iguales; 13 con
líneas perdidas; 230 cuya cuenta no está vigente a su fecha en la parametrización de hoy;
41 con otra cuenta por la misma razón, salvo el 518, que dañó la confusión de id y
código; y 5 distintos (3 con la cuenta vacía y 2 viejos con otras cuentas).
Los valores coinciden en todos los que se pudieron calcular.
