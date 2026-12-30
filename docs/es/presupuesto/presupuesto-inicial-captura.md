# Inicial de ingresos y de gastos (Presupuesto)

Presupuesto > Captura de presupuesto inicial > Inicial de ingresos / Inicial
de gastos de funcionamiento y servicio de la deuda: el valor inicial de cada
cuenta por fuente, para una dependencia, una vigencia, una vigencia del gasto
y una situación de fondos. En ingresos, además, los atributos CUIPO de la
cuenta y la fuente. Son los pasos de captura de la
[captura de presupuesto inicial](presupuesto-inicial.md).

Las dos pantallas son la misma con otro catálogo:

| | Ingresos | Gastos |
|---|---|---|
| Ruta (`buscar`, la misma de antes) | `/presupuesto/procesos/captura-presupuesto-inicial-ingresos/buscar` | `/presupuesto/procesos/captura-presupuesto-inicial-gastos/buscar` |
| Catálogo | `cuentasingresosccpet` | `cuentasccpet` |
| Seleccionadas por la dependencia | `cuentasingresosccpetseleccionadas` | `cuentasgastosccpetseleccionadas` |
| Valores | `ccpetinicialing` | `ccpetinicialgastosfun` |
| Atributos CUIPO y terceros | sí (`ccpet_destinoespecifico`) | no |
| Parámetros del código del rubro | ingreso | funcionamiento |

Los permisos son los de la opción `ccp-capturapresupuestoinicial`: `r` para
abrir la pantalla, ver y exportar; `w` para guardar. La legacy pedía `w`
para abrir la pantalla.

## Qué hace

1. Una nota explica de dónde salen las cuentas, con un enlace al
   [Catálogo de cuentas](seleccion-cuentas.md) de ingresos o de gastos.
2. Arriba, lo que se captura: **vigencia** (la actual si está abierta),
   **dependencia** (ya puesta si solo hay una), **vigencia del gasto** y
   **situación de fondos** (con / sin). Cualquier cambio vuelve a cargar las
   cuentas; ya no hay botón *Generar*. Debajo, el **total capturado** del
   filtro y cuántas cuentas de captura tienen valor.
3. **Cuentas de ingresos / de gastos** (izquierda): el árbol de cuentas de la
   dependencia con sangría por nivel y su valor. Las de agrupación van en
   gris. Se filtra con **Buscar** (código o nombre) y **Mostrar** (todas /
   con valor).
4. **Valor por fuente** (derecha, acompaña el desplazamiento): al hacer clic
   en una cuenta de captura, todas las fuentes con el valor de la cuenta en
   cada una. Se ven primero las que tienen valor; **Todas** muestra el resto
   para escribir una nueva. También tiene buscador.
5. Al hacer clic en una fuente se abre **Valor inicial**: el valor (con
   separador de miles). En ingresos (**Valor inicial y atributos**) también
   el detalle sectorial, la política
   pública, la destinación específica (con *Sí* se piden el tipo, el número
   y la fecha de la norma) y el tercero oficial (CUIN), que se busca por NIT
   o nombre. Se avisa al cerrar con cambios sin guardar. Sin permiso `w`,
   los campos se ven pero no se editan.

