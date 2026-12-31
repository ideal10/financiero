# Planilla de aportes

Gestión Humana > Procesos > Nómina > Planilla: une uno o varios
[pagos de empleados](liquidacion.md), calcula lo que se aporta a seguridad social y
parafiscales, y lo compara con el archivo del operador.

Rutas `/gestion-humana/procesos/nomina/planilla/{buscar,crear,ver/{id}}`, con el permiso del
menú de nómina: `r` para ver, `w` para guardar y anular.

## Qué hace

- **Crear.** Se escogen los pagos que no tienen planilla. Primero salen los que tienen sueldo; los de
  solo primas o vacaciones están en **Los demás**. La planilla queda en el mes de su fecha, y lo
  avisa cuando un pago es de otro.
- **Corregir.** Se pueden escribir los aportes de la entidad (riesgos, salud, pensión y parafiscales)
  hasta que tenga solicitud de CDP. Los del empleado no: son los que se le descontaron al pagarle.
- **Anular.** Deja libres sus pagos. No se puede con solicitud de CDP o aprobada.
- **Buscar.** Por número, pago, solicitud, persona o descripción, mes, total, fecha y estado.
- **PDF y Excel.** Los mismos del Reporte de nómina. El Excel trae una hoja por pago y otra por persona.

El cálculo está en [liquidacion.md](liquidacion.md#cómo-se-calculan-los-aportes). Los botones
**Norma** explican la base, cada aporte y el redondeo.

## Avisos al crear

No impiden guardar. Aparecen cuando una novedad cambió después de pagar:

- a la persona se le descontó un valor que no llega a la planilla;
- el sueldo y las novedades suman más de 30 días.

## Comparar con el operador

En Ver. Reemplaza las opciones Carga de planilla y Validar liquidación.

- **Cargar el archivo del operador** abre la carga de AMS en otra pestaña
  (`hum-ams-raw_planillas.php`).
- Compara por persona, y aparte su sueldo, sus vacaciones y sus incapacidades: días, salud, pensión,
  fondo de solidaridad, caja, SENA, ICBF, institutos técnicos y ESAP. Primero salen las diferencias.
- **Los riesgos laborales no se comparan:** el archivo que entrega AMS no los trae.
- El mes empieza en el del primer pago y se puede cambiar.
- Si no hay archivo de ese mes, o AMS no responde, lo dice. No guarda nada.

## Diferencias con la pantalla anterior

- Quien ascendió tenía solo los días de su primer cargo; ahora se suman, hasta 30.
- Dos contratos de una persona en el mes se unían, con los riesgos y el presupuesto del
  primero. Ahora va un renglón por contrato.
- Eliminar no existe: se anula, y queda el rastro.
- Los totales los calcula el servidor. Antes guardaba los que mandaba el navegador.
- Auditoría guarda los pagos, el total y cada valor escrito, con el calculado. Al anular no quedaba detalle.
- Validar quedaba en blanco si no había archivo o AMS no respondía.
- Una planilla guardada se ve con sus valores guardados, aunque hoy se calcularían distinto.

## Dónde vive el código

- `modules/GestionHumana/PlanillaAportes/`: `PropuestaPlanilla` (lo que se va a aportar y los avisos),
  `PlanillaRecorder` (guarda, corrige, anula y audita), `PlanillaReader`, `PlanillaFinder` y
  `PlanillaSearch`, `ComparacionOperador`, `PlanillaPdf` y los Excel. El cálculo,
  `modules/GestionHumana/Liquidacion/Planilla.php`. El archivo del operador, `ams/Payroll.php`.
- `app/Http/Controllers/GestionHumana/Procesos/Nomina/Planillas/` y
  `assets/js/GestionHumana/Procesos/Nomina/Planillas/`. POST `busqueda`, `excel`, `opciones`, `datos`,
  `calcular`, `guardar`, `anular`, `comparar`, `pdf` y `detalle` en `gestion-humana/procesos/nomina/planilla/`.
- Tablas `humnomina` (`tipo` 2), `humnomina_det` y `humnomina_planilla_det`, con la forma de antes.
- El enlace antiguo `gestion-humana/procesos/nomina/validar` lleva a Buscar.
- Pruebas: `tests/Unit/Modules/GestionHumana/{PlanillaAportes,Liquidacion}/` y
  `tests/Unit/Stylebook/PlanillasTest.php`.

## Cómo se comprobó

Sobre una copia de los datos de 2026 se volvieron a calcular las 12 planillas aprobadas. En 5
(146, 160, 172, 180 y 189) salen los mismos renglones y casi todo lo distinto son riesgos escritos a
mano. Las demás son de antes de los cambios del cálculo. Lo descontado a los empleados coincide con
sus pagos en todas menos la 124, donde una incapacidad cambió después de pagar. La 135 tiene unas
vacaciones registradas después de pagar. Las dos darían hoy un aviso.

En el navegador se creó, corrigió y anuló una planilla con dos pagos, y se revisaron el PDF, el Excel,
el Reporte de nómina, un usuario de solo lectura y una pantalla de 390 px. La comparación se probó con
una respuesta de AMS simulada, porque en desarrollo no está conectado: falta verla con un archivo real.
