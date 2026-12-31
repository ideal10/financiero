# Perfiles

Administración > Sistema > Perfiles (`administracion/sistema/perfiles/{buscar,crear,ver/{id}}`). Crea,
modifica y elimina los perfiles y lo que permite cada uno.

## Qué hace

- **Buscar**: todos los perfiles, por código, nombre, descripción o estado, y cuántos usuarios tiene cada uno. Cada
  fila tiene el lápiz (editar) y la caneca (eliminar), según los permisos; el doble clic también abre el perfil.
- **Crear y Ver**: nombre, descripción, estado, «Asignar permisos» y, en Ver, sus usuarios.
- **Asignar permisos** es la misma lista de [Usuarios](usuarios.md): el título y los encabezados Leer, Crear,
  Actualizar y Eliminar quedan fijos y solo se desplaza la lista. «Todo» va de primera y resaltada. Un módulo o
  una sección se prende solo si todas sus opciones lo permiten; si no, dice cuántas («3 de 326»). Las opciones
  sin guardar quedan marcadas.
- Mientras se busca una opción, los grupos son solo títulos: no se pueden cambiar opciones que no se ven.

## A quién se aplican los cambios

Un usuario **sin permisos individuales** no tiene nada propio guardado: usa los del perfil. Uno **con permisos
individuales** tiene filas suyas. Si los permisos cambian y el perfil tiene usuarios, el servidor no guarda hasta
que se responda «¿A quién deseas aplicar los cambios de permisos?»:

| Respuesta | Perfil | Usuarios |
|---|---|---|
| Solo al perfil | Cambia | Quien tiene permisos individuales los conserva exactos. Quien no, sigue al perfil y recibe el cambio |
| A todos los usuarios del perfil | Cambia | Cambian todos, también en sus permisos individuales |
| Seleccionar usuarios | Cambia | Cambian los marcados. Los demás conservan exactamente lo que tienen, sigan o no al perfil |

- La ventana nombra a quién cambia y a quién no. Para que el perfil cambie y **ningún** usuario lo haga:
  Seleccionar usuarios, sin marcar a nadie.
- Solo se aplican las opciones que cambiaron: las demás diferencias de un usuario se conservan.
- No pregunta si los permisos no cambian o si el perfil no tiene usuarios.
- Después de escribir se releen los permisos de cada usuario; si alguno no quedó como se pidió, se deshace todo.

## Agregar usuarios

«Agregar usuario», en Ver, sale si el perfil guardado está activo. Abre una ventana con dos caminos:

- **Uno existente**: se busca, se selecciona y la ventana dice de qué perfil a cuál pasa antes de confirmar. Pide leer
  y actualizar en Usuarios. Un usuario tiene un solo perfil (`usuarios.id_rol`): sale del anterior, recibe los
  permisos de este y conserva los individuales que tenía distintos. Si su perfil cambió mientras se confirmaba, no
  se guarda. El administrador principal no se puede pasar desde aquí.
- **Nuevo usuario**: abre Usuarios > Crear con este perfil. Pide crear en Usuarios.

## Trasladar o eliminar un usuario

En la lista de usuarios, la caneca de «Acciones» pregunta qué hacer con ese usuario; cancelar no cambia nada:

- **Cambiarlo a otro perfil** activo: muestra el actual y el de destino. Es el mismo traslado de «Agregar usuarios».
- **Eliminarlo definitivamente**: dice quién es, qué firma y cuántos registros de Auditoría tiene, y pregunta otra vez.

Sale a quien puede leer Usuarios y además actualizar o eliminar allá. El administrador principal no está en la lista.

## Eliminar o inactivar con usuarios

No se guarda nada hasta confirmar qué pasa con los usuarios. La ventana los lista, con su estado y cuántos
documentos vigentes firman, y siempre se puede cancelar:

| | Eliminar el perfil | Inactivar el perfil |
|---|---|---|
| Trasladarlos a otro perfil | Pasan todos y se elimina el perfil | Pasan todos y se inactiva el perfil |
| Hacer lo mismo con ellos | Se eliminan todos | Se inactivan los activos |
| Cuándo pregunta | Si tiene usuarios | Si tiene usuarios activos |

- **Trasladar** pide otro perfil activo. Reciben sus permisos y conservan los individuales que tenían distintos de
  los del anterior. Quien estaba inactivo sigue inactivo.
- El servidor compara los usuarios confirmados con los que hay: si cambiaron, vuelve a preguntar.
- Pide en Usuarios el permiso de eliminar, o el de actualizar para trasladar e inactivar.
- El perfil del administrador principal no se elimina ni se inactiva, y nadie se elimina ni se inactiva a sí mismo.
- Activar de nuevo el perfil no activa a sus usuarios.
- El inicio de sesión no mira el estado del perfil: por eso no puede quedar un usuario activo con uno inactivo.

Antes, eliminar un perfil borraba a sus usuarios sin decirlo, e inactivarlo no los tocaba.

## Auditoría

| Función | Consecutivo | Cuándo |
|---|---|---|
| Perfiles | Código del perfil | Se crea, se modifica (antes → después) o se elimina; con los usuarios trasladados, inactivados o eliminados |
| Usuarios | Documento del usuario | Uno por cada usuario agregado, trasladado, inactivado o eliminado, con el origen |
| Permisos por perfil | Código del perfil | Cambian sus permisos: cada opción, antes → después, y a quién se aplicó |
| Permisos por usuario | Documento del usuario | Uno por cada usuario al que le cambiaron |

Se escribe en la misma transacción: si no queda en Auditoría, no se guarda.

## Dónde vive

- `modules/Administracion/Perfil/` y `modules/Administracion/Permiso/` (`PermisosPerfil` decide qué filas se escriben).
- `app/Http/Controllers/Administracion/Sistema/PerfilesController.php`: POST `busqueda`, `datos`,
  `usuarios` (a quiénes afecta), `asignar`, `guardar`, `eliminar`.
- `assets/js/Administracion/Sistema/{Perfiles,Permisos}/` y `acciones.js`, los botones de cada fila.

## Qué se conservó

- Cómo lee los permisos el resto del sistema (`App\Navigation\PermissionMenu`) no cambió, ni la estructura de las tablas.
- Quien no tiene fila propia toma la **primera fila** que haya de su perfil, sea de quien sea. Por eso, al guardar
  permisos, la primera queda a nombre del perfil, sin cambiarle nada a nadie.
- `modulos_niveles_permisos` ya no se escribe: el menú calcula los niveles desde las opciones.
- Las opciones de un módulo inactivo no salen en la lista y sus permisos no se tocan.

## Diferencias con la guía del stylebook

Se pidieron para Perfiles y Usuarios: las filas tienen lápiz, además del doble clic, y los enlaces entre las dos
pantallas abren en la misma pestaña. Si hay cambios sin guardar, el navegador pregunta antes de salir.

## Pruebas

`tests/Unit/Modules/Administracion/Perfil/PerfilRecorderTest.php` comprueba cada alcance y cada
traslado con el mismo menú que usa el sistema.
