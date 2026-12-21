# Liquidación del presupuesto inicial (Presupuesto)

Presupuesto > Captura de presupuesto inicial > Liquidación del presupuesto
inicial: el presupuesto total de ingresos y gastos de la vigencia,
organizado por dependencia. Si cuadra, se **finaliza** amarrándolo al acto
administrativo que lo liquida; desde ese momento las capturas de la vigencia
no se pueden cambiar. Es el último paso de la
[captura de presupuesto inicial](presupuesto-inicial.md).

| Pantalla | Antes | Ruta nueva |
|---|---|---|
| Liquidación del presupuesto inicial | `/cpp-informeCapturaIngresos` (`cpp-informeCapturaIngresos.php`, informe de ingresos) | `/presupuesto/procesos/presupuesto-inicial/liquidacion/ver` |
| (la misma) | `/ccp-informeCapturaGastos` (`ccp-informeCapturaGastos.php`, informe de gastos) | (la misma) |

Las dos URL viejas redirigen a la misma pantalla, que reemplaza los dos informes.
Pide permiso `r` de la opción `ccp-capturapresupuestoinicial` para verla y
`w` para finalizar o quitar el finalizado (la legacy no pedía ninguno).

## Qué hace

1. Una nota explica la pantalla. Si una base de la red no se pudo leer, un
   aviso dice cuál; si falta la tabla del cierre (no se corrió la migración),
   otro aviso lo dice.
2. **Resumen de la vigencia**, con la vigencia a elegir (las no bloqueadas;
   por defecto la actual): ingresos, gastos (con funcionamiento y deuda e
   inversión), la diferencia y el estado (*Sin finalizar* o *Finalizado* con
   el acto).
3. **Finalizar el presupuesto**:
   - una lista de requisitos, cada uno en verde o rojo: hay ingresos
     capturados; ingresos y gastos son iguales; cada fuente cuadra (con un
     enlace a [Diferencia entre fuentes](diferencia-fuentes.md)); se leyeron
     todas las bases de la red; el acto elegido tiene el valor del
     presupuesto;
   - el **acto administrativo** a elegir: los de presupuesto inicial
     (`tipo = 'I'`) activos, de la vigencia o la anterior (el presupuesto de
     2026 lo aprueba un acto de finales de 2025), del más reciente. Si solo
     uno tiene el valor del presupuesto, viene elegido;
   - **Crear acto administrativo** abre en otra pestaña el
     [acto administrativo](acto-administrativo.md) nuevo con el tipo
     *Presupuesto inicial* y el valor del presupuesto ya puestos
     (`?tipo=I&valor=`); **Actualizar** vuelve a leer los actos al volver;
   - **Finalizar el presupuesto inicial**, activo solo si se cumplen todos
     los requisitos; pide confirmación.

   Si ya está finalizado, muestra el acto, la fecha y el valor, y **Quitar el
   finalizado**, que pide el motivo (de 10 a 300 caracteres).
4. **Por dependencia**: una fila por dependencia (y su base, si hay red) con
   ingresos, funcionamiento y deuda, inversión y gastos, y el total al pie.
   Un clic filtra el detalle por esa dependencia.
5. **Detalle**: por base (si hay red), dependencia y grupo (ingresos;
   funcionamiento y servicio de la deuda; inversión), las cuentas mayores con
   su suma y los rubros. En inversión, el árbol de la
   ejecución por dependencia (`presupuesto/reportes/ejecuciones/gastos`):
   sector, programa, subprograma, producto e indicador con su suma, y debajo
   los rubros. El nombre lleva una sangría por nivel: cada mayor o nivel del
   árbol va un paso más adentro que el de encima, y el rubro, uno más que su
   último nivel. Se filtra con **Buscar**, **Dependencia** y **Mostrar**.

**PDF** y **Excel** (barra) traen el detalle completo con la vigencia, el
estado, la diferencia y el total; si faltó una base de la red, lo dicen. La
sangría también va en los dos: en el PDF con espacios duros al comienzo del
nombre, y en el Excel con la sangría de la celda del nombre.

## Reglas

- Ingresos: `ccpetinicialing` de la base propia. Gastos: en cada base de la
  red, `ccpetinicialgastosfun` y, de inversión, `valorcsf + valorssf` de los
  proyectos de la vigencia en estado `S`. Los totales son los del resumen de
  la [captura de presupuesto inicial](presupuesto-inicial.md).
