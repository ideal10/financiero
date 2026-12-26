# Parámetros: configuración de rubros (Parametrización)

Parametrización > Presupuesto > Parámetros: qué partes lleva el código de cada
clase de rubro y si los proyectos de inversión se manejan hasta la meta.

| Pantalla | Antes | Ruta |
|---|---|---|
| Configuración de rubros | `/parametrizacion/presupuesto/parametros/menu`, un menú con una sola entrada | `/parametrizacion/presupuesto/parametros/rubro` |

La opción del menú abre la configuración directamente; la ruta del menú viejo
redirige a ella. Permisos de la opción: `r` para abrir, `w` o `u` para guardar.
Quien solo puede consultar ve los datos sin interruptores.

## Qué hace

1. **Manejo de los proyectos de inversión**: hasta el indicador o hasta la meta
   (`configbasica.meta`). Hasta la meta, cada meta es un rubro con su saldo.
   Cambiarlo pide una confirmación que lo advierte.
2. **Ingresos, Funcionamiento e Inversión**: un interruptor por cada parte del
   código (`ccpet_parametros_rubro`, una fila por clase), con un ejemplo de cómo
   queda.

Solo cambia cómo se muestran y se buscan los rubros: no modifica lo guardado.

## Reglas

- Ingresos y funcionamiento llevan siempre la cuenta; inversión, el indicador o
  el BPIN. El subprograma va dentro del indicador.
- La meta del código no se muestra si los proyectos se manejan hasta el indicador.
- Sin configuración guardada rige la de por defecto; sin la fila de ingresos, la
  de funcionamiento.
- Cada cambio deja auditoría con lo que cambió ("No → Sí"). Guardar sin cambios no
  escribe nada.

Diferencias con la pantalla anterior:

- **Los ingresos se conservan.** Antes la pantalla no leía su fila, y cada guardado
  la devolvía a cuenta y fuente. Conviene revisar esa parte una vez.
- Se guarda todo o nada; antes se vaciaba la tabla primero.
- No había auditoría.

## Dónde se usa

`Modules\Presupuesto\Modificaciones\CatalogoRubros` arma el código (y
`Librerias/services/Rubros.php` en lo que sigue en legacy).

| Pantalla o reporte | Usa la configuración |
|---|---|
| Auxiliar de gastos y de ingresos (y su buscador de rubros) | Sí |
| Ejecución de gastos por dependencia | Sí |
| Ejecución de ingresos por dependencia | Sí, desde diciembre de 2026 |
| Clasificadores de ingresos | Sí; guardan siempre el código completo |
| Consolidado de CDP y de RP | Sí |
| Saldos de RP | Sí, desde diciembre de 2026 |
| Valor de RP por rubros | Sí, desde diciembre de 2026 |
| Liquidación del presupuesto inicial | Sí |
| Buscadores de rubros de solicitud, CDP, modificaciones, creación de rubros, presupuesto inicial y constitución del cierre | Sí |
| Informe de pago por rubros (Tesorería) y aprobación de nómina | Sí (legacy) |
| Ejecución general de gastos y de ingresos, por CPC, inversión, CUIPO, tablero y auxiliar de comprobantes | No aplica: muestran la cuenta o el programático en un árbol, y la fuente y demás clasificadores en columnas |
| PDF del CDP, del RP y de la orden de pago | No: siguen el "formato de rubro" de la entidad (`configbasica.formato_rubro`, Parametrización > MIPG > Entidad) |

El buscador de rubros y el auxiliar reconocen el código configurado y el completo.

## Dónde vive el código

- `modules/Presupuesto/ParametrosRubro/`: `ParametrosRubro`,
  `ParametrosRubroRepository` e `InvalidParametrosRubro`.
- Controlador: `app/Http/Controllers/Parametrizacion/Presupuesto/ParametrosController.php`.
- Vista: `Vistas/Parametrizacion/Presupuesto/Parametros/parametros-rubro.php`. JS:
  `assets/js/Parametrizacion/Presupuesto/parametros_rubro.js`.
- Pruebas: `tests/Unit/Modules/Presupuesto/ParametrosRubro/`.

| Método | Ruta | Qué hace |
|---|---|---|
| GET | `parametrizacion/presupuesto/parametros/rubro` | La pantalla |
| POST | `…/rubro/datos` | La configuración que rige |
| POST | `…/rubro/guardar` | Guarda: `usa_meta` y `clases[clase][parte]`, 0 o 1 |

Se borraron `parametros-menu.php`, `ParametrosModel.php` (de Presupuesto) y
`parametros.js`.
