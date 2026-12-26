# Clasificadores de ingresos

Esta guía describe **Presupuesto › Herramientas › Clasificadores presupuestales
› Clasificadores de ingresos** (`/presupuesto/herramientas/clasificadores-ingresos/`):
Buscar, Crear y Ver. Se abre desde el [menú de clasificadores](menu-clasificadores.md).

## Qué hace

Un clasificador es un grupo de rubros de ingresos con nombre. Con él se filtran
la [ejecución de ingresos por dependencia](ejecucion-ingresos-dependencia.md) y la
[general](ejecucion-ingresos.md).

- **Crear**: dos listas que se desplazan por separado. A la izquierda, los rubros de
  la ejecución de ingresos en su árbol; a la derecha, el clasificador que se arma.
  - Un clic en cualquier parte de la fila agrega el rubro y la resalta; otro lo quita.
  - En una cuenta mayor, el clic agrega y resalta todos los rubros que tiene debajo en
    la lista, ya filtrada; si ya están todos, los quita. Dice cuántos van elegidos.
  - A la derecha, la × quita un rubro o todos los de una mayor.
- **Ver**: las mismas dos listas, para editar, y la anulación. Sin permiso de editar, o
  anulado, sale solo la del clasificador.
- **Buscar**: por número, por nombre o rubro, por fecha de creación y por estado.

## Reglas

- **Los rubros son los de la ejecución de ingresos por dependencia** de la vigencia
  elegida, del 1 de enero al 31 de diciembre, en todas las bases de la red: los que
  tienen inicial, adiciones, reducciones o recaudo. Se puede elegir entre las
  vigencias abiertas (`admbloqueoanio`); abre con la actual.
- **El código se muestra según los [parámetros](parametros-rubro.md)** de ingresos
  (`ccpet_parametros_rubro`). Si ocultan una parte, dos rubros pueden mostrar el mismo
  código: en ese caso sale debajo el código completo.
- **Se guarda siempre el código completo**,
  `cuenta-fuente-dependencia-vigencia-medio`: con él filtran los reportes, y cambiar
  los parámetros no daña los clasificadores hechos.
- Los clasificadores más viejos guardan `cuenta-fuente`, que vale para todas las
  dependencias, vigencias y medios. Se muestran así, y los rubros que cubren salen
  marcados sin poder quitarlos uno por uno.
- Un rubro guardado que no está en la ejecución de la vigencia se conserva a la
  derecha.
- La pantalla no calcula ni muestra valores: esos son de las ejecuciones.
- Uno anulado no se edita ni se vuelve a activar.
- Permisos de la opción Clasificadores presupuestales: `r` para Buscar y Ver, `w`
  para crear, `u` para editar y `d` para anular.
- Crear, editar y anular dejan auditoría; la de una edición dice solo lo que cambió.
  Con más de 300 rubros lleva solo sus códigos.

## Dónde vive el código

- `modules/Presupuesto/ClasificadorIngresos/`: `RubrosIngresos` (los rubros que se
  ofrecen) y `RubroClasificador` (el código guardado).
- `modules/Presupuesto/Clasificador/`, compartido con los
  [clasificadores de gastos](clasificadores-gastos.md): `TipoClasificador` (cuál de los
  dos es y sus tablas), `RubrosClasificables`, `NuevoClasificador`,
  `ClasificadorRecorder`, `ClasificadorRepository` y `ClasificadorSearch`.
- Controlador: `ClasificadoresIngresosController`, con lo común en
  `ClasificadoresController`, en `app/Http/Controllers/Presupuesto/Herramientas/`.
- Vistas: `Vistas/Presupuesto/Herramientas/Clasificadores/`; `_rubros.php` es la lista
  de Crear y de Ver.
- Vue: `assets/js/Presupuesto/Herramientas/clasificadores.js`.
- Tablas: `ccpet_clasificadoringresos_cab` (`estado` 1 activo, 2 anulado) y
  `ccpet_clasificadoringresos_det` (`tipo` A cuenta mayor, C rubro).

| Ruta (POST) | Recibe | Responde |
|---|---|---|
| `rubros` | `vigencia` | `rubros`, `cuentas` (nombres de las mayores), `vigencias`, `sin_leer` |
| `guardar` | `nombre`, `vigencia`, `rubros` (JSON de códigos) | `consecutivo` |
| `actualizar` | lo mismo y `clasificador` | |
| `anular` | `clasificador` | |
| `busqueda` | los filtros de Buscar | `data`, `total`, `paginas`, `estados` |
| `datos` | `clasificador` | `documento`, `cuentas`, `vecinos`, `puede_editar` |

## Qué cambió respecto a la pantalla anterior

- Los rubros salían del presupuesto inicial y sus modificaciones, solo de la vigencia
  actual y de una base: uno que solo tenía recaudo no se podía elegir.
- Dos rubros de la misma cuenta con distinta fuente, dependencia, vigencia o medio se
  confundían al marcarlos; ahora cada uno es independiente.
- Se elige en el árbol, con el clasificador al lado, y no en una ventana aparte.
- El servidor revisa que los rubros nuevos estén en la ejecución.
- Se anula desde Ver, y no dos veces. Guardar sin cambios no escribe nada.
- La ejecución general no encontraba los rubros de una cuenta con auxiliar
  (`1.1.02-01-…`), porque partía el código por el primer guion.

Se conserva: el detalle guarda también las cuentas mayores; la ejecución general
filtra solo por cuenta y fuente, sin mirar dependencia, vigencia ni medio.

## Enlaces viejos

Las direcciones de Crear, Buscar y Ver son las mismas. `ClasificadoresIngresosModel` y
las vistas anteriores se eliminaron.

## Cómo se verificó

`ClasificadorIngresosTest` y `RubroClasificadorTest` cubren los rubros, los códigos,
los parámetros, guardar, editar, anular, la auditoría y la búsqueda. Las pantallas se
recorrieron en Firefox con las lecturas de una base real y sin guardar.
