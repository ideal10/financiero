# Inventario de la tabla `usuarios`

Cada sentencia SQL de financiero que lee o escribe la tabla heredada `usuarios`,
que el código nuevo lee con `App\Identity\Identity::users()` en su lugar.
La versión en inglés es
[../user-table-inventory.md](../user-table-inventory.md).

Generado por `php tools/identity/user-table-inventory.php --docs`; no se edita a
mano. `php tools/identity/user-table-inventory.php` da la línea de cada
sentencia. `tests/Unit/Identity/UserTableGuardTest.php` falla cuando un archivo
gana una referencia, así que esta lista solo puede reducirse.

## Cómo se cuenta

Una referencia es una sentencia PHP cuyos literales de texto nombran la tabla
donde SQL pone una tabla (`FROM`, `JOIN`, `INTO`, `UPDATE`, una unión con coma)
o califican una de sus columnas (`usuarios.cc_usu`). El SQL en comentarios no
cuenta. Las columnas son los nombres de columna de `usuarios` que aparecen en la
sentencia, así que `id_rol` o `correo` de una tabla unida también salen; `*`
marca un `SELECT *`.

## Resumen

| Acceso | Significado | Referencias | Archivos |
|---|---|---:|---:|
| `insert` | crea un usuario | 2 | 2 |
| `update` | modifica un usuario (contraseña, rol, estado, foto) | 12 | 7 |
| `delete` | elimina usuarios | 2 | 2 |
| `credentials` | lee `pass_usu`: un inicio de sesión o una verificación de contraseña | 10 | 8 |
| `join` | lee `usuarios` junto con otras tablas | 24 | 17 |
| `lookup` | lee solo `usuarios`, normalmente un usuario por documento o nick | 21 | 13 |
| **Total** | | **71** | **37** |

## Por módulo

### `(root)`

| Archivo | Acceso | Columnas |
|---|---|---|
| `comun.inc` | credentials | `nom_usu`, `usu_usu`, `pass_usu`, `est_usu`, `id_rol` |
| `principal.php` | credentials | `id_usu`, `nom_usu`, `usu_usu`, `cc_usu`, `pass_usu`, `est_usu`, `id_rol`, `foto_usu` |
| `usuarios.php` | lookup | `*`, `id_usu`, `nom_usu` |
| `verusuario.php` | update, lookup | `*`, `id_usu`, `nom_usu`, `cc_usu`, `est_usu`, `id_rol` |

### `adm-*`

| Archivo | Acceso | Columnas |
|---|---|---|
| `adm-addusuario.php` | insert | `id_usu`, `nom_usu`, `usu_usu`, `cc_usu`, `pass_usu`, `est_usu`, `id_rol`, `foto_usu` |
| `adm-alertascopia.php` | join | `usu_usu`, `cc_usu`, `id_rol` |
| `adm-bloqueos.php` | join | `usu_usu`, `cc_usu`, `id_rol` |
| `adm-cambiacontra.php` | update, lookup | `*`, `id_usu`, `pass_usu` |
| `adm-usuarios.php` | update ×2, lookup ×2 | `*`, `id_usu`, `nom_usu`, `cc_usu`, `est_usu` |
| `adm-verusuario.php` | update, lookup | `*`, `id_usu`, `nom_usu`, `usu_usu`, `cc_usu`, `pass_usu`, `est_usu`, `id_rol` |

### `app/`

| Archivo | Acceso | Columnas |
|---|---|---|
| `app/Identity/Legacy/LegacyUserDirectory.php` | join | `id_usu`, `nom_usu`, `usu_usu`, `cc_usu`, `est_usu`, `id_rol`, `foto_usu`, `correo` |

### `ccp-*`

| Archivo | Acceso | Columnas |
|---|---|---|
| `ccp-adicioning.php` | join | `cc_usu` |
| `ccp-cdp.php` | join | `cc_usu` |
| `ccp-cdpnomina.php` | join | `cc_usu` |
| `ccp-rp.php` | join | `cc_usu` |

### `Database/`

