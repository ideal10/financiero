# Notificación de embargo

Esta guía describe **Tesorería › Herramientas › Notificación de Embargo**: qué hace, sus reglas,
dónde vive su código y qué cambió. Reemplaza `teso-notificacion-embargo-crear`, `…-buscar` y
`…-editar`.

## Qué hace

Registra el oficio con que un juzgado o una entidad ordena embargar a un tercero. Mientras el
embargo está activo, sale como aviso al hacer una [obligación](obligaciones.md) o un
[egreso](egresos.md) de ese tercero. **Solo avisa**: no retiene ni impide pagar.

- **Crear**: el tercero, la fecha de notificación, quién lo ordena, los números de oficio y de
  proceso, el valor, la observación y el PDF. Al elegir el tercero se ven sus otros embargos
  activos y las obligaciones que hay por pagarle.
- **Buscar**: la búsqueda estándar. Abre con las de todos los años, porque un embargo viejo puede
  seguir activo. Tiene Excel.
- **Ver**: lo mismo que Crear, para corregirla mientras esté activa. **Levantar** hace que deje de
  avisar; **Reactivar** la devuelve. Las dos piden la causa.

## Reglas

- Son obligatorios el tercero, la fecha (no posterior a hoy), quién lo ordena, la observación y,
  al crear, el PDF. El oficio, el proceso y el valor son opcionales.
- Un tercero no puede tener activo dos veces el mismo oficio de la misma entidad.
- Una notificación levantada no se edita: primero se reactiva.
- Si otra persona la cambió mientras estaba abierta, no guarda y lo dice.
- **El PDF** se revisa por su contenido, hasta 20 MB. Se guarda en los archivos privados y solo lo
  abre esta pantalla. Reemplazarlo no borra el anterior del disco.
- **Permisos** de la opción del menú: ver (`r`), crear (`w`), editar (`u`), levantar y reactivar (`d`).
- **Auditoría** con detalle en cada acción: lo registrado, el antes y el después, o la causa.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Tesoreria/NotificacionEmbargo/`: `DatosEmbargo` (lo que se escribe), `Embargo` (lo guardado y el texto del aviso), `NotificacionEmbargoRecorder` (guardar), `NotificacionEmbargoRepository` (leer y avisar), `ArchivoEmbargo` (el PDF) |
| Controlador | `app/Http/Controllers/Tesoreria/Herramientas/NotificacionesEmbargoController.php` |
| Rutas | `routes/tesoreria.php`, bajo `tesoreria/herramientas/embargos/`: `crear`, `buscar`, `ver/{consecutivo}` y `archivo/{consecutivo}` (GET); `terceros`, `tercero`, `guardar`, `estado`, `busqueda`, `excel` y `datos` (POST) |
| Vistas y Vue | `Vistas/Tesoreria/Herramientas/NotificacionesEmbargo/`, `assets/js/Tesoreria/Herramientas/notificaciones_embargo.js` |
| Tabla | `teso_notificacion_embargo`; las columnas nuevas, en la migración `…000137` |
| Quién avisa | `NotificacionEmbargoRepository::notices()`, desde las obligaciones y los egresos. `teso-egreso-ccpet` y `teso-egresos-multicuenta-ccpet`, aún sin reescribir, con `alertaEmbargos()` de `funciones.inc` |
| Pruebas | `tests/Unit/Modules/Tesoreria/NotificacionEmbargo/` |

## Qué cambió

Errores corregidos:

- **El PDF se perdía al editar.** Si no se subía otro, igual se guardaba un nombre nuevo que no
  existía. Ahora se conserva, y si el original de una de esas notificaciones sigue en la carpeta,
  la pantalla lo encuentra por su número y su tercero. Si hay más de uno no adivina: pide adjuntarlo.
- Guardar, buscar y cambiar el estado no revisaban permisos: bastaba con tener sesión.
- La búsqueda y los avisos armaban la consulta con lo que se escribía (inyección SQL).
- La observación se imprimía sin proteger dentro de un script al abrir una obligación: podía
  ejecutar código en el navegador de quien paga.
- Se aceptaba cualquier archivo que se llamara `.pdf`, y cualquiera con sesión podía abrirlo.
- Las dos pantallas viejas avisaban también de embargos levantados, y solo del último.

Diferencias a propósito:

- La observación conserva mayúsculas y minúsculas; antes todo pasaba a minúsculas.
- El aviso dice la fecha, quién lo ordena, el oficio y el valor, no solo la observación.
- El estado "Anulado" ahora se llama "Levantado". En la base sigue siendo `N`.

## Límites

- Las notificaciones de antes no tienen quién lo ordena, oficio, proceso ni valor. Al editarlas hay
  que escribir quién lo ordena.
- Los PDF de antes siguen en su carpeta (`informacion/proyectos/temp`), que abre cualquiera con sesión
  que conozca el nombre.
- Los egresos no presupuestales, los pagos a terceros y la nómina no avisan de embargos.
- No lleva la cuenta de cuánto se ha retenido de cada embargo.

## Verificación

Las reglas, la búsqueda, los avisos y el PDF tienen pruebas. Las pantallas se revisaron en el
navegador con datos simulados: no había notificaciones en la base de desarrollo.
