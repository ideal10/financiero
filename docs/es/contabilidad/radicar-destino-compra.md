# Radicar destino de compra

Esta guía describe Radicar destino de compra
(`/contabilidad/procesos/radicar-destino/…`): **Crear**, **Buscar** y **Ver**.
Su lógica está en `Modules\Contabilidad\DestinoCompra` y las tres pantallas
usan la librería [Ideal 10 stylebook](../stylebook.md), solo con sus piezas.

Radicar un registro presupuestal (RP) es asignarle a cada uno de sus rubros
un destino de compra y la programación contable (cuentas débito y crédito),
y anotar las retenciones que aplican.

## Crear

1. **Vigencia y RP.** Se elige la vigencia del CDP y se escribe el número del
   RP (se consulta con Enter o al salir del campo), o se busca en la ventana
   (por número, objeto o tercero, paginada), que solo ofrece RPs de movimiento
   201 que no tengan un radicado activo. Si el RP no se puede radicar, dice por
   qué y deja la página como estaba. Cambiar de RP o de vigencia cuando ya hay
   destinos escogidos pregunta primero.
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
3. **Destino y cuentas**, en dos pestañas. Por cada rubro: destino de compra, si
   contabiliza y de una a tres parejas de cuentas; la crédito viene con la débito
   que se escoge. Cambiar el destino quita las cuentas del rubro. Las cuentas débito que se
   ofrecen salen del concepto contable de la cuenta presupuestal, en el centro
   de costo de la sección presupuestal y para el destino elegido; las cuentas
   del grupo 55 de un rubro de inversión sin destino solo salen si son del
   sector del rubro.
4. **Retenciones.** Al menos una, o marcar que no aplican. La ventana muestra el
   porcentaje y el valor de cada una (en pesos enteros); al escogerla se agrega. Su total no puede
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

**Filtros**, los de la búsqueda estándar:

- **Código:** exacto; encuentra solo ese radicado e ignora los demás filtros.
- **N.º de RP:** exacto, en cualquier fecha.
- **Objeto, tercero o contrato:** contiene el texto (en el tercero, su documento,
  razón social o nombre completo), en cualquier fecha.
- **Valor exacto:** se suma a los demás.
- **Fechas** (desde y hasta)**:** cada una filtra sola y limita a la otra. Abre sin fecha
  inicial y hasta hoy.
- **Estado:** Todos, Activo (`S`) o Anulado (`N`), con cuántos hay en cada uno.
- **Por página:** 25 (el de entrada), 50, 100, 250, 500, 1000 o Todos.

El nombre del tercero es la razón social o, si no tiene, sus nombres y
apellidos. Un radicado cuyo documento no está en `terceros` sale sin nombre.

**Acciones:** doble clic en la fila abre Ver; al volver con Atrás se repite la
última búsqueda y queda marcado el radicado. Nuevo, las ventanas y Exportar (PDF
o Excel) están en la barra.

## El Excel

Lista todos los radicados de la búsqueda actual (no solo la página en
pantalla), con las mismas columnas que antes: código radicado, fecha, RP,
vigencia, número de contrato, cédula/NIT, tercero, objeto, valor y estado
(`S` Activo, `N` Anulado, cualquier otro Reversado). Usa el Excel de
listados común (`App\Spreadsheet\ListingSpreadsheet`): entidad con logo,
título y filtros arriba, filas alternadas, los anulados y reversados en gris,
el total de los activos al final (con una nota de cuántos quedan fuera),
encabezado fijo con filtros y hoja horizontal a una página de ancho.

## El PDF

Las mismas filas, columnas y total del Excel, en hojas carta horizontales
(`DestinoCompraPdf`, sobre `App\Pdf\ListingPdf`): arriba las fechas y el estado
buscados y cuántos radicados hay; los anulados y reversados en gris y fuera del
"Total activos". Las fechas dicen "Todas" cuando la búsqueda las ignora (código,
RP o texto). Es un listado: no lleva firmas. La página legacy no lo tenía.

## Qué cambió

**Librería Ideal 10 (29 de diciembre de 2026).** No cambian las reglas, los
permisos ni lo que se guarda:

- Las pestañas dicen cuántos rubros van listos ("2 de 5") o llevan un visto si
  están completas. Al intentar guardar, lo que falta queda en rojo y se abre su
  pestaña.
- Buscar usa la búsqueda estándar. El objeto y el tercero, que eran dos filtros,
  son uno, que además busca el contrato; el código y el RP son solo números (antes
  un `%` servía de comodín); el código ignora los demás filtros y el texto y el RP
  ignoran las fechas; se puede buscar por valor. Antes abría desde el 1 de enero.
- Un RP que no se puede radicar ya no borra lo que se había escogido.
- Marcar que no aplican retenciones, o quitar una, pregunta antes de quitarlas.
- La retención se agrega al escogerla, sin el botón Agregar.
- Una cuenta débito sin cuenta crédito asociada se señala al escogerla. Antes solo
  se sabía al guardar.
- "Ver contrato" y "Ver SECOP" son enlaces en el dato del contrato; si no los hay,
  no salen.
- Las flechas de Ver cambian de radicado sin recargar la página, y se puede
  escribir otro código.
- El botón Nuevo solo sale a quien puede crear, y Guardar y Anular solo en un
  radicado activo que el usuario puede actualizar.
- Un radicado anulado, o sin permiso de actualizar, se muestra como texto.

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
- Ver escapaba mal el consecutivo de la URL al ponerlo en la página; ahora es
  siempre un número.
- Todas las consultas usan parámetros enlazados.
- **Aviso de cambios sin guardar** en el título, en cuanto se elige un RP (Crear) o
  se cambia algo respecto a lo guardado (Ver). El navegador pide confirmar antes
  de salir, y las flechas de Ver y Anular preguntan antes de continuar. La legacy
  no avisaba.

**Buscar:**

- La consulta usa parámetros enlazados en lugar de interpolar los filtros en
  el SQL. Por eso ya no se quitan comillas ni otros caracteres del texto
  buscado (lo hacía `strClean()`); los espacios repetidos siguen contando
  como uno.
- Una página posterior a la última muestra la última en lugar de ninguna
  fila (no se llega a ella desde la pantalla).

## Cómo se comprobó

Los tests (`tests/Unit/Modules/Contabilidad/DestinoCompra/`) cubren los filtros,
el Excel y, sobre una base desechable, la búsqueda contra la consulta legacy
tal cual (con los filtros de la búsqueda estándar) y los totales por estado; la consulta de RPs y
cada motivo de rechazo; el selector; las cuentas débito; y crear, actualizar
y anular con sus validaciones, sus renglones y su auditoría.

Las pantallas de la librería se recorrieron en Chrome con datos simulados.

En la migración a `modules/`, Crear y Ver se compararon contra `RadicarDestinoModel` real en la base local:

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
| PDF | `modules/Contabilidad/DestinoCompra/DestinoCompraPdf.php` |
| Controlador | `app/Http/Controllers/Contabilidad/Procesos/RadicarDestinoController.php` |
| Pantallas | `assets/js/Contabilidad/Procesos/RadicarDestino/`: `buscar.js`, `crear.js`, `ver.js`; `radicado.js` tiene las reglas y `detalle_radicado.js` las pestañas (`pestana_*.js`) |
| Tests | `tests/Unit/Modules/Contabilidad/DestinoCompra/` |
