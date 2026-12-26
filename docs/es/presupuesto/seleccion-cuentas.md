# Catálogo de cuentas para uso de la entidad (Presupuesto)

Presupuesto > Herramientas > Clasificadores presupuestales > Cuentas de
ingresos / Cuentas de gastos: por dependencia, la entidad marca las cuentas de
captura del catálogo CCPET con las que trabaja y les crea cuentas auxiliares.
Lo marcado y los auxiliares son lo que después se usa en el presupuesto
inicial y en la [creación de rubros](creacion-rubros.md).

| Pantalla | Antes | Ruta nueva |
|---|---|---|
| Ingresos | `/presupuesto/herramientas/seleccion-cuentas-ingresos/buscar` | la misma |
| Gastos | `/presupuesto/herramientas/seleccion-cuentas-gastos/buscar` | la misma |

Se llega desde el menú [Clasificadores presupuestales](menu-clasificadores.md) y desde
el paso previo de Creación de rubros. Los permisos son los de la opción
`presupuesto/herramientas/clasificadores/menu`: `w` para abrir la pantalla (como la
legacy) y para marcar o guardar auxiliares, `r` para leer y exportar.

## Qué hace

Las dos pantallas son la misma con otro catálogo:

1. Arriba, dos tarjetas para pasar de **Cuentas de ingresos** a **Cuentas de
   gastos** y una nota que explica para qué sirve la pantalla.
2. Una franja con la **dependencia** (ya puesta si solo hay una), **Buscar**
   (código o nombre, filtra mientras se escribe) y **Mostrar**: todas, en uso,
   sin usar o con auxiliares.
3. **Cuentas** (izquierda): el árbol del catálogo con sangría por nivel. Las
   cuentas de agrupación van como encabezados en gris y los auxiliares en
   amarillo claro. Cada cuenta de captura tiene un interruptor que la marca o
   desmarca para la dependencia, y se guarda al instante; las que no son
   auxiliares tienen además el botón **Auxiliares (n)**. Arriba se ve cuántas
   cuentas de captura están en uso. Se dibujan hasta 400 filas; para el resto
   se escribe en Buscar.
4. **Cuentas auxiliares** (derecha, acompaña el desplazamiento): la cuenta
   elegida, el tipo de código (*consecutivo* 01, 02… o *por CPC*, que abre el
   buscador de grupos CPC de servicios), la lista con el nombre editable y el
   botón para quitar cada uno, y **Descartar** / **Guardar**. Cambiar de tipo
   de código vacía la lista (pide confirmación); nada se borra hasta guardar.
   Se avisa al cambiar de cuenta o de dependencia con cambios sin guardar.

**Excel** (barra) descarga las cuentas en uso de la dependencia con sus
cuentas de agrupación en negrilla.

## Reglas

Se conservan de la pantalla legacy (cada una con su test):

- Las cuentas son las de la última versión del catálogo (`cuentasccpet` /
  `cuentasingresosccpet`): las del CCPET y los auxiliares de la dependencia,
  ordenadas por código. Un auxiliar se ve como `cuenta-auxiliar` y
  `nombre - nombre del auxiliar`.
- Una cuenta está en uso si su código (con el auxiliar) está en
  `cuentasgastosccpetseleccionadas` / `cuentasingresosccpetseleccionadas` para
  la dependencia. Marcar guarda código, nombre, tipo `C`, nivel, usuario y
  dependencia; desmarcar borra esa fila.
- Las dependencias son las secciones presupuestales activas, por id.
- Guardar auxiliares borra los de la cuenta en la dependencia y crea los
  enviados en la última versión con los datos de la cuenta y
  `utilizadas = 'S'`. *Por CPC* se marca en todas las filas de la cuenta de
  la última versión, también en los auxiliares de otras dependencias.
- Los grupos CPC son los de 5 dígitos del clasificador de servicios, de la
  versión del de bienes transportables.
- El Excel lleva las cuentas en uso y las de agrupación cuyo código es el
  comienzo de alguna de ellas.

Diferencias deliberadas:

- No se quita un auxiliar que ya tiene presupuesto en la dependencia
  (presupuesto inicial, adiciones, reducciones o traslados): la legacy lo
  borraba y dejaba rubros sin cuenta.
