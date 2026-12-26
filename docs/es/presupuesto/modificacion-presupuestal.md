# Modificación a la programación presupuestal (Presupuesto)

Presupuesto > Procesos > Modificación a la programación presupuestal: registra
los rubros de la adición, la reducción o el traslado de un acto administrativo
(`ccpetacuerdos`) en las tablas `ccpet_adiciones`, `ccpet_reducciones` y
`ccpet_traslados` de cada sección de la red. También busca las
modificaciones de una vigencia y las imprime: el certificado en PDF y Excel,
y la búsqueda en Excel y PDF.

| Pantalla | Antes | Ruta nueva |
|---|---|---|
| Crear | `/presupuesto/procesos/modificacion-programacion-presupuestal/crear` | la misma |
| Ver | `crear/{tipo}/{acto}/1` y `buscar/{tipo}/{acto}` | `ver/{tipo}/{acto}` (las viejas redirigen) |
| Buscar | `buscar` (elegía un acto y mostraba su detalle) | `buscar`: listado con filtros |
| Certificado | `pdf/{tipo}/{acto}/1`, `excel/{tipo}/{acto}/1` | `pdf/{tipo}/{acto}`, `excel/{tipo}/{acto}` |

`{tipo}` es 1 adición, 2 reducción y 3 traslado; `{acto}` es el
`id_acuerdo`. El menú sigue apuntando a Crear y los permisos son los de esa
opción: `r` para buscar, ver e imprimir; `w` para crear y `u` para guardar
cambios en Ver.

Las modificaciones de **Planeación** (`plan_acuerdos` y `plan_*`,
`/planeacion/procesos/modificacion-proyecto/...`) tienen su propia pantalla: ver
[modificacion-proyecto.md](../planeacion/modificacion-proyecto.md). La anterior
imprimía por `presupuesto/.../pdf/{tipo}/{acto}/2`; este controlador redirige
ese `/2` a la ruta de Planeación.

## Qué hace

Crear y Ver usan los mismos paneles (estilos de "Pantallas en paneles" y
"Modificación a la programación presupuestal" en `css/style.css`); en
pantallas angostas se apilan.

