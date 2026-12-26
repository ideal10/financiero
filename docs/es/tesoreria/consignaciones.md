# Consignaciones

Esta guía describe la pantalla **Tesorería › Traslados › Consignaciones**
(`tesoconsignaciones_cab` y `tesoconsignaciones`, comprobante tipo **8**): qué
hace, dónde vive su código, qué se conserva de la pantalla anterior y qué cambió.

## Qué hace

Registra el dinero de la caja que se llevó al banco. Un documento puede tener
varias consignaciones, cada una con su número en el banco, su cuenta bancaria, su
centro de costo y su valor.

El menú abre **Crear**. Quien puede consultar pero no crear pasa a Buscar.

- **Crear** (`/tesoreria/traslados/consignaciones/crear`), en dos pasos con el
  resumen al lado:
  1. *Cuándo se consignó y por qué concepto*: la fecha, con **Ayer** y **Hoy** a un
     clic; si está en un periodo abierto para el usuario, revisado al elegirla; y el
     concepto, hasta 200 caracteres.
  2. *A qué cuentas entró*: la cuenta bancaria, el número de la consignación
     (hasta 50 caracteres), el centro de costo y el valor, con **Agregar**. Cada
     línea se puede cambiar o quitar.

  El resumen lleva el total, en letras, lo que falta y **Guardar**. Abajo se ve el
  **comprobante contable que quedará**, calculado en el servidor con la misma
  clase que guarda (`previsualizar`). El número lo pone la base al guardar.
- **Buscar** (`/tesoreria/traslados/consignaciones/buscar`), con la búsqueda
  común: número exacto; concepto, número de la consignación, cuenta o banco; valor
  exacto del documento; cuenta bancaria; fechas y estados con cuántos hay en cada
  uno. El número ignora los demás filtros; el texto ignora las fechas. Abre desde
  el 1 de enero. El **Excel** repite la última búsqueda con todas las páginas; las
  anuladas salen en gris y fuera del total.
- **Ver** (`/tesoreria/traslados/consignaciones/ver/{número}`): si está activa, su
  fecha está en un periodo abierto y el usuario puede editar, el mismo formulario
  de Crear; si no, los datos de consulta. Además, el comprobante guardado, el PDF y
  **Anular**.

## Reglas

- **Comprobante** (8, con el número del documento). Por cada línea, un **débito** a
  la cuenta contable del banco y un **crédito** a la cuenta de caja
  (`tesoparametros.cuentacaja`, la de la
  [caja principal](parametros-tesoreria.md)), con el banco como tercero, el centro
  de costo de la línea y el concepto como detalle. Los totales del encabezado son la
  suma de débitos y créditos.
- **Sin cuenta de caja configurada no se guarda**, y la pantalla lo dice.
- **Vigencia**: el año en que se registra, no el de la fecha. Editar no la cambia.
- **Fechas**: la fecha debe estar en un periodo abierto para el usuario; al editar,
  también la que estaba guardada. No se exige que siga el orden de los números.
- **Editar** (permiso `u`): cambia la cabecera, las líneas y el comprobante en una
  sola transacción. Si el comprobante faltaba, lo crea.
- **Anular** (permiso `d`): deja en `N` la cabecera y las líneas y anula el
  comprobante, con sus valores.
- **Conciliación cerrada**: si el comprobante tiene movimientos en una, no se puede
  cambiar ni anular hasta reabrirla.
- **Presupuesto**: no lo toca.
- **Auditoría**: al crear, lo guardado; al editar, solo lo que cambió; al anular, el
  cambio de estado.
- **Firmas del PDF**: de "Firmas pdf" (Administración > Recursos), documento "Consignaciones",
  vigentes en la fecha de la consignación; si no hay, sale en blanco para firmar a mano.

La consignación no dice qué recibos incluye, y el sistema no revisa que su valor
coincida con el recaudo en caja.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Tesoreria/Consignacion/`: `Consignacion` y `ConsignacionLine` (lo que envía el formulario), `ConsignacionRecorder` (guardar, editar, anular), `ConsignacionRepository`, `ConsignacionDetail`, `ConsignacionSearch`, `ConsignacionCatalog`, `ConsignacionPdf`, `ConsignacionSpreadsheet` |
| Controlador | `app/Http/Controllers/Tesoreria/Traslados/ConsignacionesController.php` |
| Rutas | `routes/tesoreria.php`, sección Traslados |
| Vistas | `Vistas/Tesoreria/Traslados/Consignaciones/` |
| Vue | `assets/js/Tesoreria/Traslados/consignaciones.js` |
| Pruebas | `tests/Unit/Modules/Tesoreria/Consignacion/` |

| Ruta (`tesoreria/traslados/consignaciones/…`) | Qué hace |
|---|---|
| GET `crear`, `buscar`, `ver/{número}` | Las pantallas |
| POST `datos-iniciales` | Centros de costo y cuentas bancarias activas |
| POST `previsualizar` | El comprobante que quedaría; no guarda |
| POST `guardar`, `actualizar`, `anular` | Lo que dicen |
| POST `busqueda`, `excel` | Una página, y todas en Excel |
| POST `datos`, `pdf` | Una guardada, y su PDF |

Los permisos son los de la opción `tesoreria/traslados/consignaciones/crear`
(`opciones.legacy.160`); antes la opción abría `…/buscar`.

## Qué cambió frente a la pantalla anterior

- El menú abre Crear, no Buscar.
- **Se pueden editar las líneas**; antes, solo la fecha y el concepto.
- **Ver muestra todas las líneas.** Antes escondía las de una cuenta bancaria que ya
  no existe, y el total no cuadraba
  (`test_a_line_whose_bank_account_is_gone_is_still_shown`). Para guardar cambios,
  esas líneas piden otra cuenta activa.
- **`tpago` y `cheque`** guardan `E` y vacío, como todas las consignaciones
  históricas; el modelo anterior escribía `2` y `3` fijos. Ninguna pantalla los lee.
- **Anular** pasa a Ver.
- Auditoría con detalle, Excel, vista previa del comprobante, total en letras y PDF
  con el diseño común y marca de agua en las anuladas. La firma ya no lleva el
  nombre de quien imprime.
- El concepto o el número demasiado largo se rechaza; antes lo cortaba la base.
- Todo el SQL usa sentencias preparadas.

## Cómo se verificó

Pruebas con una base temporal y lectura de los documentos reales de una entidad
(929, de 2013 a 2017), comparando el total de sus líneas con su comprobante. Los
comprobantes de esos años llevan como detalle "Consignacion {número} {banco}", de una
versión más vieja; se conserva el de la pantalla que se reemplazó, el concepto.
