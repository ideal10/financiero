# Inicial de inversión (Presupuesto)

Presupuesto > Captura de presupuesto inicial > Inicial de inversión: el valor
inicial de cada rubro de inversión, por situación de fondos, con sus atributos
CUIPO. Un rubro es un proyecto del banco de proyectos, un indicador de
producto (o una meta, si la entidad las maneja) y una fuente que Planeación le
asignó en la vigencia. Es uno de los pasos de captura de la
[captura de presupuesto inicial](presupuesto-inicial.md).

| Pantalla | Antes | Ruta nueva |
|---|---|---|
| Inicial de inversión | `/presupuesto/procesos/captura-presupuesto-inicial-inversion/buscar` | la misma |

Los permisos son los de la opción `ccp-capturapresupuestoinicial`: `r` para
abrir la pantalla, ver y exportar; `w` para guardar. La legacy pedía `w`
para abrir la pantalla.

## Qué hace

1. Una nota explica de dónde salen los rubros.
2. Arriba, el **plan de desarrollo** (ya puesto si solo hay uno activo), la
   **vigencia** (la actual si está abierta) y, si se quiere, la **sección
   presupuestal** y la **dependencia** de los proyectos. Cualquier cambio
   vuelve a cargar los rubros; ya no hay botón *Generar*. Debajo, el valor de
   planeación, el presupuesto inicial y cuántos rubros tienen presupuesto.
3. **Rubros de inversión**: una tabla agrupada por sector y programa con el
   código del rubro y el proyecto, el indicador (y la meta), la fuente, el
   valor de planeación y el de presupuesto (*Sin capturar* si no tiene). Los
   capturados llevan una marca verde a la izquierda. Se filtra con **Buscar**
   (rubro, BPIN, proyecto, indicador o fuente), **Sector** y **Mostrar**
   (todos / con presupuesto / sin presupuesto).
4. Al hacer clic en un rubro se abre **Valor inicial y atributos**: los datos
   del rubro (línea estratégica, proyecto, subprograma, producto, indicador,
   meta, fuente, dependencia, valor de planeación), la **situación de
   fondos** (con / sin), el **valor**, la **vigencia del gasto**, la
   **política pública**, el **detalle sectorial** y el **sectorial del
   gasto**. Cambiar la situación o la vigencia del gasto carga lo guardado en
   ella; si el rubro tiene valor en otra vigencia del gasto, se avisa. Sin nada guardado
   se propone el valor de planeación y los atributos por defecto, con un
   aviso. Se avisa al cerrar con cambios sin guardar. Sin permiso `w`, los
   campos se ven pero no se editan.

**PDF** y **Excel** (barra) traen el presupuesto guardado en la vigencia, de la
sección elegida o de todas, por unidad ejecutora y dependencia, con el árbol
sector > programa > subprograma > producto > indicador y un rubro por
proyecto, fuente, vigencia del gasto y situación de fondos. No parten de la
planeación: incluyen el presupuesto que no la tiene, el de una dependencia sin
configurar en la vigencia y el guardado con meta aunque la entidad no las
maneje. El plan de desarrollo solo va en el encabezado.

## Reglas

Se conservan de la pantalla legacy (cada una con su prueba):

- Las líneas del plan indicativo del plan de desarrollo, en orden de línea
  estratégica, sector y programa. De cada una, sus indicadores (los de
  `plan_indicativo_det_indicadores` y los de sus metas, sin vacíos) o, con
  metas (`configbasica.meta` = 1), sus metas.
- Los proyectos son los activos con una inscripción activa **del programa**
  de la línea (no del plan), en el orden de su inscripción, filtrados por
  sección y dependencia.
- Las fuentes son las de `plan_banco_proyectos_det` del proyecto, la vigencia
  y el indicador (y la meta). Sin metas, la planeación se suma por fuente.
  El valor de planeación es el **inicial** del banco, sin adiciones ni traslados.
- El valor de presupuesto suma con y sin situación de fondos de los proyectos
  de presupuesto activos con ese BPIN en la vigencia, de cualquier
  dependencia, y solo sus filas activas (`estado` S). Sin metas, solo
  cuentan las filas con meta vacía o `0`. Lo
  guardado que no corresponde a un rubro del plan no aparece: en la base
  local, la pantalla suma 11.417.856.139 y la captura de presupuesto inicial
  12.185.646.366, que incluye todo lo guardado.
