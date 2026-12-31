# Tipo Comprobantes (Parametrización)

Parametrización > Contabilidad > Tipo Comprobantes: los tipos con los que se guarda cada
comprobante contable (`tipo_comprobante`).

| Pantalla | Ruta (`/parametrizacion/contabilidad/tipos-comprobantes/…`) | Permiso |
|---|---|---|
| Buscar | `buscar` | `r` |
| Crear | `crear` | `w` |
| Ver y editar | `ver/{código}` | `r`; `u` para guardar, `d` para inactivar |

## Reglas

- Cada tipo tiene **otro que lo reversa**, con el mismo código más 2000: el 5 se reversa con
  el 2005. Al crear uno se crean los dos; por eso el código va del 1 al 1999.
- El código no se cambia después: los comprobantes lo guardan y los módulos lo usan fijo.
- El tipo y el que lo reversa **se editan e inactivan por separado**. Buscar los muestra
  aparte, con **Mostrar**.
- La **categoría** es obligatoria y debe estar activa si se cambia.
- El **movimiento** es Entrada o Salida; lo usa el informe de disponibilidad de almacén.
  "Sin definir" (0) solo lo conserva el que ya estaba así.
- **Quién lo hace** sale de `fijo`: los de `'N'` se pueden escoger en
  [Comprobantes](comprobantes.md) para hacerlos a mano. Uno creado aquí queda en `'S'`, como
  siempre: no se ofrece allí.
- Cada cambio queda en Auditoría.

## Diferencias con las páginas anteriores

- Eran `cont-buscatipodoc.php`, `cont-tipodoc.php` y `cont-editartipodoc.php`, que se
  eliminaron.
- Editar uno "Sin definir" lo cambiaba a Entrada sin avisar. Ahora lo conserva.
- No se veían los tipos sin categoría. Ahora sí, señalados.
- Los cambios no quedaban en Auditoría.
- El estado se cambia en Ver y pide el permiso `d`.

## Cómo se verificó

Con pruebas (`tests/Unit/Modules/Contabilidad/TipoComprobante/`) y, en el navegador, con una
copia de los datos: salieron los 65 tipos, y se creó uno con el que lo reversa.

## Dónde vive el código

- `modules/Contabilidad/TipoComprobante/`.
- Controlador: `app/Http/Controllers/Parametrizacion/Contabilidad/TipoComprobanteController.php`.
- Pantallas: `assets/js/Parametrizacion/Contabilidad/TipoComprobante/`, con el
  [stylebook](../stylebook.md).
