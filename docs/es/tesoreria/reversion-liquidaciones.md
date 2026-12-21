# Reversión de liquidaciones

Tesorería › Reversión Liquidación Ingresos Internos, Reversión Liquidación Otros
Tributos y Reversión Liquidación Recaudo Transferencia. Las tres pantallas son
iguales salvo la liquidación que reversan: dejan la liquidación pendiente en
estado `R` y escriben su comprobante de reversión. Antes solo tenían Crear, con
un controlador y un modelo legacy cada una; ahora tienen Crear, Buscar y Ver.

Ver también [comprobantes](../contabilidad/comprobantes.md),
[liquidación recaudo transferencia](liquidacion-transferencia.md) y
[migrar una pantalla](../migrar-una-pantalla.md).

## Qué hace

| Liquidación | Ruta base | Tablas | Comprobante | Reversión |
|---|---|---|---|---|
| Ingresos internos | `tesoreria/liquidaciones/reversion-liquidacion-ingresos-internos` | `tesosinrecaudos`, `_det` | 26 | 2026 |
| Otros tributos | `tesoreria/recaudos/reversion-otros-tributos` | `tesorecaudos`, `_det` | 2 | 2002 |
| Recaudo transferencia | `tesoreria/liquidaciones/reversion-liquidacion-recaudo-transferencia` | `tesorecaudotransferencialiquidar`, `_det` | 28 | 2028 |

Cada una tiene `crear` (permiso `w`), `buscar` y `ver/{liquidación}` (permiso
`r`). El permiso es el de la opción de menú `<ruta base>/crear`, que el menú
sigue abriendo.

- **Crear**: fecha de reversión, liquidación (doble clic abre las pendientes,
  con búsqueda y paginación), concepto de reversión. Muestra fecha, tercero,
  valor, concepto y detalle de la liquidación. Al guardar abre Ver.
- **Buscar**: las liquidaciones reversadas, de la más nueva a la más vieja, de
  25 en 25. Filtra por texto (número, inicio del documento del tercero o parte
  del concepto de la liquidación o de la reversión) y por fecha de reversión.
  Doble clic abre Ver.
- **Ver**: la reversión (fecha, concepto), la liquidación con su detalle y la
  discriminación contable del comprobante de reversión, con flechas a la
  reversión anterior y siguiente.

## Reglas

| Regla | Origen |
|---|---|
| Se ofrecen las liquidaciones en `S` (fila 101 donde hay `tipo_mov`) unidas a `terceros` | `getAllLiquidacionesPendientes()` |
| En transferencia no se ofrece la liquidación con cualquier fila en `tesorecaudotransferencia` (sin importar su estado) | legacy |
| La liquidación queda en `R` con `fecha_reversion` y `concepto_reversion` (el concepto tal como se escribió) | `insertReversion*()` |
| Comprobante tipo + 2000 con el número de la liquidación, fechado en la reversión: cada línea del comprobante de la liquidación con débito y crédito cambiados y "reversion " antes del detalle | legacy |
| Un lado pasa solo si es mayor que 0 (un valor negativo queda en 0 y el comprobante no cuadra) | legacy |
| Si la reversión es de un año posterior al de la liquidación, los nuevos débitos van a la cuenta déficit (`dominios` CUENTA_DEFICIT); sin ella se rechaza | legacy (otros tributos y transferencia) |
| El concepto del comprobante se limpia con `replaceChar(strClean())` | legacy |
| La fecha no puede ser anterior a la fecha de bloqueo del usuario (aviso en pantalla; el servidor revisa el periodo con `ComprobanteStore`) | legacy |

## Dónde vive el código

- Dominio: `modules/Tesoreria/ReversionLiquidacion/` (`TipoLiquidacion`,
  `ReversionRepository`, `ReversionRecorder`, `NuevaReversion`,
  `ReversionSearch`, `Liquidacion`, `Reversion`, `InvalidReversion`).
- Controladores: `app/Http/Controllers/Tesoreria/Recaudos/ReversionLiquidacionController.php`
  (base) y sus tres subclases `ReversionLiquidacionIngresosInternosController`,
  `ReversionOtrosTributosController`, `ReversionLiquidacionRecaudoTransferenciaController`.
