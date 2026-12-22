# Vigencia de regalías (Parametrización)

Parametrización > Presupuesto > Vigencia Regalias
(`/parametrizacion/presupuesto/vigencia-regalias`): los bienios del presupuesto de
regalías y cuál está activo. Reemplaza `ccp-vigencia.php` (crear) y
`ccp-buscavigencia.php` (lista), que se borraron. Permisos: `r` para ver, `w` para
crear y `u` para activar.

Se guardan en `dominios`, con `nombre_dominio = 'VIGENCIA_RG'`: los años en
`valor_inicial` y `valor_final`, y en `tipo` `S` (activa) o `N`. La tabla no tiene id;
una vigencia se reconoce por sus dos años.

**Hoy ninguna otra pantalla ni reporte lee esta vigencia** (diciembre de 2026): solo la
usaban las dos páginas borradas.

## Reglas

- Una vigencia nueva es un bienio que empieza en año impar, desde 2013. Se escribe el
  año inicial y el final sale solo. La pantalla propone el que sigue al último.
- No puede tener años en común con otra.
- Al crearla queda activa y las demás, inactivas, como antes. Solo hay una activa.
- Para cambiar la activa se activa otra; no se puede dejar ninguna.
- Crear y activar dejan auditoría, con la vigencia que estaba activa antes.

Diferencias con las páginas anteriores:

- Aceptaba cualquier texto como año, y una final menor que la inicial.
- No veía el cruce si la nueva encerraba a otra (2016 - 2021 con 2017 - 2018).
- Al activar una, a las que compartían un solo año con ella se les borraba el estado.
- "Desactivar" preguntaba y no hacía nada; ya no está.
- No había permisos por acción ni auditoría.

## Dónde vive el código

- `modules/Presupuesto/VigenciaRegalias/`: `VigenciaRegalias`,
  `VigenciaRegaliasRepository` e `InvalidVigenciaRegalias`.
- Controlador:
  `app/Http/Controllers/Parametrizacion/Presupuesto/VigenciaRegaliasController.php`.
- Vista: `Vistas/Parametrizacion/Presupuesto/VigenciaRegalias/vigencia-regalias.php`. JS:
  `assets/js/Parametrizacion/Presupuesto/vigencia_regalias.js`.
- Pruebas: `tests/Unit/Modules/Presupuesto/VigenciaRegalias/`.
- Las opciones de menú sin llave que abrían las páginas borradas las oculta la migración
  `2026_12_22_000104_retire_vigencia_regalias_pages`.

| Método | Ruta | Qué hace |
|---|---|---|
| POST | `…/vigencia-regalias/getDatos` | Todas las vigencias |
| POST | `…/vigencia-regalias/guardar` | Crea y activa |
| POST | `…/vigencia-regalias/activar` | Activa una de las registradas |
