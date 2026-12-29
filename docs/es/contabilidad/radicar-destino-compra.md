# Radicar destino de compra

Esta guía describe Radicar destino de compra
(`/contabilidad/procesos/radicar-destino/…`): **Crear**, **Buscar** y **Ver**.
Las tres pantallas ya estaban en Vue; su lógica se rehízo sobre
`Modules\Contabilidad\DestinoCompra` sin cambiar lo que guardan ni lo que
muestran. `RadicarDestinoModel` quedó retirado (nota `RETIRED`); no se borra
porque el núcleo MVC lo carga con el controlador.

Radicar un registro presupuestal (RP) es asignarle a cada uno de sus rubros
un destino de compra y la programación contable (cuentas débito y crédito),
y anotar las retenciones que aplican.

## Crear

1. **Vigencia y RP.** Se elige la vigencia del CDP y se escribe el número del
   RP, o se busca en el selector (por número, objeto o tercero, paginado), que
   solo ofrece RPs de movimiento 201 que no tengan un radicado activo.
2. **Consulta del RP.** No se puede radicar si:
   - falta el número o la vigencia;
   - ya tiene un radicado activo (uno anulado no cuenta);
   - no existe en esa vigencia, está anulado o no tiene saldo;
   - es de nómina (`hum_nom_cdp_rp`);
   - no tiene rubros con valor.

   Si se puede, se cargan su cabecera (fecha, contrato, CDP, tercero, objeto
   del CDP o, si no tiene, el detalle del RP, valor, registro de contrato y
   enlace SECOP) y sus rubros con los nombres de cuenta, producto o servicio,
   fuente, indicador, vigencia del gasto, sección presupuestal y sector.
3. **Destino y cuentas.** Por cada rubro: destino de compra, si contabiliza y
   una o más parejas de cuentas débito/crédito. Las cuentas débito que se
   ofrecen salen del concepto contable de la cuenta presupuestal, en el centro
   de costo de la sección presupuestal y para el destino elegido; las cuentas
   del grupo 55 de un rubro de inversión sin destino solo salen si son del
   sector del rubro.
4. **Retenciones.** Al menos una, o marcar que no aplican. Su total no puede
   superar el valor del RP. Una inactiva o mal parametrizada se rechaza con lo
   que le falta, porque la obligación no la podría causar (ver
   [retenciones pagos](../tesoreria/retenciones-pago.md)).

Al guardar se crea el radicado en `ccpetdc` (con el consecutivo siguiente),
un renglón por rubro en `ccpetdc_detalle` con la primera pareja de cuentas,
las parejas adicionales en `ccpetdc_cuentasadd` y las retenciones en
`ccpetdc_retenciones`, y se anota en la auditoría.

## Ver

Muestra el radicado con su cabecera, rubros, cuentas y retenciones, con
flechas para pasar al consecutivo anterior o siguiente. Si está activo se
puede:

- **Actualizar:** cambiar el destino, si contabiliza y las cuentas de cada
  rubro, y las retenciones (con las mismas reglas de Crear). La cabecera y
  los rubros del RP no cambian.
- **Anular:** pasa a `N` el radicado, sus rubros, sus cuentas adicionales y
  sus retenciones. No se puede si el RP tiene órdenes de pago activas o
  pagadas. Después de anular, el RP se puede volver a radicar.

Ambas acciones se anotan en la auditoría.

## Buscar

Lista los radicados de `ccpetdc` con su código, fecha, RP, vigencia del RP,
número de contrato, tercero (documento y nombre), objeto, valor y estado,
del código más alto al más bajo, paginados.

**Filtros** (un filtro vacío no restringe; Enter en los campos de texto, o
cambiar una fecha, el estado o el tamaño de página, buscan de nuevo desde la
primera página):

- **Código** y **RP:** el valor exacto (`LIKE` sin comodines: un `%` escrito
  sí funciona como comodín, como antes).
- **Objeto:** contiene el texto.
- **Tercero:** contiene el texto en el documento del radicado, o en el
  documento, la razón social o el nombre completo del tercero.
