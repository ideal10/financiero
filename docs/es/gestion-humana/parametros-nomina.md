# Parámetros de nómina (Parametrización)

Parametrización > Nómina > Parámetros: cuál variable de pago, parafiscal y
retención usa la nómina para cada cosa, y quién la aprueba. Es una sola fila de
`humparametrosliquida`.

Ruta `/parametrizacion/nomina/parametros`. Permisos de esa opción: `r` para ver y `u`
para guardar. Salud, pensión, ARL y parafiscales tienen su botón **Norma** (ver
[Normas de nómina](normas.md)).

## Reglas

- Sueldo es obligatorio; lo demás puede quedar en "Ninguno".
- Se ofrece lo activo. Lo que ya estaba guardado se conserva aunque después se inactive:
  sale como "(inactivo)" o "(ya no existe)".
- Quien aprueba es opcional y debe ser un tercero activo.
- Lo guardado se usa en las liquidaciones nuevas; las guardadas no cambian.
- Cada cambio queda en Auditoría, como "antes → después".

## Lo que se conserva

- Las columnas que la pantalla no muestra (`prima_navidad`, `horaext_diurno`…) siguen en
  la tabla y no se tocan.

## Diferencias con la pantalla anterior

- Guardar borraba la fila e insertaba otra: un error entre las dos dejaba la nómina sin
  parámetros. Ahora cambia la misma fila, y solo lo que cambió.
- No dejaba auditoría.
- Las horas mensuales ya no se escogen aquí: van por año en
  [Variables generales](variables-generales.md#las-horas-mensuales).

## Dónde vive el código

- `modules/GestionHumana/ParametrosNomina/`: `ParametrosNomina::CAMPOS` tiene el nombre,
  la columna y la lista de cada campo; `NORMAS`, su norma.
- Controlador: `app/Http/Controllers/Parametrizacion/Nomina/ParametrosController.php`.
- Pantalla: `assets/js/Parametrizacion/Nomina/Parametros/ver.js`, sobre lo común de
  Nómina, `../comun/`, con el [stylebook](../stylebook.md). El nombre, la lista y la norma
  de cada campo los recibe de `ParametrosNomina::formulario()`.
- Pruebas: `tests/Unit/Modules/GestionHumana/ParametrosNomina/`.

| Método | Ruta | Qué hace |
|---|---|---|
| POST | `…/parametros/getDatos` | Lo guardado, las listas y las normas |
| POST | `…/parametros/terceros` | Busca quién aprueba |
| POST | `…/parametros/guardar` | Guarda |

Reemplazan a `getData` y `setData`.
