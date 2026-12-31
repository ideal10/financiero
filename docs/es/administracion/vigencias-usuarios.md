# Vigencias usuarios

Administración > Recursos > Vigencias usuarios (`adm-bloqueos`). Desde qué fecha puede modificar documentos cada
usuario y en qué año trabaja, y los valores generales de la entidad (`dominios`: `PERMISO_MODIFICA_DOC` y
`FECHA_LIMITE_MODIFICA_DOC`). Verla pide el permiso de leer; guardar, el de crear.

## Qué hace

- Cambia la fecha y la vigencia de trabajo generales, y las de cada usuario.
- Quien se marca en «Bloqueo general» toma las generales al guardar; el encabezado marca a los que se ven.
- «Buscar usuario» filtra por nombre, documento o usuario. Es solo de la vista: se guardan también los cambios de los que
  oculta, y la pregunta dice cuántos son.
- Los años van de 20 antes a 5 después de la vigencia actual. Uno guardado fuera de ese rango se conserva como opción.

## Qué se conservó

- La vigencia se busca por el número de documento. Si hay varias filas, se muestra la más reciente, que es la que usan
  los módulos, y al cambiarla quedan todas iguales.
- Un usuario sin vigencia no sale. Se le crea al crear el [usuario](usuarios.md).

## Qué cambió a propósito

- Solo se guarda y se audita lo que cambia. Antes un error al comparar las fechas reescribía a todos los usuarios cada
  vez, y el aviso de que no había cambios casi nunca salía.
- «Nombre» muestra el del usuario; antes, el nombre de usuario con que se creó.
- La fecha y la vigencia son obligatorias en lo que se cambia.
- Ya no escribe en `trazas`, que nadie lee: queda en Auditoría con el antes y el después.

## Qué queda en Auditoría

- Un registro por cada usuario que cambió, con su documento como consecutivo: si tomó los valores generales o fue un
  cambio individual, el antes y el después, y los demás que cambiaron en el mismo guardado.
- Uno con el consecutivo `GENERAL` si cambiaron los valores generales, con todos los usuarios afectados.
- Un cambio a muchos usuarios deja muchos registros y puede salir como «Volumen inusual».

## Dónde vive el código

- `app/Http/Controllers/Administracion/Recursos/VigenciasUsuariosController.php` (`POST adm-bloqueos/{datos,guardar}`).
- `modules/Administracion/Vigencia/VigenciasUsuarios.php`, con su prueba en `tests/Unit/Modules/Administracion/Vigencia/`.
- `assets/js/Administracion/Recursos/vigencias_usuarios.js`.

Conserva la dirección de la página anterior (`adm-bloqueos.php`), que es la de su opción de menú.
