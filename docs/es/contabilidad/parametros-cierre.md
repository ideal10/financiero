# Parametros Cierre (Parametrización)

Parametrización > Contabilidad > Parametros Cierre
(`/parametrizacion/contabilidad/parametros-cierre`): las cuentas que usan los cierres
contables. Cada una es una fila de `dominios`.

Es **una sola pantalla**, sin Crear ni Buscar, porque es un solo registro. Permisos: `r` para
ver y `u` para guardar.

| Grupo | Cuentas | Las usa |
|---|---|---|
| Ajuste a miles | `CUENTA_MILES` | El ajuste de los pagos que se redondean |
| Cierre de cuentas de resultado | `CUENTA_EXCEDENTE`, `CUENTA_DEFICIT`, `CUENTA_CIERRE_EJERCICIO` | [Cierre de resultados](cierre-resultados.md) |
| Cierre de predial | `CUENTA_EMISORA_…` y `CUENTA_RECEPTORA_…` de `PREDIAL`, `PREDIAL_RURAL` y `BOMBERIL` | [Cierre de predial](cierre-predial.md) |
| Cierre de cuentas de reversión | `CUENTA_EXCEDENTE_REVERSION`, `CUENTA_DEFICIT_REVERSION` | Ningún proceso; se conservan |

La de ajuste a miles también se cambia en Parametrización > Tesorería > Parámetros: es la
misma.

## Reglas

- La cuenta que se cambia debe ser una auxiliar activa. Las que no se cambian no se revisan,
  aunque no estén en el plan; la pantalla lo avisa.
- Se puede dejar vacía.
- Si hay varias filas de una cuenta, vale la última, como en los cierres. Al cambiarla queda
  una sola.
- Los cierres ya guardados no cambian.
- Queda en Auditoría cada cuenta que cambió, con la anterior y la nueva.

## Diferencias con la página anterior

- Era `cont-parametroscierre.php`, que se eliminó.
- Al guardar borraba y volvía a crear las doce filas, sin Auditoría. Ahora solo escribe la que
  cambió.

## Cómo se verificó

Con pruebas (`tests/Unit/Modules/Contabilidad/ParametrosCierre/`; una revisa que el cierre de
resultados toma la cuenta guardada) y, en el navegador, con una copia de los datos.

## Dónde vive el código

- `modules/Contabilidad/ParametrosCierre/`; `CuentaCierre` tiene la lista de las cuentas.
- Controlador: `app/Http/Controllers/Parametrizacion/Contabilidad/ParametrosCierreController.php`,
  sobre `ParametroUnicoController`.
- Pantalla: `assets/js/Parametrizacion/Contabilidad/ParametrosCierre/`, con el
  [stylebook](../stylebook.md).
