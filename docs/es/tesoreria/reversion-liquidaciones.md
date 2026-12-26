# Reversión de liquidaciones

Tesorería › Reversión Liquidación Ingresos Internos, Reversión Liquidación Otros
Tributos y Reversión Liquidación Recaudo Transferencia. Las tres pantallas son
iguales salvo la liquidación que reversan: dejan sin efecto una liquidación
pendiente de recaudo (estado `R`) y escriben su comprobante de reversión.

Ver también [comprobantes](../contabilidad/comprobantes.md),
[liquidación recaudo transferencia](liquidacion-transferencia.md) y
[migrar una pantalla](../migrar-una-pantalla.md).

## Qué hace

| Liquidación | Ruta base | Tablas | Comprobante | Reversión | Cobro que la bloquea |
|---|---|---|---|---|---|
| Ingresos internos | `tesoreria/liquidaciones/reversion-liquidacion-ingresos-internos` | `tesosinrecaudos`, `_det` | 26 | 2026 | `tesosinreciboscaja` tipo 3 en `S` |
| Otros tributos | `tesoreria/recaudos/reversion-otros-tributos` | `tesorecaudos`, `_det` | 2 | 2002 | `tesoreciboscaja` tipo 3 en `S` |
| Recaudo transferencia | `tesoreria/liquidaciones/reversion-liquidacion-recaudo-transferencia` | `tesorecaudotransferencialiquidar`, `_det` | 28 | 2028 | `tesorecaudotransferencia` que no esté en `N` ni `R` |

Cada una tiene `crear` (permiso `w`), `buscar` y `ver/{liquidación}` (permiso
`r`). El permiso es el de la opción de menú `<ruta base>/crear`.

- **Crear**: en dos pasos, con el resumen de lo que falta. Primero la
  liquidación, que se busca en una ventana por número, concepto o tercero (las
  100 más recientes); después la fecha (hoy, con **Ayer** y **Hoy** a un clic; se
  admite desde la de la liquidación, y dice si el periodo está abierto) y el
  motivo, que queda como concepto del comprobante (hasta 500 caracteres). Abajo,
  el detalle de la liquidación y el **asiento contable que quedará**, armado por el
  servidor con las mismas reglas con que guarda (`ReversionRecorder::preview()`), o
  por qué no se puede reversar. Al guardar abre Ver.
- **Buscar**: la [búsqueda estándar](../migrar-una-pantalla.md): número exacto de la
  liquidación; texto (tercero, concepto de la liquidación o motivo) en todas las
  fechas; valor exacto, vigencia de la liquidación y fechas **de la reversión**.
  Abre con todas, de la más nueva a la más vieja. Todas están reversadas, así que
  no hay filtro de estado. El **Excel** lleva todas las páginas de la última búsqueda.
- **Ver**: la ficha (estado, fecha de la reversión, comprobante y valor), la
  liquidación con su detalle y el enlace a su pantalla, el motivo, y la
  discriminación contable, con flechas a la reversión anterior y siguiente. Avisa si
  el comprobante de la reversión no está activo, no tiene líneas o no cuadra.
  **Anular reversión**, en la barra de botones, deshace una reversión hecha por error:
  la liquidación vuelve a `S` (pendiente de recaudo) y se anula el comprobante de la
  reversión; después abre Buscar. Sale con permiso `d` (anular) y si el periodo está abierto
  para el usuario en la fecha de la reversión.
- **PDF**: los mismos datos. Firman los de "Firmas pdf" (Administración >
  Recursos) vigentes en la fecha de la reversión; cada pantalla tiene su documento,
  registrado por la migración `…000122_add_firmas_reversion_liquidacion`. Si no hay
  firmantes, queda el espacio para firmar a mano.

## Reglas

| Regla | Origen |
|---|---|
| Se reversa una liquidación en `S` (fila 101 donde hay `tipo_mov`) sin un cobro vigente | legacy, ampliada |
| La liquidación queda en `R` con `fecha_reversion` y `concepto_reversion` | legacy |
| Comprobante tipo + 2000 con el número de la liquidación, fechado en la reversión: cada línea del comprobante de la liquidación con débito y crédito cambiados y "reversion " antes del detalle | legacy |
| Si la reversión es de un año posterior, los débitos de las cuentas de resultado (clases 4 a 7) van a la cuenta déficit (`dominios` CUENTA_DEFICIT); sin ella se rechaza | legacy, corregida |
| Las cuentas de balance conservan su cuenta aunque sea de otro año | nueva |
| Sin asiento contable activo no se puede reversar: se anula desde la pantalla de la liquidación | aclarada |
| La fecha no es anterior a la de la liquidación y el periodo está abierto para el usuario (`WriteGuard`) | nueva y legacy |