- **Crear**: arriba, tres tarjetas con el tipo de modificación (adición,
  reducción, traslado) y lo que hace cada una. Debajo, el panel **Acto
  administrativo**: un acto activo de la vigencia actual con valor para ese
  tipo; al elegirlo se ven su fecha y su valor. Si el acto ya tiene esa
  modificación registrada, se abre en Ver. Con el acto elegido sale el panel
  **Acto administrativo de Planeación** (ver "Acto de Planeación").
  Luego dos paneles:
  - **Agregar rubro**, en tres pasos: (1) tipo de cuenta o lado del
    traslado como botones unidos, tipo de gasto y sección; (2) el rubro: un
    recuadro que abre el buscador, o el código completo escrito (ver "Código
    del rubro"), y el botón **Crear rubro**; (3) con el rubro elegido, su
    fuente, dependencia, vigencia del gasto, medio y saldo, el valor y
    **Agregar a la lista** o **Quitar**.
  - **Resumen**: el valor del acto, lo que suman los dos lados con una barra
    de avance hacia ese valor (en verde cuando lo alcanza), la diferencia (en
    rojo si no es cero), el interruptor **Finalizar el acto al guardar** con
    lo que falta para poder usarlo, y el control de fuentes (cada fuente con
    sus dos lados y si cuadra, el motivo si se guardó descuadrada).
  Debajo, **Rubros de la …**: la tabla con los valores editables, quitar y
  los totales.
  El buscador de rubros tiene los mismos filtros que el de la solicitud de
  CDP: busca mientras se escribe y filtra por dependencia, vigencia del
  gasto y medio de pago y, en inversión, por sector, programa y producto.
  En ingresos, el texto también encuentra el rubro completo o una parte, como
  se muestra en la ejecución (`1.2.03.02-1.3.1.1.03-16-1-CSF`).
  Un clic en la fila escoge el rubro; el elegido queda resaltado en el
  buscador y en el paso 3. Los rubros que ya están en el detalle se ven
  atenuados y marcados "Ya agregado".
  Si el rubro no existe en la sección, hay que crearlo primero: el botón
  **Crear rubro** (en el paso 2 y en el buscador sin resultados) abre
  [Creación de rubros](creacion-rubros.md) en otra pestaña, con el tipo de
  cuenta del rubro que se buscaba, sin perder lo que se lleva.
- **Ver**: la ficha del documento (`Vistas/Templates/identidad.php`), que no se mueve al bajar,
  con el tipo de modificación, el estado, la fecha y el valor del acto; debajo, el acto y
  **Quitar finalizado** (si aplica), y los
  mismos paneles de Crear, también el del acto de Planeación. Si el acto está activo y
  se tiene permiso, se pueden cambiar los valores, agregar o quitar rubros y
  guardar; si no, solo se ven el resumen (a todo el ancho) y la tabla.
- **Buscar**: una fila por cada modificación con valor (un acto con adición
  y traslado da dos filas), con el valor del acto y lo que suman sus rubros
  en la red. En rojo, las que no cuadran entre sí o con el valor del acto.
  Filtros: vigencia, tipo, estado del acto (por defecto sin anulados) y
  texto (número, id o descripción).

## Reglas

- El total de ingresos (o créditos) debe ser igual al de gastos (o
  contracréditos). Cada línea necesita un tipo válido para la modificación
  (I/G en adición y reducción, C/R en traslado), rubro, fuente, medio de pago
  CSF o SSF y valor mayor a cero; no se repite un rubro.
- **Fuentes**: cada fuente debe cuadrar (su ingreso o crédito igual a su
  gasto o contracrédito). Si alguna no cuadra, al guardar se avisa cuáles y
  se puede guardar igual si el usuario lo acepta y escribe el motivo (de 10
  a 300 caracteres). El motivo queda en el detalle de la auditoría como
  "Guardada con fuentes descuadradas" y en `ccpet_modificacion_justificacion`
  (uno por acto y tipo de modificación, migración
  `2026_12_20_000080_create_ccpet_modificacion_justificacion`), y se
  muestra mientras las fuentes sigan descuadradas: en Ver bajo el control de
  fuentes, en el PDF bajo esa tabla y en el Excel al final. Al editar, el
  motivo anterior aparece para corregirlo; si se guarda con las fuentes
  cuadradas, se borra. Un total descuadrado nunca se puede guardar.
- **Código del rubro**: sigue la "Visualización de rubro" de
  `parametrizacion/presupuesto/parametros/rubro` (`ccpet_parametros_rubro`),
  con las partes que estén prendidas:
  - funcionamiento: cuenta CCPET (con su auxiliar si la tiene,
    `2.1.1.01.01.001.01-01`), fuente, dependencia, vigencia del gasto y
    medio de pago: `2.1.1.01.01.001.01-1.2.1.0.00-16-1-CSF`;
  - ingresos: igual, con su propia fila de parámetros (o la de
    funcionamiento si no la tiene);
  - inversión: indicador de producto con puntos (con el subprograma
    prendido, `17.02.1100.010.00`), BPIN, la meta solo si está prendida y
    la entidad maneja metas ("Hasta meta"), fuente, dependencia, vigencia
    del gasto y medio de pago:
    `17.02.1100.010.00-202500000039031-1.2.4.3.03-16-1-CSF`.

  Para agregar un rubro escribiendo su código sirve tanto el código como se
  muestra como el código sin formato, con todas las partes
  (`170201000-202500000039031-1.2.4.3.03-16-1-CSF`); no importan mayúsculas
  ni espacios. La ayuda del campo muestra el formato que tiene la entidad.
- **Finalizar**: el acto solo se puede finalizar si los rubros suman su
  valor para esa modificación, tanto en ingresos (créditos) como en gastos
  (contracréditos). Mientras no sumen, el interruptor está deshabilitado y
  una nota dice cuánto suman; se puede guardar sin finalizar. El servidor
  lo revisa de nuevo al guardar.
- **Quitar todos los rubros**: en Ver se pueden quitar todos los rubros y
  guardar (pide confirmación). Se borran en todas las bases de la red,
  junto con el motivo de fuentes descuadradas, y la auditoría (editar) lo
  dice con "Se quitaron todos los rubros". El acto queda como si no tuviera
  esa modificación: se puede anular en Actos administrativos (si no tiene
  otras) o registrar los rubros de nuevo. Sin rubros no se guarda si el
  acto no tenía ninguno, ni se puede finalizar.
- **Quitar el finalizado**: en Ver, un acto finalizado muestra el botón
  **Quitar finalizado** a quien tiene permiso de editar. Pide un motivo (de
  10 a 300 caracteres), vuelve el acto a Activo y deja en la auditoría
  (acción `reabrir`) el cambio de estado con el motivo. Solo aplica a actos
  finalizados; un acto anulado no se reabre.
- **Saldo**: ningún cambio puede dejar un rubro con saldo negativo en la
  base de su sección. Se revisa todo lo que baja el saldo: una reducción
  (ingresos y gastos) o un contracrédito nuevo o mayor, y al editar también
  una adición o un crédito que se baja o se quita (si el rubro ya usó ese
  dinero, p. ej. en CDP, no se puede). Lo que el mismo acto ya tenía
  guardado en el rubro se descuenta del cálculo. Los mensajes salen en la
  línea ("El valor no puede ser mayor al saldo ($400.00)." / "El valor no
  puede ser menor a $250.00: el rubro ya usó ese saldo y quedaría en
  -$50.00.") o, para un rubro quitado (todo el rubro, o una parte, como el
  crédito de un traslado que deja su contracrédito), en ese mismo rubro: la pantalla lo
  vuelve a poner en la lista con su valor guardado, marcado "No se puede
  quitar" y con el error en su fila ("No se puede quitar el rubro …: su
  saldo quedaría en -$250.00."); los demás cambios quedan como estaban. Un rubro cuyo movimiento no
  baja no se revisa.
- El saldo es el de `getEstadoRubro()` / `getEstadoRubroIngreso()`
  (`SaldoRubroModificacion`), con sus particularidades:
  - las modificaciones de gasto se filtran con `LIKE 'prefijo%'` (una
    cuenta suma también sus subcuentas) y no por tipo de cuenta;
  - en inversión, si la meta no existe en el proyecto se ignora;
  - si la entidad no maneja área (`configbasica.area` distinto de `S`), solo
    cuentan las filas con CPC (`producto_servicio`, `productoservicio`,
    `clasificador`).
- Guardar **borra** las líneas del acto en la tabla del tipo en **todas** las
  bases de la red y escribe las nuevas, como la legacy. Todo va en una
  transacción por base que se confirma al final; si una falla, se deshacen
  todas. Si alguna base no se puede abrir, no se guarda nada.
- Las filas se guardan como la legacy: fecha del acto, vigencia actual,
  estado `S`, área vacía, `tipo_gasto` con el nombre (Funcionamiento, Servicio
  a la deuda, Inversion, Ingresos; el código en traslados), `origen = IN` y
  `clasificador` vacío en adiciones, `producto_servicio` vacío en reducciones
  y traslados, y la meta solo si la entidad maneja metas.
- **Acto de Planeación** (`_planeacion.php`), igual en adición, reducción y
  traslado, en Crear y en Ver:
  - el panel se ve siempre; si Planeación no tiene actos para enlazar, lo
    dice, y se puede guardar sin ninguno (es opcional);
  - se ofrecen los de `plan_acuerdos` de la vigencia del acto con valor para
    esa modificación, activos o finalizados, sin los anulados;
  - al elegir uno, entran a la lista sus rubros que el acto no tiene,
    marcados "De Planeación"; al cambiarlo o dejarlo en "Ninguno" salen los
    que había traído y lo demás queda igual;
  - se enlaza al guardar (`ccpetacuerdos.plan_acuerdo_id`). Mientras el acto
    esté activo se puede cambiar por otro o dejar en "Ninguno"; finalizado o
    anulado, no. El enlace es del acto, no de cada modificación: vale para su
    adición, su reducción y su traslado, y cambiarlo en una lo cambia en todas;
  - al cambiar uno ya guardado se pregunta si salen de la lista los rubros del
    acto anterior o se dejan; si se vuelve a elegir el guardado, regresan. La
    auditoría deja el acto anterior y el nuevo;
  - al **finalizar** el acto de presupuesto se finaliza también el de
    Planeación enlazado, si está activo, en el mismo guardado y con su cambio
    de estado en la auditoría. **Quitar finalizado** reabre los
    dos (el de Planeación, si está finalizado; uno anulado no se toca),
    también si Planeación lo había finalizado por su cuenta;
  - ya enlazado, si Planeación tiene rubros que no están en la lista, el
    panel dice cuántos y **Agregar a la lista** los trae (el botón de
    actualizar de la legacy). En Ver no entran solos;
  - el servidor revisa que el que se enlaza exista, no esté anulado y tenga
    valor para la modificación; el ya enlazado no se vuelve a revisar.
- **Si Planeación cambia el acto después de enlazarlo** (solo mientras el
  acto de presupuesto está activo; en uno finalizado o anulado no se avisa):
  - al guardar queda en `ccpet_modificacion_planeacion` (una por acto y tipo
    de modificación, migración
    `2026_12_23_000108_create_ccpet_modificacion_planeacion`) una copia de los
    rubros y valores que tenía Planeación. Planeación borra y vuelve a escribir
    sus rubros sin guardar la fecha, así que esa copia es la única forma de
    saber qué cambió;
  - al abrir la modificación en Ver se compara la copia con Planeación. Si
    algo cambió, el panel lo avisa con una tabla: rubro agregado, con otro
    valor o quitado, y lo que vale en cada lado. Lo que presupuesto cambió por
    su cuenta no genera aviso, ni lo que ya quedó igual a Planeación;
  - **Actualizar con Planeación** pasa esos cambios a la lista (agrega, pone el
    valor y quita); los demás rubros no se tocan. Nada se guarda hasta usar
    Guardar, que revisa el saldo y los totales como siempre;
  - **Dejar como está** no cambia la lista; al guardar, el aviso no vuelve a
    salir hasta que Planeación haga otro cambio;
  - si se guarda sin escoger ninguna de las dos, o Planeación cambia otra vez
    mientras tanto (`planeacion_huella` ya no coincide), se guarda igual y el
    aviso sigue saliendo;
  - la auditoría dice "Cambios de Planeación": cuántos se actualizaron o
    cuántos se revisaron y quedaron sin actualizar;
  - en los enlaces anteriores a esta opción no hay copia: se comparan los
    rubros guardados con los de Planeación, el aviso solo dice que no
    coinciden, y no señala rubros quitados porque pudieron ser de presupuesto.
    Desde el primer guardado ya queda la copia;
  - si el acto de Planeación fue anulado o ya no existe, el panel lo avisa y
    los rubros no cambian;
  - si alguna base de la red no se pudo leer, no se compara.
- Los rubros de Planeación de tipo de gasto 3 pasan a "Inversion", como en
  `getActoDetalle()`.
- El nombre de la cuenta lleva la fuente ("Materiales  -1.2.1-…") y la parte
  de vigencia del código del rubro va vacía (`2.1.1-1.2.1-16--CSF`), como
  `Rubros::getRubro()`.
- **Auditoría**: crear (si el acto no tenía líneas) o editar, con el detalle
  de las líneas; en una edición solo lo que cambió, incluido el estado del
  acto al finalizar y el acto de Planeación enlazado. `nombre_funcion` es el
  nombre de la opción y `consecutivo` el del acto, como la legacy.

### Diferencias deliberadas

- Ver es una pantalla propia; Buscar es un listado con filtros, totales de la
  red, paginación y exportación (la legacy solo mostraba el detalle de un
  acto elegido).
- El control de fuentes: la legacy sumaba las diferencias de todas las
  fuentes, así que solo detectaba un total descuadrado; ahora cada fuente
  descuadrada se detecta y solo se guarda con justificación.
- El buscador de rubros filtra por dependencia, vigencia del gasto, medio
  de pago, sector, programa y producto (`FiltrosRubro`); la legacy solo
  buscaba por texto y se elegía con doble clic.
- El código del rubro lleva la vigencia del gasto (la legacy la dejaba
  vacía en el detalle: `…-16--CSF`) y los ingresos usan su fila de
  parámetros (la legacy les aplicaba la de funcionamiento). Un rubro
  escrito se reconoce como se muestra o sin formato (la legacy partía el
  texto por guiones en posiciones fijas, lo que fallaba con las cuentas
  auxiliares y con la meta opcional).
- El saldo también se revisa al bajar o quitar adiciones y créditos (la
  legacy solo revisaba reducciones y contracréditos, con el saldo que
  mandaba la pantalla).
- El acto de Planeación que se enlaza se revisa en el servidor (la legacy
  guardaba el que llegara), y se listan los de la vigencia del acto, no los
  de la actual.
- Avisar los cambios de Planeación y poder traerlos es nuevo: la legacy solo
  traía rubros que faltaran, no valores cambiados ni rubros quitados.
- Cambiar o quitar el acto de Planeación ya enlazado, y finalizarlo junto con
  el de presupuesto, es nuevo.
- Se puede guardar sin rubros para borrar los guardados (nuevo).
- Quitar el finalizado es nuevo (la legacy no permitía reabrir el acto).
- Finalizar exige que los rubros sumen el valor del acto (la legacy
  finalizaba con cualquier valor).
- El Excel del certificado pone cada total bajo su columna (la legacy los
  tenía invertidos).
- Una base de la red que no se puede leer se avisa en pantalla, bloquea el
  guardado y deja en blanco los totales del listado.

## Dónde está el código

- `modules/Presupuesto/Modificaciones/`: `NuevaModificacion` (validación),
  `ModificacionRecorder` (guardado y auditoría), `JustificacionFuentesRepository`
  (motivo de las fuentes descuadradas), `CambioPlaneacion` (qué cambió
  Planeación), `RevisionPlaneacion` y `RevisionPlaneacionRepository` (la copia
  de lo que tenía), `ModificacionDetalleQuery`
  (lectura del detalle en la red), `ActoModificacionQuery`,
  `SaldoRubroModificacion`, `CatalogoRubros` (nombres), `BusquedaRubroQuery`
  y `FiltrosRubro` (buscador de rubros y sus filtros), `BusquedaModificacionQuery`, `ListadoModificaciones`,
  `BusquedaModificacionSpreadsheet` / `BusquedaModificacionPdf`,
  `ModificacionPresupuestal` (`fromLineas`), `ModificacionPresupuestalPdf` y
  `ModificacionPresupuestalSpreadsheet`, `SeccionRed`.
- Controlador: `app/Http/Controllers/Presupuesto/Procesos/ModificacionPresupuestal/ModificacionPresupuestalController.php`.
- Vistas: `Vistas/Presupuesto/Procesos/ModificacionPresupuestal/`
  (`_formulario.php` con los rubros y el buscador, `_planeacion.php` con el
  acto de Planeación, `crear.php`, `ver.php`,
  `buscar.php`).
- JS: `assets/js/Presupuesto/Procesos/ModificacionPresupuestal/`.
- Tests: `tests/Unit/Modules/Presupuesto/Modificaciones/`.

## Endpoints

Todos bajo `/presupuesto/procesos/modificacion-programacion-presupuestal/`,
por POST:

| Ruta | Qué devuelve |
|---|---|
| `datos` | secciones de la red, si se manejan metas y la vigencia |
| `actos` (`tipo`) | actos activos con valor para el tipo |
| `detalle` (`tipo`, `acto`, `acto_planeacion`) | acto, líneas guardadas, actos de Planeación para enlazar, líneas faltantes del enlazado (o todas las del que se envía para cambiarlo), sus llaves y cuántas tiene en total, `revision_planeacion` (huella, fecha de la copia, cambios y si el acto fue anulado), secciones sin leer y permisos |
| `rubros` (`seccion`, `clase`, `tipo_gasto`, `texto`, `rubro`, `dependencia`, `vigencia_gasto`, `medio_pago`, `sector`, `programa`, `producto`, `page`, `per_page`, `con_filtros`) | rubros de la sección con su saldo y, con `con_filtros=1`, las opciones de los filtros |
| `guardar` (`modificacion`, `acto_id`, `acto_planeacion_id`, `planeacion_huella`, `finalizar`, `detalle[n][...]`) | mensaje y URL de Ver |
| `reabrir` (`acto`, `motivo`) | quita el finalizado del acto; mensaje |
| `busqueda`, `listado-excel`, `listado-pdf` (`vigencia`, `tipo`, `estado`, `texto`) | el listado, su Excel y su PDF |

## Enlaces viejos

- `crear/{tipo}/{acto}/{x}` y `buscar/{tipo}/{acto}` (estos vienen de los
  auxiliares de gastos e ingresos) redirigen a `ver/{tipo}/{acto}`.
- `pdf/…/2` y `excel/…/2` redirigen a las rutas de Planeación.
- Del controlador legacy se quitaron `crear()` y `buscar()`; sus vistas y su
  JS quedan porque Planeación los usa.
- Las pantallas legacy de adición, reducción y traslado CCPET se borraron el
  20/12/2026:
  - `ccp-adicion`, `ccp-reduccion-vue` y `ccp-traslados-vue` (crear)
    redirigen a `crear`;
  - `ccp-buscarAdicion`, `ccp-buscarReduccion-vue` y `ccp-buscarTraslados-vue`
    redirigen a `buscar`;
  - sus opciones sin llave del menú ("Adicion CCPET", "Reduccion CCPET",
    "Traslado CCPET") las oculta la migración
    `2026_12_20_000082_retire_presupuesto_herramientas_options`, sin pasar sus
    permisos a esta opción.

  Se quedan:
  - las páginas de ver (`ccp-visualizaAdicion`, `ccp-visualizaReduccion`,
    `ccp-visualizaTraslado`), que abren los auxiliares;
  - los backends `presupuesto_ccpet/adicion/crear/ccp-adicion.php` (lo usan
    los clasificadores presupuestales, `action=unidades`) y
    `presupuesto_ccpet/traslado/crear/ccp-traslados-vue.php` (lo usa la
    radicación de proyectos de Planeación).

## Cómo se verificó contra la pantalla legacy

En la base local, con el SQL y los helpers legacy:

- **Nombres de los rubros** (`CatalogoRubros` contra `Rubros::getRubro()`):
  1656 líneas sin diferencias, antes de poner la vigencia del gasto en el
  código. Después, en la base local, cada rubro del buscador se encontró
  escribiendo su código con formato y sin formato: gastos 55 + 2, ingresos
  130, inversión 152, sin fallas.
- **Saldo** (`SaldoRubroModificacion` contra `getEstadoRubro()` /
  `getEstadoRubroIngreso()`): 310 rubros sin diferencias.
- **Buscador de rubros** (contra `HelperPaginacion`): ingresos 130, gastos de
  funcionamiento 55 e inversión 152, con las mismas llaves y saldos.
- **Detalle** (`ModificacionDetalleQuery` contra el `GROUP BY` de
  `selectActoDetalle()`): 2429 líneas de todos los actos sin diferencias.

Validación, guardado en dos secciones, saldo, auditoría, rollback, búsqueda y
exportaciones están cubiertos por tests. Las pantallas no se probaron en el
navegador. En local las bases de la red (`TenantNetwork`) apuntan a bases de
producción que no existen, así que la pantalla avisa que no puede leerlas y
no deja guardar.
