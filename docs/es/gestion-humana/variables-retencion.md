# Variables de retención (Parametrización)

Parametrización > Nómina > Variables Retencion: los descuentos que se le hacen al
empleado para pagarle a un tercero (libranzas, embargos, cuotas sindicales), con el
tercero y sus cuentas contables. **No es la retención en la fuente**, que se escoge en
[Parámetros de nómina](parametros-nomina.md). Tablas `humvariablesretenciones` y
`humvariablesretenciones_det`.

| Pantalla | Ruta | Permiso |
|---|---|---|
| Buscar | `/parametrizacion/nomina/retenciones/buscar` | `r` |
| Crear | `/parametrizacion/nomina/retenciones/crear` | `w` |
| Ver y editar | `/parametrizacion/nomina/retenciones/ver/{código}` | `r`; `u` para guardar, `d` para inactivar |

El botón **Norma** dice cuándo se puede descontar y hasta cuánto: Decreto 3135 de 1968,
Decreto 1848 de 1969 y Ley 1527 de 2012. La pantalla no revisa esos límites.

## Reglas

- El código lo pone el sistema: dos cifras, el siguiente al mayor, hasta 99. Se salta los
  de los [medios de pago](../tesoreria/medios-de-pago.md) de nómina, porque la
  declaración de retenciones no los distingue.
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

- `modules/GestionHumana/VariableRetencion/` y `modules/GestionHumana/Catalogo/`.
- Controlador: `app/Http/Controllers/Parametrizacion/Nomina/RetencionesController.php`.
- Vistas: `Vistas/Parametrizacion/Nomina/Retenciones/`. JS:
  `assets/js/Parametrizacion/Nomina/retenciones.js`, sobre `parametro_comun.js`. La
  ventana de cuentas, `assets/js/Parametrizacion/cuentas_contables.js`, es la misma de
  Medios de Pago y Cuentas Bancarias.
- Normas: migración `2026_12_30_000152_insert_hum_normas_descuentos`.
- Pruebas: `tests/Unit/Modules/GestionHumana/VariableRetencion/`.

| Método | Ruta | Qué hace |
|---|---|---|
| POST | `…/retenciones/getDatosIniciales` | Las normas |
| POST | `…/retenciones/getBuscar` | Las variables |
| POST | `…/retenciones/getDatos` | Una y sus vecinas |
| POST | `…/retenciones/guardar` | Crea o edita |
| POST | `…/retenciones/cambiarEstado` | Inactiva o reactiva |
| POST | `…/retenciones/terceros` | Los terceros |
| POST | `…/retenciones/cuentas-contables` | Las cuentas auxiliares |

Reemplaza `hum-buscavariablesretenciones.php`, `hum-variablesretenciones.php` y
`hum-editavariablesretenciones.php`, eliminadas. Se comprobó en el navegador con una copia
de los datos: las nueve variables abren con su tercero y su cuenta.
