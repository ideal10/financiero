# Menú de nómina

Gestión Humana > Procesos > Nómina: las opciones, en el orden en que se hace una nómina.

1. **Novedades del mes:** Descuentos, Vacaciones, Incapacidades.
2. **Liquidación:** Preliquidación, Retenciones, Pago de empleados y descuentos, Planilla.
3. **Presupuesto y contabilidad:** Solicitud de CDP, Aprobar liquidación.

**Otras opciones** reúne las que van a pasar a otra pantalla: Bancos y Tarifas ARL. Siguen
ahí hasta que cada una tenga su reemplazo. Retroactivos es un tipo de pago de
[Pago de empleados](liquidacion.md). Carga de planilla y Validar liquidación están en
[Planilla](planilla.md), en **Comparar con el operador**.

Todas usan el permiso de `gestion-humana/procesos/nomina/menu`.

## Lo que está pendiente

| Opción | Qué cuenta |
|---|---|
| Descuentos | Los activos que la nómina ya no va a tomar: de retirados o de meses que pasaron ([descuentos](descuentos.md)) |
| Retenciones | Preliquidaciones activas, sin pago y sin retención. La retención es opcional |
| Pago de empleados | Preliquidaciones activas sin pago |
| Planilla | Liquidaciones con sueldo sin planilla activa. Las de solo primas no llevan aportes |
| Solicitud de CDP | Liquidaciones activas sin solicitud |
| Aprobar liquidación | Liquidaciones con solicitud y CDP, sin aprobar |

Vacaciones, Incapacidades y Preliquidación no esperan a otro documento. Una liquidación con
solicitud y sin CDP no se cuenta: espera a Presupuesto.

## Dónde vive el código

- `modules/GestionHumana/Recorrido/PendientesNomina.php`: las cuentas.
- `app/Http/Controllers/GestionHumana/Procesos/Nomina/NominaMenuController.php` y
  `assets/js/GestionHumana/Procesos/Nomina/menu.js`.
- Pruebas: `tests/Unit/Modules/GestionHumana/Recorrido/` y `tests/Unit/Navigation/NominaMenuTest.php`.
