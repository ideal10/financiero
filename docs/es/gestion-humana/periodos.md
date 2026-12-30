# Periodos de pago (Parametrización)

Parametrización > Nómina > Periodos: cada cuántos días se paga un contrato. Tabla
`humperiodos`.

| Pantalla | Ruta | Permiso |
|---|---|---|
| Buscar | `/parametrizacion/nomina/periodos/buscar` | `r` |
| Crear | `/parametrizacion/nomina/periodos/crear` | `w` |
| Ver y editar | `/parametrizacion/nomina/periodos/ver/{código}` | `r`; `u` para guardar, `d` para inactivar |

El botón **Norma** muestra por qué el mes de nómina tiene 30 días.

## Reglas

- Días: un entero de 1 a 30. El nombre no se repite y tiene hasta 30 letras.
- No se inactiva el periodo de un contrato vigente.
- Cada cambio queda en Auditoría, con el valor anterior y el nuevo.

## Lo que se conserva

- Los formularios de contratos ofrecen también los periodos inactivos.

## Diferencias con la pantalla anterior

- Cambiar el estado pasaba un valor que la consulta no recibía.
- La auditoría pasó de `hum_auditoria`, sin detalle, a la general.
- Se eliminaron las páginas `hum-*periodos.php`, que no estaban en el menú.

## Dónde vive el código

- `modules/GestionHumana/PeriodoPago/`.
- Controlador: `app/Http/Controllers/Parametrizacion/Nomina/PeriodosController.php`.
- Pantallas: `assets/js/Parametrizacion/Nomina/Periodos/` (`buscar.js`, `crear.js`, `ver.js`),
  sobre lo común de Nómina, `../comun/`, con el [stylebook](../stylebook.md).
- Pruebas: `tests/Unit/Modules/GestionHumana/PeriodoPago/`.

Los `POST` son `getDatosIniciales`, `getBuscar`, `getDatos`, `guardar` y
`cambiarEstado`. Reemplazan a los automáticos anteriores.
