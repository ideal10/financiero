# Captura de presupuesto inicial (Presupuesto)

Presupuesto > Modificaciones al presupuesto > Captura de presupuesto inicial:
la entrada para armar el presupuesto inicial de la vigencia. Muestra cuánto
se ha capturado y si cuadra, y lleva a cada pantalla del proceso, en orden.

| Pantalla | Antes | Ruta nueva |
|---|---|---|
| Captura de presupuesto inicial | `/ccp-capturapresupuestoinicial` (`ccp-capturapresupuestoinicial.php`) | `/presupuesto/procesos/presupuesto-inicial/menu` |

La URL vieja redirige a la nueva y sigue siendo la opción del menú, que lleva
los permisos de las pantallas de captura (inicial de ingresos, gastos e
inversión, diferencia entre fuentes y liquidación), como
`plan-creaSolicitudCdp` en la solicitud de CDP. La pantalla pide permiso `r`
de esa opción (la legacy no pedía ninguno).

## Qué hace

- Una nota con el orden del proceso.
- **Resumen de la vigencia**, con la vigencia a elegir (las no bloqueadas; por
  defecto la actual):
  - ingresos;
  - gastos, con lo de funcionamiento y deuda y lo de inversión;
  - la diferencia entre ingresos y gastos (en rojo si no es cero);
  - cuántas fuentes están descuadradas, con la lista de esas fuentes (sus
    ingresos, gastos y diferencia).
- Los pasos, en tres grupos, cada uno con lo que hace y su botón:
  - *Antes de capturar*: los catálogos de cuentas de
    [ingresos y gastos](seleccion-cuentas.md);
  - *Capturar*: [inicial de ingresos](presupuesto-inicial-captura.md), [inicial de gastos de
    funcionamiento y servicio de la deuda](presupuesto-inicial-captura.md), [inicial de inversión](presupuesto-inicial-inversion.md). Los de captura muestran lo capturado en la vigencia y se
    marcan en verde cuando tienen valor;
  - *Revisar*: [diferencia entre fuentes de financiamiento](diferencia-fuentes.md)
    y [liquidación del presupuesto inicial](liquidacion-presupuesto-inicial.md),
    donde se finaliza con el acto administrativo; el paso dice si la
    vigencia está finalizada y con qué acto.

Los catálogos son nuevos en esta pantalla; los demás pasos son los enlaces
de la legacy, salvo "Asignar presupuesto de inversión", que se quitó: la
inversión se captura en Inicial de inversión. Esa pantalla
(`ccp-presupuestoproyectos.php`, su buscador
`ccp-presupuestoproyectosbuscar.php` y su backend
`vue/presupuesto_ccp/ccp-presupuestoproyectos.{php,js}`) se borró: solo se
llegaba a ella desde aquí y desde su buscador. Las pantallas que volvían aquí (con `….php`) apuntan ahora a
la URL sin `.php`.

## Reglas

El resumen se calcula como lo hacía Diferencia entre fuentes
(`fuenteModel::dataFuentes()` de `presupuesto_ccpet/diferenciaFuentes`, ya
borrado), cada regla con su test. La pantalla
[Diferencia entre fuentes](diferencia-fuentes.md) usa este mismo resumen:

- Ingresos: `ccpetinicialing` de la base propia.
- Gastos: en cada base de la red, `ccpetinicialgastosfun` y, de inversión,
  `valorcsf + valorssf` de los proyectos de la vigencia en estado `S`.
- La fuente es lo que va antes del primer `_`; su nombre, el de
  `ccpet_fuentes_cuipo`. Cada suma por fuente se redondea a dos decimales
  antes de acumularla.
- Cada fuente trae también sus gastos separados en funcionamiento y deuda e
  inversión (la legacy solo daba el total).

Diferencias deliberadas: si la red no tiene miembros se usa la base propia
(Diferencia entre fuentes no sumaba gastos), y una base que no abre no
detiene el resumen: se avisa arriba cuál faltó.

## Dónde está el código

- `modules/Presupuesto/PresupuestoInicial/ResumenPresupuestoInicialQuery.php`.
- `app/Http/Controllers/Presupuesto/Procesos/PresupuestoInicial/PresupuestoInicialController.php`.
- `Vistas/Presupuesto/Procesos/PresupuestoInicial/menu.php` y
  `assets/js/Presupuesto/Procesos/PresupuestoInicial/presupuesto_inicial_menu.js`
  (los pasos y sus enlaces están en `GRUPOS`).
- Estilos: "Pantallas en paneles", el resumen de "Modificación a la
  programación presupuestal" y "Captura de presupuesto inicial" en
  `css/style.css`.
- Pruebas: `tests/Unit/Modules/Presupuesto/PresupuestoInicial/`.

## Endpoints

| Método | Ruta | Qué hace |
|---|---|---|
| GET | `presupuesto/procesos/presupuesto-inicial/menu` | la pantalla (`ccp-capturapresupuestoinicial` redirige aquí) |
| POST | `presupuesto/procesos/presupuesto-inicial/resumen` | `vigencia` → vigencias, la elegida, el resumen y el cierre (`cierre`, o null) |

## Cómo se verificó contra la pantalla legacy

En la base local, para 2026, el cuadre por fuente dio las mismas 36 fuentes
con los mismos nombres, ingresos, gastos y diferencias que
`fuenteModel::dataFuentes()` (todas cuadran: 15.307.478.636 de ingresos;
3.121.832.270 de funcionamiento y 12.185.646.366 de inversión), y las mismas
vigencias. La pantalla se revisa en el navegador.
