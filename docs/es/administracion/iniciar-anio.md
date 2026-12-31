# Iniciar año

Administración > Recursos > Iniciar año (`adm-iniciage`). Pasa la vigencia actual de la entidad (`parametros`) al año
siguiente. Pide el permiso de crear.

## Qué hace

1. Deja inactiva la vigencia actual y activa la siguiente; la crea si no existe.
2. Si la nueva no tiene parametrizados los ingresos de Tesorería (`tesoingresos_det`, módulo 4), le copia los de la
   anterior, sin repetidos y sin sus cuentas.

Solo ofrece el año que sigue. Antes de guardar pregunta, y no guarda si la vigencia actual ya cambió en otra ventana.

## Qué se conservó

- La actual es la última activa. Si había otra activa, no se toca.

## Qué cambió a propósito

- No tiene el botón Nuevo: guardaba sin año, dejaba inactiva la vigencia actual y creaba una vacía.
- Va en una transacción, queda en Auditoría y al terminar muestra la vigencia nueva.

## Qué queda en Auditoría

El consecutivo es el año iniciado. Dice la vigencia actual antes y después, el resultado, si la nueva se creó o ya
existía, si se copiaron los parámetros de Tesorería y qué otras vigencias siguen activas. Si la nueva no quedara como la
actual, no se guarda nada. Un intento cancelado o fallido no deja registro.

## Dónde vive el código

- `app/Http/Controllers/Administracion/Recursos/IniciarAnioController.php` (`POST adm-iniciage/guardar`).
- `modules/Administracion/Vigencia/VigenciaActual.php`, con su prueba en `tests/Unit/Modules/Administracion/Vigencia/`.
- `assets/js/Administracion/Recursos/iniciar_anio.js`.

Conserva la dirección de la página anterior (`adm-iniciage.php`), que es la de su opción de menú.