- La dependencia es `seccion_presupuestal` (en inversión, `idunidadej` del
  proyecto); su nombre, el de `pptoseccion_presupuestal` de la vigencia (o el
  de otra vigencia si no está). Van en orden numérico.
- Cada rubro agrupa por cuenta (o proyecto, indicador y meta), fuente,
  vigencia del gasto y medio de pago; su código y nombre son los de
  `CatalogoRubros`, como en la modificación presupuestal. Los rubros que
  suman cero no salen.
- Las cuentas mayores (`tipo = 'A'` de la última versión del catálogo) salen
  con la suma de sus rubros, solo si tienen valor.
- El árbol de inversión se arma como en la ejecución por dependencia
  (`getCuentasGastosInversion()`), con la última versión de `ccpetsectores`,
  `ccpetprogramas` (y su subprograma) y `ccpetproductos`:
  - los códigos van con puntos: "17", "17.02", "17.02.1100", "17.02.1100.010"
    y "17.02.1100.010.00";
  - los nombres son "Sector: …", "Programa: …", "Subprograma: …",
    "Producto: …" e "Indicador: …";
  - cada nivel suma los rubros que tiene debajo, y los rubros van en el orden
    del indicador.
- El árbol sigue los parámetros del rubro de inversión
  (parametrizacion/presupuesto/parametros/rubro, `ccpet_parametros_rubro`).
  Con el subprograma apagado no va ese nivel, y su tramo no entra en los
  códigos del producto ni del indicador. Así cada código del árbol es el
  comienzo del código de sus rubros.
- Un indicador que no está en el catálogo vigente sale con sus códigos y sin
  nombres, para que el total no cambie. Un rubro sin indicador va sin
  niveles, antes que los demás. El reporte por dependencia dejaba fuera esos
  rubros.
- **Finalizar** exige, en una transacción y volviendo a calcular todo:
  la tabla del cierre; la vigencia no bloqueada y no finalizada; todas las
  bases leídas; ingresos mayores que cero; diferencia cero; ninguna fuente
  descuadrada; y un acto de presupuesto inicial, activo, de la vigencia o la
  anterior, cuyo valor inicial (`valorinicial`) sea el total del presupuesto.
- Al finalizar, el acto pasa a *Finalizado* (`estado = 'F'`) y se guarda una
  fila en `ccpet_presupuesto_inicial_cierre` (vigencia, acto, base que
  finalizó, ingresos, gastos, usuario y fecha) en la base propia **y en cada
  base de la red**, para que sus capturas también queden cerradas. Si una
  base no abre, no se finaliza.
- Con la vigencia finalizada:
  - [inicial de ingresos y de gastos](presupuesto-inicial-captura.md) e
    [inicial de inversión](presupuesto-inicial-inversion.md) muestran el
    aviso y no dejan guardar (también lo rechaza el servidor);
  - el acto que la liquida no se puede editar.
- **Quitar el finalizado** pide `w` y un motivo; el acto vuelve a *Activo* y
  se borran las filas del cierre de todas las bases. También se puede desde
  *Ver* del [acto administrativo](acto-administrativo.md) que lo liquidó, con
  las mismas reglas.
- Las dos acciones se auditan (`cerrar` y `reabrir`, con la vigencia como
  consecutivo): el acto, los ingresos y gastos, el cambio de estado y, al
  quitar el finalizado, el motivo.
- El archivo se llama `liquidacion_presupuesto_inicial_<vigencia>`.

Diferencias deliberadas con los informes legacy:

- Una sola pantalla con ingresos y gastos, por dependencia; la legacy tenía
  un informe de ingresos y otro de gastos de funcionamiento, por sección, sin
  inversión ni las bases de la red.
- Salen todas las dependencias con valor (la legacy solo las secciones
  activas) y sin botón *Generar reporte*: cambiar la vigencia recarga.
- Los rubros llevan el código y nombre completos de `CatalogoRubros`; los
  que suman cero no salen.
- PDF y Excel los arma el servidor (la legacy los armaba con lo que enviaba
  el navegador), con los valores como números.
- Finalizar, el amarre con el acto y el bloqueo de las capturas son nuevos.
  Las tablas iniciales tienen una columna `finalizar` que nada usaba (siempre
  `N`); se dejó así y el cierre va en su propia tabla.

## Dónde está el código

