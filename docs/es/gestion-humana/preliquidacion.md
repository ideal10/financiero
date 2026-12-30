# Preliquidación: horas extras y recargos

Gestión Humana > Procesos > Nómina > Preliquidación, pestaña **Horas extras**. Esta guía
cubre solo esa pestaña. La bonificación, las primas de servicios y de Navidad y las vacaciones, en **Otros pagos**, tienen
[su guía](prestaciones.md); lo demás de la pantalla no ha cambiado.

## Cómo se calcula

El valor de la hora es el básico entre las [horas mensuales](parametros-nomina.md) de la
preliquidación, redondeado al peso. Cada clase se multiplica por su factor y se redondea.

| Clase | Factor | Norma |
|---|---|---|
| Extra diurna | 1,25 | Decreto 1042 de 1978, art. 36 |
| Extra nocturna | 1,75 | Decreto 1042 de 1978, art. 37 |
| Extra dominical o festiva diurna | 2,00 | Sin confirmar |
| Extra dominical o festiva nocturna | 2,50 | Sin confirmar |
| Recargo nocturno | 0,35 | Decreto 1042 de 1978, arts. 34 y 35 |
| Recargo dominical o festivo diurno | 2,00 | Decreto 1042 de 1978, art. 39 |
| Recargo dominical o festivo nocturno | 2,35 | Decreto 1042 de 1978, arts. 34 y 39 |

- La hora ordinaria de la noche ya está en el sueldo: solo se suma el recargo. El domingo
  trabajado se paga doble **además** del sueldo.
- Los factores de las extras de domingo son los que ya tenía el sistema: no se encontró
  una norma de empleados públicos que los fije.
- Las horas son números enteros, porque así se guardan. 1,5 se guardaba como 1 sin decirlo;
  ahora no deja guardar.
- El servidor calcula los totales al guardar; no usa los del navegador.
- La pantalla no revisa el tope de 50 horas al mes ni si el nivel del empleo tiene derecho:
  la norma y sus excepciones están en el botón **Norma**.

## Diferencias con la versión anterior

- El recargo nocturno pagaba 1,35: otra vez la hora que ya está en el sueldo.
- Los dominicales pagaban 1,75 de día y 2,10 de noche. Al abrir una guardada, el valor del
  de día salía en la columna del de noche, y al revés.
- Una guardada con los recargos anteriores conserva sus totales y lo avisa. Si se vuelve a
  guardar, se calcula con los vigentes.
- "Otros pagos" siempre abría en la variable 03 aunque la lista mostrara otra.
- Crear, editar, cambiar el estado y eliminar dejan detalle en Auditoría.

## Dónde vive el código

- `modules/GestionHumana/Preliquidacion/`: `TipoHora` (los factores), `PagoHoras`, `InvalidHoras`.
- Auditoría: `modules/GestionHumana/Novedad/NovedadNomina.php`, también para incapacidades
  y descuentos.
- `app/Http/Controllers/GestionHumana/Procesos/Nomina/Preliquidacion/PreliquidacionController.php`,
  `assets/js/GestionHumana/Procesos/Nomina/preliquidacion.js` (Vue 3) y
  `Vistas/GestionHumana/Procesos/Nomina/Preliquidacion/`.
- Normas: migración `2026_12_30_000157_insert_hum_normas_novedades`.
- Pruebas: `tests/Unit/Modules/GestionHumana/Preliquidacion/` y `…/Novedad/`.

La pantalla se comprobó en el navegador con una copia de los datos. La entidad no tenía
horas extras guardadas.
