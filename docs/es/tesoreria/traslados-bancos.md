# Traslados bancarios

Esta guía describe la pantalla **Tesorería › Traslados › Traslados Bancos**
(`tesotraslados_cab` y `tesotraslados`, comprobante tipo **10**): qué hace, dónde
vive su código, qué se conserva de la pantalla anterior y qué cambió.

## Qué hace

Registra el dinero que pasa de una cuenta bancaria a otra. El menú abre **Crear**;
quien puede consultar pero no crear pasa a Buscar.

- **Crear** (`/tesoreria/traslados/bancos/crear`), en tres pasos con el resumen al
  lado y, abajo, el **comprobante contable que quedará**, calculado en el servidor
  con la misma clase que guarda (`previsualizar`):
  1. *Cuándo se hizo y por qué*: la fecha y el concepto (hasta 200 caracteres).
  2. *Qué clase de traslado es*: entre cuentas propias o a otra entidad de la red; y,
     entre cuentas propias, con situación de fondos (CSF), sin ella (SSF, queda por
     devolver) o la devolución de un SSF, que llena el paso 3 al revés.
  3. *De qué cuenta a cuál, y cuánto*: cuentas, centros de costo, número de la
     transacción (hasta 50 caracteres) y valor.

  Lo escrito en el paso 3 ya cuenta. **Agregar otro traslado** es solo para poner
  varios en el mismo documento; entonces aparece la lista.
- **Buscar** (`/tesoreria/traslados/bancos/buscar`), con la búsqueda común: número
  exacto; concepto, transacción, cuenta o banco; valor exacto; cuenta bancaria, de
  origen o de destino; clase; fechas y estados. El **Excel** repite la última
  búsqueda con todas las páginas; los anulados y reversados salen en gris y fuera
  del total.
- **Ver** (`/tesoreria/traslados/bancos/ver/{número}`): el mismo formulario si se
  puede editar, o los datos de consulta; el comprobante guardado, el PDF, **Anular**
  y **Reversar**.

## Reglas

- **Saldo de la cuenta de origen**: si no tiene
  [saldo contable](egresos.md#saldo-contable-de-la-cuenta-bancaria) no se guarda, tampoco hacia otra entidad.
- **Número**: el mayor más uno. **Vigencia**: el año de la fecha.
- **Comprobante interno**: crédito al banco de origen y débito al de destino. Si los
  centros de costo son distintos, también sus cuentas de patrimonio
  (`centrocosto.cuenta_patrimonio`): sin ellas no se guarda.
- **A otra entidad**: se guarda en las dos bases, cada una con su número y su
  comprobante, y cada uno anota el número del otro. La contrapartida es la cuenta de
  traslados de cada entidad (`tesoparametros.cuentatraslado`), obligatoria en las
  dos. Primero se confirma la base de destino y luego la propia: si la segunda
  confirmación fallara, el de destino quedaría solo. Es así desde antes.
- **SSF**: queda pendiente hasta que otro traslado activo lo devuelve. Mientras esté
  devuelto no se edita, anula ni reversa: primero se anula el que lo devolvió.
- **Fechas**: en un periodo abierto para el usuario; al editar, también la guardada.
  No tienen que seguir el orden de los números.
- **Editar** (permiso `u`): solo los que son entre cuentas propias.
- **Anular** (permiso `d`): deja en `N` la cabecera y las líneas, y anula el
  comprobante.
- **Reversar** (permiso `w`, como antes): pide una fecha que no sea anterior a la del
  traslado y un motivo de más de 12 caracteres. Deja el traslado en `R`, agrega el
  movimiento `401` y crea el comprobante 2010 con los valores al revés.
- **Anular o reversar uno a otra entidad cambia solo el propio**: en la otra hay que
  hacerlo aparte, y la pantalla lo avisa con su número.
- **Conciliación cerrada**: si el comprobante tiene movimientos en una, no se edita ni
  se anula.
- **Auditoría**: con detalle al crear, editar, anular y reversar, en la entidad propia.
- **Firmas del PDF**: de "Firmas pdf" (Administración > Recursos), documento "Traslados bancarios",
  los que estén vigentes en la fecha del traslado; si no hay, la firma sale en blanco.
  Antes salían de `firmaspdf_det` 11: quien firmaba allí hay que registrarlo de nuevo.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Tesoreria/TrasladoBancario/`: `Traslado`, `TrasladoLine` y `Fondos` (lo que envía el formulario), `ContabilizacionTraslado`, `TrasladoRecorder` (guardar, editar, anular, reversar), `TrasladoRepository`, `TrasladoDetail`, `TrasladoSearch`, `TrasladoCatalog`, `TrasladoNetwork` (las entidades de la red), `TrasladoPdf`, `TrasladoSpreadsheet` |
| Controlador | `app/Http/Controllers/Tesoreria/Traslados/TrasladosBancosController.php` |
| Rutas | `routes/tesoreria.php`, sección Traslados |
| Vistas | `Vistas/Tesoreria/Traslados/Bancos/` |
| Vue | `assets/js/Tesoreria/Traslados/traslados_bancos.js` |
| Pruebas | `tests/Unit/Modules/Tesoreria/TrasladoBancario/` |

| Ruta (`tesoreria/traslados/bancos/…`) | Qué hace |
|---|---|
| GET `crear`, `buscar`, `ver/{número}` | Las pantallas |
| POST `datos-iniciales`, `entidad` | Centros de costo y cuentas activas: los propios y los de otra entidad |
| POST `pendientes` | Los SSF por devolver |
| POST `previsualizar` | El comprobante que quedaría; no guarda |
| POST `guardar`, `actualizar`, `anular`, `reversar` | Lo que dicen |
| POST `busqueda`, `excel` | Una página, y todas en Excel |
| POST `datos`, `pdf` | Uno guardado, y su PDF |

Las líneas del comprobante las arma la misma clase de
[Reflejar traslados bancarios](../contabilidad/reflejar-traslados-bancarios.md); una
prueba compara los dos resultados.

## Qué cambió frente a la pantalla anterior

- No se puede trasladar de una cuenta bancaria sin saldo contable; antes no se
  revisaba.
- Se puede editar un traslado entre cuentas propias; antes, el guardado de Ver fallaba.
- Anular y Reversar están en Ver; anular pide permiso, que antes no se revisaba, y
  deja anuladas también las líneas.
- Un SSF anulado ya no aparece por devolver, y al anular el que lo devolvía vuelve a
  quedar pendiente. Quien devuelve debe decir cuál; hay tres viejos que no lo dicen.
- El concepto es obligatorio, y no se admite la misma cuenta con el mismo centro de
  costo en los dos lados.
- Un documento va a una sola entidad de destino.
- En los de otra entidad, el lado de ella muestra código, cuenta y banco, sin nombre
  de centro de costo: la pantalla ya no abre la otra base para consultar.
- Los anteriores al tipo de traslado (`SDF`) salen como "Sin definir" y son de consulta.
- El concepto o el número demasiado largo se rechaza; antes lo cortaba la base.

## Cómo se verificó

Pruebas con dos bases temporales, la propia y la de otra entidad, y lectura de los
3.166 traslados reales de una entidad, comparados con su comprobante. De los activos
que lo tienen, solo el 1927 no coincide, y así está guardado desde antes. Las pantallas
se vieron en el navegador con respuestas simuladas; falta probarlas en la aplicación.
