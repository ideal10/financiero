# Aprobar liquidación

Gestión Humana > Procesos > Nómina > Aprobar liquidación: con el CDP y los RP listos, deja la
nómina causada en Contabilidad y lista para el egreso de Tesorería.

Rutas `/gestion-humana/procesos/nomina/aprobar/{buscar,crear,ver/{id}}`, con el permiso del menú de
nómina: `r` para ver, `w` para aprobar y `d` para anular. La entidad decidió no separar los
permisos de liquidar y de aprobar.

## Qué hace

- **Crear.** Se escogen la liquidación y la fecha. Antes de guardar muestra la solicitud, el CDP y los
  RP, las obligaciones que van a quedar, el comprobante y, si no se puede aprobar, por qué. Un pago
  de empleados deja una obligación por persona; una planilla, una sola, a nombre del tercero de su RP.
- **Ver.** La afectación contable y la presupuestal. No se edita: se anula y se aprueba otra vez.
- **Anular.** Anula también el comprobante. No se puede si ya tiene egreso. La liquidación vuelve a
  salir en Crear cuando todas sus aprobaciones están anuladas.
- **Buscar.** Por número, liquidación, CDP, RP, tercero o descripción, valor, fecha y estado:
  pendiente de egreso, pagada o anulada.
- **PDF y Excel.** El PDF lo firma quien diga "Firmas pdf" (documento 3) en la fecha de la aprobación.

## Qué revisa el sistema

- La liquidación está activa, sin aprobar, y tiene solicitud y CDP activos.
- La solicitud, el CDP y la suma de los RP valen lo mismo. Si no, dice cuál es distinto.
- La fecha no es anterior al último RP y no está bloqueada para el usuario.
- Cada empleado tiene su RP y cada valor tiene su cuenta contable.

Si algo falla no se guarda nada. El botón **Norma** muestra el artículo 71 del Decreto 111 de 1996.

## Lo que AMS pregunta

AMS no deja anular la planilla de nómina de un mes cuya nómina ya está aprobada. Antes de
anularla pregunta aquí con `GET api/payroll-approvals.php?fiscal_year=2026&month=12`, que responde
si hay una nómina aprobada de ese mes y cuáles (`NominasAprobadas`). Aquí no queda de qué planilla
salió cada nómina, así que cuenta cualquiera del mes, también la de aportes. Una con varias
personas sigue aprobada mientras quede activa la aprobación de una.

## Se conserva de antes

- El número es mayor que el de toda liquidación y toda aprobación.
- La cuenta de cada concepto es la más reciente, sin mirar la fecha de la aprobación. La de un
  descuento a empleados es la más antigua.
- En inversión, los pagos toman el concepto de funcionamiento, con la cuenta del sector.
- Un sueldo sin neto a pagar no lleva su línea.
- Los totales de la cabecera del comprobante quedan en cero.

## Diferencias con la pantalla anterior

- Un valor sin cuenta contable se quedaba por fuera del comprobante sin avisar. Ahora no se aprueba, y
  dice cuál falta. Lo mismo un empleado sin RP.
- Se guardaba por partes: un error a la mitad dejaba unas personas aprobadas y otras no.
- El tercero de una planilla se escogía. Ahora es el de su RP, que es el mismo en las 15 guardadas.
- Los totales, el CDP, los RP y la fecha que se revisaban los enviaba el navegador.
- El último RP se buscaba en la vigencia actual, y no en la de la liquidación.
- En Ver, toda aprobación activa o anulada decía "Pagado".
- Auditoría guarda un registro por obligación, con las líneas del comprobante.
- **Contabilidad > Reflejar documentos** usa el mismo cálculo. Reflejar una anulada dejaba activo su
  comprobante; ahora sigue anulado.

## El menú de nómina hasta 2024

Se eliminó en diciembre de 2026, con sus páginas de descuentos, retenciones, incapacidades,
vacaciones, novedades, preparación, liquidación, aprobación, ajuste de redondeos y
funcionarios. Las tablas no se tocaron. Se conservan:

- **Bancos** y **Tarifas ARL**, ahora en Menu Nomina: solo se editan allí, y las usan los
  contratos y los terceros.
- `hum-liquidarnominamirar.php`, con su PDF y su Excel, sin los botones para crear y buscar: es
  de consulta, y la abre el [Auxiliar de comprobantes](../presupuesto/auxiliar-comprobantes.md).

El auxiliar de ejecución de gastos abría la aprobación antigua; ahora abre esta pantalla, así
que pide el permiso de Menu Nomina.

## Dónde vive el código

- `modules/GestionHumana/Aprobacion/`: `AsientoNomina` y `CuentasNomina` (las líneas del comprobante),
  `PropuestaAprobacion` (lo que se va a aprobar), `LiquidacionPorAprobar` (lo que lo impide),
  `AprobacionRecorder` (aprueba, anula, refleja y audita), `AprobacionReader`, `AprobacionFinder`,
  `AprobacionPdf`, `AprobacionesSpreadsheet` y `NominasAprobadas` (lo que pregunta AMS).
- `app/Http/Controllers/GestionHumana/Procesos/Nomina/Aprobaciones/` y
  `assets/js/GestionHumana/Procesos/Nomina/Aprobaciones/`. POST `busqueda`, `excel`, `opciones`, `datos`,
  `calcular`, `guardar`, `anular` y `pdf` en `gestion-humana/procesos/nomina/aprobar/`.
- Tablas `humnomina_aprobado`, `comprobante_cab` y `comprobante_det` (tipo 4), con la forma de antes.
- El enlace `aprobar/ver/{id}` que abren el auxiliar de gastos y el tablero es el mismo.
- Pruebas: `tests/Unit/Modules/GestionHumana/Aprobacion/` y `tests/Unit/Stylebook/AprobacionesNominaTest.php`.

## Cómo se comprobó

En una copia de los datos se armaron otra vez los 562 comprobantes con el cálculo anterior y el nuevo:
561 salen iguales línea por línea, y la planilla 34 tiene las mismas líneas en otro orden. Las 562 se ven
con el mismo neto, las mismas cuentas y los mismos rubros.

Siete comprobantes guardados (30, 67, 91, 193, 202, 223 y 330) no coinciden con el cálculo de hoy, ni con
el anterior: la cuenta del descuento de reintegros se cambió de 138490001 a 138490007 después de
aprobarlos. **Reflejarlos otra vez los pasaría a la cuenta nueva.**

En el navegador se anularon y se volvieron a aprobar las dos obligaciones de la liquidación 195, se
reflejaron una activa y una anulada, y se revisaron el PDF, el Excel, un usuario de solo lectura y
una pantalla de 390 px.