**PDF** y **Excel** (barra) traen todo lo capturado en la vigencia elegida,
sin los demás filtros de la pantalla: todas las dependencias, vigencias del
gasto y las dos situaciones de fondos. Salen de lo guardado, así que incluyen
lo de una dependencia sin configurar en esa vigencia, lo guardado por CPC y
lo de cuentas que ya no están seleccionadas. El encabezado lleva los *Tipos*: "Ingresos", o en gastos las
cuentas 2.1 y 2.2 que aparecen ("2.1 - Funcionamiento, 2.2 - Servicio de la
deuda pública"), como el PDF legacy de gastos.

## Reglas

Se conservan de la pantalla legacy (cada una con su prueba):

- Las cuentas de la dependencia son sus seleccionadas más las de agrupación
  de la última versión del catálogo cuyo código es el comienzo de alguna, en
  orden de código.
- El valor de una cuenta suma lo capturado en el filtro
  de las cuentas que empiezan por su código y no tienen producto o servicio.
  Por eso una cuenta de agrupación suma también lo de cuentas que la
  dependencia ya no tiene seleccionadas, y no suma lo guardado por CPC.
- Un auxiliar por CPC (`1.1.02.01-83111`) se guarda como la cuenta base con
  el auxiliar en `producto_servicio`. Uno por consecutivo (`1.1.01.02-01`) se
  guarda con el código completo y sin producto. Lo decide `cpc` en el
  catálogo.
- Guardar reemplaza la fila de la cuenta, la fuente, la dependencia, la
  vigencia del gasto, la situación de fondos, la vigencia y el producto.
  Un valor cero también se guarda.
- Gastos guarda solo el valor, sin tocar `area` (queda `NULL`, como la
  legacy).
- Los atributos de ingresos (`ccpet_destinoespecifico`) son de la cuenta (con su
  auxiliar), la fuente y la dependencia, no de la vigencia ni de la situación
  de fondos: guardar los reemplaza para todas. Sin fecha de norma se guarda
  `0000-00-00`, que es lo que espera el reporte CUIPO.
- La política pública por defecto es `1`, aunque ese código no está en
  `ccpet_politicapublica` (allí "No aplica" es `1000`). Es la de las filas
  guardadas por la legacy y se muestra como *Sin definir*.
- Las fuentes son todas las de `ccpet_fuentes_cuipo`, por código. Los
  terceros oficiales, los de `ccpet_cuin`.
- El reporte toma las dependencias activas **de la vigencia**
  (`pptoseccion_presupuestal.vigencia`), por código numérico, agrupadas por
  unidad ejecutora, y salta las que no tienen valores. Por eso una vigencia
  sin secciones propias sale vacía aunque tenga valores. De cada dependencia
  van:
  - lo capturado por cuenta, fuente, situación de fondos y vigencia del gasto
    que no suma cero, sin separar el producto;
  - solo las cuentas que la dependencia tiene seleccionadas, con el código y
    el nombre del rubro;
  - las cuentas de agrupación con algún valor debajo, con la suma de los
    rubros que se muestran.

Diferencias deliberadas:

- Solo se guarda en una vigencia abierta, una dependencia activa y una cuenta
  de captura seleccionada por la dependencia. La fuente y la vigencia del
  gasto deben existir; en ingresos, también el detalle sectorial, el tipo de
  norma, la política pública y el tercero.
- Sin destinación específica la norma se guarda vacía; con ella, el tipo, el
  número y la fecha son obligatorios. La legacy guardaba lo que hubiera en
  los campos.
- El valor no puede ser negativo y se guarda con dos decimales.
- La vigencia del gasto y la situación de fondos se eligen arriba; el modal
  las muestra pero no las cambia. En la legacy el modal las cambiaba, y con
  ellas el filtro de la pantalla.
- El filtro de cuentas de ingresos de la legacy (modal con interruptores que volvía a
  sumar las agrupaciones solo con las cuentas marcadas) se reemplazó por
  **Buscar** y **Mostrar**. Las agrupaciones siempre muestran su valor
  completo.
- Si una fuente tuviera dos filas del mismo rubro, se ve su suma; la legacy
  mostraba la primera.
- La auditoría guarda el detalle: lo creado o lo que cambió ("antes →
  después") del valor y, en ingresos, de los atributos. La legacy guardaba una cabecera sin el
  valor.
- PDF y Excel:
  - son hojas horizontales con el formato de los listados nuevos y un total
    general al final;
  - la banda de la unidad ejecutora lleva el nombre de `pptouniejecu` (la
    legacy usaba el de la primera dependencia de la unidad);
  - el código del rubro usa los parámetros de rubro de ingresos o de
    funcionamiento (los mismos
    que la [modificación presupuestal](modificacion-presupuestal.md)), como
    "Visualización de rubro" en
    parametrizacion/presupuesto/parametros/rubro. Con la parametrización
    local da los mismos códigos.

Vigencia finalizada (nuevo): si el presupuesto inicial de la vigencia se
finalizó en [Liquidación del presupuesto inicial](liquidacion-presupuesto-inicial.md),
la pantalla muestra el aviso con el acto, no deja editar los valores y el
servidor rechaza guardar (`CierrePresupuestoInicial::exigirAbierto()`). Para
corregir, se quita el finalizado en esa pantalla.

## Dónde está el código

- `modules/Presupuesto/PresupuestoInicial/`:
  - `FiltroCapturaInicial`, `ValorInicial` y `AtributosIngreso`: leen
    y revisan lo enviado;
  - `CapturaInicialQuery`: cuentas, fuentes, atributos, terceros y el
    reporte, del catálogo que recibe (`CatalogoPresupuestal` de
    `Modules\Presupuesto\SeleccionCuentas`);
  - `CapturaInicialRecorder`: el guardado, con auditoría;
  - `ReportePresupuestoInicial`, `ReportePresupuestoInicialPdf` y
    `ReportePresupuestoInicialSpreadsheet`.
- `app/Http/Controllers/Presupuesto/Procesos/PresupuestoInicial/`:
  `CapturaInicialController` (lo común), `IngresosInicialController` (más
  atributos y terceros) y `GastosInicialController`.
- `Vistas/Presupuesto/Procesos/PresupuestoInicial/Captura/buscar.php` y
  `assets/js/Presupuesto/Procesos/PresupuestoInicial/presupuesto_inicial_captura.js`,
  compartidos; el catálogo llega en un campo oculto.
- Estilos: "Pantallas en paneles", "Catálogo de cuentas para uso de la
  entidad" e "Inicial de ingresos y gastos" en `css/style.css`.
- Pruebas: `tests/Unit/Modules/Presupuesto/PresupuestoInicial/`
  (`CapturaInicial*`, `ValorInicialTest`,
  `ReportePresupuestoInicialTest`).

Se borraron, de las dos pantallas, el controlador, el modelo, las tres vistas
(pantalla, PDF y Excel) y el JS legacy, y de `HelperPresupuesto.php` las
funciones que solo ellas usaban (`getCuentasAuxiliaresSeleccionadas()`,
`getCuentasMayores()`, `ultimaVersionCatalogoIngresos()`,
`ultimaVersionCatalogoGastos()`, `getAllFuentesPresupuestales()`,
`getParametrosCuipoByTipo()` y `getPaginacionTercerosCuin()`).

## Endpoints

Todos bajo `/presupuesto/procesos/captura-presupuesto-inicial-ingresos/` o
`/presupuesto/procesos/captura-presupuesto-inicial-gastos/`. `atributos` y
`terceros` son solo de ingresos, y gastos guarda sin los atributos. El
filtro es `dependencia`, `vigencia`, `vigencia_gasto` y `medio_pago`
(CSF / SSF).

| Método | Ruta | Qué hace |
|---|---|---|
| GET | `buscar` | la pantalla |
| GET | `pdf?vigencia=` | el PDF de todas las dependencias |
| GET | `excel?vigencia=` | el Excel, con las mismas filas |
| POST | `datos` | listas de la pantalla, vigencia actual y si el usuario puede guardar |
| POST | `cuentas` | filtro → cuentas con su valor y el total |
| POST | `fuentes` | filtro y `cuenta` → todas las fuentes con su valor |
| POST | `atributos` | `dependencia`, `cuenta`, `fuente` → atributos y tercero |
| POST | `terceros` | `buscar`, `pagina` → terceros oficiales (20 por página) |
| POST | `guardar` | filtro, `cuenta`, `fuente`, `valor`, `destinacion_especifica`, `tipo_norma`, `numero_norma`, `fecha_norma`, `detalle_sectorial`, `politica_publica`, `id_entidad` |

## Enlaces viejos

Las rutas `buscar` son las mismas; los pasos de la captura de presupuesto
inicial las abren. Las URLs de los métodos viejos
(`/Presupuesto/Procesos/IngresosInicial/getDatosIniciales`,
`/Presupuesto/Procesos/GastosInicial/…`, `…/pdf`, `…/excel`, etc.) llevan al
inicio.

## Cómo se verificó contra la pantalla legacy

En la base local, contra `IngresosInicialModel` y `GastosInicialModel`:

- **Cuentas:** dependencias 01, 16 y 21, vigencias 2022 a 2027, con y sin
  situación de fondos y vigencia del gasto 1. Dieron las mismas cuentas,
  orden, nombres, tipos y valores que `getValoresCuentas()` sobre el árbol de
  la legacy (36 de 36 combinaciones en cada catálogo).
- **Fuentes:** iguales en 80 de 80 rubros capturados de cada catálogo.
- **Atributos:** iguales en las 75 filas de `ccpet_destinoespecifico`.
- **Reporte 2026:** las mismas filas que `getDatosPdf()` (secciones,
  dependencias, rubros, nombres y valores): 118 en ingresos, con un total de
  15.307.478.636, y 99 en gastos, con 3.121.832.270.

El guardado de los dos se probó contra el esquema real dentro de una
transacción revertida. La pantalla se revisa en el navegador.
