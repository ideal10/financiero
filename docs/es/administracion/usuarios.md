# Usuarios

Administración > Sistema > Usuarios (`administracion/sistema/usuarios/{buscar,crear,ver/{id}}`) y Mi perfil
(`…/usuarios/perfil`), que cada uno abre desde su menú.

## Qué hace

- **Buscar**: por nombre, documento, usuario, correo, perfil o estado. `?perfil=N` empieza con los de ese perfil. El
  lápiz de cada fila y el doble clic abren el usuario; la caneca lo elimina, con confirmación.
- **Crear**: `?perfil=N` empieza con ese perfil; así llega «Nuevo usuario» de [Perfiles](perfiles.md).
- **Ver** abre siempre en la Ficha. El último ingreso está arriba a la derecha y se ve en las tres partes:
  - **Ficha**: datos generales, vigencia, permisos individuales (lo que permite el perfil y lo que permite el
    usuario), documentos que firma y «Consultar Auditoría», que abre en una ventana todo lo que ha hecho, con el ojo
    para ver el detalle de cada registro. Al cerrarlo se vuelve a la lista. Son las mismas ventanas de
    [Auditoría](auditoria.md). El botón solo sale a quien puede leerla.
  - **Datos**, en dos bloques: ingreso y foto (usuario, contraseña y foto) y datos del usuario (nombre, documento,
    correo, perfil y estado). Solo para quien puede actualizar.
  - **Permisos**: la lista de [Perfiles](perfiles.md). «Individual» marca lo distinto del perfil.
- Al cambiar el perfil se cargan los permisos del nuevo, con los individuales que el usuario ya tenía distintos.

## Reglas

- No se repiten el documento, el usuario ni el correo, al crear **ni al modificar**.
- La contraseña tiene mínimo 8 caracteres; vacía, al modificar, no la cambia. Pasa por `strClean()`, como en el
  inicio de sesión.
- La vigencia (`dominios`, `PERMISO_MODIFICA_DOC`) se busca por documento: si el documento cambia, lo sigue.
- La sesión se actualiza solo cuando uno se modifica a sí mismo. Antes, al modificar a otro, quien lo hacía quedaba
  con los datos de ese otro.
- Solo se guardan como individuales las opciones que se cambian; no afecta a los demás usuarios del perfil.
- Cambiar de perfil conserva los permisos individuales, desde aquí o desde Perfiles.
- El último ingreso sale del registro que deja cada inicio de sesión (`logs/log<USUARIO><aammdd>.TXT`), no de la base
  de datos. Va por nombre de usuario: si se cambia, los ingresos anteriores no se encuentran; si se le da a otra
  persona un nombre ya usado, salen los de antes. Sin archivo dice «Sin registros de ingreso».
- La foto es PNG, JPG o GIF. Si pesa más de lo que admite PHP (`upload_max_filesize`, `post_max_size`) lo dice y no
  guarda nada. En la pantalla anterior nunca llegaba: el archivo iba dentro de un JSON, que lo pierde.
- Un perfil inactivo no se le puede dar a nadie, ni se puede activar a quien lo tiene.
- El administrador principal (id 1) solo lo ve él mismo y no se elimina. Nadie se elimina ni se inactiva a sí mismo.
- Al eliminar se avisa cuántos documentos firma y que sus registros de Auditoría se conservan, con su nombre (ver
  [Auditoría](auditoria.md#usuarios-y-perfiles-eliminados)). El registro de la eliminación guarda su código y sus datos.
  Para que alguien no entre basta dejarlo inactivo.

## Auditoría

| Función | Consecutivo | Cuándo |
|---|---|---|
| Usuarios | Documento | Se crea, se modifica (antes → después, también el cambio de perfil) o se elimina; incluye Mi perfil |
| Permisos por usuario | Documento | Cambian sus permisos, por él o por su perfil |

De la contraseña solo queda que cambió, nunca su valor.

## Dónde vive

- `modules/Administracion/Usuario/`; la tabla `usuarios` solo se consulta en `app/Identity/Legacy/LegacyUserAccounts.php`.
- `app/Http/Controllers/Administracion/Sistema/UsuariosController.php`: POST `busqueda`, `datos`, `permisos`,
  `guardar`, `eliminar`; Mi perfil: `getPerfil`, `updatePerfil`.
- `assets/js/Administracion/Sistema/{Usuarios,Permisos}/`. Mi perfil sigue en su vista anterior (`usuarios-perfil.php`, `perfil.js`).

## Pruebas

`tests/Unit/Modules/Administracion/Usuario/{UsuarioRecorder,UltimoIngreso}Test.php`.