- El código del rubro en la pantalla es
  `sector.programa.subprograma.producto.indicador-bpin[-meta]-fuente`; en el
  PDF y el Excel, el de la parametrización de rubros de inversión (como
  "Visualización de rubro").
- Las listas del detalle sectorial dependen del sector: salud (19) y
  educación (22) tienen sus códigos más "No aplica"; los demás, solo "No
  aplica". El sectorial del gasto completo es solo de salud.
- Guardar:
  - usa el proyecto de presupuesto activo de la dependencia del proyecto, el
    BPIN y la vigencia, o lo crea con el objeto del proyecto, sin aprobar;
  - reemplaza las filas del proyecto, la fuente, la situación de fondos y la
    vigencia del gasto cuyo
    indicador es el del rubro **o su producto**, con meta vacía o `0` (con
    metas, también las de la meta del rubro); la nueva lleva el valor en
    `valorcsf` o `valorssf`;
  - agrega el indicador a `ccpproyectospresupuesto_productos` si el proyecto
    no lo tiene;
  - un valor cero también se guarda, salvo que el rubro ya tenga ejecución
    en esa situación de fondos y vigencia del gasto: adiciones o reducciones de gasto,
    traslados, disponibilidades o compromisos (201), órdenes de pago no
    anuladas ni reversadas o egresos de nómina activos del año, de la
    dependencia del proyecto, el BPIN, la fuente y el indicador o su
    producto (y la meta, con metas). El mensaje lista lo que encontró.
- La política pública por defecto es `1` (*Sin definir*), aunque ese código
  no está en `ccpet_politicapublica`.

Diferencias deliberadas:

- **Cada vigencia del gasto tiene su valor.** La legacy (y esta pantalla hasta
  el 2026-12-30) reemplazaba las filas sin mirar la vigencia del gasto: al
  guardar la parte de vigencia futura (4) de un rubro se borraba la de la
  vigencia actual (1). Ahora se guardan las dos y se suman. Para pasar un valor
  de una vigencia del gasto a otra se guarda en la nueva y se deja en 0 la
  anterior. Lo guardado sin vigencia del gasto (139 filas en la base local)
  cuenta como de la vigencia actual. En la base local ningún rubro tenía dos.
- Un plan indicativo en dos líneas estratégicas, o un proyecto inscrito dos
  veces, daba el mismo rubro dos veces en la pantalla, y el PDF y el Excel lo
  sumaban dos veces. Ahora cada rubro va una vez, con sus líneas juntas. En la
  base local la legacy mostraba 159 filas y 11.527.959.345 en el PDF; ahora
  son 138 rubros y 11.417.856.139 (110.103.206 contados dos veces).
- El rubro se busca otra vez en el plan al guardar: la legacy guardaba lo que
  enviaba el navegador. Solo se guarda en una vigencia abierta, con una
  vigencia del gasto y una política pública que existen, y con el detalle
  sectorial y el sectorial del gasto que admite el sector.
- El valor no puede ser negativo y se guarda con dos decimales.
- Los filtros de sectores, programas, productos e indicadores (cuatro
  selectores en cascada) se reemplazaron por **Buscar**, **Sector** y
  **Mostrar** sobre los rubros cargados.
- El PDF y el Excel respetan la sección elegida (la legacy siempre traía todas
  por un error en el nombre de la variable) y la dependencia.
- La auditoría guarda lo creado o lo que cambió ("antes → después") del valor
  y los atributos. La legacy guardaba todo como edición, con el valor nuevo.
- PDF y Excel: hojas horizontales con el formato de los listados nuevos y un
  total general; los niveles se nombran "Sector: …", "Programa: …".

Vigencia finalizada (nuevo): si el presupuesto inicial de la vigencia se
finalizó en [Liquidación del presupuesto inicial](liquidacion-presupuesto-inicial.md),
la pantalla muestra el aviso con el acto, no deja editar los valores y el
servidor rechaza guardar (`CierrePresupuestoInicial::exigirAbierto()`). Para
corregir, se quita el finalizado en esa pantalla.

## Dónde está el código

