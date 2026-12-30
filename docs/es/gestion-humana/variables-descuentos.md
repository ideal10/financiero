# Variables de descuentos (Parametrización)

Parametrización > Nómina > Variables de descuentos: los descuentos que se le hacen al
empleado para pagarle a un tercero (libranzas, embargos, cuotas sindicales), con el
tercero y sus cuentas contables. Tablas `humvariablesretenciones` y
`humvariablesretenciones_det`. La opción se llamaba "Variables Retencion".

| Pantalla | Ruta | Permiso |
|---|---|---|
| Buscar | `/parametrizacion/nomina/descuentos/buscar` | `r` |
| Crear | `/parametrizacion/nomina/descuentos/crear` | `w` |
| Ver y editar | `/parametrizacion/nomina/descuentos/ver/{código}` | `r`; `u` para guardar, `d` para inactivar |

El botón **Norma** dice cuándo se puede descontar y hasta cuánto: Decreto 3135 de 1968,
Decreto 1848 de 1969 y Ley 1527 de 2012.

## Reglas

- El código lo pone el sistema: dos cifras, el siguiente al mayor, hasta 99. Se salta los
  de los [medios de pago](../tesoreria/medios-de-pago.md) de nómina, porque la
  declaración de retenciones no los distingue.
- La **clase** (libranza, embargo u otro) es obligatoria: de ella depende el límite que se
  revisa en los [descuentos de los empleados](descuentos.md). La migración
  `2026_12_30_000158_add_clase_humvariablesretenciones` solo clasificó las que decían
  "embargo" o "libranza" en el nombre; las demás salen "Sin definir" hasta que la entidad
  las edite.
- El nombre no se repite. El tercero debe existir y estar activo.
- El tercero no se cambia después de descontar la variable en una nómina: el egreso
  busca por él lo que ya se pagó. Para pagarle a otro se crea otra variable.
- Debe haber al menos una cuenta crédito: con ella se contabiliza el descuento. Las
  cuentas son auxiliares activas, con su fecha, y no se repiten con la misma fecha y tipo.
- El tercero y las cuentas que ya estaban no se revisan: uno antiguo no impide corregir
  otro dato.
- No se inactiva mientras haya descuentos de empleados con cuotas sin pagar. Inactiva,
  deja de ofrecerse en los descuentos nuevos.
- Cada cambio queda en Auditoría, con las cuentas agregadas y eliminadas.

## Lo que se conserva

- **La fecha no decide qué cuenta se usa.** La aprobación y el egreso de nómina toman la
  cuenta crédito de fecha **más antigua**, no la vigente ese día. Con dos o más, la
  pantalla lo avisa; para que use otra hay que quitar las anteriores.
- Contabilidad tiene otra pantalla que escribe las mismas tablas
  (`cont-programacionHumanaTercerosBuscar`, desde Programación contable). No aplica
  estas reglas ni deja detalle en Auditoría.

## Diferencias con la pantalla anterior

- Al crear, la fecha escrita no se guardaba: tomaba otro campo.
- Editar borraba y escribía otra vez todas las cuentas, y reactivaba la variable. Ahora
  solo se escribe lo que cambió, en una transacción.
- El botón Anular no hacía nada, y la búsqueda no mostraba las inactivas.
- No dejaba auditoría, y aceptaba guardar sin cuentas.

## Dónde vive el código

- `modules/GestionHumana/VariableDescuento/` y `modules/GestionHumana/Catalogo/`.
- Controlador: `app/Http/Controllers/Parametrizacion/Nomina/DescuentosController.php`.
- Vistas: `Vistas/Parametrizacion/Nomina/Descuentos/`. JS:
  `assets/js/Parametrizacion/Nomina/descuentos.js`, sobre `parametro_comun.js`. La
  ventana de cuentas, `assets/js/Parametrizacion/cuentas_contables.js`, es la misma de
  Medios de Pago y Cuentas Bancarias.
- Normas: migración `2026_12_30_000152_insert_hum_normas_descuentos`.
- Pruebas: `tests/Unit/Modules/GestionHumana/VariableDescuento/`.

| Método | Ruta | Qué hace |
|---|---|---|
| POST | `…/descuentos/getDatosIniciales` | Las normas |
| POST | `…/descuentos/getBuscar` | Las variables |
| POST | `…/descuentos/getDatos` | Una y sus vecinas |
| POST | `…/descuentos/guardar` | Crea o edita |
| POST | `…/descuentos/cambiarEstado` | Inactiva o reactiva |
| POST | `…/descuentos/terceros` | Los terceros |
| POST | `…/descuentos/cuentas-contables` | Las cuentas auxiliares |

Reemplaza `hum-buscavariablesretenciones.php`, `hum-variablesretenciones.php` y
`hum-editavariablesretenciones.php`, eliminadas. Se comprobó en el navegador con una copia
de los datos: las nueve variables abren con su tercero y su cuenta.