| Archivo | Acceso | Columnas |
|---|---|---|
| `Database/Migraciones/2026_05_12_000018_update_usuario_ideal.php` | update | `id_usu`, `pass_usu` |

### `Librerias/`

| Archivo | Acceso | Columnas |
|---|---|---|
| `Librerias/core/Paginacion.php` | join ×2 | `id_usu`, `nom_usu`, `usu_usu`, `cc_usu`, `est_usu`, `id_rol`, `foto_usu` |

### `Modelos/`

| Archivo | Acceso | Columnas |
|---|---|---|
| `Modelos/Administracion/Reportes/AuditoriaModel.php` | join ×5, lookup ×2 | `id_usu`, `nom_usu`, `cc_usu`, `id_rol` |
| `Modelos/Administracion/Sistema/PerfilesModel.php` | delete | `id_rol` |
| `Modelos/Administracion/Sistema/UsuariosModel.php` | insert, update ×4, delete, credentials, join ×3, lookup ×3 | `*`, `id_usu`, `nom_usu`, `usu_usu`, `cc_usu`, `pass_usu`, `est_usu`, `id_rol`, `foto_usu`, `correo` |
| `Modelos/Auth/LoginModel.php` | update ×2, credentials ×3, join | `id_usu`, `nom_usu`, `usu_usu`, `cc_usu`, `pass_usu`, `est_usu`, `id_rol`, `foto_usu`, `correo` |

### `modules/`

| Archivo | Acceso | Columnas |
|---|---|---|
| `modules/Tesoreria/CambioBanco/CambioBancoIngresoInternoRepository.php` | lookup ×2 | `*`, `nom_usu`, `cc_usu` |
| `modules/Tesoreria/CambioBanco/CambioBancoRecaudoTransferenciaRepository.php` | lookup ×2 | `*`, `nom_usu`, `cc_usu` |
| `modules/Tesoreria/CambioBanco/CambioBancoReciboRepository.php` | lookup ×2 | `*`, `nom_usu`, `cc_usu` |

### `nuevo-*`

| Archivo | Acceso | Columnas |
|---|---|---|
| `nuevo_index2.php` | credentials | `id_usu`, `nom_usu`, `usu_usu`, `cc_usu`, `pass_usu`, `est_usu`, `id_rol`, `foto_usu` |

### `presu-*`

| Archivo | Acceso | Columnas |
|---|---|---|
| `presu-cdp.php` | join | `cc_usu` |
| `presu-cdpnomina.php` | join | `cc_usu` |
| `presu-principal.php` | credentials | `id_usu`, `nom_usu`, `usu_usu`, `pass_usu`, `est_usu`, `id_rol`, `foto_usu` |
| `presu-rp.php` | join | `cc_usu` |

### `teso-*`

| Archivo | Acceso | Columnas |
|---|---|---|
| `teso-egreso-ccpet.php` | join | `cc_usu` |
| `teso-egreso.php` | join | `cc_usu` |
| `teso-egresos-multicuenta-ccpet.php` | join | `cc_usu` |

### `tools/`

| Archivo | Acceso | Columnas |
|---|---|---|
| `tools/identity/user-table-inventory.php` | credentials | `*`, `cc_usu`, `pass_usu`, `id_rol`, `correo` |

### `trans-*`

| Archivo | Acceso | Columnas |
|---|---|---|
| `trans-principal.php` | credentials | `id_usu`, `nom_usu`, `usu_usu`, `pass_usu`, `est_usu`, `id_rol`, `foto_usu` |

### `vue/`

| Archivo | Acceso | Columnas |
|---|---|---|
| `vue/herramientas_mipg/ventanilla_unica/crear/mipg-ventanillaUnicaCrear.php` | lookup | `id_usu`, `cc_usu`, `est_usu` |
| `vue/herramientas_mipg/ventanilla_unica/editar/mipg-ventanillaUnicaEditar.php` | lookup ×2 | `id_usu`, `cc_usu`, `est_usu` |
| `vue/herramientas_mipg/ventanilla_unica/visualizar/mipg-ventanillaUnicaVisualizar.php` | lookup | `id_usu`, `cc_usu`, `est_usu` |
