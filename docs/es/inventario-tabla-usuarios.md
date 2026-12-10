# Inventario de la tabla `usuarios`

Cada sentencia SQL de financiero que lee o escribe la tabla heredada `usuarios`,
que los servicios de identidad reemplazan (ver el plan de SSO en AMS,
`docs/plans/ideal10-oauth-sso.md`). La versión en inglés es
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
| `credentials` | lee `pass_usu`: un inicio de sesión o una verificación de contraseña | 14 | 12 |
| `join` | lee `usuarios` junto con otras tablas | 52 | 41 |
| `lookup` | lee solo `usuarios`, normalmente un usuario por documento o nick | 76 | 60 |
| **Total** | | **158** | **111** |

## Por módulo

### `(root)`

| Archivo | Acceso | Columnas |
|---|---|---|
| `comun.inc` | credentials | `nom_usu`, `usu_usu`, `pass_usu`, `est_usu`, `id_rol` |
| `generaEgresosPdf.php` | lookup ×2 | `*`, `nom_usu`, `usu_usu`, `cc_usu` |
| `generaObligacionesPdf.php` | lookup ×2 | `*`, `nom_usu`, `usu_usu`, `cc_usu` |
| `generaOtrosEgresosPdf.php` | lookup ×2 | `nom_usu`, `cc_usu` |
| `pdfcxp.php` | lookup | `usu_usu`, `cc_usu` |
| `pdfegreso.php` | lookup | `usu_usu`, `cc_usu` |
| `principal - copia.php` | credentials | `id_usu`, `nom_usu`, `usu_usu`, `cc_usu`, `pass_usu`, `est_usu`, `id_rol`, `foto_usu` |
| `principal.php` | credentials | `id_usu`, `nom_usu`, `usu_usu`, `cc_usu`, `pass_usu`, `est_usu`, `id_rol`, `foto_usu` |
| `principalw.php` | credentials | `id_usu`, `nom_usu`, `usu_usu`, `cc_usu`, `pass_usu`, `est_usu`, `id_rol`, `foto_usu` |
| `usuarios.php` | lookup | `*`, `id_usu`, `nom_usu` |
| `verusuario.php` | update, lookup | `*`, `id_usu`, `nom_usu`, `cc_usu`, `est_usu`, `id_rol` |

### `acti-*`

| Archivo | Acceso | Columnas |
|---|---|---|
| `acti-certificadoDevolucionActivosPDF.php` | lookup | `*`, `cc_usu` |
| `acti-certificadoPazySalvoPdf.php` | lookup | `*`, `cc_usu` |
| `acti-visualizarRetiroPdf.php` | lookup | `*`, `cc_usu` |

### `adm-*`

| Archivo | Acceso | Columnas |
|---|---|---|
| `adm-addusuario.php` | insert | `id_usu`, `nom_usu`, `usu_usu`, `cc_usu`, `pass_usu`, `est_usu`, `id_rol`, `foto_usu` |
| `adm-alertascopia.php` | join | `usu_usu`, `cc_usu`, `id_rol` |
| `adm-bloqueos.php` | join | `usu_usu`, `cc_usu`, `id_rol` |
| `adm-cambiacontra.php` | update, lookup | `*`, `id_usu`, `pass_usu` |
| `adm-usuarios.php` | update ×2, lookup ×2 | `*`, `id_usu`, `nom_usu`, `cc_usu`, `est_usu` |
| `adm-val.php` | credentials | `id_usu`, `nom_usu`, `usu_usu`, `pass_usu`, `est_usu`, `id_rol`, `foto_usu` |
| `adm-verusuario.php` | update, lookup | `*`, `id_usu`, `nom_usu`, `usu_usu`, `cc_usu`, `pass_usu`, `est_usu`, `id_rol` |

### `api/`

| Archivo | Acceso | Columnas |
|---|---|---|
| `api/payroll-sheet-audit.php` | lookup | `usu_usu`, `cc_usu` |

### `app/`

| Archivo | Acceso | Columnas |
|---|---|---|
| `app/Budget/Cdp/CdpCertificateRepository.php` | join | `nom_usu`, `usu_usu` |
| `app/Budget/Rp/RpCertificateRepository.php` | join | `nom_usu`, `usu_usu` |
| `app/Identity/Legacy/LegacyUserDirectory.php` | join | `id_usu`, `nom_usu`, `usu_usu`, `cc_usu`, `est_usu`, `id_rol`, `foto_usu`, `correo` |
| `app/Treasury/BankChange/InternalIncomeBankChangeRepository.php` | lookup ×2 | `*`, `nom_usu`, `cc_usu` |
| `app/Treasury/BankChange/ReceiptBankChangeRepository.php` | lookup ×2 | `*`, `nom_usu`, `cc_usu` |
| `app/Treasury/BankChange/TransferCollectionBankChangeRepository.php` | lookup ×2 | `*`, `nom_usu`, `cc_usu` |
| `app/Treasury/Disbursement/DisbursementRepository.php` | lookup | `nom_usu`, `usu_usu` |
| `app/Treasury/PaymentOrder/PaymentOrderRepository.php` | lookup | `nom_usu`, `usu_usu` |
| `app/Users/UserRepository.php` | lookup | `nom_usu`, `cc_usu` |

