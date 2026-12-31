# Categoria Comprobantes (Parametrización)

Parametrización > Contabilidad > Categoria Comprobantes: los grupos en que se ordenan los
[tipos de comprobante](parametros-tipos-comprobantes.md) (`categoria_compro`).

| Pantalla | Ruta (`/parametrizacion/contabilidad/categorias-comprobantes/…`) | Permiso |
|---|---|---|
| Buscar | `buscar` | `r` |
| Crear | `crear` | `w` |
| Ver y editar | `ver/{código}` | `r`; `u` para guardar, `d` para inactivar |

## Reglas

- El código lo pone el sistema al guardar.
- El nombre es obligatorio y no se repite.
- Una inactiva no se puede escoger en un tipo nuevo; los que ya la tienen la conservan.
- Ver muestra los tipos de comprobante que la tienen. Se les cambia en Tipo Comprobantes.
- Cada cambio queda en Auditoría.

## Diferencias con las páginas anteriores

- Eran `cont-buscacategorias.php`, `cont-categorias.php` y `cont-editarcategoria.php`, que se
  eliminaron.
- Los cambios no quedaban en Auditoría y dejaba repetir el nombre.
- El estado se cambia en Ver y pide el permiso `d`.
- Buscar dice cuántos tipos de comprobante tiene cada una.

## Cómo se verificó

Con pruebas (`tests/Unit/Modules/Contabilidad/CategoriaComprobante/`) y, en el navegador, con
una copia de los datos: salieron las cinco categorías, se creó una y se inactivó otra.

## Dónde vive el código

- `modules/Contabilidad/CategoriaComprobante/`.
- Controlador: `app/Http/Controllers/Parametrizacion/Contabilidad/CategoriaComprobanteController.php`.
- Pantallas: `assets/js/Parametrizacion/Contabilidad/CategoriaComprobante/`, con el
  [stylebook](../stylebook.md).
