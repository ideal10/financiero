# Bloqueo año

Administración > Recursos > Bloqueo año (`adm-bloqueoanio`). Los años que existen para los módulos y los que están
bloqueados (`admbloqueoanio`).

## Qué hace

- Lista los años, el más reciente primero, con su estado.
- **Bloquear** y **Desbloquear** preguntan antes y admiten un motivo opcional (250 caracteres). Piden el permiso de actualizar.
- **Nuevo** agrega un año de los que siguen al último. Entra bloqueado. Pide el permiso de crear.

## Lo que AMS pregunta

AMS solo deja cargar la planilla de nómina de un año abierto, y los pide con
`GET api/open-years.php`, del más reciente al más antiguo.

## Qué se conservó

- El último año que se puede agregar es 2029 (`BloqueoAnios::LAST_YEAR`). Para seguir hay que cambiarlo.

## Qué cambió a propósito

- El servidor comprueba los permisos: antes agregar un año no los pedía y cambiarlo solo se ocultaba.
- Cancelar la pregunta ya no envía el formulario.
- No tiene el botón Guardar, que no hacía nada: cada cambio se guarda al confirmarlo.
- Cada cambio queda en Auditoría: agregar es Crear, bloquear es Cerrar y desbloquear es Reabrir, con la operación, el
  año, el estado antes y después y el motivo. El motivo solo vive ahí: `admbloqueoanio` no tiene dónde guardarlo.

## Dónde vive el código

- `app/Http/Controllers/Administracion/Recursos/BloqueoAnioController.php` (`POST adm-bloqueoanio/{datos,cambiar,guardar}`).
- `modules/Administracion/Vigencia/BloqueoAnios.php`, con su prueba en `tests/Unit/Modules/Administracion/Vigencia/`.
- `assets/js/Administracion/Recursos/bloqueo_anio.js`.

Conserva la dirección de la página anterior, que es la de su opción de menú. `adm-bloqueoanionuevo` abre la misma
pantalla con la ventana de agregar.
