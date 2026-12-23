# Actos administrativos (Presupuesto)

Presupuesto > Procesos > Actos administrativos: crear, buscar, ver, editar,
anular e imprimir los actos administrativos del presupuesto
(`ccpetacuerdos`), con su documento, y exportar la búsqueda a Excel y PDF.

| Pantalla | Antes | Ruta nueva |
|---|---|---|
| Crear | `/presupuesto/procesos/acto-administrativo/crear` (controlador legacy) | la misma |
| Buscar | `/presupuesto/procesos/acto-administrativo/buscar` (controlador legacy) | la misma |
| Ver | `/presupuesto/procesos/acto-administrativo/ver/{id}` (controlador legacy) | la misma |

Las rutas no cambian: el menú (`opciones.legacy.343`, "Actos
Administrativos") sigue apuntando a Crear. Los permisos son los de esa
opción: `r` para buscar y ver, `w` para crear, `u` para guardar cambios en
Ver y `d` para anular.

Los actos de **Planeación** (`plan_acuerdos`,
`/planeacion/procesos/acto-administrativo/...`) no se reescribieron: siguen
en `App\Http\Controllers\Presupuesto\Procesos\ActoAdministrativoController`,
con sus vistas `acto-administrativo-*.php` y `acto_administrativo.js`.

## Qué hace

**Crear.** Arriba se elige el **tipo de acuerdo** en dos tarjetas
(Modificación, que viene elegida, o Inicial). Debajo hay dos paneles:

- *Datos del acto*: fecha (define la vigencia), número, tipo de acto (por
  acuerdo, por resolución, por decreto, como tres botones) y la descripción
  con su contador de caracteres;
- *Valores* y *Documento*: un acto inicial lleva el valor inicial; una
  modificación, la adición, la reducción y el traslado, con el total del
  acto. El documento (opcional) se adjunta pulsando el recuadro, que muestra
  el nombre y el tamaño del archivo elegido y permite quitarlo.

En pantallas angostas los paneles se apilan. Al guardar se abre su vista.

**Buscar.** Por rango de fechas (del 1 de enero a hoy por defecto), por
texto (el número del acto o el inicio de la descripción) y por estado
(activo, finalizado, anulado), con paginación. Doble clic abre el acto;
"Ver" abre su documento. **Excel** y **PDF** exportan todos los actos que
encuentran los filtros, no solo la página, con los totales de los valores
sin contar los anulados. Una nota en cursiva indica que editar, anular e
imprimir se hacen desde la vista.

**Ver.** El mismo formulario que Crear. Arriba está
la ficha del documento (`Vistas/Templates/identidad.php`), que no se mueve al bajar:
el id con las flechas para pasar al acto anterior o siguiente, el estado, el
número, la fecha, la vigencia y el valor guardado; el enlace al documento actual está en el panel del
documento. Quien tiene permiso `u`
puede cambiar todos los campos y reemplazar el documento; un acto anulado
solo se consulta. **Anular** (permiso `d`) y **PDF** están en los botones
de arriba. La nota de arriba explica qué se puede hacer con ese acto y, si
no se puede anular, por qué.

## Reglas

Se conservan de la pantalla legacy, cada una con su test:

- El número no puede estar en otro acto del mismo tipo y vigencia que no
  esté anulado: "El número ya existe, pruebe con otro.".
- Un acto nuevo queda activo (`S`); la vigencia es el año de la fecha, y al
  editar se recalcula.
- Un acto inicial guarda solo el valor inicial; una modificación, solo la
  adición, la reducción y el traslado (los demás quedan en 0).
- El documento se guarda en `assets/files/` de los uploads de la entidad
  como `ptto_acto_administrativo_<24 hex>.<extensión>`. Al reemplazarlo, el
  archivo anterior queda guardado.
- No se anula un acto que use alguna adición, reducción o traslado, en
  cualquier estado, en la base propia **o en las otras bases de la red**
  que entran al reporte CUIPO (como hacía `getBases()`): "El acto
  administrativo ya tiene modificaciones, elimínelas antes de anular.".
  Pendiente de confirmar: la revisión busca por el id del acto, que es
  propio de cada base, así que una modificación de otra entidad con el
  mismo id también bloquea la anulación. Se dejó igual que antes porque
  bloquear de más es más seguro que permitir una anulación indebida.
- La búsqueda ordena del id más reciente al más antiguo y busca la
  descripción por su inicio.
- La auditoría usa la función "Acto Administrativo" en `ccpet_auditoria` y
  "Acto administrativo" en `auditoria`, con el id del acto como
  consecutivo.

Diferencias deliberadas, cada una con su test:

- Si una base de la red no se puede abrir, la vista carga igual y el acto
  no se puede anular: "No se pudo revisar si el acto tiene modificaciones
  en la base … de la red; intente de nuevo o consulte a soporte." (el
  legacy fallaba con un error).
- Solo se aceptan documentos PDF, DOC, DOCX, XLS, XLSX, ODT y ODS (antes
  se aceptaba cualquier archivo en el servidor), y el nombre guardado lleva
  la extensión real (antes tomaba la segunda parte del nombre separada por
  puntos: `acta.final.pdf` quedaba como `.final`).
- El documento se guarda antes de escribir la fila y se borra si la
  escritura falla: una carga fallida no deja un acto sin su archivo.
