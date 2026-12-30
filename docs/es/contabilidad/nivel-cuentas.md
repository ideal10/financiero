# Nivel de cuentas

Esta guía describe la pantalla **Contabilidad › Herramientas › Nivel de
cuentas** (`/contabilidad/herramientas/nivel-cuentas`), que reemplaza
`cont-nivelcuentas.php`, ya eliminada. La opción del menú abre esta dirección.

## Qué hace

Define los niveles del plan de cuentas NICSP (`nivelesctasing`): cuántos
dígitos agrega cada nivel al código de la cuenta. La **posición** de un nivel
es el largo del código en ese nivel, la suma de sus dígitos y los de los
niveles anteriores (1, 11, 1105, 110505…). Crear una cuenta en el catálogo
NICSP usa estos niveles para saber si el código es válido y a qué nivel
pertenece.

- **Agregar nivel** pone un nivel nuevo al final.
- Solo se puede **quitar el último nivel**.
- La posición se recalcula mientras se escriben los dígitos.
- **Guardar** reemplaza todos los niveles guardados por los de la pantalla,
  todos activos (`estado` = `S`).

Ver la pantalla pide el permiso de lectura de la opción
`contabilidad/herramientas/nivel-cuentas`; agregar, quitar y guardar piden el
de escritura.

## Qué cambió respecto a la página legacy

- **Ya no se borra `nivelesctasgas`.** La página legacy vaciaba esa tabla
  (niveles de cuentas de gastos) en cada guardado, aunque ya no mostraba su
  pestaña. La pantalla nueva no la toca.
- Cada nivel debe tener **al menos un dígito** y debe haber **al menos un
  nivel**. La página legacy guardaba niveles con 0 dígitos y permitía dejar
  la tabla vacía.
- El botón para quitar el último nivel funciona desde que se abre la
  pantalla (en la legacy no hacía nada hasta recargarla).
- **Aviso de cambios sin guardar.** Sale en el título en cuanto los niveles
  de la pantalla difieren de los guardados. Mientras tanto, el
  navegador pide confirmar antes de salir de la página (cerrar, recargar o el
  menú). La legacy no avisaba con etiqueta.
- Todo el SQL usa sentencias preparadas, se guarda en una transacción y
  queda en **Administración › Reportes › Auditoría** como "Nivel de
  cuentas", con la tabla de niveles guardada.

## Librería Ideal 10 (29 de diciembre de 2026)

La pantalla usa solo las piezas del [stylebook](../stylebook.md). No cambian
las reglas, los permisos, lo que se guarda ni la auditoría. Lo que se ve
distinto:

- el título dice "Editar Nivel de Cuentas", o "Ver" si el usuario no puede
  guardar, y entonces los dígitos salen como texto;
- quitar el último nivel solo pregunta si ya tiene dígitos; uno recién
  agregado y vacío se quita de una vez;
- al guardar, el aviso de que quedó guardado sale en una esquina y no hay que
  cerrarlo.

## Código

| Pieza | Dónde |
|---|---|
| Controlador | `app/Http/Controllers/Contabilidad/Herramientas/NivelCuentasController.php` |
| Pantalla (stylebook) | `assets/js/Contabilidad/Herramientas/nivel_cuentas.js` |
| Niveles y validación | `Modules\Contabilidad\CatalogoCuentas\NivelesCuenta` |
| Lectura y guardado | `Modules\Contabilidad\CatalogoCuentas\NivelCuentaRepository` |
| Auditoría | `Modules\Contabilidad\CatalogoCuentas\NivelesCuentaAudit` |

Las pruebas están en `tests/Unit/Modules/Contabilidad/CatalogoCuentas/NivelesCuentaTest.php`
y `NivelCuentaRepositoryTest.php`; esta última usa una base de datos
desechable y se salta si no están las variables `PROPERTY_TAX_TEST_DB_HOST`,
`_PORT`, `_USER` y `_PASSWORD`.
