# Procesos (Parametrización › MIPG › Procesos)

Los procesos de la entidad (`calprocesos`) pasan a administrarse en **AMS**, donde
los usa la auditoría interna del MECI. `calprocesos` queda aquí como **copia de
lectura temporal**: la necesitan Documentos de Calidad (`calgestiondoc.proceso`
guarda el id, y el código de cada documento se arma con el prefijo) y el mapa de
procesos. AMS ya tiene los dos ([documentos-calidad.md](documentos-calidad.md)), pero la
tabla se conserva hasta que estén en producción y se retiren las pantallas de aquí.

## Cómo funciona

1. **Antes de la entrega** (`ams_id` vacío) nada cambia: las pantallas
   `meci-buscaprocesos`, `meci-procesos` y `meci-editaprocesos` siguen creando y
   editando. Así quedan las entidades que no usan el módulo de AMS.
2. **Entrega** (una vez por entidad, desde AMS): AMS copia todos los procesos y
   devuelve el identificador de cada uno. Si falta alguno o cambió mientras se
   copiaban, no se entrega ninguno.
3. **Después de la entrega** las tres pantallas abren la de AMS
   (`ams-mipg/processes`), también si se envía un formulario que ya estaba
   abierto. Cada cambio en AMS se guarda aquí en el mismo paso.

## Reglas

- Los ids no cambian. El de un proceso nuevo lo asigna Ideal 10, después del último de
  `calprocesos` **y** de `calgestiondoc`: hay entidades con documentos de procesos que ya
  no existen, y un proceso nuevo no debe recibirlos. Esos documentos solo se informan.
- El id llega hasta 999, por el ancho de `calgestiondoc.proceso`.
- El prefijo no se repite y tiene hasta 3 letras o números, como en la pantalla. El
  que ya tenga más se conserva. Cambiarlo no cambia los códigos ya asignados.
- Un proceso no se borra: se inactiva.
- La entrega y cada cambio quedan en Auditoría como «Procesos (AMS)», con su detalle. Si el
  usuario de AMS no tiene uno aquí con el mismo documento, la entrada se guarda, pero el
  reporte no la muestra.

## Código

| Qué | Dónde |
|---|---|
| Lectura y si ya se entregaron | `Modules\Mipg\Procesos\ProcesoRepository` |
| Entrega y guardado | `Modules\Mipg\Procesos\ProcesoRecorder`, `ProcesoForm` |
| `GET api/quality-processes.php` | Procesos y documentos sin proceso |
| `POST api/quality-processes-save.php` | `processes` los entrega; `process` crea o edita uno |
| Columna `calprocesos.ams_id` | migración `…000112_alter_calprocesos_ams_id` (corre al iniciar sesión) |

Las respuestas de error están en el comentario de cada archivo de `api/`.

## Verificación

Pruebas en `tests/Unit/Modules/Mipg/Procesos`, incluidas las llamadas de AMS contra un
servidor real. El paso de las pantallas viejas a la de AMS se revisa en el navegador.
