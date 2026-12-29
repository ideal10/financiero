# Horas mensuales y periodos de pago (Parametrización)

Dos listas cortas que comparten pantalla y código:

- Parametrización > Nómina > **Horas mensuales** (`hum_horas_mesuales`): entre cuántas
  horas se divide el salario para pagar las horas extras.
- Parametrización > Nómina > **Periodos** (`humperiodos`): cada cuántos días se paga un
  contrato.

| Pantalla | Ruta | Permiso |
|---|---|---|
| Buscar | `/parametrizacion/nomina/{horas-mensuales,periodos}/buscar` | `r` |
| Crear | `…/crear` | `w` |
| Ver y editar | `…/ver/{código}` | `r`; `u` para guardar, `d` para inactivar |

El botón **Norma** muestra por qué son 190 horas con la jornada de 44 semanales, y por
qué el mes de nómina tiene 30 días.

## Reglas

- Horas: un entero de 1 a 240, sin repetir. Días: de 1 a 30, con un nombre que no se
  repite, de hasta 30 letras.
- Las horas que se usan son las escogidas en [Parámetros de nómina](parametros-nomina.md).
  Para pasar de 230 a 190, cree 190 y escójala allí. El sistema no avisa ni la cambia.
- Las horas no van por año: valen desde que se escogen. Una preliquidación guardada
  conserva sus valores, pero al abrirla las extras se calculan con las horas de hoy.
- No se inactivan las horas escogidas en Parámetros ni el periodo de un contrato vigente.
- Cada cambio queda en Auditoría, con el valor anterior y el nuevo.

## Lo que se conserva

- Los formularios de contratos ofrecen también los periodos inactivos.

## Diferencias con las pantallas anteriores

- Cambiar el estado pasaba un valor que la consulta no recibía.
- La auditoría pasó de `hum_auditoria`, sin detalle, a la general.
- Se eliminaron las páginas `hum-*periodos.php`, que no estaban en el menú.

## Dónde vive el código

- `modules/GestionHumana/ListaNomina/`; `ListaNomina` dice en qué se diferencian.
- Controladores: `ListaNominaController`, `HorasMensualesController` y
  `PeriodosController`, en `app/Http/Controllers/Parametrizacion/Nomina/`.
- Vistas: `Vistas/Parametrizacion/Nomina/ListaNomina/`. JS: `lista_nomina.js`,
  `horas_mensuales.js` y `periodos.js`, en `assets/js/Parametrizacion/Nomina/`.
- Pruebas: `tests/Unit/Modules/GestionHumana/ListaNomina/`.

Cada una tiene los mismos `POST`: `getDatosIniciales`, `getBuscar`, `getDatos`,
`guardar` y `cambiarEstado`. Reemplazan a los automáticos anteriores. Las rutas de las
pantallas son las mismas.
