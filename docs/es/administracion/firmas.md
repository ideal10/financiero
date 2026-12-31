# Firmas pdf

Administración > Recursos > Firmas pdf (`administracion/recursos/firmas/{buscar,crear,ver/{id}}`). El catálogo de
los documentos que se imprimen firmados y quién los firma entre qué fechas (`adm_firma` y `adm_firma_det`).

## Qué hace

- **Buscar**: por código (los que empiezan por él), por nombre del documento y por módulo. La lista de módulos trae los
  activos y los que ya tienen documentos. «Por página» va con los filtros. El doble clic en la
  fila y el lápiz abren la misma página, Ver; un clic solo no abre nada. Sin permiso de actualizar sale el ojo en vez
  del lápiz, y en Ver no se puede cambiar nada. No se eliminan documentos, tampoco antes:
  uno que ya no se usa se deja inactivo.
- **Crear y Ver**: nombre, módulo, fecha, estado y los firmantes, cada uno con su cargo, desde y hasta cuándo firma
  y su orden. El doble clic en «Agregar firmante» abre la búsqueda de usuarios activos, y un
  solo clic en el usuario lo agrega. Entra con su cargo de Planeación, desde hoy
  y hasta el 31 de diciembre, y todo se puede cambiar.
- Un código que no existe abre el último documento.

## Reglas

- El nombre no se repite en el mismo módulo y se guarda solo con la primera letra en mayúscula. Si no se cambia,
  conserva las mayúsculas que tenía.
- Un usuario puede estar varias veces en un documento.
- Solo el administrador principal, con permiso de crear, agrega documentos: cada uno lo imprime el código de su
  módulo. Editar pide el permiso de actualizar.
- La llave (`adm_firma.llave`), por la que los encuentran los PDF, no se muestra ni se cambia.
- El administrador principal solo se ve él mismo entre los usuarios que pueden firmar.

## Qué se conservó

- Guardar reemplaza toda la lista de firmantes; los de usuarios que ya no existen no se muestran y se pierden.
- Dos documentos que ya tienen el mismo nombre en el mismo módulo no se pueden guardar hasta cambiarle el nombre a uno.

## Qué cambió a propósito

- Cada guardado queda en Auditoría. Antes no quedaba.
- El documento y sus firmantes se guardan en una sola transacción.
- Quitar un firmante repetido quita ese, no el primero de ese usuario.
- El orden también se ve al crear. Las fechas de los firmantes son obligatorias.
- «BENEFICIARIO» ya no sale entre los usuarios: no es un usuario, y al guardarlo desaparecía.
- El texto se busca en cualquier parte del nombre, no solo al comienzo.

## Qué queda en Auditoría

El consecutivo es el código del documento. Siempre dice su nombre, módulo, fecha y estado, con el antes y el después de
lo que cambió, y una línea por cada firmante agregado, retirado o modificado (identificación, cargo, fechas y orden).

- Si sale un firmante y entra otro, dice «Reemplazo de firmante: A → B».
- Los firmantes cuyo usuario ya no existe salen como «Usuario eliminado (código N)» al perderse.
- Guardar sin cambios no deja registro.
- No queda lo que se crea fuera de la pantalla: los documentos que agregan el inicio de sesión, los certificados de
  contratos por tercero o las migraciones.

## Dónde vive el código

- `app/Http/Controllers/Administracion/Recursos/FirmasController.php`: `busqueda`, `datos`, `usuarios` y `guardar`, por POST.
- `modules/Administracion/Firma/`: `FirmaForm` y `Firmante` (lo que se escribe), `FirmaRepository` (lo que se lee) y
  `FirmaRecorder` (lo que se guarda). Pruebas en `tests/Unit/Modules/Administracion/Firma/`.
- `assets/js/Administracion/Recursos/Firmas/`: `datos.js` son los campos, los mismos en Crear y en Ver, y
  `escoger_usuario.js` la búsqueda de «Agregar firmante» (`<paged-lookup>` se abre con un solo clic).