- **Fecha inicial** y **fecha final:** cada una filtra sola; con las dos es el
  rango. La pantalla abre con el 1 de enero del año en curso hasta hoy.
- **Estado:** Activo (`S`) o Anulado (`N`).
- **Por página:** 25 (el de entrada), 50, 100, 250, 500, 1000 o Todo.

El nombre del tercero es la razón social o, si no tiene, sus nombres y
apellidos. Un radicado cuyo documento no está en `terceros` sale sin nombre.

**Acciones:** doble clic en la fila abre Ver. Nuevo, Duplicar
ventana y Excel en la barra.

## El Excel

Lista todos los radicados de la búsqueda actual (no solo la página en
pantalla), con las mismas columnas que antes: código radicado, fecha, RP,
vigencia, número de contrato, cédula/NIT, tercero, objeto, valor y estado
(`S` Activo, `N` Anulado, cualquier otro Reversado). Usa el Excel de
listados común (`App\Spreadsheet\ListingSpreadsheet`): entidad con logo,
título y filtros arriba, filas alternadas, los anulados y reversados en gris,
el total de los activos al final (con una nota de cuántos quedan fuera),
encabezado fijo con filtros y hoja horizontal a una página de ancho.

## Qué cambió

**Diseño (diciembre de 2026).** Las tres pantallas usan los paneles de las
pantallas nuevas, sin cambiar las reglas, los permisos ni lo que se guarda:

- En Buscar el radicado se abre con doble clic (ya no hay botón Editar en la
  fila), el estado son botones y Limpiar vuelve a los filtros iniciales. Los
  filtros ya no se pliegan.
- Crear y Ver comparten las pestañas (`_detalle.php`). Mientras se puede editar,
  cada una dice cuántos rubros van listos ("2 de 5") o ✓ si está completa.
  El rubro muestra el nombre debajo del código; el BPIM va con la cuenta y el
  sector con el indicador. Los datos del RP se pueden plegar para dar más alto a la tabla.
- La cuenta débito se busca con un clic, no con doble clic.
- Un radicado anulado, o sin permiso de actualizar, se muestra como texto y sin
  los botones Guardar y Anular. Antes salían los campos inactivos, y sin
  permiso los botones no hacían nada.
- Las flechas de Ver se inactivan en el primer y el último radicado.

**Crear y Ver:**

- Al guardar, el servidor revisa lo mismo que ya revisaba al actualizar
  (destino en cada rubro, cuentas débito y crédito, al menos una retención o
  "no aplican", total de retenciones) y también que el RP siga radicable.
  Antes Crear dependía de que la pantalla lo hubiera revisado.
- El botón Editar de una retención abre esa retención. Antes enviaba el `id` en
  vez del código y podía abrir otra.
- La cabecera y los rubros que se guardan se leen del RP en la base, no de lo
  que manda la pantalla, que solo aporta el destino, las cuentas y las
  retenciones. Si los rubros del RP cambiaron desde la consulta, pide volver a
  consultarlo; al actualizar, un rubro que no es del radicado se rechaza.
- El objeto se guarda como antes (sin tildes, comas ni punto y coma, con los
  espacios repetidos como uno), pero ya no se le quitan comillas ni los otros
  caracteres de `strClean()`. Ninguno de los 1.221 RPs de la base local los
  tiene.
- La auditoría se escribe en la misma transacción que el cambio: si no se
  puede anotar, no se guarda nada. Antes se escribía después y un error se
  ignoraba.
- Un error inesperado responde con un mensaje genérico y el detalle va al log
  del servidor, en lugar de mostrar el mensaje de la base al usuario.
- La tabla de la pestaña abierta ocupa el alto que queda de la ventana bajo
  las pestañas, en lugar de un máximo fijo (45 % de la ventana).
- Ver escapaba mal el consecutivo de la URL al ponerlo en la página; ahora es
  siempre un número.
- Todas las consultas usan parámetros enlazados.
- **Aviso de cambios sin guardar.** Una etiqueta sobre las pestañas dice "En
  creación" o "En edición" y se vuelve ámbar ("cambios sin guardar") en
  cuanto se elige un RP o una retención (Crear) o se cambia un destino, una
  cuenta o una retención respecto a lo guardado (Ver; no aparece en un
  radicado anulado). Mientras tanto, el navegador pide confirmar antes de
  salir de la página, y las flechas de Ver y Anular piden descartar los
  cambios antes de continuar. La legacy no avisaba.

