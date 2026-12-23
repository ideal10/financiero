# Actos administrativos de Planeación

Planeación > Procesos > Modificaciones al proyecto > Actos administrativos: el acto que autoriza
adicionar, reducir o trasladar recursos de los proyectos. Sus rubros se registran después, en
[Modificación al proyecto](modificacion-proyecto.md).

| Pantalla | Ruta | Permiso |
|---|---|---|
| Buscar | `/planeacion/procesos/acto-administrativo/buscar` | `r` |
| Crear | `/planeacion/procesos/acto-administrativo/crear` | `w` |
| Ver y editar | `/planeacion/procesos/acto-administrativo/ver/{id}` | `r`; `u` para guardar; `d` para anular |
| PDF | `/planeacion/procesos/acto-administrativo/pdf/{id}` | `r` |

La opción del menú es Crear y de ella salen los permisos. Se anula en la barra de Ver, no en
Buscar. Entre las flechas de Ver va el id del acto, no su número.

## Formulario

Crear y Ver usan los mismos paneles del
[acto de Presupuesto](../presupuesto/acto-administrativo.md):

- **Datos del acto:** fecha (define la vigencia), número, tipo de acto y descripción.
- **Valores:** adición, reducción y traslado, al menos uno. Un acto de Planeación siempre es una
  modificación, nunca presupuesto inicial.
- **Documento**, opcional: PDF, DOC, DOCX, XLS, XLSX, ODT u ODS.

En Ver, además, enlaces a los rubros de cada modificación. Si el acto no se puede editar, los
campos salen deshabilitados.

## Reglas

- El número no se repite entre los actos sin anular del mismo tipo y vigencia.
- Solo se edita un acto sin finalizar. Se finaliza, y se quita el finalizado, en Modificación
  al proyecto.
- Con rubros registrados, la fecha sigue en la misma vigencia y ningún valor baja de lo que
  ellos suman.
- No se anula si tiene rubros o si un acto de Presupuesto sin anular está enlazado a él.

## Diferencias con la pantalla anterior

- Compartía controlador con Presupuesto, y un dato que enviaba el navegador decidía en cuál de
  los dos se guardaba. Ahora cada pantalla escribe solo en lo suyo, con su permiso.
- Antes se podía editar uno finalizado, bajar su valor por debajo de sus rubros y anular uno
  enlazado a Presupuesto.
- La auditoría va a `auditoria`, con detalle, y no a `plan_auditoria`. Lo ya escrito allí queda.

## Dónde vive el código

- Reglas: las clases de `modules/Presupuesto/ActoAdministrativo/`, con
  `OrigenActo::Planeacion`, que cambia las tablas (`plan_acuerdos`, `plan_adiciones`,
  `plan_reducciones`, `plan_traslados`) y agrega las reglas de arriba.
- Búsqueda y Excel: `modules/Planeacion/ActoAdministrativo/`.
- Controlador: `app/Http/Controllers/Planeacion/Procesos/ActoAdministrativoController.php`.
- Vistas: `Vistas/Planeacion/Procesos/ActoAdministrativo/`. JS:
  `assets/js/Planeacion/Procesos/acto_administrativo.js`, `acto_administrativo_buscar.js` y
  `ciclo_comun.js`.
- Peticiones (POST): `datos`, `guardar`, `anular`, `busqueda` y `excel`.
- Pruebas: `tests/Unit/Modules/Planeacion/ActoAdministrativo/`.

## Cómo se verificó

En la base local solo había un acto: abre con sus mismos datos. Con uno de prueba se recorrió
crear, registrar rubros, finalizar, quitar el finalizado y anular. Las pruebas de los actos de
Presupuesto pasan sin cambios.
