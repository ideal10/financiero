# Cuentas bancarias

Parametrización › Tesorería › Cuentas Bancarias. Son las cuentas de la entidad en los
bancos (`tesobancosctas`), las que ofrecen los egresos, recaudos, notas, traslados y
consignaciones. A cada una la identifica su cuenta contable.

Reemplaza `teso-cuentas-bancarias-{buscar,crear,editar}.php` con
`tesoreria/recursos/`, y las más viejas `teso-buscacuentasbancos.php`,
`teso-cuentasbancos.php`, `teso-editacuentasbancos.php` y
`teso-buscacuentasbancosexcel.php`. Todas se eliminaron.

## Qué hace

| Pantalla | URL | Permiso |
|---|---|---|
| Buscar | `parametrizacion/tesoreria/cuentas-bancarias/buscar` | `r` |
| Crear | `parametrizacion/tesoreria/cuentas-bancarias/crear` | `w` |
| Ver | `parametrizacion/tesoreria/cuentas-bancarias/ver/{cuenta contable}` | `r`; `u` para activar o desactivar; `d` para eliminar |
| Editar | `parametrizacion/tesoreria/cuentas-bancarias/editar/{cuenta contable}` | `u` (sin él, abre Ver) |

- **Buscar**: una fila por cuenta, con su saldo contable, sus fuentes y lo que está mal. Se
  filtra por texto (número, cuenta contable, nombre o banco), banco, tipo, situación y
  anomalía; el Excel saca lo que se ve.
- **Crear y Editar**: el banco, el número, el tipo y la cuenta contable. Solo se ofrecen las
  cuentas contables que no tiene otra cuenta bancaria.
- **Ver**: lo que forma el saldo por año, las chequeras y las fuentes de la
  [Relación fuente - banco](relacion-fuente-banco.md).

## Reglas

| Regla | Dónde |
|---|---|
| El número se guarda solo con cifras (hasta 30), con sus ceros, y no se repite | `CuentaBancariaForm`, `CuentaBancariaRecorder` |
| La cuenta contable es auxiliar, activa y empieza por 1110, 1132 o 1223 | `CuentaBancariaRepository::freeAccounts()` |
| El banco es un tercero activo | `CuentaBancariaRecorder` |
| Con movimientos o con fuentes, no cambia la cuenta contable | `CuentaBancariaRecorder::update()` |
| No cambia el número que ya está en un documento, porque los documentos guardan el número | `CuentaBancariaRepository::numberIsUsed()` |
| Con chequeras, no cambian el banco, el número ni el tipo | `CuentaBancariaRecorder::update()` |
| Solo se elimina la que nunca se ha usado; las demás se desactivan | `CuentaBancariaRecorder::delete()` |
| Una inactiva no se ofrece en los documentos nuevos; los guardados no cambian | los catálogos de cada documento |
| Al editar solo se revisa lo que cambia: una vieja se puede corregir por partes | `CuentaBancariaRecorder::update()` |
| El saldo es el del Balance de prueba, el que revisan los pagos | `SaldoContable` |

**Lo que avisa** (`CuentaBancariaParametrizacion`). Errores: la cuenta contable no existe, está
inactiva o no es auxiliar; el banco no existe; sin número o con el número repetido. Por
revisar: el tipo no es el del grupo contable (111005 corriente, 111006 ahorros), el banco está
inactivo o el nombre de la cuenta contable trae otro número.

**Auditoría** (función "Cuentas bancarias"): al crear y eliminar, todos los datos; al editar,
activar o desactivar, solo lo que cambió, antes → después.

## Dónde vive el código

- Dominio: `modules/Tesoreria/CuentaBancaria/`.
- Controlador: `app/Http/Controllers/Parametrizacion/Tesoreria/CuentasBancariasController.php`,
  con `CatalogoTesoreriaController`, que comparte con [Medios de pago](medios-de-pago.md).
- Rutas: `routes/parametrizacion.php`.
- Vistas: `Vistas/Parametrizacion/Tesoreria/CuentasBancarias/`.
- Vue: `assets/js/Parametrizacion/Tesoreria/cuentas_bancarias.js` y `catalogo_comun.js`.
- Menú: la opción conserva su llave (`opciones.legacy.494`) y con ella los permisos; la
  migración `…000141_delete_old_medios_pago_y_cuentas_options` elimina la copia inactiva de
  Recursos y las filas sin llave de las páginas viejas.
- Pruebas: `tests/Unit/Modules/Tesoreria/CuentaBancaria/`.

## Endpoints

Todos bajo `parametrizacion/tesoreria/cuentas-bancarias/`, por POST:

| Ruta | Entrada | Salida |
|---|---|---|
| `busqueda` | — | todas las cuentas con su saldo y sus anomalías |
| `datos` | `codigo` | la cuenta, sus movimientos por año, fuentes, vecinas y anomalías |
| `cuentas-contables` | `buscar` | las cuentas contables libres |
| `bancos` | `keyword`, `person` | terceros |
| `guardar` | `banco`, `numero`, `tipo`, `cuenta` | `codigo` |
| `actualizar` | `codigo` y lo mismo | `codigo` |
| `estado` | `codigo`, `estado` (S o N) | mensaje |
| `eliminar` | `codigo` | mensaje |
| `excel` | `texto`, `situacion`, `anomalia`, `bank`, `type` | `cuentas_bancarias.xlsx` |

## Equivalencia y diferencias

La tabla no cambia y se leen las 157 cuentas de la base `financiero`: 9 tienen una cuenta
contable que ya no existe. Cambió a propósito:

- Se guarda una cuenta a la vez. Antes se guardaban todas las de un banco, y la que faltaba en
  la lista se borraba aunque tuviera movimientos.
- Cada acción pide su permiso, los datos no se pegan al SQL y todo va en una transacción con
  su auditoría. Antes no había ninguna de las tres.
- `cuentant`, la cuenta del plan anterior, queda vacía en las nuevas.

Se probó en el navegador con lecturas reales y el guardado simulado. Falta guardar en la
aplicación.
