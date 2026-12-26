# Clasificadores de gastos

Esta guía describe **Presupuesto › Herramientas › Clasificadores presupuestales
› Clasificadores de gastos** (`/presupuesto/herramientas/clasificadores-gastos/`):
Buscar, Crear y Ver. Se abre desde el [menú de clasificadores](menu-clasificadores.md).

## Qué hace

Un clasificador es un grupo de rubros de gastos con nombre. Las pantallas son las
mismas de los [clasificadores de ingresos](clasificadores-ingresos.md): se eligen los
rubros a la izquierda y se arma a la derecha, en Ver se edita y se anula, y Buscar
encuentra por número, nombre, rubro, fecha o estado. Aquí la lista se filtra además
por tipo de gasto.

## Reglas

- **Los rubros son los de la
  [ejecución de gastos por dependencia](ejecucion-gastos-dependencia.md)** de la
  vigencia elegida, del 1 de enero al 31 de diciembre, en todas las bases de la red:
  funcionamiento, deuda, comercialización e inversión. El código, el nombre y los
  niveles son los de ese reporte, según los [parámetros](parametros-rubro.md).
- **Se guarda siempre el código completo**, con o sin las partes que oculten los
  parámetros:
  - funcionamiento: `cuenta-fuente-dependencia-vigencia-medio`;
  - inversión: `programatico-bpin-[meta-]fuente-dependencia-vigencia-medio`.
- **Un código más corto cubre a los demás**, y los cubiertos salen marcados sin poder
  quitarlos uno por uno:
  - los viejos `cuenta-fuente` y `programatico-bpin-fuente` valen para toda
    dependencia, vigencia y medio;
  - uno de inversión sin meta vale para cualquier meta.
- Permisos, auditoría, anulación y códigos repetidos: iguales a los de
  ingresos.

## Dónde se usa

El filtro **Clasificador** está en todas las ejecuciones de gastos y ofrece solo los
activos. Cada una muestra, de los rubros del clasificador, los que le corresponden:

| Ejecución | Qué muestra |
|---|---|
| [Por dependencia](ejecucion-gastos-dependencia.md) | Todos. Permite elegir varios clasificadores. |
| [General](ejecucion-gastos-general.md) | Todos. |
| [Inversión](ejecucion-inversion.md) | Los de inversión. |
| [CUIPO](ejecucion-cuipo.md) | Los de inversión. |
| [Por CPC](ejecucion-gastos-cpc.md) | Los de funcionamiento, deuda y comercialización. |

Solo la ejecución por dependencia distingue la meta. En general, inversión y CUIPO, un
rubro con meta trae el proyecto con todas sus metas, porque esos reportes no la leen.

## Dónde vive el código

- `modules/Presupuesto/ClasificadorGastos/RubrosGastos.php`: los rubros que se ofrecen.
- `modules/Presupuesto/Clasificador/`, el controlador base, las vistas y el Vue: los
  mismos de ingresos (ver [su guía](clasificadores-ingresos.md#dónde-vive-el-código),
  también para las rutas POST).
- Controlador: `app/Http/Controllers/Presupuesto/Herramientas/ClasificadoresGastosController.php`.
- Los filtros: `EjecucionGastos\ClasificadorRubros` (general, inversión, CUIPO y CPC) y
  `EjecucionGastosDependencia\ClasificadorDependencia`.
- Tablas: `ccpet_clasificadorgastos_cab` (`estado` 1 activo, 2 anulado) y
  `ccpet_clasificadorgastos_det` (`tipo` A cuenta mayor o nivel del programático, C rubro).

## Qué cambió respecto a la pantalla anterior

- Los rubros salían del presupuesto inicial y sus modificaciones de la vigencia actual y
  de la base propia; uno que solo tenía ejecución no se podía elegir.
- Se elige en el árbol y no en una ventana por tipo de gasto; dos rubros de la misma
  cuenta ya no se confunden.
- Inversión, CUIPO y CPC no tenían este filtro.
- La general ofrecía también los clasificadores anulados.
- La ejecución por dependencia no leía los códigos viejos (`cuenta-fuente`).

## Enlaces viejos

Las direcciones de Crear, Buscar y Ver son las mismas. `ClasificadoresGastosModel`, las
vistas y el Vue anteriores se eliminaron.

## Cómo se verificó

- `ClasificadorGastosTest` guarda un clasificador con cada rubro y compara su definitivo
  y sus compromisos en las cinco ejecuciones; también con todos los rubros y con códigos
  viejos.
- Con una base real, 2025 y 2026, cada rubro dio lo mismo en la ejecución por dependencia
  y en las otras cuatro (1.294 comparaciones, sin diferencias).
- Las pantallas se recorrieron en Firefox con esas lecturas y sin guardar.