Al anular una reversión (`ReversionAnnulment`):

- la fecha y el concepto de la reversión se borran de la liquidación, y la fila `301`
  legacy, si la hay, pasa a `N`. Lo que decía queda en la auditoría (`anular`), con las
  líneas del comprobante;
- no se anula si el comprobante está en una conciliación cerrada;
- si la liquidación se reversa otra vez, el comprobante nuevo reemplaza al anulado, que
  tiene el mismo número. Por eso el periodo también debe estar abierto en la fecha de
  la reversión anulada.

## Dónde vive el código

- Dominio: `modules/Tesoreria/ReversionLiquidacion/` (`TipoLiquidacion` dice en qué
  se diferencian las tres; `ReversionRepository`, `ReversionRecorder`,
  `ReversionAnnulment`, `NuevaReversion`, `ReversionSearch`, `ReversionPdf`, `ReversionSpreadsheet`,
  `Liquidacion`, `Reversion`, `InvalidReversion`).
- Controladores: `app/Http/Controllers/Tesoreria/Recaudos/ReversionLiquidacionController.php`
  (base) y sus tres subclases.
- Rutas: `routes/tesoreria.php`.
- Vistas: `Vistas/Tesoreria/Recaudos/ReversionLiquidacion/`.
- Vue: `assets/js/Tesoreria/Recaudos/reversion_liquidacion.js` sobre
  `assets/js/Tesoreria/documento_comun.js`.
- Pruebas: `tests/Unit/Modules/Tesoreria/ReversionLiquidacion/`.

## Endpoints

Todos por POST bajo la ruta base de cada pantalla:

| Ruta | Entrada | Salida |
|---|---|---|
| `liquidaciones` | `buscar` | las que se pueden reversar |
| `liquidacion` | `liquidacion` | la elegida con su detalle y el valor en letras |
| `previsualizar` | `liquidacion`, `fecha` | el asiento, la cuenta déficit si se usa y si el periodo está abierto |
| `guardar` | `liquidacion`, `fecha`, `concepto` | mensaje y `consecutivo` |
| `anular` | `liquidacion` | mensaje |
| `busqueda`, `excel` | `numero`, `texto`, `valor`, `vigencia`, `fecha_inicial`, `fecha_final`, `pagina`, `por_pagina` | las reversadas |
| `datos`, `pdf` | `liquidacion` | la reversión |

## Lo que se corrigió

- **Una liquidación ya cobrada se podía reversar** en ingresos internos y otros
  tributos si seguía en `S`. En `cubarral_alcal` hay 11 de otros tributos así, con
  su recibo de caja activo: ya no se ofrecen ni se aceptan.
- **En transferencia, un recaudo anulado impedía reversar para siempre.** Ahora solo
  bloquea un recaudo vigente (8 liquidaciones se pueden reversar otra vez).
- **Lo recaudado para terceros de un año anterior iba a la cuenta déficit**, y la
  cuenta por pagar quedaba viva. Ahora solo van las cuentas de resultado, que son
  las que se cierran con el año.
- Una liquidación sin asiento se rechaza diciendo qué hacer (antes salía el error
  general de un comprobante sin líneas).
- Un tercero que no existe ya no esconde la liquidación, y uno repetido no la
  duplica. Un código de ingreso que no existe sale como "Ingreso no creado" (antes
  la línea no se mostraba y el detalle no sumaba el valor).
- El concepto del comprobante queda como se escribió, igual que en la liquidación
  (antes se le quitaban tildes y signos); con más de 500 caracteres se rechaza.
- De la revisión anterior siguen: el servidor revisa estado y fecha con la
  liquidación bloqueada, todos los endpoints piden permiso, y la auditoría
  (`reversar`, con la liquidación y las líneas) se escribe en la misma transacción.

## Rarezas conservadas

- Un valor negativo queda en 0 al cambiar de lado, y el comprobante descuadrado se
  rechaza (`test_a_negative_amount_becomes_zero_on_the_other_side`).

## Reversiones anteriores

Las reversiones hechas por las páginas legacy ya borradas dejaban la fila 101 en `R`
y escribían una fila `301` con la fecha y el concepto. Buscar y Ver los toman de
esa fila cuando la 101 no los tiene. En `cubarral_alcal` son 7 de ingresos internos
y 20 de transferencia; la 4290 de ingresos internos no tiene detalle ni líneas
contables.

## Verificación

- Pruebas de dominio contra bases desechables, para los tres tipos.
- Con los datos reales de `cubarral_alcal`, solo lectura: el asiento de las 160
  liquidaciones pendientes. Cuadran 147; las otras 13 no tienen asiento.
- Crear, Buscar y Ver en el navegador con el servidor simulado y esas respuestas
  reales. No se ha guardado una reversión desde la aplicación real.
