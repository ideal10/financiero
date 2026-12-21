# Creación de rubros (Presupuesto)

Presupuesto > Procesos > Creación de rubros: crea en la vigencia actual los
rubros de ingresos, funcionamiento e inversión que todavía no existen, con
valor cero, para poder usarlos en la
[modificación a la programación presupuestal](modificacion-presupuestal.md).

| Pantalla | Antes | Ruta nueva |
|---|---|---|
| Crear | `/presupuesto/procesos/creacion-rubros/crear` | la misma; `crear?tipo=I\|G\|IN` la abre con ese tipo de cuenta |

El menú apunta a la misma ruta y los permisos son los de esa opción: `r` para
leer los catálogos y los rubros existentes, `w` para abrir la pantalla y
crear. El botón **Crear rubro** de la modificación presupuestal abre esta
pantalla en otra pestaña con el tipo de cuenta del rubro que se buscaba.

## Qué hace

La pantalla tiene tres partes:

1. **Tipo de cuenta**, arriba: tres opciones (ingresos, funcionamiento,
   inversión). Al cambiarlo con rubros en la lista, pide confirmación.
2. **Armar el rubro** (izquierda), en dos pasos:
   - *Cuenta CCPET* (ingresos), *Dependencia y cuenta CCPET*
     (funcionamiento: la cuenta se habilita al elegir la dependencia y
     cambiarla quita la cuenta elegida), o *Proyecto e indicador*
     (inversión): proyecto con filtros de sector y programa, el indicador del
     proyecto y, si la entidad maneja metas, la meta (opcional). Cada uno se
     elige en un buscador con paginación al hacer clic en su recuadro; el
     indicador y la meta se habilitan cuando hay proyecto e indicador.
   - *Fuente y clasificación*: la fuente (buscador), la dependencia (salvo
     en funcionamiento, que la pide en el primer paso) y la
     vigencia del gasto (listas, ya puestas si solo hay una opción) y el medio
     de pago (CSF / SSF como dos botones).
   Abajo se ve el código sin formato que va quedando, con las partes que
   faltan en gris, y el formato según la parametrización (Parametrización >
   Presupuesto > Parámetros > Rubro). **Agregar a la lista** se habilita
   cuando está completo (su ayuda dice qué falta). Se avisa si el rubro ya
   existe en la vigencia o ya está en la lista. La cuenta o el proyecto
   quedan elegidos, para crear el mismo con otra fuente.
3. **Por crear** (derecha): una tarjeta por rubro, con su botón para
   quitarlo. **Guardar** (aquí o en la barra) crea todos en una sola
   transacción; si alguno tiene un error, no se crea ninguno y el error sale
   en su tarjeta.

Para ingresos y funcionamiento, entre el tipo de cuenta y los paneles hay un
**paso previo** con acceso al
[catálogo de cuentas para uso de la entidad](seleccion-cuentas.md) (se abre en
otra pestaña): en ingresos solo aparecen las cuentas marcadas allí, y en
gastos allí se crean las cuentas auxiliares y se marcan las cuentas de cada
dependencia. El buscador de cuentas sin resultados repite el acceso. El
buscador de cuentas de gastos lista solo las cuentas marcadas para la
dependencia elegida (con sus auxiliares de esa dependencia o sin
dependencia).

Debajo, **Ya existen** lista los rubros de ese tipo de la vigencia, con su
código según la parametrización y un filtro por código, nombre, fuente,
dependencia o indicador. En pantallas angostas los paneles se apilan.

## Reglas

Se conservan de la pantalla legacy (cada una con su test):

- Ingresos y funcionamiento quedan en `ccpetinicialing` /
  `ccpetinicialgastosfun` con valor 0 y `finalizar = 'N'`.
- Inversión usa el proyecto de la vigencia en `ccpproyectospresupuesto`
  (misma dependencia y BPIN, estado S) o lo crea sin aprobar. Luego agrega la
  línea en `ccpproyectospresupuesto_presupuesto` (fuente, medio, indicador,
  meta, vigencia del gasto) y el producto en
  `ccpproyectospresupuesto_productos` (sector, programa, subprograma,
  producto e indicador).
- La meta solo se guarda, y solo distingue un rubro de otro, si la entidad
  maneja metas (`configbasica.meta`).
- Rubros existentes:
  - funcionamiento junta el inicial y las adiciones, reducciones y traslados
    de la vigencia, solo de cuentas de tipo C;
  - ingresos lista solo el inicial, y una cuenta con auxiliar no aparece;
  - inversión lista los proyectos activos de la vigencia con sus
    modificaciones.
- Buscadores:
  - cuentas de gastos: de tipo C de la última versión (ahora, además,
    marcadas para la dependencia: ver abajo);
  - cuentas de ingresos: las seleccionadas por la entidad, de la última
    versión;
  - cuentas y proyectos se buscan por el comienzo del código o del nombre;
  - fuentes: por cualquier parte del código o del nombre, solo la versión 1;
  - proyectos: solo los inscritos, el más reciente primero;
  - indicadores: los del proyecto de cualquier vigencia (la legacy pedía la
    vigencia pero no la aplicaba);
  - metas: las del indicador en la vigencia;
  - dependencias: las activas de la vigencia.

Diferencias deliberadas:

- Las cuentas de gastos son solo las marcadas para la dependencia en el
  catálogo de gastos (`cuentasgastosccpetseleccionadas`); la legacy listaba
  todas las de captura. El servidor rechaza una cuenta no marcada: "La
  cuenta no está marcada para la dependencia … en el catálogo de gastos.".
- El servidor revisa que la cuenta, la fuente, la dependencia (activa en la
  vigencia), la vigencia del gasto, el proyecto (inscrito) y el indicador (del
  proyecto) existan, y que el rubro no exista ya. Antes solo la pantalla lo
  revisaba, contra lo listado. Por eso ahora tampoco se crea dos veces un
  ingreso con auxiliar, que la lista no muestra.
- El nombre del proyecto se toma del banco de proyectos y no de lo que envía
  la pantalla.
- Queda una entrada de auditoría (crear) con el tipo, la vigencia y la tabla
  de los rubros creados. La legacy no auditaba.
- Los rubros existentes se ordenan del más reciente al más antiguo y, a
  igual cuenta o proyecto, por las partes del rubro. La legacy agrupaba sin
  agregar, así que el orden dependía de MySQL.
- Los rubros existentes muestran el código según la parametrización. La
  legacy mostraba la cuenta o el BPIN suelto.
- Los proyectos también se buscan por el objeto (antes solo por BPIN).
- La pantalla es nueva: no conserva la distribución de la legacy (campos
  con doble clic y una tabla). Guardar con la lista vacía avisa en vez de
  enviar nada; cambiar el tipo de cuenta o salir con rubros sin guardar pide
  confirmación.

## Dónde está el código

| Qué | Dónde |
|---|---|
| Controlador | `app/Http/Controllers/Presupuesto/Procesos/CreacionRubros/CreacionRubrosController.php` |
| Rutas | `routes/presupuesto.php` |
| Lo que envía la pantalla | `modules/Presupuesto/CreacionRubros/NuevosRubros.php`, `NuevoRubro.php`, `TipoRubro.php` |
| Rubros existentes | `modules/Presupuesto/CreacionRubros/RubrosExistentesQuery.php` (código con `Modificaciones\CatalogoRubros`) |
| Buscadores y listas | `modules/Presupuesto/CreacionRubros/CatalogoCreacionQuery.php` |
| Guardado y auditoría | `modules/Presupuesto/CreacionRubros/CreacionRubrosRecorder.php` |
| Vista, Vue y estilos | `Vistas/Presupuesto/Procesos/CreacionRubros/crear.php`, `assets/js/Presupuesto/Procesos/CreacionRubros/creacion_rubros_crear.js`, sección "Pantallas en paneles" de `css/style.css` |
| Tests | `tests/Unit/Modules/Presupuesto/CreacionRubros/` |

Se borraron `CrearRubrosController`, `Modelos/Presupuesto/Procesos/CrearRubrosModel.php`,
`Vistas/Presupuesto/Procesos/CrearRubros/rubro-crear.php` y
`assets/js/Presupuesto/Procesos/crear_rubros.js`.

## Endpoints

Todos bajo `/presupuesto/procesos/creacion-rubros/` y responden JSON con
`status`:

| Ruta | Recibe | Devuelve |
|---|---|---|
| `POST datos` | — | `dependencias`, `vigencias`, `sectores`, `programas`, `usa_meta`, `formatos_rubro`, `vigencia` |
| `POST existentes` | `tipo` (I, G, IN) | `rubros` |
| `POST catalogo` | `lista` (`cuentas_gastos`, `cuentas_ingresos`, `fuentes`, `proyectos`, `indicadores`, `metas`), `buscar`, `pagina`, `sector`, `programa`, `proyecto`, `indicador`, `dependencia` (obligatoria en `cuentas_gastos`) | `filas`, `total`, `paginas` (25 por página) |
| `POST guardar` | `tipo`, `rubros[n][cuenta\|bpin\|indicador\|meta\|fuente\|dependencia\|vigencia_gasto\|medio_pago]` | `msg`, o `errores` por campo (`tipo`, `rubros`, `rubros.<n>`) |

## Enlaces viejos

Las rutas `Presupuesto/Procesos/CrearRubros/getRubros`, `getBuscar`,
`getDatosIniciales` y `guardar` solo las usaba la pantalla borrada.

## Cómo se verificó contra la pantalla legacy

En la base local, con el SQL legacy de `CrearRubrosModel` y `HelperPaginacion`:

- **Rubros existentes**: ingresos 103, funcionamiento 57 e inversión 204,
  con las mismas combinaciones (en inversión sin la meta, que la entidad
  local no maneja).
- **Buscadores**: el mismo total de páginas en cuentas de gastos (962; desde
  el filtro por dependencia, 49 cuentas para la 16 y ninguna para la 21),
  cuentas de ingresos (99) y fuentes (231); los mismos 37 proyectos y los
  mismos indicadores del proyecto.
- **Guardado**: un rubro de funcionamiento y uno de inversión creados contra
  el esquema real en una transacción que se revirtió. Aparecen en la lista
  con su código, el segundo intento se rechaza por existir y la auditoría
  queda con su detalle.

La validación, la creación de proyectos, la meta, los duplicados, el
rollback y la auditoría están cubiertos por tests. La pantalla no se probó en
el navegador.
