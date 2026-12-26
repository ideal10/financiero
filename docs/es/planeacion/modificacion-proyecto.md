# Modificación al proyecto

Planeación > Procesos > Modificaciones al proyecto > Modificación al proyecto: reparte entre los
rubros de los proyectos lo que autoriza un [acto administrativo](acto-administrativo.md).

| Pantalla | Ruta | Permiso |
|---|---|---|
| Buscar | `/planeacion/procesos/modificacion-proyecto/buscar` | `r` |
| Crear | `/planeacion/procesos/modificacion-proyecto/crear` | `w` |
| Ver y editar | `/planeacion/procesos/modificacion-proyecto/ver/{tipo}/{acto}` | `r`; `u` para guardar |
| PDF y Excel | `…/pdf/{tipo}/{acto}` y `…/excel/{tipo}/{acto}` | `r` |

`{tipo}` es 1 adición, 2 reducción y 3 traslado; `{acto}` es el id del acto. Los permisos son los
de Crear, la opción del menú. Los enlaces antiguos siguen sirviendo: `crear/{tipo}/{acto}` abre
Ver, y PDF y Excel aceptan el `/2` final.

No hay botón de anular: para dejarla sin efecto se quitan sus rubros y se anula el acto.

## Pasos

1. Elegir adición, reducción o traslado.
2. Elegir el acto, entre los activos con valor para esa modificación. Si ya tiene rubros, se
   cargan.
3. Agregar los rubros y escribir su valor. En un traslado, los contracréditos son los que
   entregan y los créditos los que reciben.

Se puede guardar por partes. «Guardar y finalizar el acto» aparece cuando los rubros suman lo
autorizado.

## Reglas

- Un rubro nuevo debe estar en el banco, en un proyecto activo e inscrito, con recursos en la
  vigencia del acto. Los que la modificación ya tenía se conservan aunque ya no estén.
- Un rubro (BPIN, dependencia, indicador, meta, fuente y medio de pago) va una sola vez, y con
  valor mayor que cero.
- Los rubros no suman más que lo autorizado. En un traslado se revisa cada lado.
- Una reducción o un contracrédito no supera el **saldo**: el de Presupuesto si el rubro ya está
  allí, o lo asignado en el banco si no. Solo se revisa cuando el valor sube.
- Al guardar, los rubros pasan al [banco de proyectos](banco-proyectos.md#valor-inicial-adiciones-y-traslados)
  como adición, reducción, crédito o contracrédito. Si el recurso ya no está en el banco, o el rubro
  no tiene meta y hay varias posibles, no se lleva y el mensaje dice cuántos faltan.
- Para finalizar, **todas** las modificaciones del acto deben sumar lo suyo.
- Finalizado, el acto y sus rubros quedan de consulta. «Quitar el finalizado» pide un motivo, y
  no se permite si un acto de Presupuesto finalizado ya está enlazado a él.

En un traslado no se exige que créditos y contracréditos sean de la misma fuente, como antes.

## PDF

Firman los de «Modificación a la programación presupuestal» en Firmas pdf (`adm_firma` 4), como
antes, según la fecha del acto. Sin firmantes, el espacio sale en blanco.

## Se conserva

- Un rubro guardado en dos filas se lee como uno, con la suma. El acto 1 tiene uno así. Al
  guardar queda en una fila.
- `tipo_gasto` es `Inversion` en adiciones y reducciones, y `3` en traslados.

## Diferencias con la pantalla anterior

- Al guardar ya no se borra la meta de los rubros.
- El servidor compara los rubros con el valor del acto y con el saldo, y no deja escribir en un
  acto anulado o finalizado.
- El PDF y el Excel piden el permiso de esta pantalla y no el de Presupuesto, y ya no dicen
  «presupuestal».
- Consultar pide `r`; antes solo se podía desde Crear.

## Auditoría

Antes no había. Ahora, al guardar, el valor registrado y los rubros agregados, quitados o
cambiados; al quitar el finalizado, el motivo y el cambio de estado, con la acción `editar`. El
consecutivo es el id del acto y la función, el nombre de la opción en el menú.

## Dónde vive el código

- Reglas: `modules/Planeacion/ModificacionProyecto/` (`NuevaModificacionProyecto`,
  `RubrosProyectoQuery`, `ModificacionProyectoRecorder`, `ModificacionProyectoRepository`), con
  el catálogo y el saldo de `modules/Presupuesto/Modificaciones/`.
- Controlador: `app/Http/Controllers/Planeacion/Procesos/ModificacionProyectoController.php`.
- Vistas: `Vistas/Planeacion/Procesos/ModificacionProyecto/`. JS:
  `assets/js/Planeacion/Procesos/modificacion_proyecto.js`, `modificacion_proyecto_buscar.js` y
  `ciclo_comun.js`.
- Peticiones (POST): `actos`, `datos`, `rubros`, `guardar`, `reabrir`, `busqueda` y
  `listado-excel`.
- Pruebas: `tests/Unit/Modules/Planeacion/ModificacionProyecto/`.

## Cómo se verificó

En la base local solo había una modificación, la adición del acto 1: abre con sus 57 rubros, sus
metas y $3.285.637.139,68, igual a lo autorizado. No se volvió a guardar. El resto se probó en
pantalla con un acto de prueba, que quedó anulado.