**Buscar:**

- La consulta usa parámetros enlazados en lugar de interpolar los filtros en
  el SQL. Por eso ya no se quitan comillas ni otros caracteres del texto
  buscado (lo hacía `strClean()`); los espacios repetidos siguen contando
  como uno.
- El conteo solo cruza `terceros` cuando se filtra por tercero.
- Una página posterior a la última muestra la última en lugar de ninguna
  fila (no se llega a ella desde la pantalla).
- La tabla ocupa el alto que queda de la ventana bajo los filtros, en lugar
  de un alto fijo (55 % de la ventana), con la paginación al pie.
- Buscar tiene su propio JS (`radicar_destino_buscar.js`) y usa el componente
  de paginación compartido; el de Crear y Ver ya no lleva el código de
  Buscar.

## Cómo se comprobó

Los tests (`tests/Unit/Modules/Contabilidad/DestinoCompra/`) cubren los filtros,
el Excel y, sobre una base desechable, la búsqueda contra la consulta legacy
tal cual con quince combinaciones de filtros y páginas; la consulta de RPs y
cada motivo de rechazo; el selector; las cuentas débito; y crear, actualizar
y anular con sus validaciones, sus renglones y su auditoría.

Crear y Ver se compararon contra `RadicarDestinoModel` real en la base local:

- **Lecturas** (3.551 comparaciones, 0 diferencias): opciones de la
  pantalla; el selector por vigencia, texto y página; la consulta de cada RP
  en su vigencia y la siguiente; las cuentas débito de cada rubro con cada
  destino; y Ver de los 1.028 radicados.
- **Escrituras**, sobre una copia de la base (1.097 comparaciones, 0
  diferencias): 202 RPs radicados con el código legacy y con el nuevo, y 300
  radicados actualizados y anulados con ambos, comparando fila por fila
  `ccpetdc`, `ccpetdc_detalle`, `ccpetdc_cuentasadd` y `ccpetdc_retenciones`.

Buscar se comparó igual: la consulta legacy (por PDO, como el modelo) contra la clase
nueva en la base local (1.028 radicados) con 94 búsquedas: código, RP,
objeto, tercero y fechas de quince radicados al azar, textos sueltos,
estados y varias páginas y tamaños. Las mismas filas, valores, totales y
páginas en todos los casos.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Radicados (búsqueda, lectura y escritura) | `modules/Contabilidad/DestinoCompra/DestinoCompraRepository.php` |
| RPs | `modules/Contabilidad/DestinoCompra/RpRepository.php` |
| Reglas de Crear, Actualizar y Anular | `modules/Contabilidad/DestinoCompra/DestinoCompraEditor.php` |
| Destinos, retenciones y cuentas débito | `modules/Contabilidad/DestinoCompra/DestinoCompraCatalog.php`, `CuentasDebito.php` |
| Auditoría | `modules/Contabilidad/DestinoCompra/DestinoCompraAudit.php` |
| JSON de la pantalla | `modules/Contabilidad/DestinoCompra/DestinoCompraScreen.php` |
| Filtros | `modules/Contabilidad/DestinoCompra/DestinoCompraSearch.php` |
| Excel | `modules/Contabilidad/DestinoCompra/DestinoCompraSpreadsheet.php` |
| Controlador | `app/Http/Controllers/Contabilidad/Procesos/RadicarDestinoController.php` |
| Vistas | `Vistas/Contabilidad/Procesos/RadicarDestino/` (`_detalle.php`: las pestañas de Crear y Ver) |
| Vue | `assets/js/Contabilidad/Procesos/radicar_destino_buscar.js` (Buscar) y `radicar_destino.js` (Crear y Ver) |
| Tests | `tests/Unit/Modules/Contabilidad/DestinoCompra/` |

Quedó retirado (con nota `RETIRED`, sin borrar)
`Modelos/Contabilidad/Procesos/RadicarDestinoModel.php`.
