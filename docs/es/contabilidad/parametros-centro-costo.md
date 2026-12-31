# Centro Costos (Parametrización)

Parametrización > Contabilidad > Centro Costos: los centros de costo (`centrocosto`) con
los que se separan los movimientos contables.

| Pantalla | Ruta (`/parametrizacion/contabilidad/centro-costo/…`) | Permiso |
|---|---|---|
| Buscar | `buscar` | `r` |
| Crear | `crear` | `w` |
| Ver y editar | `ver/{número}` | `r`; `u` para guardar, `d` para inactivar |

El número de la ruta es el del código: `ver/1` es el centro 01.

## Reglas

- El **código** se escribe al crear, del 01 al 99, y no se cambia después: los
  comprobantes lo guardan.
- El **nombre** es obligatorio y se puede repetir: hay entidades que ya tienen dos iguales,
  uno de cada tipo.
- El **tipo** es Entidad (`entidad = 'S'`) o Externo (`'N'`), el de otra entidad que se
  consolida. Los informes que son solo de la entidad dejan por fuera los externos, también
  los de fechas anteriores.
- La **cuenta de patrimonio** es opcional: una auxiliar activa de la clase 3. La usan los
  traslados bancarios entre centros de costo. La que ya estaba no se vuelve a revisar.
- Uno nuevo queda activo.
- Cada cambio queda en Auditoría: lo guardado al crear, y al editar solo lo que cambió.

## Diferencias con las páginas anteriores

- Eran `cont-buscacentrocosto.php`, `cont-centrocostos.php` y `cont-editarcentrocosto.php`,
  que se eliminaron con su ventana `ventana-cuentaspatrimonio.php`.
- Los cambios no quedaban en Auditoría.
- El botón Eliminar de Buscar no borraba nada. Ahora se inactiva, en Ver.
- El estado se cambia en Ver, no en la lista, y pide el permiso `d`.
- Las flechas van al centro anterior o siguiente que existe.
- Las opciones del menú sin llave que abrían la página anterior se ocultan y sus permisos
  pasan a esta (migración `2026_12_31_000180_retire_parametros_contabilidad_menu`, la misma
  de las demás de este menú).

## Cómo se verificó

Con pruebas (`tests/Unit/Modules/Contabilidad/CentroCosto/`) y, en el navegador, con una
copia de los datos: salieron los siete centros y se creó uno.

## Dónde vive el código

- `modules/Contabilidad/CentroCosto/`.
- Controlador: `app/Http/Controllers/Parametrizacion/Contabilidad/CentroCostoController.php`.
- Pantallas: `assets/js/Parametrizacion/Contabilidad/CentroCosto/`, sobre lo común de Nómina
  (`assets/js/Parametrizacion/Nomina/comun/`), con el [stylebook](../stylebook.md).