### `ccp-*`

| Archivo | Acceso | Columnas |
|---|---|---|
| `ccp-adicioning.php` | join | `cc_usu` |
| `ccp-cdp-crear.php` | join | `cc_usu` |
| `ccp-cdp-reversarp.php` | join | `cc_usu` |
| `ccp-cdp.php` | join | `cc_usu` |
| `ccp-cdpcontra.php` | join | `cc_usu` |
| `ccp-cdpnomina.php` | join | `cc_usu` |
| `ccp-rp.php` | join | `cc_usu` |
| `ccp-rpn.php` | join | `cc_usu` |
| `ccp-traslados.php` | join | `cc_usu` |

### `cont-*`

| Archivo | Acceso | Columnas |
|---|---|---|
| `cont-archivos_extractos.php` | lookup | `nom_usu`, `cc_usu` |
| `cont-buscatipodoc.php` | lookup ×2 | `usu_usu`, `cc_usu` |

### `Database/`

| Archivo | Acceso | Columnas |
|---|---|---|
| `Database/Migraciones/2026_05_12_000018_update_usuario_ideal.php` | update | `id_usu`, `pass_usu` |

### `inve-*`

| Archivo | Acceso | Columnas |
|---|---|---|
| `inve-editagestioninventariopdf.php` | lookup | `*`, `cc_usu` |
| `inve-inventarioExtracontablePDF.php` | lookup | `*`, `cc_usu` |
| `inve-pdfEntradaAjuste.php` | lookup | `usu_usu`, `cc_usu` |
| `inve-pdfEntradaCompra.php` | lookup | `usu_usu`, `cc_usu` |
| `inve-pdfEntradaDonacion.php` | lookup | `usu_usu`, `cc_usu` |
| `inve-pdfGestionKardex.php` | lookup | `*`, `cc_usu` |
| `inve-salidaActivosFijosPDF.php` | lookup | `usu_usu`, `cc_usu` |
| `inve-visualizar-salidaDirecta.php` | lookup | `usu_usu`, `cc_usu` |
| `inve-visualizarEntradaServicioPDF.php` | lookup | `*`, `cc_usu` |

### `Librerias/`

| Archivo | Acceso | Columnas |
|---|---|---|
| `Librerias/core/Helpers.php` | join ×2, lookup | `*`, `id_usu`, `nom_usu`, `cc_usu`, `id_rol` |
| `Librerias/core/Paginacion.php` | join ×2 | `id_usu`, `nom_usu`, `usu_usu`, `cc_usu`, `est_usu`, `id_rol`, `foto_usu` |

### `Modelos/`

| Archivo | Acceso | Columnas |
|---|---|---|
| `Modelos/Administracion/Recursos/FirmasModel.php` | join | `id_usu`, `nom_usu`, `cc_usu` |
| `Modelos/Administracion/Reportes/AuditoriaModel.php` | join ×5, lookup ×2 | `id_usu`, `nom_usu`, `cc_usu`, `id_rol` |
| `Modelos/Administracion/Sistema/PerfilesModel.php` | delete | `id_rol` |
| `Modelos/Administracion/Sistema/UsuariosModel.php` | insert, update ×4, delete, credentials, join ×3, lookup ×3 | `*`, `id_usu`, `nom_usu`, `usu_usu`, `cc_usu`, `pass_usu`, `est_usu`, `id_rol`, `foto_usu`, `correo` |
| `Modelos/Auth/LoginModel.php` | update ×2, credentials ×3, join | `id_usu`, `nom_usu`, `usu_usu`, `cc_usu`, `pass_usu`, `est_usu`, `id_rol`, `foto_usu`, `correo` |

### `nom-*`

| Archivo | Acceso | Columnas |
|---|---|---|
| `nom-principal.php` | credentials | `id_usu`, `nom_usu`, `usu_usu`, `pass_usu`, `est_usu`, `id_rol`, `foto_usu` |

### `nuevo-*`

| Archivo | Acceso | Columnas |
|---|---|---|
| `nuevo_index2.php` | credentials | `id_usu`, `nom_usu`, `usu_usu`, `cc_usu`, `pass_usu`, `est_usu`, `id_rol`, `foto_usu` |

### `plan-*`

