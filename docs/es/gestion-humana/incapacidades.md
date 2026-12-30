# Incapacidades y licencias

Gestión Humana > Procesos > Nómina > Incapacidades. Al escoger el contrato, el tipo y las
fechas, el servidor calcula los días y el valor de cada mes. Los días y el valor del día se
pueden cambiar a mano.

## Cuánto se paga

| Tipo | Pago |
|---|---|
| Enfermedad general (EG) | Días 1 y 2 completos; dos tercios hasta el 90; la mitad después |
| Enfermedad profesional (EP) e incapacidad laboral (LB) | Completo |
| Maternidad (LM), paternidad (LP) y licencia remunerada (LR) | Completo |
| Licencia no remunerada (LNR) | Nada |

- El día vale el salario entre 30, redondeado hacia arriba.
- **Piso**: el día de la enfermedad general no vale menos que el del salario mínimo de ese
  año, ni más que el del empleado (Corte Constitucional, C-543 de 2007).
- **Prórrogas**: si empieza al día siguiente de otra activa del mismo empleado y tipo, sigue
  la cuenta de días, y la pantalla lo avisa.
- **Después del día 180** calcula la mitad y avisa: la norma no dice que la entidad siga
  pagando, y hay que confirmar quién la asume.
- El salario y el mínimo son los del año de las fechas. Sin las variables generales de ese
  año, la enfermedad general no se calcula.

El pago completo de los dos primeros días está **por confirmar con contabilidad**. Normas:
Decreto 3135 de 1968, art. 18; Decreto 1848 de 1969, art. 9; el botón **Norma** las enlaza.

## Diferencias con la versión anterior

- La mitad empezaba en el día 181, no en el 91.
- Una prórroga volvía a empezar en el día 1.
- EP y LR bajaban a dos tercios desde el tercer día.
- El piso solo se aplicaba a quien ganaba el mínimo o menos. Quien ganaba un poco más
  recibía menos del mínimo.
- Usaba 0,6667 y quitaba los decimales; ahora son dos tercios exactos.
- Crear, editar y cambiar el estado dejan detalle en Auditoría.

Las guardadas no cambian hasta que se vuelvan a escoger el tipo o las fechas. En la copia de
los datos, la 3 pasaría de 1.099.138 a 1.258.792.

## Dónde vive el código

- `modules/GestionHumana/Incapacidad/`: `Licencia` (los porcentajes),
  `CalculadoraIncapacidad`, `ProrrogaRepository`.
- `app/Http/Controllers/GestionHumana/Procesos/Nomina/Incapacidades/IncapacidadesController.php`
  (`calcular` responde las filas y los avisos),
  `assets/js/GestionHumana/Procesos/Nomina/incapacidades.js` y
  `Vistas/GestionHumana/Procesos/Nomina/Incapacidades/`.
- Normas: migración `2026_12_30_000157_insert_hum_normas_novedades`.
- Pruebas: `tests/Unit/Modules/GestionHumana/Incapacidad/`.