- El número debe ser un entero de 1 a 32767 y la descripción tener máximo
  200 caracteres, los límites de las columnas (antes se cortaban sin
  avisar: hay descripciones guardadas de exactamente 200 caracteres).
  Ningún valor puede ser negativo.
- `plan_acuerdo_id` se escribe en 0 al crear (el insert legacy lo omitía y
  una base en modo estricto lo rechaza).
- Un acto anulado no se puede editar (antes la pantalla ocultaba el botón
  pero el servidor no lo revisaba), y solo se anula un acto activo (antes
  la búsqueda mostraba el botón solo para esos). Anular se hace desde Ver,
  no desde la búsqueda.
- Los mensajes de los campos dicen qué falta ("Seleccione el tipo de
  acto.") en vez de "El campo numero es obligatorio".
- La búsqueda también encuentra el acto por su número, y filtra por estado.
- Cada creación, edición y anulación escribe el detalle de la auditoría:
  lo guardado al crear, solo lo que cambió ("antes → después") al editar, y
  el cambio de estado al anular.
- Nuevos: el Excel y el PDF de la búsqueda y el PDF del acto (las
  pantallas legacy no exportaban ni imprimían).

Presupuesto inicial finalizado (nuevo): el acto con que se finalizó el
presupuesto inicial de una vigencia en
[Liquidación del presupuesto inicial](liquidacion-presupuesto-inicial.md)
queda *Finalizado* y no se puede editar ("El acto liquida el presupuesto
inicial de …, que está finalizado: …") ni anular. *Ver* lo dice en un
recuadro con **Quitar el finalizado**, que pide el motivo (de 10 a 300
caracteres) y el permiso `w` de Captura de presupuesto inicial, como en la
liquidación: el acto vuelve a *Activo*, las capturas de la vigencia se abren
en toda la red y queda la auditoría (`reabrir`, con el motivo). *Crear* acepta `?tipo=I&valor=` para abrir un acto de
presupuesto inicial por ese valor, como lo abre la liquidación.

## Dónde está el código

- Lógica: `modules/Presupuesto/ActoAdministrativo/`
  (`NuevoActoAdministrativo`, `ActoAdministrativoRecorder`,
  `ModificacionesActoQuery`, `ActoAdministrativoRepository`,
  `BusquedaActoAdministrativoQuery`, `ListadoActosAdministrativos`, el Excel
  y los dos PDF).
- Controlador:
  `app/Http/Controllers/Presupuesto/Procesos/ActoAdministrativo/ActoAdministrativoController.php`.
- Vistas: `Vistas/Presupuesto/Procesos/ActoAdministrativo/` (`crear.php`,
  `buscar.php`, `ver.php` y el formulario común `_formulario.php`).
- Vue: `assets/js/Presupuesto/Procesos/ActoAdministrativo/`.
- Tests: `tests/Unit/Modules/Presupuesto/ActoAdministrativo/`.

## Endpoints

Todos bajo `/presupuesto/procesos/acto-administrativo/`, por POST salvo
`pdf/{id}`.

| Endpoint | Recibe | Devuelve |
|---|---|---|
| `datos` | `id` | el acto, los ids anterior y siguiente, si se puede editar, a quien puede anular, si se puede y por qué no, y `liquidacion` (la vigencia del presupuesto inicial que finalizó y si el usuario puede quitar el finalizado, o null) |
| `quitar-finalizado` | `id`, `motivo` (de 10 a 300 caracteres; permiso `w` de `ccp-capturapresupuestoinicial`) | `msg`; quita el finalizado del presupuesto inicial que liquidó el acto |
| `guardar` | `date`, `act_type`, `agreement_type`, `number`, `description`, `initial`, `addition`, `reduction`, `transfer`, `file` | `id`; o `msg` y `errores` por campo |
| `actualizar` | `id` y los mismos campos | `msg`; o `msg` y `errores` |
| `anular` | `id` | `msg` |
| `busqueda` | `date_from`, `date_to`, `text`, `status`, `per_page` (vacío: todos), `page` | filas, total, páginas |
| `excel` / `listado-pdf` | los filtros | Excel / PDF de todos los actos que encuentran |
| `pdf/{id}` (GET) | — | el PDF del acto, con el sello de anulado si lo está |

## Enlaces viejos

Borrados: `ccp-crearActoAdministrativo.php`, `ccp-buscarActoAdministrativo.php`,
`ccp-editaActoAdministrativo.php` y todo `presupuesto_ccpet/actoAdministrativo/`,
páginas anteriores que el menú ya no usaba. El botón "Buscar" de
`ccp-crearpresupuestoingresos.php` ahora abre la búsqueda nueva. Del
controlador legacy se quitaron `crear()`, `ver()` y `buscar()`.

## Cómo se verificó contra la pantalla legacy

En la base local (194 actos de 2021 a 2026), con el SQL de
`ActoAdministrativoModel` copiado:

- **Búsqueda**: los mismos actos en el mismo orden para 2021–2026 sin texto
  (194), solo 2026 (29), el texto "POR MEDIO" (122) y "ADICION" en 2024 (1).
- **Ver**: los 194 actos, sin diferencias en número, descripción, fecha,
  vigencia, valores, tipos, documento y estado.
- **Navegación**: los ids anterior y siguiente de los 194 actos coinciden
  con el recorrido legacy.

Crear, editar, anular, la carga del documento y las tres exportaciones
están cubiertos por tests. Las pantallas no se probaron en el navegador.