- Se revisa el nombre de **cada** auxiliar (la legacy solo el último), que los
  códigos no se repitan, que por CPC sean grupos de 5 dígitos y el largo del
  nombre (100 en gastos, 1000 en ingresos).
- Marcar dos veces no duplica la fila; solo se marcan cuentas de captura que
  la dependencia ve.
- Marcar y guardar auxiliares dejan auditoría con su detalle: la cuenta y
  "No → Sí" al marcar; los auxiliares creados, o los cambios, al guardar. La
  legacy no auditaba.
- En gastos, al abrir los auxiliares se ve si eran por CPC (la legacy solo lo
  mostraba en ingresos).
- El Excel lo arma el servidor con las columnas Código, Nombre y Tipo (la
  legacy armaba el archivo con lo que enviaba la pantalla y titulaba
  "Código usuario, Nombre, Ruta"). Ya no hay modal con el árbol de
  seleccionadas: el filtro **En uso** lo reemplaza.

## Dónde está el código

- `modules/Presupuesto/SeleccionCuentas/`: `CatalogoPresupuestal` (las tablas
  de cada catálogo), `CatalogoCuentasQuery` (cuentas, auxiliares, uso, Excel,
  CPC), `AuxiliaresCuenta` (lectura y revisión de lo enviado),
  `SeleccionCuentasRecorder` (marcar y guardar auxiliares, con auditoría),
  `CuentasSeleccionadasSpreadsheet`.
- `app/Http/Controllers/Presupuesto/Herramientas/SeleccionCuentas/`:
  `SeleccionCuentasController` (abstracto) y los dos controladores, que solo
  eligen el catálogo.
- `Vistas/Presupuesto/Herramientas/SeleccionCuentas/buscar.php` y
  `assets/js/Presupuesto/Herramientas/SeleccionCuentas/seleccion_cuentas_buscar.js`.
- Estilos: "Pantallas en paneles" y "Catálogo de cuentas para uso de la
  entidad" en `css/style.css`.
- Pruebas: `tests/Unit/Modules/Presupuesto/SeleccionCuentas/`.

Se borraron los controladores, modelos, vistas y JS legacy, el modal
`modalCpcServicios` y `HelperPaginacion::serviciosCpc()`, que solo usaban
estas pantallas.

## Endpoints

Todos bajo `/presupuesto/herramientas/seleccion-cuentas-{ingresos|gastos}/`:

| Método | Ruta | Qué hace |
|---|---|---|
| GET | `buscar` | la pantalla |
| GET | `excel?dependencia=` | el Excel de las cuentas en uso |
| POST | `datos` | dependencias y si el usuario puede editar |
| POST | `cuentas` | `dependencia` → las cuentas con `seleccionada` y `auxiliares` |
| POST | `auxiliares` | `codigo`, `dependencia` → `cpc` y la lista |
| POST | `cpc` | `buscar`, `pagina` → grupos CPC (25 por página) |
| POST | `marcar` | `dependencia`, `rubro`, `seleccionada` (1/0) |
| POST | `guardar-auxiliares` | `codigo`, `dependencia`, `cpc`, `auxiliares[n][codigo_auxiliar\|nombre]` |

## Enlaces viejos

Las rutas `buscar` son las mismas. Las URLs de los métodos viejos
(`/Presupuesto/Herramientas/SeleccionCuentasGastos/getDataCuentas`,
`…/excelBuscar`, etc.) llevan al inicio. El informe SGP de Planeación tenía
un enlace a `…/SeleccionCuentasGastos/excelBuscar` en un botón de Excel que
nunca se mostraba ni llamaba; quedó comentado.

## Cómo se verificó contra la pantalla legacy

En la base local, para los dos catálogos y las dependencias 01, 16 y 21, el
listado nuevo dio las mismas cuentas, en el mismo orden, con los mismos
nombres, tipos y marcas que el SQL de los modelos legacy (gastos 1270
cuentas, 49 en uso en la 16; ingresos 1051, con 57 / 37 / 5 en uso). Los
grupos CPC dieron 1149, como la legacy. Guardar auxiliares por CPC y marcar
uno se probó contra el esquema real dentro de una transacción revertida. La
pantalla se revisa en el navegador.
