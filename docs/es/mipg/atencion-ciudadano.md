# Atención al Ciudadano (radicación de documentos)

Herramientas MIPG › Procesos › Atención al Ciudadano. Radica los documentos que
la entidad recibe, los asigna a sus responsables y muestra en qué va cada uno.
Sus responsables la leen, responden o redirigen en la [bandeja de Tareas](tareas.md).

Reemplaza a `plan-acradicacionbuscar.php`, `plan-acradicacion.php`,
`plan-acradicacionmirar.php`, `plan-acradicacionmodificar.php`,
`plan-acradicacionpdf.php`, `plan-acradicacionmirarpdf.php`,
`plan-acradicacionsello.php` y `plan-actercerosas.php`, que se eliminaron.

## Qué hace

- **Buscar**: abre con las radicaciones del mes actual. Filtra por número o
  documento, tercero, tipo, dependencia, clase de proceso y fechas. El PDF y el
  Excel imprimen todas las filas del resultado, con los filtros usados.
- Las listas de tipo de radicación y de dependencia (Buscar y el formulario)
  muestran todas las opciones al abrirse y se filtran al escribir, sin importar
  tildes ni mayúsculas. Solo se puede dejar una opción de la lista: Enter escoge
  la primera que coincide, y al salir sin escoger vuelve la que estaba. Es
  `campo-opciones` con `cerrada` (`assets/js/utils/campo_opciones.js`).
- El buscador de terceros del formulario tiene el botón **Crear tercero**: abre
  Terceros › Crear en otra pestaña, sin perder lo escrito, y al volver la lista
  se actualiza sola. Solo lo ve quien puede crear terceros.
- **Crear**: el número, la fecha y la hora se asignan en el servidor al guardar.
- **Ver**: muestra la radicación, sus responsables, archivos e historial.
  Mientras nadie la haya visto, respondido o anulado, y con permiso de
  escritura, la misma pantalla la edita. Imprime el PDF, la constancia (copia
  del ciudadano y de la entidad) y el sello.

Las pantallas usan los paneles de Presupuesto («Pantallas en paneles» de
`css/style.css`). El formulario (`_formulario.php`, el mismo en Crear y Ver)
tiene cuatro pasos: documento, tercero, respuesta y responsables, y archivos. La
guía de la derecha dice qué falta en cada uno, lleva a él y habilita el botón de
guardar. Al marcar la primera respuesta pedida, el primer responsable queda como
quien responde; al quitarlas todas, todos quedan solo de lectura. Cuando ya no se
puede editar, Ver muestra los datos con `_consulta.php`.

## Reglas

- La fecha límite sale del tipo: días hábiles o calendario. Los días hábiles
  solo saltan sábados y domingos.
- Si se pide respuesta (escrita, telefónica o correo), un responsable responde y
  los demás solo leen. Si no se pide, todos solo leen.
- El tercero puede no tener documento: su nombre y contacto van a
  `planradicacionsindoc`, que crea la migración `2026_12_22_000093`.
- `planacradicacion` también guarda las tareas internas. Toda consulta y
  escritura de esta pantalla se limita a `tipot = 'RA'`.
- Crear, modificar y anular dejan auditoría con detalle.

## Dónde vive el código

| Parte | Archivo |
|---|---|
| Lógica | `modules/Mipg/AtencionCiudadano/` |
| Controlador | `app/Http/Controllers/Mipg/Procesos/AtencionCiudadanoController.php` |
| Rutas | `routes/mipg.php` |
| Vistas y Vue | `Vistas/Mipg/Procesos/AtencionCiudadano/`, `assets/js/Mipg/Procesos/atencion_ciudadano.js` |
| Pruebas | `tests/Unit/Modules/Mipg/AtencionCiudadano/` |

Rutas, bajo `mipg/procesos/atencion-ciudadano/`: `buscar`, `crear`,
`ver/{numero}`; JSON `filtros`, `busqueda`, `datos-iniciales`, `terceros`,
`tercero`, `datos`, `guardar`, `anular`; archivos `excel`, `pdf-listado`, `pdf`,
`constancia`, `sello`.

La opción del menú apunta a `mipg/procesos/atencion-ciudadano/buscar`. Mientras
el menú de una base no se sincronice, los permisos se leen de la opción anterior
(`plan-acradicacionbuscar`).

## Se conservó

- Los días hábiles no descuentan festivos.
- Una radicación pendiente ya figura vencida el mismo día de su fecha límite. Una
  respondida ese día figura vencida en la lista, pero el filtro «Vencidos» no la
  trae.
- El filtro de dependencia mira solo al último responsable asignado.
- Al cambiar el tipo, el plazo nuevo cuenta desde el día de la edición, no desde
  la radicación.
- El archivo que pide el tipo no se exige al crear; la pantalla avisa.
- Si la radicación se redirigió, la fecha de respuesta es la de la redirección.
- Al anular, las filas de los responsables no cambian; la bandeja de Tareas ya no
  la cuenta como pendiente.

## Cambió a propósito

- Anular y modificar ya no tocan la tarea interna que tenga el mismo número.
- El número se toma al guardar, dentro de la transacción; antes se tomaba al
  abrir la página y dos personas podían recibir el mismo.
- Si algo falla no se guarda nada y se muestra el error; antes decía que guardó.
- El servidor comprueba los permisos y que la radicación siga siendo editable.
- Una respondida sin fecha límite ya no muestra la fecha de otra fila.
- El PDF y el Excel del listado salen de la misma búsqueda que la pantalla.
- La constancia sale de lo guardado, no del formulario; el correo y la página web
  ya no están cruzados.
- Los archivos se pueden descargar, y dos con el mismo nombre no se pisan.
- Los folios de texto se rechazan donde la columna es numérica.
- «Revisados» y «Pendientes», como estado, dicen «Revisada» y «Pendiente».
- Remitente y responsables se nombran con nombres primero, como en el resto del
  sistema ([Nombre de un tercero](../tesoreria/terceros.md#nombre-de-un-tercero));
  antes, apellidos primero. Las listas siguen ordenadas por apellido. El nombre
  se arma al leer desde `terceros`, así que las radicaciones viejas también lo
  muestran así. Solo se guarda el nombre de un remitente sin documento
  (`planradicacionsindoc.nombre`), tal como se digitó, y no cambia. El detalle de
  auditoría ya escrito conserva el orden de entonces.

## Cómo se verificó

El 2026-12-22, contra las cinco radicaciones de `cubarral_alcal` (única base
local con datos), la búsqueda nueva devolvió los mismos números y en el mismo
orden que la consulta legacy en las seis clases de proceso y en las dependencias
1 a 6. Las cinco están pendientes: lo respondido, revisado y anulado solo está
cubierto por las pruebas. La interfaz se revisó en capturas con datos reales de solo
lectura; guardar, modificar y anular no se han probado en el navegador.
