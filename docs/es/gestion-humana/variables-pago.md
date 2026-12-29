# Variables de pago (Parametrización)

Parametrización > Nómina > Variables de pago: cada pago de la nómina (sueldo, primas,
vacaciones…), sobre cuáles aportes cotiza y a qué concepto contable va. Tablas
`ccpethumvariables` y `ccpethumvariables_pro` (las que provisiona).

| Pantalla | Ruta | Permiso |
|---|---|---|
| Buscar | `/parametrizacion/nomina/pagos/buscar` | `r` |
| Crear | `/parametrizacion/nomina/pagos/crear` | `w` |
| Ver y editar | `/parametrizacion/nomina/pagos/ver/{código}` | `r`; `u` para guardar, `d` para inactivar |

Los botones **Norma** dicen cuáles pagos cotizan a salud, pensión y ARL, y cuáles son
base de los parafiscales. La pantalla no compara ni avisa: las marcas las decide la
entidad. Ver [Normas de nómina](normas.md).

## Reglas

- El código lo pone el sistema: dos cifras, el siguiente al mayor, hasta 99
  (`humnomina_det.tipopago` solo guarda dos).
- El nombre es obligatorio y no se repite. Los conceptos contables son opcionales y
  deben existir en su lista; uno que ya estaba guardado no se revisa.
- Con **Provisiona** se escogen las variables que provisiona, activas y distintas de
  ella misma. La lista puede quedar vacía. Al quitar la marca se borra.
- No se inactiva la que está en [Parámetros de nómina](parametros-nomina.md).
- Lo guardado se usa en las liquidaciones nuevas; las guardadas no cambian.
- Cada cambio queda en Auditoría, con lo que cambió como "antes → después". Guardar sin
  cambios no escribe nada.

## Lo que se conserva

- Un concepto sin escoger está guardado como vacío, `0` o `-1`, según cuándo se creó.
  Se muestra "Ninguno" y no se reescribe si no cambia.
- Hoy ningún cálculo usa las provisiones: solo se guardan y se muestran.

## Diferencias con la pantalla anterior

- Crear con provisiones no las guardaba bien, y al editar no se podía quitar la última.
- Todo se guarda en una sola transacción: si algo falla, no queda nada a medias.
- Los códigos menores de 10 se guardan con cero.
- Crear también pide Viáticos, que solo salía al editar.
- La auditoría pasó de `hum_auditoria`, sin detalle, a la general.

## Dónde vive el código

- `modules/GestionHumana/VariablePago/` y `modules/GestionHumana/Catalogo/` (códigos,
  conceptos contables y validación, compartidos con Parafiscales).
- Controlador: `app/Http/Controllers/Parametrizacion/Nomina/PagosController.php`.
- Vistas: `Vistas/Parametrizacion/Nomina/Pagos/`. JS:
  `assets/js/Parametrizacion/Nomina/variables_pago.js` y `opciones_nomina.js`, sobre
  `assets/js/Parametrizacion/parametro_comun.js`.
- Pruebas: `tests/Unit/Modules/GestionHumana/{VariablePago,Catalogo}/`.

| Método | Ruta | Qué hace |
|---|---|---|
| POST | `…/pagos/getDatosIniciales` | Conceptos, variables y normas |
| POST | `…/pagos/getBuscar` | Las variables |
| POST | `…/pagos/getDatos` | Una variable y sus vecinas |
| POST | `…/pagos/guardar` | Crea o edita |
| POST | `…/pagos/cambiarEstado` | Inactiva o reactiva |

Reemplazan a `save`, `getEdit`, `getSearch`, `getData` y `changeData`. Las rutas de las
pantallas son las mismas.