- `modules/Presupuesto/PresupuestoInicial/`:
  - `FiltroInversionInicial` y `ValorInversion`: leen y revisan lo enviado;
  - `InversionInicialQuery`: rubros, lo guardado por situación, las listas
    sectoriales y el reporte;
  - `InversionInicialRecorder`: el guardado, con auditoría;
  - `ReporteInversionInicial`, `ReporteInversionInicialPdf` y
    `ReporteInversionInicialSpreadsheet`.
- `app/Http/Controllers/Presupuesto/Procesos/PresupuestoInicial/InversionInicialController.php`.
- `Vistas/Presupuesto/Procesos/PresupuestoInicial/Inversion/buscar.php` y
  `assets/js/Presupuesto/Procesos/PresupuestoInicial/presupuesto_inicial_inversion.js`.
- Estilos: "Pantallas en paneles" e "Inicial de inversión" en `css/style.css`.
- Pruebas: `tests/Unit/Modules/Presupuesto/PresupuestoInicial/`
  (`InversionInicial*`, `ValorInversionTest`, `ReporteInversionInicialTest`).

Se borraron el controlador, el modelo, las tres vistas (pantalla, PDF y
Excel) y el JS legacy, y de `HelperPresupuesto.php` las funciones que solo
ellos usaban (`getAllDependencias()`, `getVigenciasDeGasto()`,
`getDetalleSectorial()`, `getSectorialGastos()` y
`getAllPoliticasPublicas()`).

## Endpoints

Todos bajo `/presupuesto/procesos/captura-presupuesto-inicial-inversion/`. El
filtro es `pdt`, `vigencia`, `seccion` y `dependencia` (los dos últimos
opcionales).

| Método | Ruta | Qué hace |
|---|---|---|
| GET | `buscar` | la pantalla |
| GET | `pdf?pdt=&vigencia=&seccion=&dependencia=` | el PDF |
| GET | `excel?pdt=&vigencia=&seccion=&dependencia=` | el Excel, con las mismas filas |
| POST | `datos` | listas de la pantalla, vigencia actual, si usa metas y si el usuario puede guardar |
| POST | `rubros` | filtro → rubros con su planeación y presupuesto |
| POST | `presupuesto` | `vigencia`, `bpin`, `indicador`, `meta`, `fuente`, `medio_pago`, `vigencia_gasto` (vacía: la primera guardada), `sector` → lo guardado, las vigencias del gasto con valor y las listas sectoriales |
| POST | `guardar` | `pdt`, `vigencia`, `bpin`, `indicador`, `meta`, `fuente`, `medio_pago`, `valor`, `vigencia_gasto`, `politica_publica`, `detalle_sectorial`, `sectorial_gasto` |

## Enlaces viejos

La ruta `buscar` es la misma; el paso de la captura de presupuesto inicial la
abre. Las URLs de los métodos viejos
(`/Presupuesto/Procesos/InversionInicial/getEstructuraPresupuestalPoai`,
`…/saveAtributos`, `…/pdf`, etc.) llevan al inicio.

## Cómo se verificó contra la pantalla legacy

En la base local (plan 1, sin metas), contra `InversionInicialModel`:

- **Rubros:** vigencias 2025 a 2027, sin filtro, sección 16, sección 16 con
  dependencia 21 y sección 18. Dieron los mismos rubros, en el mismo orden,
  con los mismos nombres, códigos, planeación, presupuesto y vigencia del
  gasto que `getEstructuraPresupuestalPoai()` + `getAllValoresPresupuestales()`,
  quitando las filas repetidas (159 → 138 en 2026).
- **Modal:** lo guardado por situación de fondos igual a
  `getValorPresupuestoInversion()` en los 276 casos (138 rubros × 2).
- **Listas sectoriales:** iguales a `getDetalleSectorial()` y
  `getSectorialGastos()` para salud, educación y otro sector.
- **Reporte 2026:** las mismas 229 filas, en el mismo orden y con los mismos
  códigos y nombres de rubro que `getDatosPdf()`; los únicos 9 valores
  distintos son los rubros que la legacy contaba dos veces, y valen la mitad.

El guardado se probó contra el esquema real dentro de una transacción
revertida (una edición y una creación con valor cero). La pantalla se revisa
en el navegador.