| Archivo | Acceso | Columnas |
|---|---|---|
| `plan-acradicacion.php` | lookup | `id_usu`, `cc_usu`, `est_usu` |
| `plan-acradicacionmirar.php` | lookup | `id_usu`, `cc_usu`, `est_usu` |
| `plan-acradicacionmodificar.php` | lookup ×2 | `id_usu`, `cc_usu`, `est_usu` |
| `plan-actareasresponder.php` | lookup | `id_usu`, `cc_usu`, `est_usu` |
| `plan-tareaasignar.php` | lookup | `id_usu`, `cc_usu`, `est_usu` |
| `plan-tareamirar.php` | lookup ×2 | `id_usu`, `cc_usu`, `est_usu` |

### `presu-*`

| Archivo | Acceso | Columnas |
|---|---|---|
| `presu-adicioning.php` | join | `cc_usu` |
| `presu-cdp-crear.php` | join | `cc_usu` |
| `presu-cdp-reversarp.php` | join | `cc_usu` |
| `presu-cdp.php` | join | `cc_usu` |
| `presu-cdpcontra.php` | join | `cc_usu` |
| `presu-cdpnomina.php` | join | `cc_usu` |
| `presu-principal.php` | credentials | `id_usu`, `nom_usu`, `usu_usu`, `pass_usu`, `est_usu`, `id_rol`, `foto_usu` |
| `presu-rp.php` | join | `cc_usu` |
| `presu-rpcontrato.php` | join | `cc_usu` |
| `presu-rpn.php` | join | `cc_usu` |
| `presu-traslados.php` | join | `cc_usu` |

### `serv-*`

| Archivo | Acceso | Columnas |
|---|---|---|
| `serv-acuerdoPagoDoce.php` | lookup | `*`, `cc_usu` |
| `serv-pazysalvoPDF.php` | lookup | `*`, `cc_usu` |
| `serv-radicarPqrPdf.php` | lookup | `*`, `cc_usu` |
| `serv-recaudoAnticipoDoce.php` | lookup | `*`, `cc_usu` |
| `serv-recaudoVentanillaDoce.php` | lookup | `*`, `cc_usu` |
| `serv-respuestaPqrPdf.php` | lookup | `*`, `cc_usu` |
| `serv-visualizarAcuerdoPagoPdf.php` | lookup | `*`, `cc_usu` |

### `teso-*`

| Archivo | Acceso | Columnas |
|---|---|---|
| `teso-abonosPredialPdf.php` | lookup | `*`, `cc_usu` |
| `teso-acuerdoCuotaPredialPdf.php` | lookup | `*`, `cc_usu` |
| `teso-certificadoPredialPdf.php` | lookup | `*`, `cc_usu` |
| `teso-egreso-ccpet.php` | join | `cc_usu` |
| `teso-egreso.php` | join | `cc_usu` |
| `teso-egresobanco.php` | join | `cc_usu` |
| `teso-egresos-multicuenta-ccpet.php` | join | `cc_usu` |
| `teso-girarcheques-ccpet.php` | join | `cc_usu` |
| `teso-girarcheques.php` | join | `cc_usu` |
| `teso-historicoPredialPdf.php` | lookup | `*`, `cc_usu` |
| `teso-inscripcionIndustriaCertificadoPdf.php` | lookup ×2 | `*`, `nom_usu`, `usu_usu`, `cc_usu` |
| `teso-inscripcionIndustriaPdf.php` | lookup | `*`, `cc_usu` |
| `teso-otrosEgresosDptalPdf.php` | lookup | `nom_usu`, `cc_usu` |
| `teso-pdfrecaja01.php` | lookup | `nom_usu`, `usu_usu` |
| `teso-sinidentificar.php` | join | `cc_usu` |
| `teso-traslados.php` | join | `cc_usu` |
| `teso-trasladospdf.php` | lookup | `nom_usu`, `usu_usu` |

### `tesoreria/`

| Archivo | Acceso | Columnas |
|---|---|---|
| `tesoreria/modificarbanco_ingresos/buscar/teso-ingresosBuscar.php` | join ×2 | `nom_usu`, `cc_usu` |
| `tesoreria/modificarbanco_recibocaja/buscar/teso-reciboCajaBuscar.php` | join ×2 | `nom_usu`, `cc_usu` |
| `tesoreria/modificarbanco_transferencia/buscar/teso-transferenciaBuscar.php` | join ×2 | `nom_usu`, `cc_usu` |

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
| `vue/herramientas_mipg/tareas_ideal/responder/mipg-tereasIdealResponder.php` | lookup ×2 | `id_usu`, `cc_usu`, `est_usu` |
| `vue/herramientas_mipg/ventanilla_unica/crear/mipg-ventanillaUnicaCrear.php` | lookup | `id_usu`, `cc_usu`, `est_usu` |
| `vue/herramientas_mipg/ventanilla_unica/editar/mipg-ventanillaUnicaEditar.php` | lookup ×2 | `id_usu`, `cc_usu`, `est_usu` |
| `vue/herramientas_mipg/ventanilla_unica/visualizar/mipg-ventanillaUnicaVisualizar.php` | lookup | `id_usu`, `cc_usu`, `est_usu` |