- Rutas: `routes/tesoreria.php`.
- Vistas: `Vistas/Tesoreria/Recaudos/ReversionLiquidacion/`.
- Vue: `assets/js/Tesoreria/Recaudos/reversion_liquidacion.js` (una para las tres).
- Pruebas: `tests/Unit/Modules/Tesoreria/ReversionLiquidacion/`.

## Endpoints

Todos por POST bajo la ruta base de cada pantalla:

| Ruta | Entrada | Salida |
|---|---|---|
| `datos-iniciales` | — | `fecha_bloqueo` |
| `liquidaciones` | `texto`, `pagina`, `por_pagina` | liquidaciones pendientes, total, páginas |
| `lineas` | `liquidacion` | detalle de la liquidación |
| `guardar` | `liquidacion`, `fecha`, `concepto` | mensaje y `consecutivo` |
| `busqueda` | `texto`, `fecha_inicial`, `fecha_final`, `pagina`, `por_pagina` | reversiones, total, páginas |
| `datos` | `liquidacion` | la reversión y sus vecinas |

## Enlaces viejos

Se eliminaron `Modelos/Tesoreria/Recaudos/Reversion{LiquidacionIngresosInternos,OtrosTributos,LiquidacionRecaudoTransferencia}Model.php`,
sus vistas `*-crear.php` y sus scripts `reversion_*.js`. Las URL automáticas
`/Tesoreria/Recaudos/Reversion…/getLiquidaciones`, `getDetalleLiquidacion`,
`save` y `getDatosInicialesCrear` ya no existen. Las entradas del menú no
cambian.

## Reversiones anteriores

Las reversiones hechas antes de estas pantallas (por páginas legacy ya
borradas) dejaban la fila 101 en `R` y escribían una fila `301` con la fecha y
el concepto de la reversión. Buscar y Ver las muestran tomando fecha y concepto
de esa fila cuando la 101 no los tiene. En `cubarral_alcal` son 7 de ingresos
internos y 20 de transferencia; ninguna base local tenía todavía reversiones de
la pantalla Vue.

## Rarezas conservadas

Cada una con su prueba:

- La liquidación de un tercero que no existe no se ofrece
  (`test_a_liquidation_whose_third_party_does_not_exist_is_not_offered`).
- En transferencia, un recaudo anulado también la saca de la lista
  (`test_a_transfer_liquidation_with_any_collection_is_not_offered`).
- Una línea cuyo código no está en `tesoingresos` no se muestra
  (`test_a_line_whose_income_code_does_not_exist_is_not_shown`).
- Un valor negativo queda en 0 al cambiar de lado
  (`test_a_negative_amount_becomes_zero_on_the_other_side`).

## Diferencias con la pantalla legacy

- **Buscar y Ver son nuevas.**
- El servidor revisa que la liquidación siga pendiente: antes se podía reversar
  cualquier número enviado, incluso una ya pagada o reversada.
- La fecha de la liquidación se lee de la base (antes venía del formulario).
- No se puede reversar con fecha anterior a la de la liquidación.
- Ingresos internos también exige la cuenta déficit para reversar otra vigencia
  (antes escribía las líneas con la cuenta vacía).
- La auditoría (`reversar`, con el detalle de la liquidación y las líneas del
  comprobante) se escribe en la misma transacción; antes iba por otra conexión
  y sin detalle. El nombre de la función es el título de la pantalla.
- Los endpoints piden permiso (antes solo Crear lo revisaba).
- La búsqueda de liquidaciones pendientes funciona: antes comparaba el número
  con `'%texto%'` y no encontraba nada; además el total de páginas se contaba
  con `LIMIT` y fallaba desde la página 2.
- Al guardar se abre Ver (antes recargaba Crear). "Duplicar pantalla" abre la
  ruta correcta (antes ingresos internos y transferencia apuntaban a
  `tesoreria/recaudos/…`, que no existía).
- Aviso de cambios sin guardar en Crear.

## Verificación

Pruebas de dominio contra bases desechables con las columnas de producción
(43 pruebas). Las pantallas no se probaron en el navegador.