- `modules/Presupuesto/LiquidacionPresupuesto/`:
  - `LiquidacionPresupuestoQuery` y `LiquidacionPresupuesto`: la liquidación
    y los actos;
  - `ArbolInversion`: el árbol de inversión (sector a indicador);
  - `CierrePresupuestoInicial`: leer el cierre y `exigirAbierto()`, que
    usan `CapturaInicialRecorder`, `InversionInicialRecorder` y
    `ActoAdministrativoRecorder::update()`;
  - `CierrePresupuestoInicialRecorder`: finalizar y quitar el finalizado;
  - `LiquidacionPresupuestoPdf` y `LiquidacionPresupuestoSpreadsheet`.
- `Database/Migraciones/2026_12_20_000081_create_ccpet_presupuesto_inicial_cierre.php`:
  la tabla del cierre (hay que correrla en cada base).
- `app/Http/Controllers/Presupuesto/Procesos/PresupuestoInicial/LiquidacionPresupuestoController.php`
  (la red, del trait `ConRedPresupuestal`).
- `Vistas/Presupuesto/Procesos/PresupuestoInicial/Liquidacion/ver.php` y
  `assets/js/Presupuesto/Procesos/PresupuestoInicial/presupuesto_inicial_liquidacion.js`.
- Estilos: "Pantallas en paneles", el resumen de "Modificación a la
  programación presupuestal", `finalizar-acto` y "Liquidación del
  presupuesto inicial" en `css/style.css`.
- Pruebas: `ArbolInversionTest`, `LiquidacionPresupuestoQueryTest` y
  `CierrePresupuestoInicialRecorderTest` (con la base de
  `LiquidacionDatabase`) en `tests/Unit/Modules/Presupuesto/LiquidacionPresupuesto/`,
  y la del bloqueo en `CapturaInicialRecorderTest`,
  `InversionInicialRecorderTest` (en `PresupuestoInicial/`) y
  `ActoAdministrativoRecorderTest`.

Se borraron `cpp-informeCapturaIngresos.php`, `ccp-informeCapturaGastos.php`,
`ccp-informeCapturaIngresosPdf.php`, `cpp-informeCapturaIngresosExcel.php`,
`ccp-informeCapturaGastosPdf.php`, `ccp-informeCapturaGastosExcel.php` y
`presupuesto_ccpet/informeCaptura/` (modelos, controladores y JS).

## Endpoints

| Método | Ruta | Qué hace |
|---|---|---|
| GET | `presupuesto/procesos/presupuesto-inicial/liquidacion/ver` | la pantalla |
| POST | `presupuesto/procesos/presupuesto-inicial/liquidacion/datos` | `vigencia` → vigencias, la liquidación, los actos y el cierre |
| POST | `presupuesto/procesos/presupuesto-inicial/liquidacion/finalizar` | `vigencia`, `acto` → finaliza |
| POST | `presupuesto/procesos/presupuesto-inicial/liquidacion/reabrir` | `vigencia`, `motivo` → quita el finalizado |
| GET | `presupuesto/procesos/presupuesto-inicial/liquidacion/pdf?vigencia=` | el PDF |
| GET | `presupuesto/procesos/presupuesto-inicial/liquidacion/excel?vigencia=` | el Excel |

## Enlaces viejos

`cpp-informeCapturaIngresos` y `ccp-informeCapturaGastos` (con o sin `.php`)
redirigen a la nueva pantalla. Los exportadores viejos recibían los
datos por POST desde la pantalla y ya no existen.

## Cómo se verificó

En la base local (una base en la red): para 2022 a 2026 los totales de la
liquidación son los del resumen de la captura de presupuesto inicial, que a
su vez se verificó contra la legacy (ver
[diferencia-fuentes.md](diferencia-fuentes.md)). En 2026, cada dependencia
da lo mismo que la suma directa de las tablas: 16 ADMINISTRACION CENTRAL con
7.108.461.021 de ingresos, 3.121.832.270 de funcionamiento y 3.952.628.751 de
inversión; 21 FONDO LOCAL DE SALUD con 8.199.017.615 de ingresos y
8.233.017.615 de inversión. Para 2026 el acto 132 (N° 115 del 10/12/2024) no
sirve por ser de 2024; para 2025 sí aparece, con el valor del presupuesto.
La pantalla, la finalización con datos reales y el bloqueo en las capturas
se revisan en el navegador.
